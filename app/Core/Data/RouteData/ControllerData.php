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
     * 
     * 
     * @var mixed
     */
    public readonly mixed $controller;

    public readonly ?string $method;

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
            $this->load_array_controller($this->route_controller->controller);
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

        $this->load_string_controller(
            string_controller: $this->route_controller->controller
        );
    }

    /**
     * Carga el controlador con el formto `[Controller::test, 'method']`.
     * 
     * @param mixed $array_controller
     * @return void
     */
    private function load_array_controller(array $array_controller): void {
        /** @var non-empty-string|null $controller_name */
        $controller_name = $array_controller[0] ?? null;

        /** @var non-empty-string|null $method_name */
        $method_name = $array_controller[1] ?? null;

        if (!\is_string($controller_name) || \trim($controller_name) === '') {
            $this->controller_type = ControllerType::UndefinedController;
            return;
        }

        if (!\is_string($method_name) || \trim($method_name) === '') {
            $this->controller_type = ControllerType::UndefinedMethod;
        }

        $this->controller_type = ControllerType::Array;

    }

    /**
     * Escanea la cadena que será el controlador para determinar si cumple con el formato
     * `\Ruta\TestController@method`.
     * 
     * @param string $string_controller Controlador en formato de cadena.
     * @return void
     */
    private function load_string_controller(string $string_controller): void {

        if (\trim($string_controller) === '') {
            $this->controller_type = ControllerType::UndefinedController;
            return;
        }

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
                $string_controller_name = \trim(
                    string: \substr($string_controller, 0, $offset)
                );

                $method_controller_name = \trim(
                    string: \substr($string_controller, $offset + 1)
                );

                break;
            }

            $offset++;
        }

        if ($string_controller_name === null || \trim($method_controller_name) === '') {
            $string_controller_name = $string_controller;
            $this->controller_type = ControllerType::UndefinedMethod;
            return;
        }

        $this->controller_type = ControllerType::String;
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
