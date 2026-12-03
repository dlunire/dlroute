<?php

declare(strict_types=1);

namespace DLRoute\Core\Data\RouteData;

use DLRoute\Enums\ControllerType;
use DLRoute\Interfaces\Routing\LexerSymbolInterface;

/**
 * Representa el contexto de un controlador a invocar.
 * 
 * Es una estructura efímera: se construye una única vez por petición y se descarta al finalizar
 * el despacho. No persiste entre peticiones ni se comparte entre instancias concurrentes del
 * enrutador.
 * 
 * @author David E Luna M <info@dlunire.dev>
 * @copyright Copyright (c) 2026 David E Luna M
 * @license AGPL-3.0-or-later
 */
final class ControllerData implements LexerSymbolInterface {

    /**
     * Cantidad de bytes del controlador a ser analizado.
     * 
     * @var int $size
     */
    private readonly int $size;

    /**
     * Posición del cursor.
     * 
     * @var int
     */
    private int $offset = 0;

    /**
     * Tipo de controlador en el contexto público.
     * 
     * @var ControllerType $controller_type
     */
    public readonly ControllerType $controller_type;

    /**
     * Crea una instancia del controlador con el contexto del controlador.
     * 
     * @param RouteController $route_controller Contexto del controlador
     */
    private function __construct(
        private readonly RouteController $route_controller
    ) {
        $this->load_controller_type();
    }

    /**
     * Carga el tipo de controlador que se capturó durante el análisis léxico si no se trata de un 
     * `array` o `callable`. En el caso de la cadena de texto se requiere un análisis léxico
     * con el objeto de determnar que todo esté en orden.
     * 
     * @return void
     */
    private function load_controller_type(): void {
        $this->determine_controller_type();
    }

    /**
     * Determina y carga  el tipo de controlador que debe ejecutarse en un
     * contexto sin autenticación.
     * 
     * @return void
     */
    private function determine_controller_type(): void {
        if (\is_array($this->route_controller->controller)) {
            $this->controller_type = ControllerType::Array;
            return;
        }

        if (\is_callable($this->route_controller->controller)) {
            $this->controller_type = ControllerType::Callable;
            return;
        }

        if (!\is_string($this->route_controller->controller)) {
            $this->controller_type = ControllerType::UndefinedController;
            return;
        }

        $this->scanner(string_controller: $this->route_controller->controller);
    }

    /**
     * Escanea la cadena que será el controlador para determinar si cumple con el formato
     * `\Ruta\TestController@method`.
     * 
     * @param string $string_controller Controlador en formato de cadena.
     * @return void
     */
    private function scanner(string $string_controller): void {
        /** @var int $size */
        $size = \strlen($string_controller);

        /** @var int $offset */
        $offset = 0;

        /** @var non-empty-string|null $string_controller_name */
        $string_controller_name = null;

        /** @var non-empty-string|null $method_controller_name */
        $method_controller_name = null;

        while ($offset < $size) {
            /** @var non-empty-string $symbol */
            $symbol = $string_controller[$offset];

            if ($symbol === self::AT_SIGN) {
                $string_controller_name = \substr($string_controller, 0, $offset);
                $method_controller_name = \substr($string_controller, $offset + 1);
                break;
            }

            $offset++;
        }

        if ($string_controller_name === null) {
            $string_controller_name = $string_controller;
        }

        // TODO: debe eliminarse de aquí en cuanto se terminen las pruebas
        echo "CONTROLLER NAME: {$string_controller_name}\n";
        echo "METHOD NAME: {$method_controller_name}\n";
        exit;
    }

    /**
     * Crea una instancia con el contexto del controlador a ser evaluado 
     * 
     * @param RouteController $route_controller Contexto del controlador.
     * @return ControllerData
     */
    public static function new(RouteController $route_controller): self {
        return new static(
            route_controller: $route_controller
        );
    }
}
