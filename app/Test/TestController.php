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

declare(strict_types=1);

namespace DLRoute\Test;

use DLRoute\Config\Controller;
use DLRoute\Core\Data\QueryParam;
use DLRoute\Core\Data\RouteData\RouteParam;
use DLRoute\Core\Routing\Automaton\Route\RequestURILexer;

/**
 * Es un controlador de prueba para verificar que el sistema
 * de rutas funcione correctamente.
 * 
 * @package DLRoute\Test
 * 
 * @author David E Luna M <info@dlunire.dev>
 * @copyright (c) 2023 David E Luna M
 * @license AGPL-3.0 license
 */
final class TestController extends Controller {
   # Esta clase tiene el propósito de ser utilizada para pruebas

   public function index(RouteParam $params): array {
      return [
         "status" => "Ok",
         "info" => $params->info->decoded_value,
         "params" => RequestURILexer::from()->get_route_resolution()
      ];
   }

   /**
    * Ejecución de pruebas binarias.
   
    * @return never
    */
   public function binary_test(): void {
      BinaryTest::from()->execute_test();

      echo PHP_EOL;
      exit;
   }
}
