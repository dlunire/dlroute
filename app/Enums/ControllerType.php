<?php

declare(strict_types=1);

namespace DLRoute\Enums;

/**
 * Tipo de controlador determinado durante el despacho de la ruta que ejecutará 
 * el controlador asociado.
 * 
 * @package DLRoute\Enums;
 * @author David E Luna M <info@dlunire.dev>
 * @copyright 2026 DLUnire
 * @license AGPL-3.0-or-later
 */
enum ControllerType {
    /**
     * Para los casos donde el controlador está definido por un array en el motor de rutas
     * de la siguiente forma:
     * 
     * ```
     * Route::get('/ruta', [TestController::class, 'index']);
     * ```
     */
    case Array;

    /**
     * Para los controladores con esta definición durante el registro de las rutas:
     * 
     * ```
     * # De esta forma, con una función flecha:
     * Route::get('/ruta', fn () => ["status" => "Ok"]);
     * 
     * # O de esta otra forma:
     * Route::get('/ruta', function() {
     *     return ["status" => "Ok"];
     * });
     */
    case Callable;

    /**
     * Para los controladores definidos por medio de una cadena de texto, como por ejemplo, esto:
     * 
     * ```
     * Route::get('/ruta', "DLUnire\Controller\TestController@index");
     * ```
     */
    case String;

    /**
     * Se da cuando no se pudo obtener el nombre del controlador (en este caso, la clase
     * es el controlador)
     */
    case UndefinedController;

    /**
     * Es el resultado de no tener definido un método o función que tiene que ser ejecutada por medio
     * de una registrada.
     * 
     * El controlador ya estaba definido si se trataba de un formato `Controller@method` o
     * `[Controller::class, 'index']`
     */
    case UndefinedMethod;
}
