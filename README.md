# TutorU

TutorU conecta a estudiantes con tutores becados de su carrera para solicitar y dar tutorías. Incluye una API REST para la aplicación móvil y una aplicación web construida con Laravel, Inertia y Vue.

## Requisitos

- PHP 8.4.1 o superior y Composer.
- Node.js 22.18 o superior (o 24.11 o superior) y npm.
- MySQL 8 o MariaDB (también disponible con XAMPP).

## Instalación

1. Instala las dependencias: `composer install` y `npm install`.
2. Copia `.env.example` como `.env` y configura la conexión a MySQL, el correo y las claves de prueba que necesités.
3. Genera la clave: `php artisan key:generate`.
4. Crea las tablas y los datos iniciales: `php artisan migrate --seed`.
5. Para desarrollar, ejecutá `npm run dev`; para compilar los recursos, `npm run build`.
6. En otra terminal, iniciá Laravel con `php artisan serve`.

Para la instalación en el servidor, consultá el [borrador de la guía de despliegue](docs/despliegue.md).

## Probar en tu máquina

1. En MySQL local, creá una base de pruebas vacía llamada `tutorias_demo`. Copiá `.env.example` a `.env` si todavía no tenés un archivo local. Configurá `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=tutorias_demo`, tu usuario y contraseña de MySQL y una clave propia en `DEMO_PASSWORD`. Para pruebas sin SMTP podés usar `MAIL_MAILER=log`. Si `APP_KEY` está vacío, ejecutá `php artisan key:generate`.
2. Definí `APP_URL` antes de sembrar o subir fotos. Para la web local usá `http://127.0.0.1:8000`. Si también vas a probar fotos desde el emulador, usá una IP de tu máquina que puedan alcanzar ambos, conservando el puerto 8000. Las fotos guardan la URL que estaba configurada en ese momento.
3. Limpiá la caché de configuración y verificá que Laravel apunta a `tutorias_demo`. **`migrate:fresh` borra todas las tablas de la base seleccionada.** Ejecutalo únicamente sobre la base de prueba.

```powershell
php artisan config:clear
php artisan tinker --execute="echo DB::connection()->getDatabaseName();"
php artisan migrate:fresh --seed
php artisan storage:link
php artisan db:seed --class=DemoSeeder
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

En otra terminal ejecutá `php artisan queue:work --tries=3`. Para probar también el cierre automático de tutorías, ejecutá `php artisan schedule:work` en una tercera terminal.

Abrí `http://127.0.0.1:8000/login`. En el emulador Android, configurá `http://10.0.2.2:8000/api/v1/` como URL base del API. Ingresá con la clave que configuraste en `DEMO_PASSWORD`.

| Correo | Rol | Campus | Qué podés probar |
|---|---|---|---|
| `admin.isidro@demo.unicah.edu` | Administrador | San Isidro | Resumen, postulaciones, bitácora y alcance de campus |
| `rectora.isidro@demo.unicah.edu` | Administradora | San Isidro | Segunda cuenta ADMIN del campus |
| `admin.pedro@demo.unicah.edu` | Administrador | San Pedro y San Pablo | Comparar la bandeja y la gestión del otro campus |
| `validador.isidro@demo.unicah.edu` | Validador | San Isidro | Tres cuentas pendientes y una solicitud de foto |
| `validador.pedro@demo.unicah.edu` | Validador | San Pedro y San Pablo | Dos cuentas pendientes de su campus |
| `validador.inactivo.isidro@demo.unicah.edu` | Validador inactivo | San Isidro | Probar el bloqueo de una cuenta desactivada |
| `estudiante1.isidro@demo.unicah.edu` | Estudiante | San Isidro | Confirmar asistencia a una tutoría que empezó hace poco |
| `estudiante2.isidro@demo.unicah.edu` | Estudiante | San Isidro | Explorar tutores y consultar tutorías y evaluaciones |
| `estudiante1.pedro@demo.unicah.edu` | Estudiante | San Pedro y San Pablo | Buscar tutores de su sede y ver la postulación pendiente |
| `ana.martinez@demo.unicah.edu` | Tutor | San Isidro | Revisar agenda y disponibilidad |
| `tutor1.pedro@demo.unicah.edu` | Tutor | San Pedro y San Pablo | Revisar materias y horario en el segundo campus |
| `pendiente1.isidro@demo.unicah.edu` | Estudiante pendiente | San Isidro | Pantalla de cuenta en revisión |
| `rechazada.isidro@demo.unicah.edu` | Estudiante rechazado | San Isidro | Consultar el motivo y volver a enviar la solicitud |

## Procesos aparte

- `php artisan queue:work` procesa correos y otros trabajos en cola.
- `php artisan schedule:work` ejecuta el cierre automático de tutorías vencidas.

## Notificaciones push

Configura `FCM_PROJECT_ID` con el identificador de Firebase y `FCM_CREDENTIALS` con la ruta al JSON de la cuenta de servicio. Guardá ese archivo dentro de `storage/app/firebase/`. Si las variables están vacías, el resto del sistema continúa funcionando y las notificaciones quedan disponibles en la aplicación.

## Usuarios de prueba

Los seeders de prueba solo crean estas cuentas en ambiente local. Configurá `ADMIN_PASSWORD` y `ESTUDIANTE_PRUEBA_PASSWORD` en `.env` antes de ejecutar los seeders. La cuenta de tutoría de prueba usa `ESTUDIANTE_PRUEBA_PASSWORD`; si no se define, el seeder asigna claves aleatorias a cada tutor.

| Correo | Rol |
|---|---|
| `admin@unicah.edu` (o `ADMIN_EMAIL`) | Administración |
| `estudiante@unicah.edu` (o `ESTUDIANTE_PRUEBA_EMAIL`) | Estudiante |
| `ana.martinez@unicah.edu`, `carlos.reyes@unicah.edu`, `maria.lopez@unicah.edu`, `jose.mejia@unicah.edu`, `daniela.banegas@unicah.edu`, `luis.castillo@unicah.edu`, `gabriela.flores@unicah.edu`, `kevin.hernandez@unicah.edu`, `valeria.zelaya@unicah.edu` | Tutores aprobados |

La demostración se carga aparte con `DemoSeeder`. Los correos de esta tabla terminan en `@demo.unicah.edu`.

| Correo (parte antes de @) | Rol y campus |
|---|---|
| `admin.isidro`, `admin.pedro` | Administración de San Isidro y San Pedro y San Pablo, respectivamente |
| `rectora.isidro` | Segunda administradora de San Isidro |
| `validador.isidro`, `validador.pedro` | Validación de San Isidro y San Pedro y San Pablo, respectivamente |
| `validador.inactivo.isidro` | Validador desactivado de San Isidro |
| `estudiante1.isidro` a `estudiante6.isidro` | Estudiantes aprobados de San Isidro (el primero tiene postulación pendiente) |
| `estudiante1.pedro` a `estudiante3.pedro` | Estudiantes aprobados de San Pedro y San Pablo (el primero tiene postulación pendiente) |
| `pendiente1.isidro` a `pendiente3.isidro`, `pendiente1.pedro` a `pendiente2.pedro` | Estudiantes pendientes |
| `rechazada.isidro` | Estudiante rechazado de San Isidro |
| `ana.martinez`, `carlos.reyes`, `maria.lopez`, `jose.mejia`, `daniela.banegas`, `luis.castillo`, `gabriela.flores`, `kevin.hernandez`, `valeria.zelaya` | Tutores de San Isidro |
| `tutor1.pedro`, `tutor2.pedro` | Tutores de San Pedro y San Pablo |

## Pantallas web

| Rol | Pantallas |
|---|---|
| Estudiante | Explorar `/estudiante/explorar`, perfil `/estudiante/tutores/{id}`, solicitar `/estudiante/tutores/{id}/solicitar`, confirmación `/estudiante/tutorias/{id}/confirmacion`, mis tutorías `/estudiante/mis-tutorias`, postulación `/estudiante/postulacion` |
| Tutor | Agenda `/tutor/agenda`, horarios `/tutor/horarios` |
| Administración | Resumen `/admin`, postulaciones `/admin/postulaciones`, fotos `/admin/fotos`, no realizadas `/admin/no-realizadas`, bitácora `/admin/bitacora` |

La API móvil está bajo `/api/v1`. Sus rutas administrativas y de tutor requieren los permisos del rol correspondiente.

## Pruebas y colección API

Ejecutá las pruebas con `php artisan test`. La colección de Postman está en `docs/postman`.

## Ramas de trabajo

`features` concentra la API y sus servicios. `Rama-Mikel-Frontend` aporta las pantallas iniciales para estudiante y tutor; `Rama-Frontend-Odry` integra ese trabajo y agrega el seguimiento de tutorías y la postulación. `main` se mantiene aparte hasta que el equipo decida integrarla.
