<?php

namespace App\Http\Middleware;

use App\Http\Controllers\ApiController;
use App\Models\PersonalAccessToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\SystemUser;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next, ...$roles)
    {
        $token = $request->bearerToken();
        $token_array = explode("|", $token);
        $token_data = PersonalAccessToken::where("token", hash('sha256', $token_array[1]))->first();
        $system_user = SystemUser::where('id', $token_data->tokenable_id)->where('status', ApiController::ACTIVE)->first();

        if (!$system_user->hasAnyRole($roles)) {
            return response()->json([
                'message' => "Este usuario no tiene acceso al sistema.",
                'code' => 403,
                'data' => null,
            ]);
        }
        return $next($request);
    }
}
