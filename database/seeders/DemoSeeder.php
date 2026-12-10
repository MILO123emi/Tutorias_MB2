<?php

namespace Database\Seeders;

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\Carrera;
use App\Models\Citacion;
use App\Models\Disponibilidad;
use App\Models\Evaluacion;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\SolicitudEdicionPerfil;
use App\Models\SolicitudFoto;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use App\Models\ValidacionCuenta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Datos de demostración: pocos, fijos y repetibles.
 * Uso en una base vacía: php artisan migrate:fresh --seed --seeder=DemoSeeder
 * No carga las 101 materias reales; usa 10 clases de ejemplo con código inventado, cada una
 * ligada a una carrera que también recibe un código inventado.
 */
class DemoSeeder extends Seeder
{
    /** Alias de la sede (parte del correo) => nombre del campus. */
    private const SEDES = [
        'isidro' => 'San Isidro',
        'pedro' => 'San Pedro y San Pablo',
        'sagrado' => 'Sagrado Corazón de Jesús',
        'rosa' => 'Santa Rosa de Lima',
    ];

    /** Nombre de la carrera => código. Los códigos son inventados y fijos para poder repetir el seeder. */
    private const CARRERAS = [
        'Psicología' => 'PSI',
        'Ingeniería en Ciencias de la Computación' => 'ING-SIS',
        'Ingeniería Civil' => 'ING-CIV',
        'Administración de Empresas' => 'ADM-EMP',
        'Finanzas' => 'FIN',
        'Enfermería' => 'ENF',
    ];

    /** Código => [nombre, carrera]. */
    private const CLASES = [
        'ESG1-ES101' => ['Español', 'Psicología'],
        'ESG1-FL101' => ['Filosofía', 'Psicología'],
        'ESG1-SO101' => ['Sociología', 'Psicología'],
        'ESG1-MT101' => ['Matemáticas', 'Ingeniería en Ciencias de la Computación'],
        'ESG1-PR101' => ['Programación', 'Ingeniería en Ciencias de la Computación'],
        'ESG1-FS101' => ['Física', 'Ingeniería Civil'],
        'ESG1-IN101' => ['Inglés', 'Administración de Empresas'],
        'ESG1-CT101' => ['Contabilidad', 'Administración de Empresas'],
        'ESG1-ET101' => ['Estadística', 'Finanzas'],
        'ESG1-QM101' => ['Química', 'Enfermería'],
    ];

    /** Sede, correo, nombre, carrera, clases, promedio, calificaciones, presentación. */
    private const TUTORES = [
        ['isidro', 'ana.martinez', 'Ana Lucía Martínez', 'Psicología', ['ESG1-ES101', 'ESG1-FL101', 'ESG1-SO101'], 4.5, 12, 'Me gusta explicar con ejemplos y ejercicios resueltos paso a paso.'],
        ['isidro', 'carlos.reyes', 'Carlos Eduardo Reyes', 'Ingeniería en Ciencias de la Computación', ['ESG1-MT101', 'ESG1-PR101'], 4.0, 7, 'Repasamos la teoría y después practicamos con exámenes anteriores.'],
        ['isidro', 'maria.lopez', 'María Fernanda López', 'Administración de Empresas', ['ESG1-IN101'], null, 1, 'Primera vez como tutora; tengo buen promedio en la clase que ofrezco.'],
        ['pedro', 'tutor1.pedro', 'Lucía Aguilar', 'Psicología', ['ESG1-ES101', 'ESG1-SO101'], 4.0, 5, 'Doy tutorías de mi carrera, con calma y sin apuro.'],
        ['pedro', 'tutor2.pedro', 'Mario Rivera', 'Ingeniería Civil', ['ESG1-FS101'], 3.5, 3, 'Enfocado en resolver dudas puntuales antes de los parciales.'],
        ['pedro', 'tutor3.pedro', 'Daniela Sofía Banegas', 'Administración de Empresas', ['ESG1-CT101', 'ESG1-IN101'], 5.0, 9, 'Tutorías tranquilas, a su ritmo.'],
        ['sagrado', 'tutor1.sagrado', 'Luis Fernando Castillo', 'Finanzas', ['ESG1-ET101'], 4.5, 15, 'Trabajo con mapas conceptuales y resúmenes.'],
        ['sagrado', 'tutor2.sagrado', 'Gabriela Alejandra Flores', 'Enfermería', ['ESG1-QM101'], null, 0, 'Recién aprobada como tutora.'],
        ['rosa', 'tutor1.rosa', 'Kevin Josué Hernández', 'Ingeniería en Ciencias de la Computación', ['ESG1-MT101', 'ESG1-PR101'], 4.0, 6, 'Prefiero las sesiones virtuales con pizarra compartida.'],
        ['rosa', 'tutor2.rosa', 'Valeria Nicole Zelaya', 'Psicología', ['ESG1-FL101'], 3.5, 3, 'Le ayudo a organizar el estudio de toda la clase.'],
    ];

    /** Sede => estudiantes (nombre, carrera), en orden. El primero de San Isidro y de San Pedro postula a tutor. */
    private const ESTUDIANTES = [
        'isidro' => [['Andrea Reyes', 'Psicología'], ['Bruno Flores', 'Ingeniería en Ciencias de la Computación'], ['Camila Mejía', 'Administración de Empresas']],
        'pedro' => [['Diego López', 'Psicología'], ['Elena Paz', 'Ingeniería Civil'], ['Fabián Cruz', 'Administración de Empresas']],
        'sagrado' => [['Gloria Pineda', 'Finanzas'], ['Hugo Ramos', 'Enfermería']],
        'rosa' => [['Irma Cálix', 'Psicología'], ['Jorge Soto', 'Ingeniería en Ciencias de la Computación']],
    ];

    private const ADMINS = [
        'isidro' => 'Marta Carolina Izaguirre',
        'pedro' => 'Óscar Manuel Sierra',
        'sagrado' => 'Karla Patricia Mendoza',
        'rosa' => 'Ramón Antonio Cálix',
    ];

    /** @var array<string, Campus> */
    private array $campus = [];

    /** @var array<string, Carrera> */
    private array $carreras = [];

    /** @var array<string, Materia> */
    private array $clases = [];

    private int $numero = 0;

    public function run(): void
    {
        $clave = env('DEMO_PASSWORD');
        if (! is_string($clave) || trim($clave) === '') {
            $this->command?->warn('Configure DEMO_PASSWORD antes de cargar los datos de demostración.');

            return;
        }

        if (app()->isProduction() && ! $this->command?->option('force')
            && ! $this->command?->confirm('¿Desea cargar cuentas de demostración en este entorno?')) {
            return;
        }

        // No se llama a MateriaSeeder: la demo trae sus propias clases.
        $this->call([CampusSeeder::class, CarreraSeeder::class, ParametroSeeder::class, AdminPrincipalSeeder::class]);
        if (! User::where('es_admin_principal', true)->exists()) {
            $this->command?->warn('No hay admin principal: defina ADMIN_PRINCIPAL_EMAIL y ADMIN_PRINCIPAL_PASSWORD en el .env y repita.');
        }

        $disco = Storage::disk('public');
        $archivo = 'fotos/demo-cuenta.png';
        $contenido = file_get_contents(public_path('apple-touch-icon.png'));
        if ($contenido === false || ! $disco->put($archivo, $contenido)) {
            throw new RuntimeException('No se pudo guardar la imagen de demostración.');
        }

        DB::transaction(function () use ($clave, $disco, $archivo): void {
            $this->numero = 0;
            $this->catalogo();
            foreach (self::SEDES as $sede => $nombreCampus) {
                $this->campus[$sede] = Campus::where('nombre', $nombreCampus)->firstOrFail();
            }

            $admins = [];
            $estudiantes = [];
            foreach (self::SEDES as $sede => $_) {
                $psicologia = $this->carreras['Psicología'];
                $admins[$sede] = $this->cuenta("admin.$sede", self::ADMINS[$sede], $sede, $psicologia, $clave, ['rol' => 'ADMIN']);
                foreach (self::ESTUDIANTES[$sede] as $i => [$nombre, $carrera]) {
                    $estudiantes[$sede][$i + 1] = $this->cuenta('estudiante'.($i + 1).".$sede", $nombre, $sede, $this->carreras[$carrera], $clave);
                }
            }
            $this->cuentasDeRevision($admins, $clave, $disco->url($archivo));
            $tutores = $this->tutores($admins, $clave);

            foreach (['isidro', 'pedro'] as $sede) {
                $postulante = $estudiantes[$sede][1];
                $perfil = PerfilTutor::updateOrCreate(['user_id' => $postulante->id], [
                    'estado' => 'PENDIENTE',
                    'bio' => 'Quiero ayudar a estudiantes de mi carrera.',
                ]);
                $postulante->materias()->sync([$this->clases['ESG1-ES101']->id]);
                $this->evento($postulante, 'TUTOR_POSTULADO', 'perfil_tutor', $perfil->id, true);
            }

            $foto = SolicitudFoto::updateOrCreate(
                ['user_id' => $estudiantes['isidro'][2]->id],
                ['foto_nueva_url' => $disco->url($archivo), 'estado' => 'PENDIENTE', 'revisado_por' => null, 'motivo_rechazo' => null],
            );
            $this->evento($estudiantes['isidro'][2], 'FOTO_SOLICITADA', 'solicitudes_foto', $foto->id, true);

            $edicion = SolicitudEdicionPerfil::updateOrCreate(
                ['user_id' => $estudiantes['isidro'][2]->id, 'estado' => 'PENDIENTE'],
                ['campus_id' => $this->campus['isidro']->id, 'motivo' => 'Mi número de cuenta quedó con un dígito equivocado.', 'cambios' => [
                    'numero_cuenta' => ['antes' => $estudiantes['isidro'][2]->numero_cuenta, 'despues' => '9900000000099'],
                ]],
            );
            $this->evento($estudiantes['isidro'][2], 'EDICION_PERFIL_SOLICITADA', 'solicitudes_edicion_perfil', $edicion->id, true);

            $this->tutorias($estudiantes['isidro'][2], $tutores['carlos.reyes'], $admins['isidro']);
            $this->tutoriasPruebaAsistencia();
            $this->tutoriaComparacion($estudiantes['pedro'][2], $tutores['tutor1.pedro'], 4);
            $this->tutoriaComparacion($estudiantes['sagrado'][1], $tutores['tutor1.sagrado'], 5);
            $this->tutoriaComparacion($estudiantes['rosa'][2], $tutores['tutor1.rosa'], 3);
            $this->completadasPorClase($tutores, $estudiantes);
            $this->buzon($estudiantes['isidro'][3], $estudiantes['isidro'][2]);
        });

        $this->command?->table(['Correo', 'Rol'], User::where('email', 'like', '%@demo.unicah.edu')
            ->with('perfilTutor')->orderBy('email')->get()
            ->map(fn (User $user) => [$user->email, match (true) {
                $user->esValidador() => 'VALIDADOR',
                $user->esTutorAprobado() => 'TUTOR',
                default => $user->rol,
            }])->all());
    }

    /** Códigos de carrera y clases de ejemplo. Si la clase ya existe en esa carrera, solo se le pone el código. */
    private function catalogo(): void
    {
        foreach (Carrera::all() as $carrera) {
            if ($carrera->codigo === null && isset(self::CARRERAS[$carrera->nombre])) {
                $carrera->update(['codigo' => self::CARRERAS[$carrera->nombre]]);
            }
            $this->carreras[$carrera->nombre] = $carrera;
        }
        foreach (self::CLASES as $codigo => [$nombre, $carrera]) {
            // Si el catálogo real ya está cargado, se reutiliza la clase general del mismo nombre.
            $materia = Materia::where('nombre', $nombre)->whereNull('carrera_id')->first()
                ?? Materia::firstOrNew(['nombre' => $nombre, 'carrera_id' => $this->carreras[$carrera]->id]);
            $materia->codigo ??= $codigo;
            $materia->save();
            $this->clases[$codigo] = $materia;
        }
    }

    /**
     * Validadores de San Isidro y San Pedro, cuentas pendientes y rechazada, y las cuentas
     * desactivadas que sirven para probar los filtros.
     *
     * @param  array<string, User>  $admins
     */
    private function cuentasDeRevision(array $admins, string $clave, string $fotoUrl): void
    {
        $validadores = [];
        $psicologia = $this->carreras['Psicología'];
        $nombres = ['isidro' => 'Mariela Sofía Pineda', 'pedro' => 'Andrea Lucila Ponce'];
        foreach ($nombres as $sede => $nombre) {
            $validadores[$sede] = $this->cuenta("validador.$sede", $nombre, $sede, $psicologia, $clave, ['rol' => 'VALIDADOR']);
            $this->evento($admins[$sede], 'VALIDADOR_CREADO', 'users', $validadores[$sede]->id);
        }

        foreach ([['isidro', 'Gabriela Isabel Membreño'], ['pedro', 'Héctor Alejandro Cáceres']] as $i => [$sede, $nombre]) {
            $pendiente = $this->cuenta("pendiente1.$sede", $nombre, $sede, $psicologia, $clave, [
                'estado_cuenta' => 'PENDIENTE',
                'revision_solicitada_at' => now()->subDays($i + 1),
                'foto_url' => $fotoUrl,
            ]);
            $this->evento($pendiente, 'CUENTA_SOLICITADA', 'users', $pendiente->id, true);
        }

        $rechazada = $this->cuenta('rechazada.isidro', 'Sofía Alejandra Zúñiga', 'isidro', $psicologia, $clave, ['estado_cuenta' => 'RECHAZADA']);
        ValidacionCuenta::updateOrCreate(
            ['user_id' => $rechazada->id, 'resultado' => 'RECHAZADA'],
            ['categoria_motivo' => 'FOTO', 'motivo' => 'Suba una foto donde se vea su rostro.', 'revisado_por' => $validadores['isidro']->id],
        );
        $this->evento($validadores['isidro'], 'CUENTA_RECHAZADA', 'users', $rechazada->id);

        $this->cuenta('validador.inactivo.isidro', 'Tomás Enrique Valladares', 'isidro', $psicologia, $clave, ['rol' => 'VALIDADOR', 'activo' => false]);
        $this->cuenta('admin.inactivo.isidro', 'Rolando José Matamoros', 'isidro', $psicologia, $clave, ['rol' => 'ADMIN', 'activo' => false]);
    }

    /**
     * Los 10 tutores, cada uno con 1 a 3 clases de su carrera y su horario semanal.
     *
     * @param  array<string, User>  $admins
     * @return array<string, User>
     */
    private function tutores(array $admins, string $clave): array
    {
        $creados = [];
        foreach (self::TUTORES as $i => [$sede, $alias, $nombre, $carrera, $codigos, $promedio, $total, $bio]) {
            $tutor = $this->cuenta($alias, $nombre, $sede, $this->carreras[$carrera], $clave, ['telefono' => sprintf('9%07d', 1000 + $i)]);
            $perfil = PerfilTutor::firstOrNew(['user_id' => $tutor->id]);
            $perfil->bio = $bio;
            $perfil->lugar_presencial_default = 'Biblioteca, segundo piso';
            $perfil->enlace_virtual_default = 'https://meet.google.com/';
            // Estado y datos de caché no son fillable: los fija el servidor.
            $perfil->estado = 'APROBADO';
            $perfil->fecha_aprobacion = $perfil->fecha_aprobacion ?? now();
            $perfil->aprobado_por = $admins[$sede]->id;
            $perfil->promedio_calificacion = $promedio;
            $perfil->total_calificaciones = $total;
            $perfil->total_cumplidas = $total;
            $perfil->save();
            $tutor->materias()->sync(array_map(fn (string $codigo) => $this->clases[$codigo]->id, $codigos));

            // Bloques semanales: unos presenciales y otros virtuales.
            foreach ([[1, 8 + $i % 4], [3, 14], [5, 10 + $i % 3]] as $j => [$dia, $hora]) {
                Disponibilidad::updateOrCreate(
                    ['tutor_id' => $tutor->id, 'dia_semana' => $dia, 'hora_inicio' => $hora],
                    ['modalidad' => ($i + $j) % 2 === 0 ? 'PRESENCIAL' : 'VIRTUAL', 'lugar_o_enlace' => 'Biblioteca'],
                );
            }
            $this->evento($admins[$sede], 'TUTOR_APROBADO', 'perfil_tutor', $perfil->id);
            $creados[$alias] = $tutor;
        }

        return $creados;
    }

    private function cuenta(string $alias, string $nombre, string $sede, Carrera $carrera, string $clave, array $datos = []): User
    {
        $correo = "$alias@demo.unicah.edu";
        // Quien ya existe conserva su número; en bases sembradas con otra versión, uno nuevo toma el siguiente libre.
        $numeroCuenta = User::where('email', $correo)->value('numero_cuenta') ?? $this->numeroLibre();

        return User::updateOrCreate(['email' => $correo], $datos + [
            'name' => $nombre, 'password' => $clave, 'numero_cuenta' => $numeroCuenta,
            'rol' => 'ESTUDIANTE', 'estado_cuenta' => 'APROBADA',
            'activo' => true, 'email_verified_at' => now(), 'campus_id' => $this->campus[$sede]->id,
            'carrera_id' => $carrera->id, 'revision_solicitada_at' => null,
        ]);
    }

    private function numeroLibre(): string
    {
        do {
            $this->numero++;
            $numero = sprintf('990000000%04d', $this->numero);
        } while (User::where('numero_cuenta', $numero)->exists());

        return $numero;
    }

    /** Una sugerencia y una queja (ligada a la tutoría donde el tutor no llegó) en el buzón. */
    private function buzon(User $autorSugerencia, User $autorQueja): void
    {
        Sugerencia::updateOrCreate(['autor_id' => $autorSugerencia->id, 'asunto' => 'Avisos más claros'], [
            'campus_id' => $autorSugerencia->campus_id, 'tipo' => 'SUGERENCIA', 'categoria' => 'SOBRE_EL_SISTEMA',
            'descripcion' => 'Sería útil recibir un aviso el día anterior a cada tutoría.',
        ]);
        $tutoria = Tutoria::where(['estudiante_id' => $autorQueja->id, 'estado' => 'NO_ASISTIO_TUTOR'])->first();
        Sugerencia::updateOrCreate(['autor_id' => $autorQueja->id, 'asunto' => 'El tutor no llegó'], [
            'campus_id' => $autorQueja->campus_id, 'tipo' => 'QUEJA', 'categoria' => 'SOBRE_TUTOR',
            'descripcion' => 'Esperé quince minutos en la biblioteca y el tutor nunca llegó.',
            'tutoria_id' => $tutoria?->id,
        ]);
    }

    private function tutorias(User $estudiante, User $tutor, User $admin): void
    {
        $materia = $tutor->materias()->orderBy('materias.id')->firstOrFail();
        $lunes = now()->next('Monday')->startOfDay();
        $hoy = today();

        foreach ([
            ['Ejercicios para el parcial', $lunes, 'CONFIRMADA', null],
            ['Repaso con ejemplos', $lunes->copy()->addWeek(), 'CONFIRMADA', null],
            ['Guía de estudio', $lunes->copy()->addWeeks(2), 'CONFIRMADA', null],
            ['Preparación del examen', $lunes->copy()->addWeeks(3), 'CONFIRMADA', null],
            ['Dudas de la tarea', $hoy->copy()->subDays(4), 'COMPLETADA', 5],
            ['Práctica del primer tema', $hoy->copy()->subDays(6), 'COMPLETADA', 4],
            ['Repaso del capítulo', $hoy->copy()->subDays(8), 'COMPLETADA', null],
            ['Consulta reprogramada', $hoy->copy()->subDays(10), 'CANCELADA_ESTUDIANTE', null],
            ['Sesión con inasistencia', $hoy->copy()->subDays(12), 'NO_ASISTIO_TUTOR', null],
        ] as $indice => [$tema, $fecha, $estado, $nota]) {
            $hora = 8 + $indice;
            if ($estado === 'CONFIRMADA') {
                Disponibilidad::updateOrCreate(
                    ['tutor_id' => $tutor->id, 'dia_semana' => $fecha->isoWeekday(), 'hora_inicio' => $hora],
                    ['modalidad' => 'PRESENCIAL', 'lugar_o_enlace' => 'Biblioteca'],
                );
            }
            $tutoria = Tutoria::updateOrCreate(['estudiante_id' => $estudiante->id, 'tema' => $tema], [
                'tutor_id' => $tutor->id, 'materia_id' => $materia->id, 'fecha' => $fecha->toDateString(),
                'hora_inicio' => $hora, 'modalidad' => 'PRESENCIAL', 'lugar_o_enlace' => 'Biblioteca',
                'estado' => $estado, 'asistencia_confirmada_at' => $estado === 'COMPLETADA' ? $fecha->copy()->setTime($hora + 1, 0) : null,
            ]);
            $this->evento($estudiante, 'TUTORIA_RESERVADA', 'tutorias', $tutoria->id);

            if ($estado === 'COMPLETADA') {
                $this->evento($estudiante, 'ASISTENCIA_CONFIRMADA', 'tutorias', $tutoria->id);
            }
            if ($nota !== null) {
                $evaluacion = Evaluacion::updateOrCreate(['tutoria_id' => $tutoria->id], [
                    'estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id, 'puntuacion' => $nota,
                    'comentario' => 'Repasamos los ejercicios previstos.',
                ]);
                $this->evento($estudiante, 'TUTORIA_CALIFICADA', 'evaluaciones', $evaluacion->id);
            }
            if ($estado === 'CANCELADA_ESTUDIANTE') {
                $this->evento($estudiante, 'TUTORIA_CANCELADA', 'tutorias', $tutoria->id);
            }
            if ($estado === 'NO_ASISTIO_TUTOR') {
                TutoriaNoRealizada::updateOrCreate(['tutoria_id' => $tutoria->id], [
                    'tipo' => $estado, 'reportado_por' => $estudiante->id,
                    'motivo_para_admin' => 'El tutor no llegó al lugar acordado.',
                    'revisado_at' => null, 'revisado_por' => null,
                ]);
                $this->evento($estudiante, 'INASISTENCIA_REPORTADA', 'tutorias', $tutoria->id, true);
                $citacion = Citacion::updateOrCreate(['tutoria_id' => $tutoria->id, 'admin_id' => $admin->id], [
                    'user_id' => $tutor->id, 'mensaje' => 'Pase por Bienestar Estudiantil para conversar sobre la tutoría.',
                    'fecha_cita' => now()->addDays(3)->setTime(10, 0),
                ]);
                $this->evento($admin, 'CITACION_CREADA', 'citaciones', $citacion->id);
            }
        }
    }

    private function tutoriasPruebaAsistencia(): void
    {
        $estudiante = User::where('email', 'estudiante1.isidro@demo.unicah.edu')->firstOrFail();
        $estudianteInasistencia = User::where('email', 'estudiante2.isidro@demo.unicah.edu')->firstOrFail();
        $tutorConfirmacion = User::where('email', 'ana.martinez@demo.unicah.edu')->firstOrFail();
        $tutorInasistencia = User::where('email', 'carlos.reyes@demo.unicah.edu')->firstOrFail();
        $inicio = now()->subMinutes(30)->startOfHour();
        $hora = max(7, min(20, $inicio->hour));

        foreach ([
            [$estudiante, $tutorConfirmacion, 'Confirmar asistencia de demostración'],
            [$estudianteInasistencia, $tutorInasistencia, 'Reportar inasistencia de demostración'],
        ] as [$persona, $tutor, $tema]) {
            $materia = $tutor->materias()->orderBy('materias.id')->firstOrFail();
            Tutoria::updateOrCreate(['estudiante_id' => $persona->id, 'tema' => $tema], [
                'tutor_id' => $tutor->id, 'materia_id' => $materia->id, 'fecha' => today()->toDateString(),
                'hora_inicio' => $hora, 'modalidad' => 'PRESENCIAL', 'lugar_o_enlace' => 'Biblioteca',
                'estado' => 'CONFIRMADA', 'asistencia_confirmada_at' => null,
            ]);
        }
    }

    /** Una tutoría completada y calificada en cada campus, para que Programa pueda comparar. */
    private function tutoriaComparacion(User $estudiante, User $tutor, int $nota): void
    {
        $materia = $tutor->materias()->orderBy('materias.id')->firstOrFail();
        $tutoria = Tutoria::updateOrCreate(['estudiante_id' => $estudiante->id, 'tema' => 'Tutoría de comparación por campus'], [
            'tutor_id' => $tutor->id,
            'materia_id' => $materia->id,
            'fecha' => today()->subDay()->toDateString(),
            'hora_inicio' => 14,
            'modalidad' => 'PRESENCIAL',
            'lugar_o_enlace' => 'Biblioteca',
            'estado' => 'COMPLETADA',
            'asistencia_confirmada_at' => today()->subDay()->setTime(15, 0),
        ]);
        $evaluacion = Evaluacion::updateOrCreate(['tutoria_id' => $tutoria->id], [
            'estudiante_id' => $estudiante->id,
            'tutor_id' => $tutor->id,
            'puntuacion' => $nota,
            'comentario' => 'Explicó con ejemplos sencillos.',
        ]);
        $this->evento($estudiante, 'ASISTENCIA_CONFIRMADA', 'tutorias', $tutoria->id);
        $this->evento($estudiante, 'TUTORIA_CALIFICADA', 'evaluaciones', $evaluacion->id);
    }

    /**
     * Más tutorías COMPLETADA en dos clases por tutor, de tres campus, con totales distintos
     * (Carlos 5, Lucía 4, Kevin 2). Gabriela Flores, de Sagrado Corazón, queda sin ninguna.
     * Sirven para revisar las horas por tutor de la pantalla Usuarios.
     *
     * @param  array<string, User>  $tutores
     * @param  array<string, array<int, User>>  $estudiantes
     */
    private function completadasPorClase(array $tutores, array $estudiantes): void
    {
        $plan = [
            ['carlos.reyes', $estudiantes['isidro'][3], ['ESG1-PR101' => 2]],
            ['tutor1.pedro', $estudiantes['pedro'][2], ['ESG1-ES101' => 2, 'ESG1-SO101' => 1]],
            ['tutor1.rosa', $estudiantes['rosa'][2], ['ESG1-PR101' => 1]],
        ];
        foreach ($plan as [$alias, $estudiante, $porClase]) {
            $tutor = $tutores[$alias];
            $n = 0;
            foreach ($porClase as $codigo => $cantidad) {
                for ($i = 1; $i <= $cantidad; $i++) {
                    $fecha = today()->subDays(14 + ++$n);
                    $tutoria = Tutoria::updateOrCreate(['estudiante_id' => $estudiante->id, 'tema' => "Sesión {$i} de {$codigo}"], [
                        'tutor_id' => $tutor->id, 'materia_id' => $this->clases[$codigo]->id, 'fecha' => $fecha->toDateString(),
                        'hora_inicio' => 9, 'modalidad' => 'PRESENCIAL', 'lugar_o_enlace' => 'Biblioteca',
                        'estado' => 'COMPLETADA', 'asistencia_confirmada_at' => $fecha->copy()->setTime(10, 0),
                    ]);
                    $this->evento($estudiante, 'ASISTENCIA_CONFIRMADA', 'tutorias', $tutoria->id);
                }
            }
        }
    }

    private function evento(User $actor, string $tipo, string $entidad, int $id, bool $atencion = false): void
    {
        Bitacora::updateOrCreate([
            'actor_id' => $actor->id, 'tipo_evento' => $tipo, 'entidad' => $entidad, 'entidad_id' => $id,
        ], [
            'detalle' => 'Actividad de demostración.',
            'requiere_atencion' => $atencion, 'revisado_at' => null, 'revisado_por' => null,
        ]);
    }
}
