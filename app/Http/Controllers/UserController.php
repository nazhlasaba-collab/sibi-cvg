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
    /** Bienes Inmuebles. */
    private const REAL_ESTATE_SYSTEM_ID = 6;

    public function index(Request $request)
    {
        $actorSystemUser = $this->actorInSystem($request);
        if ($actorSystemUser instanceof \Illuminate\Http\JsonResponse) {
            return $actorSystemUser;
        }

        $users = SystemUser::with('user')
            ->where('system_id', self::REAL_ESTATE_SYSTEM_ID)
            ->orderBy('id')
            ->get()
            ->map(fn (SystemUser $systemUser) => $this->userPayload($systemUser));

        return $this->returnOne('Usuarios obtenidos.', 200, $users);
    }

    public function show(Request $request, int $id)
    {
        $actorSystemUser = $this->actorInSystem($request);
        if ($actorSystemUser instanceof \Illuminate\Http\JsonResponse) {
            return $actorSystemUser;
        }

        $systemUser = SystemUser::with('user')
            ->where('system_id', self::REAL_ESTATE_SYSTEM_ID)
            ->where('user_id', $id)
            ->first();
        if (! $systemUser) {
            return $this->returnOne('Usuario no encontrado.', 404, null);
        }

        return $this->returnOne('Usuario obtenido.', 200, $this->userPayload($systemUser));
    }

    public function update(Request $request, int $id)
    {
        $actorSystemUser = $this->actorInSystem($request);
        if ($actorSystemUser instanceof \Illuminate\Http\JsonResponse) {
            return $actorSystemUser;
        }

        $systemUser = $this->systemUserInActorSystem($actorSystemUser, $id);
        if (! $systemUser || ! $systemUser->user) {
            return $this->returnOne('Usuario no encontrado.', 404, null);
        }

        $request->merge([
            'fullname' => is_string($request->fullname) ? strtolower(trim($request->fullname)) : $request->fullname,
            'name' => is_string($request->name) ? strtolower(trim($request->name)) : $request->name,
            'email' => is_string($request->email) ? strtolower(trim($request->email)) : $request->email,
        ]);

        $validator = Validator::make($request->all(), [
            'fullname' => 'sometimes|required|string|max:255',
            'name' => 'sometimes|required|string|max:255|unique:ambiente.users,name,' . $systemUser->user->id,
            'email' => 'sometimes|required|string|email|max:255|unique:ambiente.users,email,' . $systemUser->user->id,
            'password' => 'sometimes|nullable|string|min:8|confirmed',
            'status' => 'sometimes|in:active,inactive',
            'role' => 'sometimes|required|string|in:admin,analyst,supervisor,technical,realestate,inspector',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === [] || (array_key_exists('password', $data) && count($data) === 1 && ($data['password'] === null || $data['password'] === ''))) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $role = null;
        if (array_key_exists('role', $data)) {
            $role = Role::where('name', $data['role'])
                ->where('guard_name', 'system_user')
                ->first();

            if ($role === null) {
                return $this->returnOne('El rol no existe.', 404, null);
            }
        }

        $actor = $actorSystemUser->user?->name ?? 'system';

        DB::connection('ambiente')->beginTransaction();
        try {
            $userData = collect($data)->only(['fullname', 'name', 'email', 'status'])->all();
            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }
            $userData['name_user_updated'] = $actor;
            $systemUser->user->update($userData);

            if (array_key_exists('status', $data)) {
                $systemUser->status = $data['status'];
            }
            $systemUser->name_user_updated = $actor;
            $systemUser->save();

            if ($role) {
                $systemUser->syncRoles([$role]);
            }

            DB::connection('ambiente')->commit();
        } catch (RoleDoesNotExist $e) {
            DB::connection('ambiente')->rollBack();
            return $this->returnOne('El rol no existe para el acceso de este sistema.', 404, null);
        } catch (\Exception $e) {
            DB::connection('ambiente')->rollBack();
            return $this->returnOne('Error al actualizar el usuario.', 500, $e->getMessage());
        }

        return $this->returnOne('Usuario actualizado exitosamente.', 200, $this->userPayload($systemUser->fresh(['user'])));
    }

    public function updateStatus(Request $request, int $id)
    {
        $actorSystemUser = $this->actorInSystem($request);
        if ($actorSystemUser instanceof \Illuminate\Http\JsonResponse) {
            return $actorSystemUser;
        }

        $systemUser = $this->systemUserInActorSystem($actorSystemUser, $id);
        if (! $systemUser || ! $systemUser->user) {
            return $this->returnOne('Usuario no encontrado.', 404, null);
        }

        $validator = Validator::make($request->all(), [
            'is_active' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $status = $request->boolean('is_active') ? self::ACTIVE : self::INACTIVE;
        $actor = $actorSystemUser->user?->name ?? 'system';

        DB::connection('ambiente')->beginTransaction();
        try {
            $systemUser->user->update([
                'status' => $status,
                'name_user_updated' => $actor,
            ]);
            $systemUser->status = $status;
            $systemUser->name_user_updated = $actor;
            $systemUser->save();

            DB::connection('ambiente')->commit();
        } catch (\Exception $e) {
            DB::connection('ambiente')->rollBack();
            return $this->returnOne('Error al actualizar el estado.', 500, $e->getMessage());
        }

        return $this->returnOne('Estado actualizado.', 200, $this->userPayload($systemUser->fresh(['user'])));
    }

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
            'role' => 'required|string|in:admin,analyst,supervisor,technical,realestate,inspector',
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

    private function actorInSystem(Request $request): SystemUser|\Illuminate\Http\JsonResponse
    {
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

        return $actorSystemUser;
    }

    private function systemUserInActorSystem(SystemUser $actorSystemUser, int $userId): ?SystemUser
    {
        return SystemUser::with('user')
            ->where('system_id', $actorSystemUser->system_id)
            ->where('user_id', $userId)
            ->first();
    }

    private function userPayload(SystemUser $systemUser): array
    {
        $user = $systemUser->user;

        return [
            'id' => $user?->id,
            'fullname' => $user?->fullname,
            'name' => $user?->name,
            'email' => $user?->email,
            'status' => $user?->status,
            'is_active' => $user?->status === self::ACTIVE,
            'role' => $systemUser->getRoleNames()->first(),
            'system_user_id' => $systemUser->id,
            'name_user_created' => $user?->name_user_created,
            'name_user_updated' => $user?->name_user_updated,
        ];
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
