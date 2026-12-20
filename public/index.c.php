<?php

declare(strict_types=1);

use DLRoute\Requests\Route;
use DLRoute\Test\TestController;

require_once __DIR__ . '/../app/Requests/Route.php';
require_once __DIR__ . '/../app/Requests/AbstractRoute.php';
require_once __DIR__ . '/../app/Requests/DLParamValueType.php';
require_once __DIR__ . '/../app/Interfaces/ParamTypeInterface.php';
require_once __DIR__ . '/../app/Requests/RouteParams.php';
require_once __DIR__ . '/../app/Interfaces/RouteInterface.php';
require_once __DIR__ . '/../app/Interfaces/Routing/LexerSymbolInterface.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/Route/RouteGenerator.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/Route/RouterLexer.php';
require_once __DIR__ . '/../app/Enums/Methods.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/Route/TokenType.php';
require_once __DIR__ . '/../app/Server/Server.php';
require_once __DIR__ . '/../app/Server/Domain.php';
require_once __DIR__ . '/../app/Server/IPAddress.php';
require_once __DIR__ . '/../app/Server/PortCandidate.php';
require_once __DIR__ . '/../app/Server/SchemeHTTP.php';
require_once __DIR__ . '/../app/Interfaces/ServerInterface.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/Route/RequestURILexer.php';
require_once __DIR__ . '/../app/Core/Data/RouteData/ProcessedURI.php';
require_once __DIR__ . '/../app/Config/RealPath.php';
require_once __DIR__ . '/../app/Interfaces/RealPathInterface.php';
require_once __DIR__ . '/../app/Interfaces/InstanceInterface.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/QueryParams/QueryParamComposer.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/QueryParams/QueryStringLexer.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/QueryParams/QueryStringTokenType.php';
require_once __DIR__ . '/../app/Core/Data/RouteData/RouteResolution.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/Route/RouteMatcher.php';
require_once __DIR__ . '/../app/Core/Data/RouteData/RouteParam.php';
require_once __DIR__ . '/../app/Core/Data/RouteData/RouteContext.php';
require_once __DIR__ . '/../app/Core/Routing/Automaton/Route/RouteIdentity.php';
require_once __DIR__ . '/../app/Core/Data/RouteData/RouteController.php';
require_once __DIR__ . '/../app/Core/Data/RouteHandler.php';
require_once __DIR__ . '/../app/Errors/RouteException.php';
require_once __DIR__ . '/../vendor/dlunire/dlauth/sources/Data/SessionData.php';
require_once __DIR__ . '/../app/Core/Data/RouteData/ControllerData.php';
require_once __DIR__ . '/../app/Core/Data/Auth/RoutesAuth.php';
require_once __DIR__ . '/../app/Errors/DomainException.php';
require_once __DIR__ . '/../app/Core/Data/QueryParamValue.php';
require_once __DIR__ . '/../app/Core/Data/QueryParam.php';
require_once __DIR__ . '/../app/Core/Data/RouteData/Param.php';
require_once __DIR__ . '/../app/Enums/ControllerType.php';

// TODO: require_once de TestController (ruta por confirmar).

Route::get(
    route: '/performance',
    controller: [TestController::class, 'index']
);
