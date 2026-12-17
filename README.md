# Bingo musical

## Hitos 1–8: Docker, API, React, datos, reglas, cuentas y partidas

El proyecto incluye Docker, API, React, MariaDB/Supabase, reglas, cuentas y partidas. El catálogo local usa los archivos de `backend/public/audio`; también puede consultarse desde Supabase.

### Requisitos

- Docker Desktop iniciado.
- Git.

### Arranque en Windows

1. Copia `.env.example` como `.env` y cambia las contraseñas.
2. Si el puerto 8093 ya está ocupado, cambia `WEB_PORT` en `.env` (por ejemplo, a `8094`).
3. En esta carpeta, ejecuta:

   ```powershell
   docker compose config --quiet
   docker compose up -d --build
   docker compose ps
   docker compose exec web php -m
   ```

En la lista de módulos de PHP deben aparecer `pdo_mysql` y `curl`. MariaDB debe figurar como `running` y saludable.

### API del catálogo

Una respuesta correcta usa HTTP 200 y el formato:

```json
{"ok":true,"data":[{"id":1,"title":"Lago de cristal","artist":"Orquesta Brisa","active":true}]}
```

La ruta solo admite `GET`. Otros métodos reciben HTTP 405, `Allow: GET` y el mismo contrato de error que usará el resto de la API:

```json
{"ok":false,"error":{"code":"method_not_allowed","message":"Solo admite GET"}}
```

Con los contenedores en marcha, ejecuta la prueba desde PowerShell:

```powershell
.\backend\tests\catalogo.ps1
```

La prueba comprueba tanto el GET correcto como el rechazo de POST con el contrato JSON esperado.

### Frontend React

Se necesita Node.js 20.19 o superior. Con Docker y el backend en marcha en el puerto 8093, abre otra terminal. También puedes iniciar Vite directamente desde la raíz:

```powershell
npm.cmd run dev
```

Abre `http://localhost:5174`. Vite sirve React en ese puerto y reenvía `/api` y `/audio` al backend. Desde la página puedes configurar una partida, sortear canciones y consultar el historial de tu cuenta. La imagen del cartón está en `frontend/public/bingo.png`.

### Disponibilidad de emoción y temas

La interfaz envía `POST /api/disponibilidad.php` con `{modo, emociones, temas, total_sorteo}` y token CSRF. PHP valida los filtros y devuelve el número de canciones disponibles y si hay suficientes para el tamaño elegido. El modo simple requiere una emoción; el mix, dos emociones distintas y un reparto de cartón 5 + 4.

Con Docker en marcha, ejecuta las pruebas desde PowerShell:

```powershell
.\backend\tests\disponibilidad.ps1
```

La prueba verifica el POST válido, emociones/temas inválidos (422) y bodies mal formados (400).

### MariaDB y Supabase

MariaDB usa PDO con las credenciales de `.env`; `sql/mariadb/01-esquema.sql` crea `usuarios` y protege `email` con `UNIQUE`. En un volumen ya existente, aplica el esquema una vez con:

```powershell
docker compose exec -T mariadb sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" < /docker-entrypoint-initdb.d/01-esquema.sql'
docker compose exec web php /var/www/tests/datos.php
```

Para Supabase, ejecuta `sql/supabase/01-catalogo.sql` y después `02-datos.sql` en SQL Editor. El esquema activa RLS y concede al rol anónimo solo lectura de filas activas. Configura `SUPABASE_URL` y `SUPABASE_PUBLISHABLE_KEY` en `.env`; usa la clave publishable, nunca una clave `secret`. Después recrea el servicio web:

```powershell
docker compose up -d --force-recreate web
```

`CATALOGO_DEMO=1` crea el catálogo local a partir de los MP3 en `backend/public/audio`. En modo Supabase, PHP devuelve un 503 controlado si faltan credenciales o el servicio no responde; no sustituye silenciosamente el catálogo real por datos locales. `backend/tests/datos.php` comprueba PDO, la restricción del email, el catálogo local y el error de configuración.

### Reglas del juego

`backend/lib/juego.php` contiene funciones puras para validar filtros, seleccionar canciones, comprobar disponibilidad, crear cartón/sorteo y detectar línea o bingo. Se prueban con catálogos de arrays; no necesitan React, MariaDB ni Supabase:

```powershell
docker compose exec web php /var/www/tests/reglas.php
```

La prueba comprueba modos y filtros válidos e inválidos, cantidades y repeticiones, el reparto mix 5 + 4, línea horizontal y bingo completo.

### Cuentas, sesión y CSRF

La interfaz permite crear cuenta, iniciar sesión y cerrar sesión. La API ofrece `POST /api/register.php`, `POST /api/login.php`, `GET /api/session.php` y `POST /api/logout.php`. Las contraseñas se almacenan con `password_hash`; la sesión usa una cookie `HttpOnly` y `SameSite=Lax`, y los POST requieren `X-CSRF-Token`. El identificador de sesión y el token CSRF se regeneran al autenticar; las credenciales no se guardan en `localStorage`.

Con Docker y MariaDB en marcha, ejecuta la prueba integral desde el contenedor web:

```powershell
docker compose exec web php /var/www/tests/cuentas.php
```

La prueba comprueba registro y duplicados, login correcto e incorrecto, persistencia de sesión, CSRF y logout; la cuenta temporal se elimina al terminar.

### Partidas, sorteo e historial

Las rutas de partidas crean un cartón y un sorteo únicos, avanzan una canción por turno, permiten marcar solo canciones ya sorteadas, detectan línea y bingo, guardan partidas abandonadas y muestran el historial de cada usuario. Las escrituras comprueban CSRF, propiedad y versión para evitar sobrescribir cambios de otra ventana. La API ofrece `POST /api/partidas/crear.php`, `GET /api/partidas/listar.php`, `GET /api/partidas/leer.php?id=ID`, `POST /api/partidas/avanzar.php`, `POST /api/partidas/marcar.php` y `POST /api/partidas/abandonar.php`.

En volúmenes recién creados Docker aplica el esquema automáticamente. Si la base de datos ya existía, aplica la migración necesaria para actualizar la restricción del tamaño del sorteo:

```powershell
Get-Content .\sql\mariadb\02-tamano-sorteo.sql | docker compose exec -T mariadb sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'
docker compose exec web php /var/www/tests/partidas.php
```

La prueba integral verifica creación idempotente, propiedad, sorteo, marcas, versiones, bingo, abandono e historial, y elimina las cuentas y partidas temporales.

El `.env` local no se sube a Git. Solo `.env.example`, sin contraseñas reales, forma parte del proyecto.
