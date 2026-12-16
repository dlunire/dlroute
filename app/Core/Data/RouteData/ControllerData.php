<?php

declare(strict_types=1);

namespace DLRoute\Core\Data\RouteData;

use DLRoute\Enums\ControllerType;
use DLRoute\Errors\RouteException;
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
     * Identificador de la clase controladora.
     *
     * Contiene el nombre de la clase responsable de gestionar la solicitud.
     *
     * @var non-empty-string|null $controller
     */
    public readonly ?string $controller;

    /**
     * Nombre del método del controlador o de una función independiente
     * que será ejecutada.
     *
     * @var non-empty-string|null $method
     */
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
            $this->load_callable_controller($this->route_controller->controller);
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
     * Carga y valida la definición de un controlador basado en un arreglo.
     *
     * Espera una estructura compuesta por el nombre de la clase controladora
     * y el nombre del método que deberá ejecutarse:
     *
     *     [Controller::class, 'method']
     *
     * Verifica que ambos elementos sean cadenas no vacías y establece
     * el tipo de controlador correspondiente según el resultado
     * de la validación.
     *
     * @param non-empty-string[] $array_controller Definición del controlador.
     *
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
            return;
        }

        $this->controller_type = ControllerType::Array;
    }

    /**
     * Analiza la definición textual de un controlador y extrae sus componentes.
     *
     * Espera una cadena con el formato:
     * ```
     * \Namespace\Controller@method
     * ```
     *
     * Identifica el separador `@` para distinguir el nombre de la clase controladora del método que deberá
     * ejecutarse. Valida ambos componentes y actualiza las propiedades correspondientes junto con el tipo
     * de controlador.
     *
     * Si la cadena está vacía o no contiene una definición válida del método, establece los valores
     * predeterminados y clasifica el controlador según el estado detectado.
     *
     * @param string $string_controller Definición textual del controlador.
     * @return void
     */
    private function load_string_controller(string $string_controller): void {
        $string_controller = \trim($string_controller);

        if ($string_controller === '') {
            $this->controller_type = ControllerType::UndefinedController;
            $this->load_controller_default();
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

        if ($string_controller_name !== null && $string_controller[$size - 1] === self::AT_SIGN) {
            throw new RouteException("El símbolo «@» no puede estar al final de la cadena de texto del controlador");
        }

        if (($string_controller_name === null) || $method_controller_name === '') {
            $string_controller_name = $string_controller;
            $this->controller = $string_controller_name;
            $this->load_controller_default(
                exclude_controller: true
            );

            // $this->controller_type = ControllerType::UndefinedMethod;
            // return;
        }

        // $this->controller = $string_controller_name;
        // $this->method = $method_controller_name;

        // echo "CONTROLLER NAME: " . ($string_controller_name ?? "null") . "\n";
        // echo "METHOD NAME: " . ($method_controller_name ?? "null") . "\n";
        // exit;

        $this->controller_type = ControllerType::String;
    }

    private function load_callable_controller(callable $callback): void {
    }

    /**
     * Inicializa los componentes del controlador con sus valores por defecto.
     *
     * Establece el método en `null` y, si `$exclude_controller` es `false`, también establece el
     * controlador en `null`.
     *
     * @param bool $exclude_controller Excluye al controlador de la asignación del valor `null` cuando es `true`.
     * @return void
     */
    private function load_controller_default(bool $exclude_controller = false): void {
        if (!$exclude_controller) {
            $this->controller = null;
        }

        $this->method = null;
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
