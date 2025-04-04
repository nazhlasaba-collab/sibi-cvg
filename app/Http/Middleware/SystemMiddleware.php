<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\SystemUser;
use App\Http\Controllers\ApiController;
use App\Models\PersonalAccessToken;

class SystemMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        if ($token){
            $token_array = explode("|", $token);
            if ($token_array){
                $token_data = PersonalAccessToken::where("token", hash('sha256', $token_array[1]))->first();
                if (SystemUser::where('id', $token_data->tokenable_id)->where('status', ApiController::ACTIVE)->first()) {
                    return $next($request);
                }

                return response()->json([
                    'message' => 'No tienes acceso al sistema.',
                    'code' => 403,
                    'data' => null
                ]);
            }
        }

        return $next($request);
    }
}
