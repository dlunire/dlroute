<?php

declare(strict_types=1);

namespace DLRoute\Core\Data\RouteData;

use ControllerType;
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
     * Cadena de texto que representa el controlador a invocar, siempre que no sea un `array` o `callable`.
     * 
     * @var non-empty-string
     */
    private readonly string $public_string_controller;

    /**
     * Cadena de texto que representa el controlador que requiere autenticación, siempre que no sea un
     * `array` o `callable`.
     * 
     * @var non-empty-string|null
     */
    private readonly ?string $private_string_controller;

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
     * Array que representa el controlador a invocar, siempre que no sea un `string` o `callable`.
     * 
     * @var non-empty-array
     */
    private readonly array $array_controller;

    /**
     * Función callback que representa el controlador a invocar, siempre que no sea un `string` o `array`.
     * 
     * @var mixed $callable_controller;
     */
    private readonly mixed $callable_controller;

    /**
     * Tipo de controlador en el contexto público.
     * 
     * @var ControllerType $public_controller_type
     */
    public readonly ControllerType $public_controller_type;

    /**
     * Tipo de controlador en el contexto privado.
     * 
     * @var ControllerType $private_controller_type
     */
    public readonly ControllerType $private_controller_type;

    /**
     * Crea una instancia del controlador con el contexto del controlador.
     * 
     * @param ControllerContext $controller_context Contexto del controlador
     */
    private function __construct(
        private readonly ControllerContext $controller_context
    ) {
        $this->public_string_controller = $this->controller_context->public_controller;
        $this->private_string_controller = $this->controller_context->private_controller;
    }

    /**
     * Carga el tipo de controlador que se capturó durante el análisis léxico si no se trata de un 
     * `array` o `callable`. En el caso de la cadena de texto se requiere un análisis léxico
     * con el objeto de determnar que todo esté en orden.
     * 
     * @return void
     */
    private function load_controller_type(): void {
        $this->public_determine_controller_type();
        $this->private_determine_controller_type();
    }

    /**
     * Determina y carga  el tipo de controlador que debe ejecutarse en un
     * contexto sin autenticación.
     * 
     * @return void
     */
    private function public_determine_controller_type(): void {
        if (\is_array($this->controller_context->public_controller)) {
            $this->public_controller_type = ControllerType::Array;
            return;
        }

        if (\is_callable($this->controller_context->public_controller)) {
            $this->public_controller_type = ControllerType::Callable;
            return;
        }

        if (!\is_string($this->controller_context->public_controller)) {
            $this->public_controller_type = ControllerType::Undefined;
            return;
        }

        $this->scanner(string_controller: $this->controller_context->public_controller);
    }

    /**
     * Determina y carga el tipo de controlador que debe ejecutar en un 
     * contexto con autenticación.
     * 
     * @return void
     */
    private function private_determine_controller_type(): void {
        if (\is_array($this->controller_context->private_controller)) {
            $this->private_controller_type = ControllerType::Array;
            return;
        }

        if (\is_callable($this->controller_context->private_controller)) {
            $this->private_controller_type = ControllerType::Callable;
            return;
        }

        if (!\is_string($this->controller_context->private_controller)) {
            $this->private_controller_type = ControllerType::Undefined;
            return;
        }

        $this->scanner(string_controller: $this->controller_context->private_controller, is_public: false);
    }


    /**
     * Escanea la cadena que será el controlador para determinar si cumple con el formato
     * `\Ruta\TestController@method`.
     * 
     * @param string $string_controller Controlador en formato de cadena.
     * @param bool $is_public Indica si el controlador debe ser público o no.
     * @return void
     */
    private function scanner(string $string_controller, bool $is_public = true): void {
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
                $string_controller_name = \substr($string_controller, 0, $size - $offset);
                $method_controller_name = \substr($string_controller, $offset);
                break;
            }


            $offset++;
        }
    }

    /**
     * Crea una instancia con el contexto del controlador a ser evaluado 
     * 
     * @param ControllerContext $controller_context Contexto del controlador.
     * @return ControllerData
     */
    public static function new(ControllerContext $controller_context): self {
        return new static(
            controller_context: $controller_context
        );
    }
}