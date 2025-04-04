<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiController;
use App\Models\CompanyUser;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        if ($token){
            $token_array = explode("|", $token);
            if ($token_array){
                $token_data = PersonalAccessToken::where("token", hash('sha256', $token_array[1]))->first();

                if (!$token_data) {
                    return response()->json([
                        "message" => "Token invalido.",
                        "code" => 200,
                        "data" => null
                    ], 401);
                }
            }
        }

        return $next($request);
    }
}
