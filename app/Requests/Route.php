<?php

/**
 * DLUnire
 * Copyright (C) 2026 David E Luna M
 *
 * Operando bajo el establecimiento de comercio "DLUnire",
 * NIT 700551569-1, matrícula mercantil Nº 10007069
 * (matrícula mercantil personal Nº 10007068).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public
 * License along with this program. If not, see
 * <https://www.gnu.org/licenses/>.
 */

namespace DLRoute\Requests;

use DLRoute\Core\Data\RouteHandler;
use DLRoute\Core\Routing\Automaton\Route\RouteMatcher;
use DLRoute\Core\Routing\Automaton\Route\RouteGenerator;
use DLRoute\Enums\Methods;
use DLRoute\Errors\RouteException;
use DLRoute\Interfaces\RouteInterface;
use DLRoute\Server\Server;

// TODO: pendiente por eliminar `self::$route = $route;` después de implementar el autómata.

/**
 * Define el sistema de enrutamiento del sistema.
 * 
 * @package DLRoute\Requests
 * 
 * @version v1.0.1
 * @author David E Luna M <info@dlunire.dev>
 * @copyright 2023 David E Luna M
 * @license AGPL-3.0 license
 */
final class Route extends AbstractRoute implements RouteInterface {
    /**
     * Instancia de DLRoute
     *
     * @var self|null $instance
     */
    private static ?self $instance = null;

    public static function query(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::QUERY);

        $routes->load_routes(function (string $route, array $route_segments) use ($controller, $mimetype, $routes) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::QUERY,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    public static function get(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::GET);

        $routes->load_routes(function (string $route, array $route_segments) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::GET,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    public static function head(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::HEAD);

        $routes->load_routes(function (string $route, array $route_tokens) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_tokens),
                method: Methods::HEAD,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    public static function post(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::POST);

        $routes->load_routes(function (string $route, array $route_segments) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::POST,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    public static function put(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::PUT);

        $routes->load_routes(function (string $route, $route_segments) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::PUT,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    public static function patch(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::PATCH);

        $routes->load_routes(function (string $route, array $route_segments) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::PATCH,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    public static function delete(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::DELETE);

        $routes->load_routes(callback: function (string $route, array $route_segments) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::DELETE,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    public static function options(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::OPTIONS);

        $routes->load_routes(function (string $route, array $route_segments) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::OPTIONS,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    /**
     * Registra la ruta asociado a la interfaz de línea de comandos
     *
     * @param string $route Patrón URI que se comparará con las solicitudes entrantes.
     * @param callable|array|string $controller `callback` o controlador encargado de manejar la solictud
     * @param string|null $mimetype Permite establecer el mimetype de respuesta al cliente CLI
     * @return DLParamValueType
     */
    public static function cli(string $route, callable|array|string $controller, ?string $mimetype = null): DLParamValueType {
        if (PHP_SAPI !== self::TERMINAL && Server::get_method() === "CLI") {
            throw new RouteException(
                message: "El método «CLI» solo existe en la línea de comandos y no puede usarse en una petición HTTP.",
                code: 403
            );
        }

        /** @var RouteGenerator $routes */
        $routes = new RouteGenerator($route, Methods::CLI);

        if (PHP_SAPI !== self::TERMINAL) {
            return self::from();
        }

        $routes->load_routes(function (string $route, array $route_segments) use ($controller, $mimetype) {
            self::request(
                route: $route,
                controller: $controller,
                request: RouteMatcher::new(route_segments: $route_segments),
                method: Methods::CLI,
                mimetype: $mimetype
            );
        });

        return self::from();
    }

    // public static function match(array $methods, RouteHandler $route): void {

    //     if (\count($methods) < 1) {
    //         throw new RouteException("Debe definir, al menos, un método HTTP", 500);
    //     }

    //     /**
    //      * Filtros listos para ser utilizado para los métodos HTTP
    //      * que comparten la misma ruta.
    //      * 
    //      * @var array<string,string> $filters
    //      */
    //     $filters = $route->handler_filters;

    //     /**
    //      * Devuelve la cantidad de tipos definidos en `RouteHandler::filter_by_type(...)`
    //      * 
    //      * @var int $quantity
    //      */
    //     $quantity = $route->get_quantity();

    //     foreach ($methods as $method) {
    //         if (!($method instanceof Methods)) {
    //             /** @var non-empty-string $fragment */
    //             $fragment = print_r($method, true);
    //             throw new RouteException("DLRoute::match: Se esperaba «DLRoute\Enums\Methods» como elemento de «\$methods». En su lugar se recibió «{$fragment}»");
    //         }

    //         /** @var non-empty-string $method_name */
    //         $method_name = \strtolower($method->value);

    //         if ($quantity > 0) {
    //             self::{$method_name}($route->uri, $route->controller, $route->data, $route->mime_type)
    //                 ->filter_by_type($filters);
    //             continue;
    //         }

    //         self::{$method_name}($route->uri, $route->controller, $route->data, $route->mime_type);
    //     }
    // }

    private static function from(): self {
        if (!(self::$instance instanceof self)) {
            self::$instance = new self;
        }

        return self::$instance;
    }
}
