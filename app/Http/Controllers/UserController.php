<?php

namespace App\Http\Controllers;

use App\Models\PersonalAccessToken;
use App\Models\Role;
use App\Models\SystemUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class UserController extends ApiController
{
    public function store(Request $request)
    {
        $request->merge([
            'fullname' => is_string($request->fullname) ? strtolower(trim($request->fullname)) : $request->fullname,
            'name' => is_string($request->name) ? strtolower(trim($request->name)) : $request->name,
            'email' => is_string($request->email) ? strtolower(trim($request->email)) : $request->email,
        ]);

        $validator = Validator::make($request->all(), [
            'fullname' => 'required|string|max:255',
            'name' => 'required|string|max:255|unique:ambiente.users,name',
            'email' => 'required|string|email|max:255|unique:ambiente.users,email',
            'password' => 'required|string|min:8|confirmed',
            'status' => 'sometimes|in:active,inactive',
            'role' => 'required|string|in:admin,analyst,supervisor,technical,real-property,inspector',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $systemId = $request->header('x-system_id');
        if ($systemId === null || $systemId === '') {
            return $this->returnOne('El header x-system_id es obligatorio.', 422, null);
        }

        $actorSystemUser = $this->actorSystemUser($request);
        if ($actorSystemUser === null) {
            return $this->returnOne('No autenticado.', 401, null);
        }

        if ((string) $actorSystemUser->system_id !== (string) $systemId) {
            return $this->returnOne('El sistema del header no coincide con la sesión.', 403, null);
        }

        $role = Role::where('name', $request->role)
            ->where('guard_name', 'system_user')
            ->first();

        if ($role === null) {
            return $this->returnOne('El rol no existe.', 404, null);
        }

        $actor = $actorSystemUser->user?->name ?? 'system';

        DB::connection('ambiente')->beginTransaction();
        try {
            $user = User::create([
                'fullname' => $request->fullname,
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'status' => $request->status ?? self::ACTIVE,
                'name_user_created' => $actor,
                'name_user_updated' => $actor,
            ]);

            $systemUser = SystemUser::create([
                'system_id' => $actorSystemUser->system_id,
                'user_id' => $user->id,
                'status' => self::ACTIVE,
                'name_user_created' => $actor,
                'name_user_updated' => $actor,
            ]);

            $systemUser->assignRole($role->name);

            DB::connection('ambiente')->commit();
        } catch (RoleDoesNotExist $e) {
            DB::connection('ambiente')->rollBack();
            return $this->returnOne('El rol no existe para el acceso de este sistema.', 404, null);
        } catch (\Exception $e) {
            DB::connection('ambiente')->rollBack();
            return $this->returnOne('Error al crear el usuario.', 500, $e->getMessage());
        }

        return $this->returnOne('Usuario creado exitosamente.', 201, [
            'user' => $user->fresh(),
            'system_user_id' => $systemUser->id,
            'role' => $request->role,
        ]);
    }

    private function actorSystemUser(Request $request): ?SystemUser
    {
        $token = $request->bearerToken();
        if (!$token || !str_contains($token, '|')) {
            return null;
        }

        $plainToken = explode('|', $token)[1];
        $tokenData = PersonalAccessToken::where('token', hash('sha256', $plainToken))->first();
        if ($tokenData === null) {
            return null;
        }

        return SystemUser::with('user')
            ->where('id', $tokenData->tokenable_id)
            ->where('status', self::ACTIVE)
            ->first();
    }
}
