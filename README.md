# TutorU

TutorU conecta a estudiantes con tutores becados de su carrera para solicitar y dar tutorías. Incluye una API REST para la aplicación móvil y una aplicación web construida con Laravel, Inertia y Vue.

## Requisitos

- PHP 8.3 o superior y Composer.
- Node.js 20 o superior y npm.
- MySQL 8 o MariaDB (también disponible con XAMPP).

## Instalación

1. Instala las dependencias: `composer install` y `npm install`.
2. Copia `.env.example` como `.env` y configura la conexión a MySQL, el correo y las claves de prueba que necesités.
3. Genera la clave: `php artisan key:generate`.
4. Crea las tablas y los datos iniciales: `php artisan migrate --seed`.
5. Para desarrollar, ejecutá `npm run dev`; para compilar los recursos, `npm run build`.
6. En otra terminal, iniciá Laravel con `php artisan serve`.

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
