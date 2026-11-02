<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Database\Eloquent\ModelNotFoundException as ModelNotFoundException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     * 
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
    public function unauthenticated($request, Throwable $exception)
    {

        return response()->json([
            'message' => "Usuario no autenticado o no autorizado.",
            'code' => 403,
            'data' => null,
        ]);
    }

    public function render($request, Throwable $exception)
    {
        if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json([
                'message' => "Error al encontrar el elemento solicitado.",
                'code' => 500,
                'data' => null,
            ]);
        }

        if ($exception instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
            return response()->json([
                'message' => "Ruta no encontrada.",
                'code' => 404,
                'data' => null,
            ]);
        }

        if ($exception instanceof \Illuminate\Database\QueryException) {
            return response()->json([
                'message' => "Error con la entidad solicitada. Verifique el campo o los campos solicitados",
                'code' => 500,
                'data' => $exception->errorInfo,
            ]);
        }

        if ($exception instanceof \Spatie\Permission\Exceptions\UnauthorizedException) {
            return response()->json([
                'message' => "Este usuario no tiene el rol correspondiente para realizar esta acción.",
                'code' => 403,
                'data' => null,
            ]);
        }

        if ($exception instanceof \Illuminate\Validation\ValidationException) {
            return response()->json([
                'message' => 'Errores de validación.',
                'code' => 422,
                'data' => $exception->errors(),
            ]);
        }

        return parent::render($request, $exception);
    }
}
