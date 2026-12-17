# Bingo musical

## Hitos 1–4 de 8: Docker, primer JSON, React y POST validado

El hito 1 prepara Docker Compose con Apache/PHP 8.5 y MariaDB 11.4. El hito 2 añade `GET /api/catalogo.php`, que devuelve nueve canciones de prueba usando el contrato JSON común. MariaDB queda preparada, pero todavía no se consulta.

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

El `.env` local no se sube a Git. Solo `.env.example`, sin contraseñas reales, forma parte del proyecto.
