# Magnus Academy

Magnus Academy conecta a estudiantes con tutores becados de su carrera para solicitar y dar tutorías. Incluye una API REST para la aplicación móvil y una aplicación web construida con Laravel, Inertia y Vue.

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

`ADMIN_PRINCIPAL_CAMPUS` debe coincidir con el nombre del catálogo. Si falta o no existe, el seeder usa San Isidro.

1. En MySQL local, creá una base de pruebas vacía llamada `tutorias_demo`. Copiá `.env.example` a `.env` si todavía no tenés un archivo local. Configurá `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=tutorias_demo`, tu usuario y contraseña de MySQL y una clave propia en `DEMO_PASSWORD`. Para pruebas sin SMTP podés usar `MAIL_MAILER=log`. Si `APP_KEY` está vacío, ejecutá `php artisan key:generate`.
2. Definí `APP_URL` antes de sembrar o subir fotos. Para la web local usá `http://127.0.0.1:8000`. Si también vas a probar fotos desde el emulador, usá una IP de tu máquina que puedan alcanzar ambos, conservando el puerto 8000. Las fotos guardan la URL que estaba configurada en ese momento.
3. Limpiá la caché de configuración y verificá que Laravel apunta a `tutorias_demo`. **`migrate:fresh` borra todas las tablas de la base seleccionada.** Ejecutalo únicamente sobre la base de prueba.

```powershell
php artisan config:clear
php artisan tinker --execute="echo DB::connection()->getDatabaseName();"
php artisan migrate:fresh --seed --seeder=DemoSeeder
php artisan storage:link
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

En otra terminal ejecutá `php artisan queue:work --tries=3`. Para probar también el cierre automático de tutorías, ejecutá `php artisan schedule:work` en una tercera terminal.

También podés levantar todo junto con `composer run dev` (servidor, cola, Vite y logs). Si cambiás algo de `DB_*` en el `.env`, cerralo y volvé a abrirlo: el servidor no toma la base nueva hasta reiniciar.

`DemoSeeder` carga todo con un solo comando sobre una base vacía: campus, carreras, parámetros, el admin principal del `.env`, 10 clases de ejemplo (con códigos inventados como `ESG1-ES101`) ligadas a 6 carreras que reciben un código inventado (como `ING-SIS`), 10 tutores en 4 campus, un admin por campus y 10 estudiantes. **No carga las 561 materias reales**; para eso se usa `php artisan migrate:fresh --seed` (`DatabaseSeeder`), que no cambia. Si ya tenía `tutorias_demo` de antes, repita `migrate:fresh --seed --seeder=DemoSeeder`: las migraciones recientes cambian los roles y la base vieja no sirve para probar. Volver a correr solo `php artisan db:seed --class=DemoSeeder` no duplica nada y renueva las fechas de las tutorías.

Abrí `http://127.0.0.1:8000/login`. En el emulador Android, configurá `http://10.0.2.2:8000/api/v1/` como URL base del API. Las cuentas demo entran con la clave de `DEMO_PASSWORD`.

### Qué cuenta usar para cada prueba

Los correos terminan en `@demo.unicah.edu`. La sesión del navegador es una sola: para cambiar de perfil, cerrá sesión o abrí otra ventana privada.

| Correo | Rol | Campus | Qué probar |
|---|---|---|---|
| `ADMIN_PRINCIPAL_EMAIL` del `.env` | Admin principal | `ADMIN_PRINCIPAL_CAMPUS` (por defecto San Isidro) | Todas las pantallas operativas (resumen, cuentas, postulaciones, fotos, ediciones de perfil, no realizadas, evaluaciones, bitácora, buzón, validadores, citaciones y usuarios) solo con su campus; Programa con datos globales, comparación y gráficas por sede; administradores de todos los campus (crear en cualquier sede, desactivar y activar, `admin.inactivo.isidro`); catálogo de clases y carreras; gestión de campus. Entra con `ADMIN_PRINCIPAL_PASSWORD` |
| `admin.isidro` | Admin | San Isidro | Gráficas de Resumen y No realizadas, Evaluaciones, citar y marcar revisado, postulación pendiente, crear y desactivar validadores, restablecer su contraseña, cambiar y quitar su foto sin aprobación. Ediciones de perfil: 1 pendiente de `estudiante2.isidro`. No ve botones para desactivar admins |
| `rectora.isidro` | Admin | San Isidro | Segunda admin del campus: ve lo mismo que `admin.isidro` |
| `admin.pedro` | Admin | San Pedro y San Pablo | Que no aparezca nada de San Isidro; Evaluaciones solo de su campus |
| `validador.isidro` | Validador | San Isidro | Solo ve Cuentas, Fotos y Perfil. Tiene 3 cuentas pendientes y 1 foto por revisar. Perfil sin foto. `/tutor/agenda` y `/admin/no-realizadas` dan 403 |
| `validador.pedro` | Validador | San Pedro y San Pablo | 2 cuentas pendientes, ninguna de San Isidro |
| `validador.inactivo.isidro` | Validador desactivado | San Isidro | El login lo rechaza como cuenta suspendida |
| `admin.inactivo.isidro` | Admin desactivado | San Isidro | El login lo rechaza. El admin principal lo activa desde Administradores |
| `estudiante1.isidro` | Estudiante | San Isidro | "Confirmar asistencia" en Mis tutorías (tutoría de hoy con Carlos Reyes). Tiene una postulación a tutor pendiente |
| `estudiante2.isidro` | Estudiante | San Isidro | Historial con calificaciones, reservas a futuro y una solicitud de foto pendiente que se ve en Perfil. Pidió cambiar su número de cuenta (edición pendiente) |
| `estudiante1.pedro` | Estudiante | San Pedro y San Pablo | Explorar solo muestra tutores de su sede |
| `ana.martinez` | Tutora | San Isidro | Agenda, horarios y "Reportar inasistencia" (tutoría de hoy con `estudiante2.isidro`). Mis materias |
| `carlos.reyes` | Tutor | San Isidro | Ya no tiene "Confirmar asistencia"; eso lo hace el estudiante |
| `tutor1.pedro` | Tutor | San Pedro y San Pablo | Mis materias y horario en el otro campus |
| `pendiente1.isidro` | Cuenta pendiente | San Isidro | Pantalla "Tu cuenta está en revisión" |
| `rechazada.isidro` | Cuenta rechazada | San Isidro | Motivo del rechazo (foto) y reenvío de la solicitud |

Las tutorías de asistencia usan la hora en punto más reciente del día en que corrés el seeder. "Confirmar asistencia" se ve hasta 25 horas después del inicio; si pasó más tiempo, volvé a correr `db:seed --class=DemoSeeder`.

### Recorrido sugerido

1. Con `validador.isidro`, aprobá una cuenta pendiente y rechazá otra con motivo. Aprobá la foto de `estudiante2.isidro`.
2. Con `pendiente1.isidro` o la cuenta que rechazaste, revisá lo que ve después de la decisión.
3. Con `admin.isidro`, mirá las gráficas y creá un validador nuevo. Desactivalo y probá que ya no puede entrar. Activalo de nuevo.
4. Con `admin.isidro`, aprobá la postulación de `estudiante1.isidro` y subí una foto propia desde Perfil.
5. Con `ana.martinez`, cambiá tus materias en Mis materias y reportá la inasistencia de hoy.
6. Con `estudiante1.isidro`, confirmá la asistencia de hoy y calificá la tutoría.
7. Con `admin.pedro` y `validador.pedro`, comprobá que no se ve nada de San Isidro.
8. Con `admin.isidro`, aprobá o rechazá la edición de perfil de `estudiante2.isidro`. Con el admin principal, activá `admin.inactivo.isidro`.

Si probás la app Android, usá las mismas cuentas. Revisá también las pantallas a 375 px de ancho; Perfil del estudiante es la que más conviene mirar.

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
| `admin.isidro`, `admin.pedro`, `admin.sagrado`, `admin.rosa` | Un admin de campus en San Isidro, San Pedro y San Pablo, Sagrado Corazón de Jesús y Santa Rosa de Lima |
| `validador.isidro`, `validador.pedro` | Validación de San Isidro y San Pedro y San Pablo, respectivamente |
| `validador.inactivo.isidro` | Validador desactivado de San Isidro |
| `admin.inactivo.isidro` | Admin desactivado de San Isidro |
| `estudiante1.isidro` a `estudiante3.isidro`, `estudiante1.pedro` a `estudiante3.pedro` | Estudiantes aprobados (el primero de San Isidro y el primero de San Pedro tienen postulación a tutor pendiente) |
| `estudiante1.sagrado`, `estudiante2.sagrado`, `estudiante1.rosa`, `estudiante2.rosa` | Estudiantes aprobados de Sagrado Corazón de Jesús y de Santa Rosa de Lima |
| `pendiente1.isidro`, `pendiente1.pedro` | Estudiantes pendientes de validar |
| `rechazada.isidro` | Estudiante rechazado de San Isidro |
| `ana.martinez`, `carlos.reyes`, `maria.lopez` | Tutores de San Isidro (`ana.martinez` y `carlos.reyes` tienen tutorías de ejemplo) |
| `tutor1.pedro`, `tutor2.pedro`, `tutor3.pedro` | Tutores de San Pedro y San Pablo |
| `tutor1.sagrado`, `tutor2.sagrado` | Tutores de Sagrado Corazón de Jesús |
| `tutor1.rosa`, `tutor2.rosa` | Tutores de Santa Rosa de Lima |

El admin principal es el del `.env` (`ADMIN_PRINCIPAL_EMAIL`). Las 10 clases de ejemplo son Español, Filosofía, Sociología, Matemáticas, Programación, Física, Inglés, Contabilidad, Estadística y Química, cada una dentro de una carrera. Para probar las horas por tutor de la pantalla Usuarios, `carlos.reyes` (San Isidro) tiene 5 tutorías completadas en 2 clases, `tutor1.pedro` 4, `tutor1.rosa` 2 y `tutor2.sagrado` ninguna.

La **carrera** es el único catálogo académico: tiene un código propio (en mayúsculas y sin espacios, obligatorio al crear o editar) y un nombre. Ya no existen las facultades. Las carreras reales cargadas por `CarreraSeeder` quedan con el código vacío hasta que el admin principal las edite.

## Pantallas web

| Rol | Pantallas |
|---|---|
| Estudiante | Explorar `/estudiante/explorar`, perfil `/estudiante/tutores/{id}`, solicitar `/estudiante/tutores/{id}/solicitar`, confirmación `/estudiante/tutorias/{id}/confirmacion`, mis tutorías `/estudiante/mis-tutorias`, postulación `/estudiante/postulacion` |
| Tutor | Lo del estudiante, más agenda `/tutor/agenda`, horarios `/tutor/horarios` y mis materias `/tutor/materias` |
| Validador | Cuentas `/admin/cuentas`, fotos `/admin/fotos`, ediciones de perfil `/admin/ediciones-perfil` (solo de su campus) y perfil `/settings/profile` |
| Administración | Resumen `/admin`, cuentas `/admin/cuentas`, postulaciones `/admin/postulaciones`, fotos `/admin/fotos`, ediciones de perfil `/admin/ediciones-perfil`, no realizadas `/admin/no-realizadas`, buzón `/admin/buzon`, bitácora `/admin/bitacora`, usuarios `/admin/usuarios` (consulta de tutores, con sus tutorías completadas, y de estudiantes de su campus), validadores `/admin/validadores`, administradores `/admin/administradores` (el admin de campus crea admins de su campus; desactivar y activar es solo del principal) |
| Admin principal | Además: programa `/admin/programa` (todos los campus) y agregar clases `/admin/catalogo` (crear, editar, eliminar y consultar clases y carreras; no se elimina lo que está en uso). En el resto de las pantallas ve solo su campus, como cualquier admin. Puede desactivar su cuenta desde su perfil mientras haya otro principal activo |
| Todos | Perfil y foto `/settings/profile`. El estudiante y el tutor mandan la foto a revisión; el admin la cambia directo |

La API móvil está bajo `/api/v1`. Sus rutas administrativas y de tutor requieren los permisos del rol correspondiente.

## Pruebas y colección API

Ejecutá las pruebas con `php artisan test`. La colección de Postman está en `docs/postman`.

## Ramas de trabajo

`features` concentra la API y sus servicios. `Rama-Mikel-Frontend` aporta las pantallas iniciales para estudiante y tutor; `Rama-Frontend-Odry` integra ese trabajo y agrega el seguimiento de tutorías y la postulación. `main` se mantiene aparte hasta que el equipo decida integrarla.
