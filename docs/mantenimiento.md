# Mantenimiento de Magnus Academy

Borrador para el responsable técnico. Validá estos procedimientos en una copia de pruebas antes de aplicarlos al servidor de la universidad. Ajustá rutas, usuario y nombre de base a la instalación real.

## Respaldos

Hacé un respaldo diario fuera del horario de uso. Hacé otro antes de actualizar, restaurar o rotar claves. Guardá juntos el volcado de la base y las fotos de `storage/app/public`. Conservá siete copias diarias y cuatro semanales como política inicial. Guardá una copia fuera del servidor, con acceso restringido y cifrado.

Respaldá también el `.env` en un almacén de secretos separado. No lo subás al repositorio. Necesitás conservar `APP_KEY` para recuperar los datos cifrados.

### Crear una copia

En XAMPP, usá PowerShell desde la carpeta del proyecto. Reemplazá `usuario_respaldo` y `nombre_base`. `--password` pide la clave sin escribirla en el comando. Detené temporalmente las escrituras de la aplicación y la cola para que la base y las fotos correspondan al mismo momento.

```powershell
$fechaRespaldo = Get-Date -Format 'yyyyMMdd-HHmmss'
$rutaRespaldo = "D:\Respaldos\Magnus\$fechaRespaldo"
New-Item -ItemType Directory -Path $rutaRespaldo
C:\xampp\mysql\bin\mysqldump.exe --host=127.0.0.1 --user=usuario_respaldo --password --single-transaction --quick --routines --triggers --events --result-file="$rutaRespaldo\base.sql" nombre_base
if ($LASTEXITCODE -ne 0) { throw 'Falló el respaldo de la base.' }
Compress-Archive -Path storage\app\public -DestinationPath "$rutaRespaldo\fotos.zip"
Get-FileHash "$rutaRespaldo\base.sql", "$rutaRespaldo\fotos.zip" -Algorithm SHA256
```

En Linux, usá el cliente compatible con tu MySQL o MariaDB. Creá antes el directorio de respaldo con permisos restringidos.

```bash
mysqldump --host=127.0.0.1 --user=usuario_respaldo --password --single-transaction --quick --routines --triggers --events --result-file=/ruta/respaldo/base.sql nombre_base
tar -czf /ruta/respaldo/fotos.tar.gz -C storage/app public
sha256sum /ruta/respaldo/base.sql /ruta/respaldo/fotos.tar.gz
```

Revisá el código de salida de cada comando y el tamaño de los archivos. Si tu cliente se llama `mariadb-dump`, usá ese ejecutable. Probá una restauración mensual en un entorno aislado. Un archivo creado no demuestra que el respaldo se pueda restaurar.

### Restaurar

1. Confirmá qué fecha vas a recuperar y avisá a la persona responsable del servicio.
2. Guardá una copia del estado actual antes de reemplazarlo.
3. Activá mantenimiento y detené el worker y el programador desde el gestor del sistema.
4. Restaurá primero en una base vacía de pruebas. Usá una cuenta con permisos para importar el esquema.
5. Recuperá la carpeta pública del mismo respaldo. No mezcles fotos de una fecha con otra base.
6. Configurá las credenciales de la base restaurada y recuperá el `.env` autorizado con su clave original.
7. Confirmá que la versión del código corresponde al esquema restaurado.
8. Revisá acceso, fotos y una consulta por rol antes de abrir el servicio.

Para activar mantenimiento:

```bash
php artisan down
```

En Windows, abrí el cliente y cargá el volcado. Ajustá la ruta al archivo real.

```powershell
C:\xampp\mysql\bin\mysql.exe --host=127.0.0.1 --user=usuario_restauracion --password nombre_base_restaurada
```

Dentro del cliente:

```sql
SOURCE D:/Respaldos/Magnus/fecha/base.sql;
```

Extraé las fotos a una carpeta temporal. `Compress-Archive` guarda la carpeta `public`; reemplazá `storage/app/public` con esa carpeta después de guardar la anterior. Revisá permisos de lectura y escritura.

```powershell
Expand-Archive -Path D:\Respaldos\Magnus\fecha\fotos.zip -DestinationPath D:\Restauracion\Magnus
```

En Linux:

```bash
mysql --host=127.0.0.1 --user=usuario_restauracion --password nombre_base_restaurada < /ruta/respaldo/base.sql
tar -xzf /ruta/respaldo/fotos.tar.gz -C /ruta/restauracion
```

Mové la carpeta `public` extraída a `storage/app/public` cuando hayas validado la copia. Después ejecutá:

```bash
php artisan optimize:clear
php artisan storage:link
php artisan config:cache
php artisan queue:restart
php artisan up
```

Si el enlace `public/storage` ya existe y funciona, no necesitás recrearlo. Reiniciá el worker y el programador desde el gestor del sistema. Comprobá que las URL antiguas de las fotos sigan siendo accesibles; cambiar `APP_URL` no reescribe las URL guardadas.

## Actualizaciones

Seguí [Despliegue, sección 7: Actualizá una instalación existente](despliegue.md#7-actualizá-una-instalación-existente). Hacé primero el respaldo de base y fotos. Aplicá la versión aprobada en pruebas. Conservá el `.env` y `APP_KEY` de la instalación.

Después de actualizar, probá acceso por rol, una reserva, revisión de cuenta, una foto y los avisos. Confirmá que el worker volvió a arrancar. Si necesitás volver atrás, evaluá código y esquema juntos. No reviertas migraciones con datos sin un plan de recuperación.

## Programador y cola

El programador llama cada hora a `tutorias:cerrar-vencidas`. Cierra las tutorías sin confirmación ni reporte cuando vence el plazo configurado. El proceso del sistema debe invocar `schedule:run` cada minuto.

La cola procesa, entre otros trabajos, el correo de reserva. La revisión de cuenta guarda primero el resultado y envía su correo después del commit. Si falla ese correo, el error queda reportado y la revisión permanece guardada.

Revisá todos los días el estado del servicio y los fallos. Usá:

```bash
php artisan schedule:list
php artisan queue:failed
```

En XAMPP verificá las dos tareas de Windows descritas en [Despliegue, sección 5](despliegue.md#5-activá-el-programador-y-la-cola). En Linux verificá cron y Supervisor. El worker debe mantenerse activo:

```bash
php artisan queue:work --tries=3
```

Después de cambiar código o credenciales:

```bash
php artisan config:cache
php artisan queue:restart
```

El gestor del sistema debe levantar otra vez el worker cuando salga. No iniciés otro worker manual si ya hay uno gestionado. Antes de reintentar un trabajo fallido, corregí la causa y revisá si la acción ya ocurrió. Para reintentar uno, reemplazá el identificador:

```bash
php artisan queue:retry identificador_del_trabajo
```

No borres los trabajos fallidos antes de investigarlos.

## Logs

Revisá `storage/logs` y el canal configurado en `config/logging.php`. Con el canal de pila habitual, el archivo es `storage/logs/laravel.log`. Consultá también los logs de Apache, PHP, Supervisor o el Programador de tareas de Windows.

```powershell
Get-Content storage\logs\laravel.log -Tail 100
```

```bash
tail -n 100 storage/logs/laravel.log
```

Registrá fecha, pantalla, acción y mensaje del fallo. Ocultá contraseñas, tokens y datos personales al compartir extractos. Revisá el espacio libre semanalmente. Configurá rotación según el canal elegido y la política de la universidad. Guardá los registros de incidentes antes de retirar archivos antiguos.

## Rotación de claves

### APP_KEY

No cambies `APP_KEY` como parte de una actualización normal. Protege datos cifrados, cookies y sesiones. Cambiarla sin conservar la anterior puede impedir recuperar esos datos.

1. Respaldá base, fotos y la clave vigente en el almacén de secretos.
2. Revisá qué datos están cifrados, incluidas las credenciales de segundo factor si se usan.
3. Prepará y probá la transición en un entorno aislado. Revisá el soporte de claves anteriores de la versión instalada.
4. Coordiná la ventana de mantenimiento y la recuperación de los datos cifrados.
5. Aplicá la nueva clave solo con ese procedimiento validado. Reconstruí la caché y reiniciá workers.
6. Probá acceso, sesiones y segundo factor. Conservá la clave anterior mientras los datos o respaldos la necesiten.

No ejecutes `key:generate` a ciegas en una instalación con datos.

### FCM

1. Creá la credencial de reemplazo en el proyecto Firebase autorizado.
2. Guardá el archivo de cuenta de servicio fuera de `public`, con permisos restringidos.
3. Actualizá `FCM_PROJECT_ID` y `FCM_CREDENTIALS` según `config/services.php`.
4. Reconstruí la caché y reiniciá los workers.
5. Probá un aviso en un teléfono registrado con permiso de notificaciones.
6. Revocá la clave anterior después de confirmar el envío.

Si cambiás de proyecto Firebase, coordiná también la configuración y distribución de Android. No subás el JSON privado al repositorio.

### SMTP

1. Obtené una contraseña o credencial nueva del proveedor autorizado.
2. Actualizá los valores `MAIL_*` en el `.env` del servidor.
3. Reconstruí la caché y reiniciá los workers.
4. Probá un código de registro y un aviso de revisión en cuentas de prueba autorizadas.
5. Revisá entrega, remitente y logs. Revocá la credencial anterior después de la prueba.

## Alta del administrador principal

El seeder `AdminPrincipalSeeder` crea la primera cuenta principal. No hace cambios si ya existe una cuenta con `es_admin_principal` o faltan las credenciales del entorno.

1. Confirmá que las migraciones y el catálogo de campus estén cargados.
2. Definí `ADMIN_PRINCIPAL_EMAIL`, `ADMIN_PRINCIPAL_PASSWORD` y `ADMIN_PRINCIPAL_CAMPUS` en el `.env` privado. Usá una contraseña fuerte y un correo autorizado.
3. Escribí el nombre exacto del campus existente. Si no se encuentra, el seeder avisa y usa San Isidro.
4. Ejecutá antes de cachear configuración:

```bash
php artisan config:clear
php artisan db:seed --class=AdminPrincipalSeeder --force
php artisan config:cache
```

5. Iniciá sesión y verificá que aparezcan Programa y Administradores.
6. Entregá las credenciales por un canal privado. Acordá el cambio de contraseña.

El panel de Administradores crea administradores de campus. No habilita otros principales. Si perdés el acceso al principal existente, coordiná la recuperación con soporte. No esperés que el seeder lo reemplace.

## Contactos

Completá esta tabla al entregar el servicio. Guardá los canales de contacto en el directorio interno autorizado.

| Responsabilidad | Nombre | Canal interno |
|---|---|---|
| Responsable del programa de tutorías | Por completar | Por completar |
| Administrador principal | Por completar | Por completar |
| Administrador de cada campus | Por completar | Por completar |
| Coordinación de validadores | Por completar | Por completar |
| Soporte de servidor, base y respaldos | Por completar | Por completar |
| Responsable de Android | Por completar | Por completar |
| Responsable de correo institucional | Por completar | Por completar |
| Responsable del proyecto Firebase | Por completar | Por completar |
