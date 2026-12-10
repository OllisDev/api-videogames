# Documentación de api-videogames

## 1. Introducción

### 1.1. ¿Qué es api-videogames?

api-videogames es una API REST que gestiona un catálogo de videojuegos, donde todo el mundo puede consultar y los usuarios autenticados pueden crear, modificar y eliminar sus propios juegos.

### 1.2. URL base

- Local:

```
  http://localhost:8080/api
```

- Producción:

Pendiente (se añadirá en el despliegue)

## 2. Autenticación

### 2.1. ¿Cómo conseguir un token de autenticación?

Hay dos formas de obtener un token:

- `POST /auth/register`: crea un usuario nuevo y devuelve un token (`1|xxxxxxxxxxxxx`). La estructura que debe tener el body del `register` es la siguiente:

```json
{
  "name": "Ana",
  "email": "ana1@example.com",
  "password": "secreto123!",
  "password_confirmation": "secreto123!"
}
```

- `POST /auth/login`: comprueba las credenciales de un usuario que ya existe y devuelve el token. La estructura que debe tener el body del `login` es la siguiente:

```json
{
  "email": "ana1@example.com",
  "password": "secreto123!"
}
```

Si las credenciales son incorrectas, devuelve una respuesta del error `401: Unauthorized` con el siguiente mensaje:

```json
{
  "message": "Credenciales incorrectas."
}
```

El token viene en el campo `token` de la respuesta y se ubica fuera de `data`, ya que `data` contiene solo la representación del usuario mientras que el `token` representa una credencial de una sesión concreta.

La estructura que va a tener la respuesta al hacer `register` y `login` va a ser la siguiente:

```json
{
  "data": {
    "id": 5,
    "name": "Ana",
    "email": "ana1@example.com"
  },
  "token": "1|xxxxxxxxxxxxxxxxxxx"
}
```

> ⚠️ El token solo aparece en la respuesta del `register` y `login`. Ningún endpoint permite consultarlo después. Por otra parte, Sanctum guarda solo un hash en la base de datos, así que no se puede recuperar. Si se pierde, se obtiene uno nuevo haciendo `login` otra vez.

Los códigos de éxito de los dos endpoints son los siguientes:

| Método |       Ruta       |     Código     |
| :----: | :--------------: | :------------: |
|  POST  | `/auth/register` | `201: Created` |
|  POST  |  `/auth/login`   |   `200: OK`    |

### 2.2. ¿Cómo se envía el token de autenticación?

El token de autenticación se envía mediante la siguiente cabecera (header):

```
Authorization: Bearer <clave del token>
```

En Postman se configura en la pestaña `Authorization -> Bearer Token`:

![Sección para configurar el token en Postman](authorization_postman.png)

### 2.3. Rutas y nivel de acceso

| Método |       Ruta       | Acceso  |
| :----: | :--------------: | :-----: |
|  GET   |     `/user`      |  Token  |
|  POST  |     `/games`     |  Token  |
|  PUT   | `/games/{game}`  |  Token  |
| DELETE | `/games/{game}`  |  Token  |
|  POST  |  `/auth/logout`  |  Token  |
|  POST  | `/auth/register` | Público |
|  POST  |  `/auth/login`   | Público |
|  GET   |     `/games`     | Público |
|  GET   | `/games/{game}`  | Público |
|  GET   |    `/genres`     | Público |
|  GET   |   `/platforms`   | Público |

### 2.4. ¿Qué pasa si el token falta o no es válido?

La API devuelve el error `401: Unauthorized` en estos casos:

1. No se envía el token en la cabecera (header).
2. El token es incorrecto.
3. El token se eliminó con `logout`.

El mensaje de la respuesta que aparecerá si ocurre alguno de los casos descritos arriba será el siguiente:

```json
{
  "message": "Unauthenticated."
}
```

> ℹ️ Si el token es válido pero el juego no es tuyo, la respuesta es `403: Forbidden`, es decir, la API sabe perfectamente quién eres pero no tienes permiso ya que no te pertenece ese juego.

## 3. Convenciones

### 3.1. Cabeceras

Las peticiones a esta API usan las siguientes cabeceras:

|    Cabecera     | Qué indica                                                      | Cuándo                                                                                       | Si falta                                                                                                                                                                                                                                                                                                             |     |
| :-------------: | :-------------------------------------------------------------- | :------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :-- |
|    `Accept`     | En qué formato se espera recibir la respuesta                   | En todas las peticiones                                                                      | Ante un error, Laravel cree que eres un navegador. Si hay un error de validación, redirige con un `302: Found` en lugar de devolver el error `422: Unprocessable Content` en JSON. Si falta el token, intenta redirigirte a una ruta `login` que no existe, y la API devuelve un error `500: Internal Server Error`. |
| `Content-Type`  | En qué formato viene el cuerpo del mensaje que se está enviando | En las peticiones con body (`POST` y `PUT`)                                                  | Laravel no interpreta el body como JSON, así que los campos llegan vacíos y la validación falla con un error `422: Unprocessable Content`                                                                                                                                                                            |
| `Authorization` | El token que identifca al usuario                               | `GET /user`, `POST /games`, `PUT /games/{game}`, `DELETE /games/{game}`, `POST /auth/logout` | Si no se envía el token en la cabecera, es incorrecto o ha sido eliminado por el `logout`, la API devuelve un error `401: Unauthorized`                                                                                                                                                                              |
