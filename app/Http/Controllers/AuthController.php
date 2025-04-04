<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\CompanyUser;
use App\Models\Company;
use App\Models\PersonalAccessToken;
use App\Models\SystemUser;
use App\Models\System;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends ApiController
{
    public function is_authenticated(Request $request)
    {
        $token = $request->bearerToken();
        if ($token) {
            $token_array = explode("|", $token);
            if ($token_array) {
                $token_data = PersonalAccessToken::where("token", hash('sha256', $token_array[1]))->first();
                if ($token_data) {
                    $system_user = SystemUser::where('id', $token_data->tokenable_id)->first();
                    $user = User::where('id', $system_user->user_id)->first();
                    $company_user = CompanyUser::where('user_id', $user->id)->first();
                    $company = Company::where('id', $company_user->company_id)->first();
                    $status = [
                        ApiController::ACTIVE,
                        ApiController::INACTIVE
                    ];

                    $roles = $system_user->getRoleNames()->isNotEmpty()
                        ? $system_user->getRoleNames()
                        : $user->getRoleNames();

                    $data = [
                        'user'  => $user,
                        'company_id'  => $company->id,
                        'name_company' => $company->name,
                        'roles' => $roles,
                        'status' => $status,
                    ];

                    return response()->json([
                        'message' => "Tiene acceso al sistema.",
                        'code' => 200,
                        'data' => $data,
                    ]);
                }
            }
        }
        return $this->returnOne("Este usuario no está validado.", 403, null);
    }

    public function login(Request $request)
    {
        if (!Auth::attempt(['email' => $request->email, 'password' => $request->password]) && !Auth::attempt(['name' => $request->email, 'password' => $request->password])) {
            return response()->json([
                'message' => 'Usuario o contraseña incorrectos. Login',
                'code'  => 401,
                'data'  => null
            ], 200);
        }

        $system = System::where('id', $request->header('system_id'))->first();
        if ($system === null) {
            return $this->returnOne("Sistema no existe.", 404, null);
        }

        $user = User::where(function ($query) use ($request) {
            $query
                ->orWhere('name', $request->email)
                ->orWhere('email', $request->email);
        })->where('status', self::ACTIVE)->first();
        if ($user === null) {
            return $this->returnOne("Usuario no existe o no está activo.", 404, null);
        }

        $system_user = SystemUser::where('system_id', $system->id)
            ->where('user_id', $user->id)
            ->where('status', self::ACTIVE)
            ->first();
        if ($system_user === null) {
            return $this->returnOne("Usuario no está relacionado al sistema.", 404, null);
        }

        if (($system_user->hasRole([ApiController::ADMIN]) || $system_user->hasRole([ApiController::ANALYST]) || $user->hasRole([ApiController::SUPER_ADMIN]))) {
            $token = $system_user->createToken('auth_token')->plainTextToken;
            $roles = $system_user->getRoleNames();
            $data = [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user'  => $user,
                'roles' => $roles,
            ];
            $user->last_session = Carbon::now();
            $user->save();
            return $this->returnOne("Inicio de sesión satisfactoria.", 200, $data);
        }
        return $this->returnOne("Este usuario no tiene acceso al sistema.", 403, null);
    }

    public function logout(Request $request)
    {
        $token = $request->bearerToken();
        $token_array = explode("|", $token);
        PersonalAccessToken::where("token", hash('sha256', $token_array[1]))->delete();

        return $this->returnOne("Sesión finalizada.", 200, null);
    }

    public function password_change(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "password" => "required|confirmed",
            "password_current" => "required",
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al cambiar contraseña el registro.", 400, $validator->errors());
        }

        DB::beginTransaction();
        try {

            $token = $request->bearerToken();
            $user = $this->user_token($token);

            if (Hash::check($request->password_current, $user->password)) {
                if ($request->has('password') && $request->filled('password')) {
                    $user->password = $request->password;
                }
                $user->name_user_updated = $user->fullname;
                $user->update();
            } else {
                return $this->returnOne("La contraseña actual no es correcta.", 401, null);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            $e_msg = "Error al crear el registro.";
            return $this->returnOne($e_msg, 400, $e->getMessage());
        }

        return $this->returnOne("Contraseña cambiado con éxito.", 200, $user->find($user->id));
    }
}
