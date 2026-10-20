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
        'request.view'    => ['admin', 'real-property', 'technical'],
        'request.edit'    => ['admin', 'real-property'],

        'person.view'     => ['admin', 'real-property', 'technical'],
        'person.edit'     => ['admin', 'real-property'],

        'record.view'     => ['admin', 'real-property', 'technical'],
        'record.edit'     => ['admin', 'real-property'],

        'document.view'   => ['admin', 'real-property'],
        'document.edit'   => ['admin', 'real-property'],

        'inspection.view'   => ['admin', 'real-property', 'technical'],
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