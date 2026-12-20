<?php

ini_set(
    option: "display_errors",
    value: 1
);

use DLRoute\Errors\RouteException;
use DLRoute\Requests\Route;
use DLRoute\Requests\AbstractRoute;
use DLRoute\Test\TestController;

include(dirname(
    path: __DIR__
) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php');

header(
    header: "Content-type: text/plain"
);


try {
    Route::cli(
        route: '/performance/{info}',
        controller: [TestController::class, 'index']
    );

    Route::cli(
        route: '/binario',
        controller: [TestController::class, 'binary_test']
    );
} catch (RouteException $error) {
    http_response_code(
        response_code: $error->getCode()
    );
    echo $error->getMessage();
    echo "\n\n";
    exit;
} finally {
    AbstractRoute::dispatch();
}
