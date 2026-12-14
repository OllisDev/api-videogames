# Documentación de api-videogames

## Índice

1. [Introducción](#1-introducción)
2. [Autenticación](#2-autenticación)
3. [Convenciones](#3-convenciones)
4. [Endpoints](#4-endpoints)

## 1. Introducción

### 1.1. ¿Qué es api-videogames?

api-videogames es una API REST que gestiona un catálogo de videojuegos, donde todo el mundo puede consultar y los usuarios autenticados pueden crear, modificar y eliminar sus propios juegos.

### 1.2. URL base

- Local:

```
http://localhost:8080/api
```

- Producción:

```
https://api-videogames-ztmd.onrender.com/api
```

> ⚠️ En producción, la primera petición a la API puede tardar alrededor de un minuto, porque el plan gratuito se duerme.

Todas las rutas de este documento son relativas a la URL base. Por ejemplo, `/games` equivale a `http://localhost:8080/api/games`.

## 2. Autenticación

### 2.1. ¿Cómo conseguir un token de autenticación?

Hay dos formas de obtener un token:

- `POST /auth/register`: crea un usuario nuevo y devuelve un token. Ver [4.1.1](#411-registrar-un-usuario).
- `POST /auth/login`: comprueba las credenciales de un usuario que ya existe y devuelve un token nuevo. Ver [4.1.2](#412-iniciar-sesión).

El token viene en el campo `token` de la respuesta y se ubica fuera de `data`, ya que `data` contiene solo la representación del usuario mientras que el `token` representa una credencial de una sesión concreta:

```json
{
  "data": {
    "id": 5,
    "name": "Ana",
    "email": "ana@example.com"
  },
  "token": "1|xxxxxxxxxxxxxxxxxxx"
}
```

> ⚠️ El token solo aparece en la respuesta del `register` y del `login`. Ningún endpoint permite consultarlo después. Sanctum guarda solo un hash en la base de datos, así que no se puede recuperar. Si se pierde, se obtiene uno nuevo haciendo `login` otra vez.

### 2.2. ¿Cómo se envía el token de autenticación?

El token de autenticación se envía mediante la siguiente cabecera (header):

```
Authorization: Bearer <token>
```

En Postman se configura en la pestaña `Authorization -> Bearer Token`:

![Sección para configurar el token en Postman](authorization_postman.png)

### 2.3. Rutas y nivel de acceso

| Método | Ruta             | Acceso  |
| :----: | :--------------- | :-----: |
|  GET   | `/user`          |  Token  |
|  POST  | `/games`         |  Token  |
|  PUT   | `/games/{game}`  |  Token  |
| DELETE | `/games/{game}`  |  Token  |
|  POST  | `/auth/logout`   |  Token  |
|  POST  | `/auth/register` | Público |
|  POST  | `/auth/login`    | Público |
|  GET   | `/games`         | Público |
|  GET   | `/games/{game}`  | Público |
|  GET   | `/genres`        | Público |
|  GET   | `/platforms`     | Público |

### 2.4. ¿Qué pasa si el token falta o no es válido?

La API devuelve el error `401: Unauthorized` en estos casos:

1. No se envía el token en la cabecera `Authorization`.
2. El token es incorrecto.
3. El token se eliminó con `logout`.

La respuesta es la siguiente:

```json
{
  "message": "Unauthenticated."
}
```

> ℹ️ Los tokens no caducan: siguen siendo válidos hasta que se hace `logout` con ellos.

> ℹ️ Si el token es válido pero el juego no es tuyo, la respuesta es `403: Forbidden`, es decir, la API sabe perfectamente quién eres pero no tienes permiso ya que no te pertenece ese juego.

## 3. Convenciones

### 3.1. Cabeceras

Las peticiones a esta API usan las siguientes cabeceras:

| Cabecera                         | Qué indica                                                                                  | Cuándo                                                                      | Si falta                                                                                                                                                                                                        |
| :------------------------------- | :------------------------------------------------------------------------------------------ | :-------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Accept: application/json`       | En qué formato se espera recibir la respuesta                                               | En todas las peticiones                                                     | Ante un error, Laravel cree que eres un navegador. Un error de validación redirige con un `302: Found` en lugar de devolver un `422` en JSON, y si falta el token la API devuelve un `500` en lugar de un `401` |
| `Content-Type: application/json` | En qué formato viene el body que se está enviando                                           | En las peticiones con body (`POST` y `PUT`)                                 | Laravel no interpreta el body como JSON, así que los campos llegan vacíos y la validación falla con un `422`                                                                                                    |
| `Authorization: Bearer <token>`  | El token que identifica al usuario (ver [2.2](#22-cómo-se-envía-el-token-de-autenticación)) | En las rutas marcadas como "Token" (ver [2.3](#23-rutas-y-nivel-de-acceso)) | `401: Unauthorized` (ver [2.4](#24-qué-pasa-si-el-token-falta-o-no-es-válido))                                                                                                                                  |

### 3.2. Listados paginados

#### 3.2.1. Endpoints paginados

| Endpoint         | ¿Paginado? | Qué devuelve                                 |
| :--------------- | :--------: | :------------------------------------------- |
| `GET /games`     |     Sí     | Los juegos de 10 en 10, ordenados por título |
| `GET /genres`    |     No     | Todos los géneros                            |
| `GET /platforms` |     No     | Todas las plataformas                        |

#### 3.2.2. ¿Cuántos elementos hay por página y cómo se pide otra página?

`GET /games` devuelve 10 juegos por página. Así la respuesta es más ligera y rápida que si devolviera todo el catálogo de golpe.

Para pedir otra página se usa el parámetro `page`:

```
GET /games?page=2
```

Se puede combinar con los filtros (ver [4.2.1](#421-listar-juegos)):

```
GET /games?search=zelda&page=2
```

> ℹ️ Si se pide una página que no existe (por ejemplo, `?page=99`), la API no devuelve un error: responde `200: OK` con `data` vacío y `meta.from` a `null`.

#### 3.2.3. Estructura de la respuesta

Un listado paginado tiene tres claves en el nivel superior: `data`, `links` y `meta`. Ejemplo recortado de `GET /games`:

```json
{
  "data": [
    {
      "id": 7,
      "title": "Elden Ring",
      "slug": "elden-ring",
      "description": "RPG de acción en mundo abierto.",
      "release_date": "2022-02-25",
      "cover_url": "https://example.com/elden-ring.jpg",
      "genres": [{ "id": 1, "name": "RPG" }],
      "platforms": [
        { "id": 5, "name": "PlayStation 5", "manufacturer": "Sony" }
      ]
    }
  ],
  "links": {
    "first": "http://localhost:8080/api/games?page=1",
    "last": "http://localhost:8080/api/games?page=3",
    "prev": null,
    "next": "http://localhost:8080/api/games?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "links": [
      {
        "url": null,
        "label": "&laquo; Previous",
        "page": null,
        "active": false
      },
      {
        "url": "http://localhost:8080/api/games?page=1",
        "label": "1",
        "page": 1,
        "active": true
      },
      {
        "url": "http://localhost:8080/api/games?page=2",
        "label": "Next &raquo;",
        "page": 2,
        "active": false
      }
    ],
    "path": "http://localhost:8080/api/games",
    "per_page": 10,
    "to": 10,
    "total": 21
  }
}
```

(En una respuesta real, `data` contiene hasta 10 juegos y `meta.links` tiene un botón por página.)

#### 3.2.4. Significado de cada campo

`links`: URLs para moverse entre páginas.

| Campo   | Significado                                               |
| :------ | :-------------------------------------------------------- |
| `first` | URL de la primera página                                  |
| `last`  | URL de la última página                                   |
| `prev`  | URL de la página anterior. Es `null` en la primera página |
| `next`  | URL de la página siguiente. Es `null` en la última página |

Todas las URLs conservan los filtros de la petición (`search`, `genre` y `platform`), así que se pueden seguir sin perder la búsqueda.

`meta`: información sobre la paginación.

| Campo          | Significado                                                                                              |
| :------------- | :------------------------------------------------------------------------------------------------------- |
| `current_page` | Número de la página actual                                                                               |
| `per_page`     | Número máximo de elementos por página (en esta API, 10)                                                  |
| `total`        | Número total de elementos, contando todas las páginas y aplicando los filtros                            |
| `last_page`    | Número de la última página (`total / per_page` redondeado hacia arriba)                                  |
| `from`         | Posición del primer elemento de la página dentro del total (en la página 2, es 11). `null` si está vacía |
| `to`           | Posición del último elemento de la página (en la página 2 completa, es 20). `null` si está vacía         |
| `path`         | URL base del listado, sin parámetros                                                                     |
| `links`        | Datos para pintar una paginación visual (`« Anterior 1 2 3 Siguiente »`)                                 |

Cada elemento de `meta.links` tiene cuatro claves:

- `url`: adónde lleva ese botón. Es `null` si no se puede pulsar, como "Anterior" en la página 1.
- `label`: el texto del botón: `"1"`, `"2"`, `"&laquo; Previous"`...
- `page`: el número de página al que lleva. Es `null` si no se puede pulsar.
- `active`: `true` en el botón de la página actual.

### 3.3. Errores de validación (422)

Cuando los datos enviados no son válidos, la API responde `422: Unprocessable Content` con dos claves:

- `message`: resumen del primer error (y cuántos más hay).
- `errors`: un objeto donde cada clave es un campo y su valor es una **lista** de mensajes, porque un mismo campo puede incumplir varias reglas.

Ejemplo de `POST /games` sin título y con un género que no existe:

```json
{
  "message": "The title field is required. (and 1 more error)",
  "errors": {
    "title": ["The title field is required."],
    "genre_ids.0": ["The selected genre_ids.0 is invalid."]
  }
}
```

Los errores de un elemento concreto de un array usan la posición en la clave: `genre_ids.0` es el primer elemento de `genre_ids`.

> ℹ️ Por ahora, los mensajes de error están en inglés.

### 3.4. Códigos HTTP

| Código                       | Significado                   | Cuándo lo devuelve la API                                                                    |
| :--------------------------- | :---------------------------- | :------------------------------------------------------------------------------------------- |
| `200: OK`                    | Petición correcta             | Consultas, login y edición de un juego                                                       |
| `201: Created`               | Recurso creado                | Registro de usuario y creación de un juego                                                   |
| `204: No Content`            | Correcto, sin cuerpo          | Borrado de un juego y logout                                                                 |
| `401: Unauthorized`          | No autenticado                | Falta el token, no es válido o las credenciales del login son incorrectas                    |
| `403: Forbidden`             | Autenticado, pero sin permiso | Editar o borrar un juego de otro usuario                                                     |
| `404: Not Found`             | El recurso no existe          | Un `{game}` que no existe en la base de datos                                                |
| `422: Unprocessable Content` | Datos no válidos              | Errores de validación en el body o en los filtros (ver [3.3](#33-errores-de-validación-422)) |

> ℹ️ En `PUT` y `DELETE` las comprobaciones se hacen en este orden: token (`401`) → el juego existe (`404`) → datos válidos (`422`, solo en `PUT`) → el juego es tuyo (`403`). Por eso un `PUT /games/999` con token válido devuelve `404` y no `403`.

## 4. Endpoints

Todas las peticiones deben incluir `Accept: application/json` (ver [3.1](#31-cabeceras)). En los ejemplos, sustituye `<token>` por tu token.

### 4.1. Autenticación

#### 4.1.1. Registrar un usuario

`POST /auth/register` · 🔓 Público

**Body**

| Campo                   | Tipo   | Obligatorio | Reglas                                              |
| :---------------------- | :----- | :---------: | :-------------------------------------------------- |
| `name`                  | string |     Sí      | Máximo 255 caracteres                               |
| `email`                 | string |     Sí      | Email válido, único, máximo 255 caracteres          |
| `password`              | string |     Sí      | Mínimo 8 caracteres, con letras, números y símbolos |
| `password_confirmation` | string |     Sí      | Igual que `password`                                |

**Ejemplo de petición**

```bash
curl -X POST http://localhost:8080/api/auth/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Ana",
    "email": "ana@example.com",
    "password": "secreto123!",
    "password_confirmation": "secreto123!"
  }'
```

**Respuesta 201**

```json
{
  "data": {
    "id": 5,
    "name": "Ana",
    "email": "ana@example.com"
  },
  "token": "1|xxxxxxxxxxxxxxxxxxx"
}
```

**Códigos posibles:** `201` · `422` si falta algún campo, el email ya existe o la contraseña no cumple las reglas

#### 4.1.2. Iniciar sesión

`POST /auth/login` · 🔓 Público

**Body**

| Campo      | Tipo   | Obligatorio | Reglas       |
| :--------- | :----- | :---------: | :----------- |
| `email`    | string |     Sí      | Email válido |
| `password` | string |     Sí      |              |

**Ejemplo de petición**

```bash
curl -X POST http://localhost:8080/api/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "ana@example.com",
    "password": "secreto123!"
  }'
```

**Respuesta 200**

```json
{
  "data": {
    "id": 5,
    "name": "Ana",
    "email": "ana@example.com"
  },
  "token": "2|xxxxxxxxxxxxxxxxxxx"
}
```

**Respuesta 401** (email o contraseña incorrectos)

```json
{
  "message": "Credenciales incorrectas."
}
```

**Códigos posibles:** `200` · `401` si las credenciales son incorrectas · `422` si falta algún campo

> ℹ️ Cada login crea un token nuevo. Los tokens anteriores siguen siendo válidos.

#### 4.1.3. Cerrar sesión

`POST /auth/logout` · 🔒 Token

Revoca el token con el que se hace la petición. Los demás tokens del usuario (por ejemplo, de otros dispositivos) siguen funcionando.

**Ejemplo de petición**

```bash
curl -X POST http://localhost:8080/api/auth/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Respuesta 204:** sin cuerpo.

**Códigos posibles:** `204` · `401` si el token falta o no es válido

#### 4.1.4. Ver el usuario autenticado

`GET /user` · 🔒 Token

Devuelve los datos del usuario al que pertenece el token.

**Ejemplo de petición**

```bash
curl http://localhost:8080/api/user \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Respuesta 200**

```json
{
  "id": 5,
  "name": "Ana",
  "email": "ana@example.com",
  "email_verified_at": null,
  "created_at": "2026-12-14T10:00:00.000000Z",
  "updated_at": "2026-12-14T10:00:00.000000Z"
}
```

> ⚠️ A diferencia del resto de endpoints, esta respuesta no va envuelta en `data` e incluye campos extra (`email_verified_at`, `created_at`, `updated_at`).

**Códigos posibles:** `200` · `401` si el token falta o no es válido

### 4.2. Juegos

Todas las respuestas de juegos tienen esta forma:

| Campo          | Tipo           | Descripción                                          |
| :------------- | :------------- | :--------------------------------------------------- |
| `id`           | integer        | Id del juego                                         |
| `title`        | string         | Título                                               |
| `slug`         | string         | Título en formato URL, generado automáticamente      |
| `description`  | string \| null | Descripción                                          |
| `release_date` | string         | Fecha de lanzamiento (`AAAA-MM-DD`)                  |
| `cover_url`    | string \| null | URL de la portada                                    |
| `genres`       | array          | Géneros del juego (`id`, `name`)                     |
| `platforms`    | array          | Plataformas del juego (`id`, `name`, `manufacturer`) |

El usuario propietario del juego no se muestra en la respuesta.

#### 4.2.1. Listar juegos

`GET /games` · 🔓 Público

Devuelve los juegos ordenados por título y paginados de 10 en 10 (ver [3.2](#32-listados-paginados)).

**Parámetros de consulta (query)**

| Nombre     | Tipo    | Obligatorio | Descripción                                       |
| :--------- | :------ | :---------: | :------------------------------------------------ |
| `search`   | string  |     No      | Juegos cuyo título contiene el texto (máximo 255) |
| `genre`    | integer |     No      | Id de un género existente                         |
| `platform` | integer |     No      | Id de una plataforma existente                    |
| `page`     | integer |     No      | Número de página (por defecto, 1)                 |

Los filtros se pueden combinar.

**Ejemplo de petición**

```bash
curl "http://localhost:8080/api/games?search=ring&genre=1&page=1" \
  -H "Accept: application/json"
```

**Respuesta 200:** listado paginado (ver el ejemplo de [3.2.3](#323-estructura-de-la-respuesta)).

**Códigos posibles:** `200` · `422` si `genre` o `platform` no son números o no existen

#### 4.2.2. Ver un juego

`GET /games/{game}` · 🔓 Público

**Parámetros de ruta**

| Nombre | Tipo    | Descripción  |
| :----- | :------ | :----------- |
| `game` | integer | Id del juego |

**Ejemplo de petición**

```bash
curl http://localhost:8080/api/games/7 \
  -H "Accept: application/json"
```

**Respuesta 200**

```json
{
  "data": {
    "id": 7,
    "title": "Elden Ring",
    "slug": "elden-ring",
    "description": "RPG de acción en mundo abierto.",
    "release_date": "2022-02-25",
    "cover_url": "https://example.com/elden-ring.jpg",
    "genres": [{ "id": 1, "name": "RPG" }],
    "platforms": [{ "id": 5, "name": "PlayStation 5", "manufacturer": "Sony" }]
  }
}
```

**Códigos posibles:** `200` · `404` si el juego no existe

#### 4.2.3. Crear un juego

`POST /games` · 🔒 Token

El juego queda asociado al usuario autenticado, que será el único que pueda editarlo o borrarlo. El `slug` se genera a partir del título.

**Body**

| Campo          | Tipo             | Obligatorio | Reglas                                      |
| :------------- | :--------------- | :---------: | :------------------------------------------ |
| `title`        | string           |     Sí      | Único, máximo 255 caracteres                |
| `description`  | string           |     No      | Máximo 2000 caracteres                      |
| `release_date` | string           |     Sí      | Formato `AAAA-MM-DD`                        |
| `cover_url`    | string           |     No      | URL válida, máximo 255 caracteres           |
| `genre_ids`    | array de integer |     Sí      | Al menos uno; ids de géneros existentes     |
| `platform_ids` | array de integer |     Sí      | Al menos uno; ids de plataformas existentes |

**Ejemplo de petición**

```bash
curl -X POST http://localhost:8080/api/games \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "title": "Elden Ring",
    "description": "RPG de acción en mundo abierto.",
    "release_date": "2022-02-25",
    "cover_url": "https://example.com/elden-ring.jpg",
    "genre_ids": [1],
    "platform_ids": [5]
  }'
```

**Respuesta 201:** el juego creado, con la misma forma que en [4.2.2](#422-ver-un-juego).

**Códigos posibles:** `201` · `401` sin token válido · `422` si los datos no son válidos o el título ya existe

#### 4.2.4. Editar un juego

`PUT /games/{game}` · 🔒 Token · Solo el propietario

Reemplaza los datos del juego. Hay que enviar **todos** los campos obligatorios, no solo los que cambian. Los géneros y plataformas enviados sustituyen a los anteriores. El `slug` se regenera a partir del nuevo título.

**Parámetros de ruta**

| Nombre | Tipo    | Descripción  |
| :----- | :------ | :----------- |
| `game` | integer | Id del juego |

**Body:** los mismos campos y reglas que en [4.2.3](#423-crear-un-juego). El título debe ser único, pero puede repetirse el del propio juego.

**Ejemplo de petición**

```bash
curl -X PUT http://localhost:8080/api/games/7 \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "title": "Elden Ring: Shadow of the Erdtree",
    "release_date": "2024-06-21",
    "genre_ids": [1, 3],
    "platform_ids": [5]
  }'
```

**Respuesta 200:** el juego actualizado, con la misma forma que en [4.2.2](#422-ver-un-juego).

**Respuesta 403** (el juego es de otro usuario)

```json
{
  "message": "This action is unauthorized."
}
```

**Códigos posibles:** `200` · `401` sin token válido · `403` si el juego no es tuyo · `404` si el juego no existe · `422` si los datos no son válidos

#### 4.2.5. Borrar un juego

`DELETE /games/{game}` · 🔒 Token · Solo el propietario

Borra el juego y sus relaciones con géneros y plataformas. Los géneros y las plataformas no se borran.

**Parámetros de ruta**

| Nombre | Tipo    | Descripción  |
| :----- | :------ | :----------- |
| `game` | integer | Id del juego |

**Ejemplo de petición**

```bash
curl -X DELETE http://localhost:8080/api/games/7 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Respuesta 204:** sin cuerpo.

**Códigos posibles:** `204` · `401` sin token válido · `403` si el juego no es tuyo · `404` si el juego no existe

### 4.3. Géneros

#### 4.3.1. Listar géneros

`GET /genres` · 🔓 Público

Devuelve todos los géneros, sin paginar. Sus `id` son los que se usan en el filtro `?genre=` y en `genre_ids`.

**Ejemplo de petición**

```bash
curl http://localhost:8080/api/genres \
  -H "Accept: application/json"
```

**Respuesta 200**

```json
{
  "data": [
    { "id": 1, "name": "RPG" },
    { "id": 2, "name": "Aventuras" },
    { "id": 3, "name": "Acción" }
  ]
}
```

**Códigos posibles:** `200`

### 4.4. Plataformas

#### 4.4.1. Listar plataformas

`GET /platforms` · 🔓 Público

Devuelve todas las plataformas, sin paginar. Sus `id` son los que se usan en el filtro `?platform=` y en `platform_ids`.

**Ejemplo de petición**

```bash
curl http://localhost:8080/api/platforms \
  -H "Accept: application/json"
```

**Respuesta 200**

```json
{
  "data": [
    { "id": 4, "name": "PlayStation 4", "manufacturer": "Sony" },
    { "id": 5, "name": "PlayStation 5", "manufacturer": "Sony" },
    { "id": 14, "name": "Nintendo Switch", "manufacturer": "Nintendo" }
  ]
}
```

**Códigos posibles:** `200`
