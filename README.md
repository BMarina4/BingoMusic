# Bingo musical

## Hitos 1 y 2 de 8: Docker y primer JSON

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

El `.env` local no se sube a Git. Solo `.env.example`, sin contraseñas reales, forma parte del proyecto.
