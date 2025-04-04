<?php
/*
 * Creado por: Jesús Ruíz
 * Email: jesuspadovany@gmail.com
 * Fecha de Creación: 25/05/2021
 * Colaboradores: Daniel Ruza, Alexander Matson
*/


namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *    title="API",
 *    version="1.0.0",
 *)
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
}
