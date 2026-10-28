<?php

namespace App\Http\Middleware;

use App\Models\PersonalAccessToken;
use App\Models\SystemUser;
use App\Http\Controllers\ApiController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ModuleAccess
{
    protected array $permissions = [
        'request.view'    => ['admin', 'realestate', 'technical'],
        'request.edit'    => ['admin', 'realestate'],
        'request.delete'  => ['admin'],

        'person.view'     => ['admin', 'realestate'],
        'person.edit'     => ['admin', 'realestate'],
        'applicant.view'  => ['admin', 'realestate'],
        'applicant.edit'  => ['admin', 'realestate'],

        'record.view'     => ['admin', 'realestate'],
        'record.edit'     => ['admin', 'realestate'],

        'document.view'   => ['admin', 'realestate', 'technical'],
        'document.edit'   => ['admin', 'realestate'],

        'inspection.view'   => ['admin', 'realestate', 'technical'],
        'inspection.edit'   => ['admin', 'technical'],
        'inspection.delete' => ['admin'],
    ];

    public function handle(Request $request, Closure $next, string $module): Response
    {
        // 👇 Misma lógica que tu RoleMiddleware
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'message' => 'No autenticado.',
                'code'    => 401,
                'data'    => null,
            ], 200);
        }

        $token_array = explode("|", $token);
        $plainToken  = $token_array[1] ?? $token_array[0] ?? null;

        $token_data = PersonalAccessToken::where("token", hash('sha256', $plainToken))->first();

        if (! $token_data) {
            return response()->json([
                'message' => 'Token inválido.',
                'code'    => 401,
                'data'    => null,
            ], 200);
        }

        $system_user = SystemUser::where('id', $token_data->tokenable_id)
            ->where('status', ApiController::ACTIVE)
            ->first();

        if (! $system_user) {
            return response()->json([
                'message' => 'No autenticado.',
                'code'    => 401,
                'data'    => null,
            ], 200);
        }

        $roles = $this->permissions[$module] ?? [];

        if (empty($roles) || ! $system_user->hasAnyRole($roles)) {
            return response()->json([
                'message' => 'No posee los permisos necesarios para realizar esta acción.',
                'code'    => 403,
                'data'    => null,
            ], 200);
        }

        return $next($request);
    }
}