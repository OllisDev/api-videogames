# api-videogames

API REST para gestionar un catálogo de videojuegos con sus géneros y plataformas. Cualquiera puede consultar el catálogo; los usuarios registrados pueden crear juegos y editar o borrar los suyos.

Proyecto de aprendizaje construido con **Laravel 13**, **MySQL 8**, **Sanctum** y **Docker**, desde el modelo de datos hasta el despliegue en producción.

## Demo

**URL base:** https://api-videogames-ztmd.onrender.com/api

```bash
curl https://api-videogames-ztmd.onrender.com/api/genres -H "Accept: application/json"
```

> ⚠️ La API está desplegada en un plan gratuito que se duerme tras 15 minutos sin peticiones. La primera petición puede tardar alrededor de un minuto en responder.

> ℹ️ En producción solo se cargan los géneros y las plataformas: el catálogo de juegos empieza vacío. Para probar el flujo completo, regístrate y crea un juego (ver [Ejemplo rápido](#ejemplo-rápido)).

## Funcionalidades

- **Registro e inicio de sesión** con tokens de Sanctum (`Authorization: Bearer <token>`).
- **CRUD de juegos**: listar, ver, crear, editar y borrar, cada juego con uno o varios géneros y plataformas.
- **Permisos**: solo el usuario que creó un juego puede editarlo o borrarlo (policies).
- **Listado paginado** (10 por página) y ordenado por título.
- **Filtros** combinables: búsqueda por título (`?search=`), género (`?genre=`) y plataforma (`?platform=`).
- **Validación** con Form Requests y errores `422` con formato coherente.
- **Respuestas JSON** homogéneas con API Resources (`data`, `links`, `meta`).
- **Tests** de feature que cubren todos los endpoints.

## Stack

| Tecnología       | Para qué se usa                                               |
| :--------------- | :------------------------------------------------------------ |
| PHP 8.3          | Lenguaje                                                      |
| Laravel 13       | Framework: rutas, Eloquent, validación, Resources, policies   |
| Laravel Sanctum  | Autenticación con tokens para la API                          |
| MySQL 8          | Base de datos en desarrollo                                   |
| TiDB Cloud       | Base de datos compatible con MySQL en producción              |
| PHPUnit          | Tests (con SQLite en memoria)                                 |
| Docker + Compose | Entorno de desarrollo (app, nginx, db) e imagen de producción |
| Render           | Hosting de la imagen de producción                            |

## Arquitectura

### Modelo de datos

![Diagrama entidad-relación](docs/diagrama_er_api_videogames.png)

- Un **usuario** tiene muchos **juegos** (es su propietario).
- Un **juego** tiene muchos **géneros** y muchas **plataformas**, y viceversa (tablas pivote `game_genre` y `game_platform`).

### Entornos

```
Desarrollo (docker-compose.yml)              Producción (docker/prod/Dockerfile)

  [nginx :8080] ──FastCGI──> [app: PHP-FPM]     Cliente ──HTTPS──> [Proxy de Render]
                                  │                                        │ HTTP
                              [db: MySQL 8]                     [Apache + PHP, 1 contenedor]
                                                                           │ TLS
                                                                    [TiDB Cloud]
```

- **Desarrollo:** tres contenedores. El código se monta como volumen para editarlo en vivo.
- **Producción:** una sola imagen con Apache y PHP, el código y las dependencias (`--no-dev`) dentro. La base de datos es externa y la conexión va cifrada con TLS.

## Documentación de la API

La documentación completa de todos los endpoints (parámetros, reglas de validación, ejemplos y códigos de respuesta) está en **[docs/API.md](docs/API.md)**.

| Método | Ruta             | Acceso  |
| :----: | :--------------- | :-----: |
|  POST  | `/auth/register` | Público |
|  POST  | `/auth/login`    | Público |
|  POST  | `/auth/logout`   |  Token  |
|  GET   | `/user`          |  Token  |
|  GET   | `/games`         | Público |
|  GET   | `/games/{game}`  | Público |
|  POST  | `/games`         |  Token  |
|  PUT   | `/games/{game}`  |  Token  |
| DELETE | `/games/{game}`  |  Token  |
|  GET   | `/genres`        | Público |
|  GET   | `/platforms`     | Público |

### Ejemplo rápido

```bash
API=https://api-videogames-ztmd.onrender.com/api

# 1. Registrarse y copiar el "token" de la respuesta
curl -X POST $API/auth/register \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Ana","email":"ana@example.com","password":"secreto123!","password_confirmation":"secreto123!"}'

# 2. Crear un juego con ese token
curl -X POST $API/games \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"title":"Elden Ring","release_date":"2022-02-25","genre_ids":[1],"platform_ids":[5]}'

# 3. Listar juegos filtrando por título
curl "$API/games?search=elden" -H "Accept: application/json"
```

## Instalación local

**Requisitos:** Docker y Docker Compose.

1. Clonar el repositorio:

   ```bash
   git clone https://github.com/OllisDev/api-videogames.git
   cd api-videogames
   ```

2. Crear el `.env` de la raíz (variables de Docker Compose) a partir del ejemplo y rellenarlo:

   ```bash
   cp .env.example .env
   ```

   - `USER_ID` y `GROUP_ID`: tu usuario y grupo (`id -u` y `id -g`), para que los archivos creados en el contenedor sean tuyos.
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`: credenciales de la base de datos local.

3. Crear el `.env` de Laravel:

   ```bash
   cp src/.env.example src/.env
   ```

   Y ajustar la conexión para que apunte al contenedor de MySQL: `DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_PORT=3306` y los mismos `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` del paso 2.

4. Levantar los contenedores:

   ```bash
   docker compose up -d --build
   ```

5. Instalar dependencias, generar la clave y crear las tablas con datos de prueba:

   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --seed
   ```

6. Probar:

   ```bash
   curl http://localhost:8080/api/games -H "Accept: application/json"
   ```

| Servicio           | Dirección                 |
| :----------------- | :------------------------ |
| API                | http://localhost:8080/api |
| MySQL (desde host) | `localhost:3307`          |

Comandos habituales:

```bash
docker compose up -d                          # arrancar
docker compose down                           # apagar (conserva los datos)
docker compose exec app php artisan ...       # Artisan
docker compose exec app ./vendor/bin/pint     # formatear el código
```

## Tests

```bash
docker compose exec app php artisan test
```

Los tests usan SQLite en memoria (`phpunit.xml`), así que no tocan la base de datos de desarrollo. Cubren, por endpoint:

- **Juegos:** listado, paginación, orden, búsqueda, filtros por género y plataforma, detalle, creación, edición, borrado, validaciones, permisos (`401`, `403`) y `404`.
- **Autenticación:** registro, email duplicado, login correcto e incorrecto y logout (el token deja de funcionar).
- **Géneros y plataformas:** listado y estructura de la respuesta.

## Despliegue

La API se despliega en **Render** a partir de la imagen de `docker/prod/Dockerfile`, con la base de datos en **TiDB Cloud**. Cada `git push` a `main` construye y despliega una versión nueva.

- **Imagen de producción** (`docker/prod/Dockerfile`): `php:8.3-apache`, configuración `php.ini-production`, Apache sirviendo solo `public/`, dependencias instaladas con `composer install --no-dev` y capas ordenadas para aprovechar la caché de Docker.
- **Script de arranque** (`docker/prod/start.sh`): ajusta el puerto de Apache a `$PORT`, cachea configuración y rutas, ejecuta `migrate --force` y `ProductionSeeder`, y arranca Apache. Si un paso falla, el contenedor no arranca (`set -e`).
- **Configuración:** solo con variables de entorno en el panel de Render (`APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, `DB_*` y `MYSQL_ATTR_SSL_CA` para la conexión TLS). No hay ningún `.env` en la imagen.

## Decisiones técnicas

- **Sanctum con tokens y no sesiones:** la API no tiene frontend ni cookies; cada cliente envía su token en la cabecera `Authorization`. Sanctum guarda solo el hash del token, así que una filtración de la base de datos no expone tokens válidos.
- **Policies para los permisos:** la regla "solo el propietario edita o borra" vive en `GamePolicy`, separada del controlador, y se distingue claramente entre `401` (no sé quién eres) y `403` (sé quién eres, pero no tienes permiso).
- **API Resources:** controlan exactamente qué campos salen en cada respuesta (por ejemplo, nunca se expone el `user_id` del propietario) y dan un formato homogéneo a todos los endpoints.
- **Seeders idempotentes en producción:** `ProductionSeeder` usa `firstOrCreate` / `updateOrCreate`, así que se ejecuta en cada arranque sin duplicar datos, y no usa factories porque Faker no se instala en producción.
- **Confianza en el proxy de Render (`trustProxies`):** Render recibe el HTTPS y reenvía por HTTP; sin confiar en sus cabeceras `X-Forwarded-*`, Laravel generaría los enlaces de la paginación con `http://`.

## Mejoras futuras

- Más géneros y plataformas.
- Compañías (desarrolladoras y distribuidoras) asociadas a cada juego.
- Colección de juegos de cada usuario (estado y horas jugadas).
- Ordenación elegida por el cliente (`?sort=`).
- Mensajes de error en español.
- Comprobar permisos (`403`) antes que la validación (`422`).
- Rate limiting.
- Sustituir `realText()` en `GameFactory` por algo más ligero para evitar fallos de memoria intermitentes en los tests.

## Autor

**OllisDev** · [GitHub](https://github.com/OllisDev)
