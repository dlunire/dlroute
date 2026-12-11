# Informe de Corrección: Bug en Parámetros de Un Carácter — DLRoute v2.0.4

**Fecha:** 11 de diciembre de 2026  
**Versión afectada:** v2.0.3  
**Versión corregida:** v2.0.4  
**Archivo modificado:** `app/Server/DLServer.php` — método `remove_duplicate_slash()`  
**Tipo:** Bug crítico de enrutamiento (pérdida silenciosa de parámetro)

---

## Resumen Ejecutivo

Se descubrió y corrigió un bug en el analizador léxico de normalización de rutas (`DLServer::remove_duplicate_slash()`) que causaba que **cualquier parámetro de ruta de exactamente un carácter no fuera reconocido**, devolviendo `404 Not Found` silenciosamente.

El bug afectaba a rutas como:
- `/api/d` → 404 ❌ (debería ser 200)
- `/user/x` → 404 ❌
- `/item/1` → 404 ❌

Mientras que parámetros de 2+ caracteres funcionaban correctamente:
- `/api/dd` → 200 ✓
- `/user/xy` → 200 ✓

---

## Análisis Técnico del Bug

### Código problemático (v2.0.3)

```php
// En DLServer::remove_duplicate_slash()
while ($offset < $length) {
    $byte = $input[$offset];
    $end = $offset === $length - 1;

    if (self::SLASH === $byte || $end) {
        $lexeme_length = $offset - $start_offset;

        // BUG: Esta condición salta el último carácter cuando es 1 solo
        if ($lexeme_length < 1) {
            $offset++;
            $start_offset = $offset;
            continue;
        }
        // ... procesamiento del lexema
    }
    $offset++;
}
```

### Traza de ejecución para `/ruta/d` (length = 7)

| Offset | Byte | `$end` | `$start_offset` | `$lexeme_length` | Acción |
|--------|------|--------|-----------------|------------------|--------|
| 0 | `/` | false | 0 | 0 | Salta (slash inicial) |
| 1 | `r` | false | 1 | — | Continúa |
| 2 | `u` | false | 1 | — | Continúa |
| 3 | `t` | false | 1 | — | Continúa |
| 4 | `a` | false | 1 | — | Continúa |
| 5 | `/` | false | 1 | 4 | Procesa `"ruta"` ✓ |
| 6 | `d` | **true** | 6 | **0** | **SALTA (BUG)** ❌ |

**Resultado:** El segmento `"d"` se pierde. La ruta normalizada queda como `/ruta` en lugar de `/ruta/d`.

### Traza para `/ruta/dd` (length = 8)

| Offset | Byte | `$end` | `$start_offset` | `$lexeme_length` | Acción |
|--------|------|--------|-----------------|------------------|--------|
| ... | ... | ... | ... | ... | ... |
| 6 | `d` | false | 6 | — | Continúa |
| 7 | `d` | **true** | 6 | **1** | Procesa `"dd"` ✓ |

Con 2+ caracteres, `$lexeme_length = 1` en el último byte, por lo que **no se salta**.

---

## Causa Raíz

La condición `if ($lexeme_length < 1)` fue diseñada para ignorar segmentos vacíos producidos por barras duplicadas (`//` → segmento vacío entre ellas). Sin embargo, **no distinguía entre**:

1. **Segmento vacío real** — causado por `//` (doble barra)
2. **Segmento de 1 carácter al final de cadena** — legítimo, sin barra de cierre

En el caso 2, al llegar al último byte (`$end = true`), el puntero `$offset` coincide con `$start_offset`, resultando en `$lexeme_length = 0`, y el código lo trataba erróneamente como segmento vacío.

---

## Solución Implementada

### Lógica corregida

```php
// Solo saltar si estamos EN una barra (segmento vacío real)
// NO saltar al final de cadena si el último byte no es barra
if ($lexeme_length < 1 && self::SLASH === $byte) {
    $offset++;
    $start_offset = $offset;
    continue;
}

// Manejo explícito de trailing slash: /ruta/d/ → procesar "d", ignorar "/"
$is_trailing_slash = $end && self::SLASH === $byte;
$extract_length = $is_trailing_slash 
    ? $lexeme_length                    // excluye la barra final
    : ($end ? $lexeme_length + 1 : $lexeme_length);
```

### Casos cubiertos

| Entrada | Segmentos esperados | v2.0.3 | v2.0.4 |
|---------|---------------------|--------|--------|
| `/ruta/d` | `["ruta", "d"]` | `["ruta"]` ❌ | `["ruta", "d"]` ✓ |
| `/ruta/dd` | `["ruta", "dd"]` | `["ruta", "dd"]` ✓ | `["ruta", "dd"]` ✓ |
| `/ruta/d/` | `["ruta", "d"]` | `["ruta", "d/"]` ❌ | `["ruta", "d"]` ✓ |
| `/trailing/` | `["trailing"]` | `["trailing/"]` ❌ | `["trailing"]` ✓ |
| `//double//slash//` | `["double", "slash"]` | ✓ | ✓ |
| `/` | `[]` | ✓ | ✓ |
| `` (vacío) | `[]` | ✓ | ✓ |

---

## Verificación

### Pruebas automatizadas (inline)

```php
$testCases = [
    '/ruta/d'         => ['ruta', 'd'],
    '/ruta/dd'        => ['ruta', 'dd'],
    '/ruta/abc'       => ['ruta', 'abc'],
    '/a/b/c'          => ['a', 'b', 'c'],
    '/single'         => ['single'],
    ''                => [],
    '/'               => [],
    '//double//slash//' => ['double', 'slash'],
    '/ruta/d/'        => ['ruta', 'd'],
    '/trailing/'      => ['trailing'],
];

// Todos pasan en v2.0.4
```

### Prueba de integración real

```php
// public/index.php
DLRoute::get('/api/{id}', function(object $params) {
    return ['id' => $params->id];
})->filter_by_type(['id' => 'string']);

DLRoute::execute();
```

```bash
# Antes (v2.0.3)
$ curl -i http://localhost/api/d
HTTP/1.1 404 Not Found

# Después (v2.0.4)
$ curl -i http://localhost/api/d
HTTP/1.1 200 OK
Content-Type: application/json; charset=utf-8

{"id":"d"}
```

---

## Impacto

| Aspecto | Detalle |
|---------|---------|
| **Severidad** | Crítica — pérdida silenciosa de funcionalidad |
| **Superficie** | Todas las rutas con parámetro final de 1 carácter |
| **Usuarios afectados** | Cualquier proyecto usando DLRoute v2.0.3 con rutas como `/{id}`, `/{slug}`, etc. |
| **Breaking change** | No — es una corrección, no cambia la API |
| **Migración** | Solo `composer update dlunire/dlroute` |

---

## Archivos Modificados

| Archivo | Línea | Cambio |
|---------|-------|--------|
| `app/Server/DLServer.php` | 227–265 | Fix en `remove_duplicate_slash()` |
| `CHANGELOG` | 9–35 | Entrada v2.0.4 con detalles |
| `README.md` | — | Reescritura técnica (commit aparte) |

---

## Lecciones Aprendidas

1. **Los analizadores léxicos byte-a-byte requieren cuidado en bordes:** El final de cadena (`$end`) es un caso especial que no siempre coincide con un delimitador.

2. **Las condiciones de salto deben ser precisas:** `if ($lexeme_length < 1)` es demasiado amplia. Debe discriminar *por qué* es cero (barra duplicada vs. carácter final).

3. **Pruebas de longitud 1 son esenciales:** Los casos de un solo carácter (`/a`, `/x`, `/1`) son el límite inferior y a menudo revelan off-by-one errors.

4. **Trailing slash es un caso distinto:** `/ruta/d/` debe producir los mismos segmentos que `/ruta/d`, no agregar un segmento vacío.

---

## Referencias

- **Commit del fix:** `docs: fix DLServer::remove_duplicate_slash() single-char parameter loss`
- **CHANGELOG:** Sección `[2.0.4] - 2026-12-11`
- **Paquete:** `dlunire/dlroute:^2.0.4`
- **Repositorio:** https://github.com/dlunire/dlroute

---

**Reportado y corregido por:** David E Luna M (@dlunire)  
**Licencia:** AGPL-3.0-or-later