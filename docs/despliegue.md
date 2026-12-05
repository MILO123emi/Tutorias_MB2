# Despliegue de Magnus Academy en el servidor local

Borrador. Sin probar en un servidor Linux.

## 1. Requisitos

Prepará Apache con PHP y MySQL 8 o MariaDB. En Windows podés usar XAMPP. Verificá que Apache y la terminal usen una versión de PHP compatible. El proyecto declara PHP 8.3, pero las dependencias fijadas en `composer.lock` requieren PHP 8.4.1 o superior. Usá PHP 8.4 actualizado o PHP 8.5. Vite Plus requiere Node 22.18+ de la serie 22, Node 24.11+ de la serie 24, o Node 26 en adelante. Node 20 no alcanza con el lock actual.

```powershell
php -v
php --ini
php -m
composer --version
composer check-platform-reqs --lock --no-dev
node -v
npm -v
C:\xampp\mysql\bin\mysql.exe --version
```

Habilitá `pdo_mysql`, `fileinfo`, `openssl`, `mbstring` y `curl` en PHP. Composer comprueba las demás extensiones requeridas por el lock, entre ellas DOM, XML y Tokenizer. Iniciá Apache y MySQL desde XAMPP. Creá la base con cotejamiento `utf8mb4_unicode_ci` y prepará un usuario con permisos sobre esa base para migrar. Usá una base exclusiva para la demostración.

## 2. Instalá la aplicación

Parate en la carpeta del repo. Usá la versión acordada para la prueba y configurá `.env` antes de migrar.

```powershell
composer install --no-dev --optimize-autoloader
npm ci
npm run build
Copy-Item .env.servidor.example .env
```

En instalaciones existentes conservá el `.env` y el `APP_KEY`. En una instalación nueva llená los datos de MySQL, las credenciales iniciales de administración y el SMTP que te dé la universidad. Usá la IP o el nombre que alcanzan los teléfonos, con el puerto si corresponde. Por ejemplo, `APP_URL=http://10.0.0.25`. Las fotos guardan la URL completa desde el momento de la subida o la carga inicial. Cambiar `APP_URL` después no modifica las URL que ya se guardaron.

```powershell
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```

Sembrá antes de cachear. Los seeders de administración y de demostración leen `env()` directamente. Si la configuración está en caché, las variables del archivo `.env` no se cargan para esas lecturas. Si vas a sembrar la demo, hacelo ahora. Luego cacheá:

```powershell
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. Cargá los datos de demostración si los necesitás

En la base de pruebas, configurá `DEMO_PASSWORD` en `.env`. Usá una clave propia de ese entorno. Si ya cacheaste la configuración, corré `php artisan config:clear` antes de sembrar y volvé a cachearla al terminar.

```powershell
php artisan db:seed --class=DemoSeeder --force
```

El comando imprime los correos y roles. Revisá la tabla de [usuarios de prueba](../README.md#usuarios-de-prueba). Repetir el comando repone los estados de demostración y actualiza fechas sin duplicar las filas.

## 4. Publicá con Apache en XAMPP

Habilitá `mod_rewrite` y el archivo de VirtualHosts en la configuración de Apache. Apuntá al directorio `public`, donde está el `.htaccess`. Ajustá la ruta y el nombre del ejemplo a tu servidor.

```apache
<VirtualHost *:80>
    ServerName tutoru.local
    DocumentRoot "C:/xampp/htdocs/ApiBuena/public"
    <Directory "C:/xampp/htdocs/ApiBuena/public">
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Usá un nombre que resuelvan los teléfonos o la IP del servidor. Dale al usuario que ejecuta Apache permisos de escritura sobre `storage` y `bootstrap/cache`. Verificá la configuración con `C:\xampp\apache\bin\httpd.exe -t`, reiniciá Apache desde XAMPP y abrí el puerto de entrada en el Firewall de Windows para el perfil privado y la subred autorizada. Comprobá `/up` y `/login` desde otro equipo de la misma red.

Para una prueba rápida, podés usar `php artisan serve --host=0.0.0.0 --port=8000`. Incluí `:8000` en `APP_URL` y en la dirección móvil si usás ese puerto.

## 5. Activá el programador y la cola

En Windows, abrí el Programador de tareas y creá dos tareas con la cuenta de servicio. En ambas, configurá `C:\xampp\php\php.exe` como programa y la carpeta del repo en **Iniciar en**.

| Tarea | Desencadenador | Argumentos |
|---|---|---|
| Programador de Laravel | Cada minuto, indefinidamente | `artisan schedule:run` |
| Cola de Laravel | Al iniciar el equipo, con reinicio si falla | `artisan queue:work --tries=3 --max-time=3600` |

El programador ejecuta el cierre de tutorías vencidas. La cola procesa el correo de reserva, entre otros trabajos. Verificá el Programador con `php artisan schedule:list` y los trabajos fallidos con `php artisan queue:failed`.

En Linux, seguí la misma instalación con `cp .env.servidor.example .env`. Configurá Apache con `DocumentRoot /srv/ApiBuena/public`, habilitá `rewrite` y dale a la cuenta de servicio acceso de escritura a `storage` y `bootstrap/cache`. Agregá el cron bajo esa cuenta:

```cron
* * * * * cd /srv/ApiBuena && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

En Supervisor configurá un programa con `directory=/srv/ApiBuena`, `command=/usr/bin/php artisan queue:work --tries=3 --max-time=3600`, `user=www-data` (o el usuario del servicio), `autostart=true` y `autorestart=true`. Aplicá con `supervisorctl reread` y `supervisorctl update`.

## 6. Conectá el teléfono

Conectá el teléfono a la misma red y probá `http://IP-DEL-SERVIDOR/up` desde su navegador. Para la [BASE_URL de la app](#base_url-de-la-app), usá la dirección con la barra final.

### BASE_URL de la app

Configurá `BASE_URL=http://IP-DEL-SERVIDOR/api/v1/` en la compilación rc1. Si Apache usa un puerto distinto de 80, agregalo después de la IP. La IP también tiene que coincidir con la que configuraste para las fotos en `APP_URL`.

## 7. Actualizá una instalación existente

Hacé una copia de seguridad de la base y de `storage/app/public`. Desde la rama acordada, ejecutá en orden:

```powershell
git pull
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan config:clear
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Verificá que el proceso de cola vuelva a arrancar. En Windows revisá el Programador de tareas. En Linux revisá Supervisor.

## 8. Problemas comunes

| Problema | Qué revisar |
|---|---|
| Las fotos no cargan | Revisá la URL devuelta por el API. Si quedó con `localhost`, corregí `APP_URL`, limpiá la caché y volvé a subir la foto. Confirmá que `public/storage` apunte al disco público y que Apache pueda leer los archivos. |
| El correo no sale | Probá la conexión SMTP y el remitente. Confirmá que corre `queue:work` y consultá `queue:failed`. |
| Error 500 al cambiar `.env` | Corré `php artisan config:clear`, revisá `storage/logs/laravel.log` y volvé a cachear al confirmar el arreglo. |
| No aparece el admin principal | Revisá `ADMIN_PRINCIPAL_EMAIL` y `ADMIN_PRINCIPAL_PASSWORD`. Corré `config:clear` y `php artisan db:seed --class=AdminPrincipalSeeder --force` antes de cachear de nuevo. |
