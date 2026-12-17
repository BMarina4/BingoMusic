# Bingo musical

## Hitos 1–7 de 8: Docker, API, React, datos, reglas y cuentas

El proyecto avanza por hitos: Docker y el contrato JSON (1–2), React y POST validado (3–4), MariaDB/Supabase (5), reglas del juego (6) y cuentas/sesiones (7). En modo demo, el catálogo devuelve nueve canciones ficticias; en modo real lo consulta en Supabase.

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

Se necesita Node.js 20.19 o superior. Con Docker y el backend en marcha en el puerto 8093, abre otra terminal:

```powershell
cd frontend
npm install
npm run dev
```

Abre `http://localhost:5174`. Vite sirve React en ese puerto y reenvía `/api` y `/audio` al backend; la página carga el catálogo, muestra el cartón de nueve canciones o un error visible si la API no está disponible.

### Disponibilidad de emoción y temas

El formulario envía `POST /api/disponibilidad.php` como JSON. PHP acepta las emociones y temas definidos en `backend/lib/emociones.php`; por ejemplo, `calma` responde 200 y `feliz` responde 422. Las respuestas conservan el contrato JSON común.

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

`CATALOGO_DEMO=1` sirve nueve canciones ficticias para desarrollo sin Supabase. Con `CATALOGO_DEMO=0`, PHP consulta Supabase y devuelve un 503 controlado si faltan credenciales o el servicio no responde; no sustituye silenciosamente el catálogo real por datos de prueba. `backend/tests/datos.php` comprueba PDO, la restricción del email, el modo demo y el error de configuración.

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

El `.env` local no se sube a Git. Solo `.env.example`, sin contraseñas reales, forma parte del proyecto.
