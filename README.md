# DLRoute

Un motor de enrutamiento HTTP para PHP 8.2+ construido sobre teoría de lenguajes formales —autómatas finitos, análisis léxico y aritmética de posición de bytes— aplicada al despacho de peticiones.

```bash
composer require dlunire/dlroute
```

Requiere **PHP 8.2+**. Funciona con cualquier proyecto PHP, con o sin framework.

---

## Arquitectura

DLRoute no es una tabla de búsqueda de rutas. Es un **pipeline de procesamiento formal** compuesto por:

1. **QueryParamComposer** — Parser de querystring mediante autómata finito determinista (DFA)
2. **RouterLexer** — Analizador léxico de sintaxis de rutas con diagnóstico de posición exacta
3. **Router** — Motor de despacho con telemetría nativa y detección de subdirectorios O(1)
4. **DLServer** — Capa de abstracción del servidor (PSR-7 compatible)

---

## Características técnicas

### Parser de querystring por autómata finito
Procesa la cadena de consulta **byte por byte en una sola pasada** con estados explícitos (`QUERY_NAME` → `QUERY_VALUE`), emitiendo DTOs inmutables con metadatos de posición a nivel de byte:

```php
// GET /?campo=valor&activo
$params = (new QueryParamComposer())->get_query_params();

$params['campo']->value;         // "valor"
$params['campo']->offset;        // 0
$params['campo']->offset_value;  // 6
$params['campo']->length;        // 5

$params['activo']->value;        // null — parámetro sin valor
```

### Lexer de sintaxis de rutas con diagnóstico accionable
Analiza la definición carácter por carácter y emite errores estructurados con posición exacta:

```php
// Ruta inválida
DLRoute::get('/{ciencia?=algo}/users', fn() => []);
```

```
RouteException: Expected closing brace (}) after «?» (position 9).
Received instead: «?=algo}/users».
Optional parameters must follow the format → «{param?}»
Route defined: «/{ciencia?=algo}/users»
```

### Telemetría nativa en el núcleo
`TelemetryRequest` reside en `DLRoute\Core\Telemetry` —diseñado desde el inicio como parte del motor, no como middleware:

```php
DLRoute::get('/{resource?}', function() {
    return TelemetryRequest::telemetry("Mi API");
});
```

```json
{
    "message":     "Mi API",
    "route":       "/api/users",
    "uri":         "/api/users?filter=active",
    "base_url":    "https://mi-dominio.com",
    "domain":      "mi-dominio.com",
    "is_https":    true,
    "port":        443,
    "local_port":  80,
    "timestamp":   "2026-06-18T01:20:47+00:00",
    "cliente_ip":  "203.0.113.1",
    "method":      "GET",
    "proxy":       true,
    "query_param": {
        "filter": {
            "name":         "filter",
            "offset":       0,
            "value":        "active",
            "offset_value": 7,
            "length":       6
        }
    }
}
```

Funciona correctamente detrás de Cloudflare, proxies inversos de Nginx y túneles, diferenciando automáticamente el `port` (de cara al cliente) del `local_port` (puerto interno).

### Contratos tipados en el registro
`Methods::GET` es un enum. El enrutador valida el tipo **antes de registrar la ruta**:

```php
// ❌ Incorrecto
DLRoute::match(['david'], new RouteHandler(...));

// ✅ Correcto
DLRoute::match([Methods::GET, Methods::POST], new RouteHandler(...));
```

```json
{
    "status": false,
    "error": "DLRoute::match: Expected «DLRoute\\Enums\\Methods». Received «david» instead.",
    "details": { "filename": "...", "line": 200 }
}
```

### Detección de subdirectorios sin configuración
Cálculo determinista O(1) mediante aritmética de posición de bytes:

```
OFFSET = LENGTH(dir) - 1
route  = substr(uri, OFFSET)
```

```json
{
    "route":    "/api/products",
    "uri":      "/subdir/subdir/api/products",
    "dir":      "/subdir/subdir",
    "base_url": "https://example.com/subdir/subdir"
}
```

---

## Comparativa de características

| Capacidad                                       | DLRoute | FastRoute | Symfony Router | Laravel Router |
| ----------------------------------------------- | ------- | --------- | -------------- | -------------- |
| Parser de querystring por autómata finito       | ✅       | ❌         | ❌              | ❌              |
| Metadatos de posición de token a nivel de byte  | ✅       | ❌         | ❌              | ❌              |
| Lexer de sintaxis de rutas con diagnósticos     | ✅       | ❌         | ❌              | ❌              |
| Posición exacta en bytes en errores de sintaxis | ✅       | ❌         | ❌              | ❌              |
| Telemetría nativa en el núcleo                  | ✅       | ❌         | ❌              | ❌              |
| Errores JSON estructurados                      | ✅       | ❌         | ❌              | ❌              |
| Contratos de métodos HTTP tipados (enum)        | ✅       | ❌         | ❌              | ❌              |
| Detección de subdirectorios sin configuración   | ✅       | ❌         | ❌              | ❌              |
| Respuesta JSON automática desde un array        | ✅       | ❌         | ❌              | ❌              |
| Parámetros opcionales de forma nativa           | ✅       | ❌         | ❌              | solución alternativa |
| Tipo MIME explícito por ruta                    | ✅       | ❌         | ❌              | ❌              |
| Cero dependencias externas                      | ✅       | ✅         | ❌              | ❌              |

---

## Inicio rápido

### Estructura del proyecto

```
mi-proyecto/
├── public/
│   └── index.php
├── app/
│   └── Controllers/
│       └── ApiController.php
└── vendor/
```

### Punto de entrada

```php
<?php
declare(strict_types=1);

use DLRoute\Requests\DLRoute;

require dirname(__DIR__) . '/vendor/autoload.php';

DLRoute::execute();
```

### Ruta básica

```php
DLRoute::get('/', fn() => ['status' => 'ok']);
```

Los arrays y objetos se serializan automáticamente como JSON con el encabezado `Content-Type` correcto.

### Ruta con parámetro tipado

```php
DLRoute::get('/api/{id}', function(object $params) {
    return ['id' => $params->id];
})->filter_by_type(['id' => 'integer']);
```

Si `{id}` no es un entero, DLRoute responde automáticamente con un `404`.

### Parámetro opcional

```php
// Registra tanto /products como /products/{uuid}/detail simultáneamente
DLRoute::get('/products/{uuid?}/detail', [ProductController::class, 'show'])
    ->filter_by_type(['uuid' => 'uuid']);
```

### Múltiples métodos HTTP

```php
use DLRoute\Core\Data\RouteHandler;
use DLRoute\Enums\Methods;

DLRoute::match(
    [Methods::GET, Methods::POST],
    new RouteHandler(
        uri:             '/api/{uuid}',
        controller:      [ApiController::class, 'handle'],
        mime_type:       'application/json',
        handler_filters: ['uuid' => 'uuid'],
    )
);
```

### Tipos de parámetros soportados

| Tipo       | Descripción                                           |
| ---------- | ----------------------------------------------------- |
| `string`   | Cualquier cadena de texto                             |
| `uuid`     | Formato UUID (`xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx`) |
| `email`    | Dirección de correo electrónico válida                |
| `integer`  | Número entero                                         |
| `float`    | Número decimal                                        |
| `numeric`  | Número con o sin decimales                            |
| `boolean`  | Valor booleano                                        |

Expresión regular personalizada:

```php
->filter_by_type(['token' => '/^[a-f0-9]{64}$/'])
```

---

## Métodos HTTP soportados

`GET` · `HEAD` · `POST` · `PUT` · `PATCH` · `DELETE` · `OPTIONS`

---

## Documentación

Guía progresiva (16 capítulos): [`docs/tutorial/README.md`](docs/tutorial/README.md)

| # | Tema |
|---|------|
| 1 | [Inicio rápido](docs/tutorial/01-inicio-rapido.md) |
| 2 | [Ciclo de despacho](docs/tutorial/02-ciclo-despacho.md) |
| 3 | [`DLServer` y contexto](docs/tutorial/03-dlserver-contexto.md) |
| 4 | [Registro de rutas y controladores](docs/tutorial/04-registro-controladores.md) |
| 5 | [Parámetros dinámicos](docs/tutorial/05-parametros-dinamicos.md) |
| 6 | [`filter_by_type()`](docs/tutorial/06-filter-by-type.md) |
| 7 | [`match()` y `RouteHandler`](docs/tutorial/07-match-routehandler.md) |
| 8 | [`DLOutput` y respuestas](docs/tutorial/08-dloutput-respuestas.md) |
| 9 | [Controladores y peticiones](docs/tutorial/09-controladores-peticiones.md) |
| 10 | [Query string y autómata](docs/tutorial/10-querystring-automata.md) |
| 11 | [`Router` y telemetría](docs/tutorial/11-router-telemetria.md) |
| 12 | [Subida de archivos](docs/tutorial/12-subida-archivos.md) |
| 13 | [Peticiones salientes](docs/tutorial/13-peticiones-salientes.md) |
| 14 | [Errores y diagnósticos](docs/tutorial/14-errores-diagnosticos.md) |
| 15 | [Despliegue en producción](docs/tutorial/15-despliegue-produccion.md) |
| 16 | [Integración con DLCore](docs/tutorial/16-integracion-dlcore.md) |

Referencia por módulo: [`docs/README.md`](docs/README.md).

---

## Ecosistema

DLRoute es el motor de enrutamiento de **DLUnire** —un framework moderno de PHP para construir aplicaciones web orientadas a APIs con rigor formal—.

---

## Autor

**David E Luna M** — Creador y desarrollador principal de DLUnire

* GitHub: [@dlunire](https://github.com/dlunire)
* X: [@dlunire](https://x.com/dlunire)
* Correo electrónico: [dlunireframework@gmail.com](mailto:dlunireframework@gmail.com)

---

## Licencia

[GNU Affero General Public License v3.0 (AGPL-3.0)](LICENSE)