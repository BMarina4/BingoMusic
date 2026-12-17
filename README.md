# Bingo musical

## Hito 1 de 8: Docker, PHP y MariaDB arrancan

Este hito prepara Docker Compose con Apache/PHP 8.5 y MariaDB 11.4. La aplicación, la API y las tablas se añadirán en hitos posteriores.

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

El `.env` local no se sube a Git. Solo `.env.example`, sin contraseñas reales, forma parte del proyecto.
