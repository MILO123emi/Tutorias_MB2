<?php

namespace Database\Seeders;

use App\Models\Aviso;
use App\Models\Bitacora;
use App\Models\Citacion;
use App\Models\Evaluacion;
use App\Models\PerfilTutor;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use App\Notifications\CitacionRecibida;
use App\Notifications\TutoriaCancelada;
use App\Notifications\TutoriaReservada;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga de prueba sobre la demo: 32 estudiantes más y unas 150 tutorías de los últimos
 * tres meses y las próximas dos semanas, en todos los estados, con evaluaciones,
 * reportes, citaciones, avisos, sugerencias y notificaciones.
 * Necesita DemoSeeder antes. Se puede repetir: borra y vuelve a crear lo suyo.
 * Uso: php artisan db:seed --class=CargaPruebaSeeder --force
 */
class CargaPruebaSeeder extends Seeder
{
    private const SEDES = ['isidro', 'pedro', 'sagrado', 'rosa'];

    private const NOMBRES = [
        'Alejandra Mejía', 'Bryan Funes', 'Carla Ordóñez', 'David Maradiaga', 'Estefany Rosales', 'Francisco Lagos',
        'Génesis Bonilla', 'Héctor Aguilera', 'Isabel Turcios', 'Joel Barahona', 'Karen Velásquez', 'Luis Midence',
        'Melissa Andino', 'Nelson Padilla', 'Olga Cárcamo', 'Pablo Matute', 'Rebeca Zavala', 'Samuel Discua',
        'Tania Espinal', 'Ulises Carranza', 'Vanessa Rivera', 'Walter Moncada', 'Ximena Gálvez', 'Yonatan Suazo',
        'Zoila Canales', 'Adrián Fiallos', 'Brenda Lanza', 'César Amador', 'Dayana Sevilla', 'Eduardo Pineda',
        'Fernanda Ochoa', 'Gerson Mendoza',
    ];

    /** Tutores sin carga: la demo los deja así a propósito (primera vez y sin tutorías). */
    private const SIN_CARGA = ['maria.lopez', 'tutor2.sagrado'];

    /** Estado => peso, para las tutorías ya pasadas. */
    private const ESTADOS_PASADOS = [
        'COMPLETADA' => 62, 'CANCELADA_ESTUDIANTE' => 9, 'CANCELADA_TUTOR' => 7,
        'NO_ASISTIO_ESTUDIANTE' => 7, 'NO_ASISTIO_TUTOR' => 5, 'SIN_CONFIRMAR' => 10,
    ];

    private const TEMAS = [
        'Repaso para el parcial', 'Dudas de la tarea', 'Ejercicios resueltos', 'Preparación del examen final',
        'Lectura guiada del capítulo', 'Práctica de problemas', 'Revisión del proyecto', 'Conceptos básicos',
        'Guía de estudio', 'Corrección de la práctica',
    ];

    private const COMENTARIOS = [
        5 => ['Explicó con mucha paciencia.', 'Excelente tutoría, resolvimos todas las dudas.', 'Muy clara la explicación.'],
        4 => ['Buena sesión, me sirvió para el parcial.', 'Bien preparada, solo faltó tiempo.', 'Útil y ordenada.'],
        3 => ['Aceptable, pero fue un poco rápido.', 'Resolvió parte de las dudas.'],
        2 => ['Llegó tarde y fue muy breve.'],
    ];

    private const MOTIVOS = [
        'CANCELADA_ESTUDIANTE' => ['CHOQUE_HORARIO', 'Tengo un examen a la misma hora.'],
        'CANCELADA_TUTOR' => ['EVENTO_ACADEMICO', 'Tengo una actividad obligatoria de la facultad.'],
        'NO_ASISTIO_ESTUDIANTE' => ['OTRO', 'El estudiante no llegó a la sesión.'],
        'NO_ASISTIO_TUTOR' => ['OTRO', 'El tutor no llegó al lugar acordado.'],
    ];

    public function run(): void
    {
        $clave = env('DEMO_PASSWORD');
        if (! is_string($clave) || trim($clave) === '') {
            $this->command?->warn('Configure DEMO_PASSWORD antes de cargar los datos de prueba.');

            return;
        }
        if (! User::where('email', 'admin.isidro@demo.unicah.edu')->exists()) {
            $this->command?->warn('Primero cargue la demo: php artisan db:seed --class=DemoSeeder');

            return;
        }
        if (app()->isProduction() && ! $this->command?->option('force')
            && ! $this->command?->confirm('¿Desea cargar los datos de prueba en este entorno?')) {
            return;
        }

        // Semilla fija: el mismo día da siempre los mismos datos.
        mt_srand(20261205);

        DB::transaction(function () use ($clave): void {
            $this->limpiar();
            $admins = $this->porSede('admin');
            $estudiantes = $this->estudiantes($clave);
            $tutores = $this->tutores();

            $tutorias = $this->tutorias($tutores, $estudiantes);
            $this->detalles($tutorias, $admins);
            $this->avisos($admins);
            $this->sugerencias($estudiantes, $admins, $tutorias);
            $this->recalcularPerfiles();
        });

        $estudiantes = User::where('email', 'like', 'prueba%@demo.unicah.edu')->pluck('id');
        $this->command?->table(['Estado', 'Tutorías'], Tutoria::whereIn('estudiante_id', $estudiantes)
            ->select('estado', DB::raw('count(*) as total'))->groupBy('estado')->orderBy('estado')
            ->get()->map(fn ($fila) => [$fila->estado, $fila->total])->all());
        $this->command?->info('Estudiantes de prueba: prueba1.isidro@demo.unicah.edu a prueba8.rosa@demo.unicah.edu (clave: DEMO_PASSWORD).');
    }

    /** Borra lo que creó una corrida anterior. Los estudiantes se conservan y se actualizan. */
    private function limpiar(): void
    {
        $estudiantes = User::where('email', 'like', 'prueba%@demo.unicah.edu')->pluck('id');
        $tutorias = Tutoria::whereIn('estudiante_id', $estudiantes)->pluck('id');
        $evaluaciones = Evaluacion::whereIn('tutoria_id', $tutorias)->pluck('id');
        $citaciones = Citacion::whereIn('tutoria_id', $tutorias)->pluck('id');

        DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $estudiantes)->delete();
        foreach ($tutorias->chunk(200) as $ids) {
            DB::table('notifications')->whereIn('data->tutoria_id', $ids->values()->all())->delete();
        }
        foreach ($citaciones->chunk(200) as $ids) {
            DB::table('notifications')->whereIn('data->citacion_id', $ids->values()->all())->delete();
        }
        Bitacora::where(fn ($q) => $q->where('entidad', 'tutorias')->whereIn('entidad_id', $tutorias))
            ->orWhere(fn ($q) => $q->where('entidad', 'evaluaciones')->whereIn('entidad_id', $evaluaciones))
            ->orWhere(fn ($q) => $q->where('entidad', 'citaciones')->whereIn('entidad_id', $citaciones))
            ->delete();
        Citacion::whereIn('id', $citaciones)->delete();
        Sugerencia::whereIn('autor_id', $estudiantes)->delete();
        // Evaluaciones y reportes caen en cascada con la tutoría.
        Tutoria::whereIn('id', $tutorias)->delete();
    }

    /** @return array<string, User> */
    private function porSede(string $prefijo): array
    {
        $cuentas = [];
        foreach (self::SEDES as $sede) {
            $cuentas[$sede] = User::where('email', "$prefijo.$sede@demo.unicah.edu")->firstOrFail();
        }

        return $cuentas;
    }

    /**
     * 8 estudiantes por sede, con las carreras de los tutores de esa sede.
     *
     * @return array<string, Collection<int, User>>
     */
    private function estudiantes(string $clave): array
    {
        $porSede = [];
        $n = 0;
        foreach (self::SEDES as $sede) {
            $admin = User::where('email', "admin.$sede@demo.unicah.edu")->firstOrFail();
            $carreras = User::where('email', 'like', '%@demo.unicah.edu')->where('campus_id', $admin->campus_id)
                ->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))
                ->pluck('carrera_id')->unique()->values();

            $porSede[$sede] = collect();
            for ($i = 1; $i <= 8; $i++) {
                $correo = "prueba$i.$sede@demo.unicah.edu";
                $porSede[$sede]->push(User::updateOrCreate(['email' => $correo], [
                    'name' => self::NOMBRES[$n], 'password' => $clave,
                    'numero_cuenta' => User::where('email', $correo)->value('numero_cuenta') ?? $this->numeroLibre(),
                    'rol' => 'ESTUDIANTE', 'estado_cuenta' => 'APROBADA', 'activo' => true,
                    'email_verified_at' => now(), 'campus_id' => $admin->campus_id,
                    'carrera_id' => $carreras[$i % $carreras->count()], 'revision_solicitada_at' => null,
                ]));
                $n++;
            }
        }

        return $porSede;
    }

    private function numeroLibre(): string
    {
        $n = 0;
        do {
            $numero = sprintf('9910000%06d', ++$n);
        } while (User::where('numero_cuenta', $numero)->exists());

        return $numero;
    }

    /**
     * Tutores aprobados de la demo, por sede, con su horario y sus clases.
     *
     * @return array<string, \Illuminate\Database\Eloquent\Collection<int, User>>
     */
    private function tutores(): array
    {
        $porSede = [];
        foreach (self::SEDES as $sede) {
            $campusId = User::where('email', "admin.$sede@demo.unicah.edu")->value('campus_id');
            $porSede[$sede] = User::where('email', 'like', '%@demo.unicah.edu')->where('campus_id', $campusId)
                ->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))
                ->whereNotIn('email', array_map(fn ($a) => "$a@demo.unicah.edu", self::SIN_CARGA))
                ->with(['disponibilidad', 'materias'])->orderBy('id')->get();
        }

        return $porSede;
    }

    /**
     * Recorre los bloques semanales de cada tutor desde hace 90 días hasta dentro de 14.
     * Respeta los bloques ya ocupados (RN-06 y RN-07). Hoy se salta.
     *
     * @param  array<string, \Illuminate\Database\Eloquent\Collection<int, User>>  $tutores
     * @param  array<string, Collection<int, User>>  $estudiantes
     * @return Collection<int, Tutoria>
     */
    private function tutorias(array $tutores, array $estudiantes): Collection
    {
        $hoy = CarbonImmutable::today();
        $ocupadoTutor = [];
        $ocupadoEstudiante = [];
        foreach (Tutoria::whereIn('estado', ['CONFIRMADA', 'COMPLETADA'])->get(['tutor_id', 'estudiante_id', 'fecha', 'hora_inicio']) as $t) {
            $ocupadoTutor["{$t->tutor_id}|{$t->fecha->toDateString()}|{$t->hora_inicio}"] = true;
            $ocupadoEstudiante["{$t->estudiante_id}|{$t->fecha->toDateString()}|{$t->hora_inicio}"] = true;
        }

        $creadas = collect();
        foreach (self::SEDES as $sede) {
            foreach ($tutores[$sede] as $tutor) {
                for ($dias = -90; $dias <= 14; $dias++) {
                    if ($dias === 0) {
                        continue;
                    }
                    $fecha = $hoy->addDays($dias);
                    foreach ($tutor->disponibilidad->where('dia_semana', $fecha->isoWeekday()) as $bloque) {
                        if (mt_rand(1, 100) > ($dias < 0 ? 45 : 55)) {
                            continue;
                        }
                        $clave = "{$tutor->id}|{$fecha->toDateString()}|{$bloque->hora_inicio}";
                        $estado = $dias > 0 ? 'CONFIRMADA' : $this->estadoPasado();
                        $activa = in_array($estado, ['CONFIRMADA', 'COMPLETADA'], true);
                        if ($activa && isset($ocupadoTutor[$clave])) {
                            continue;
                        }
                        $estudiante = $estudiantes[$sede]->shuffle()->first(
                            fn (User $e) => ! $activa || ! isset($ocupadoEstudiante["{$e->id}|{$fecha->toDateString()}|{$bloque->hora_inicio}"])
                        );
                        if (! $estudiante) {
                            continue;
                        }
                        if ($activa) {
                            $ocupadoTutor[$clave] = true;
                            $ocupadoEstudiante["{$estudiante->id}|{$fecha->toDateString()}|{$bloque->hora_inicio}"] = true;
                        }

                        $tutoria = new Tutoria([
                            'tutor_id' => $tutor->id, 'estudiante_id' => $estudiante->id,
                            'materia_id' => $tutor->materias[mt_rand(0, $tutor->materias->count() - 1)]->id,
                            'tema' => self::TEMAS[mt_rand(0, count(self::TEMAS) - 1)],
                            'fecha' => $fecha->toDateString(), 'hora_inicio' => $bloque->hora_inicio,
                            'modalidad' => $bloque->modalidad,
                            'lugar_o_enlace' => $bloque->modalidad === 'VIRTUAL' ? 'https://meet.google.com/' : ($bloque->lugar_o_enlace ?? 'Biblioteca'),
                        ]);
                        $tutoria->forceFill([
                            'estado' => $estado,
                            'asistencia_confirmada_at' => $estado === 'COMPLETADA' ? $fecha->setTime($bloque->hora_inicio + 1, 0) : null,
                            'created_at' => $fecha->subDays(mt_rand(2, 10))->setTime(9, 0),
                        ])->save();
                        $creadas->push($tutoria);
                    }
                }
            }
        }

        return $creadas;
    }

    private function estadoPasado(): string
    {
        $tiro = mt_rand(1, array_sum(self::ESTADOS_PASADOS));
        foreach (self::ESTADOS_PASADOS as $estado => $peso) {
            if (($tiro -= $peso) <= 0) {
                return $estado;
            }
        }

        return 'COMPLETADA';
    }

    /**
     * Evaluaciones, reportes, citaciones, notificaciones y bitácora de cada tutoría.
     *
     * @param  Collection<int, Tutoria>  $tutorias
     * @param  array<string, User>  $admins
     */
    private function detalles(Collection $tutorias, array $admins): void
    {
        $adminPorCampus = collect($admins)->keyBy('campus_id');

        foreach ($tutorias as $tutoria) {
            $tutoria->loadMissing(['estudiante', 'tutor', 'materia']);
            $estudiante = $tutoria->estudiante;
            $tutor = $tutoria->tutor;
            $admin = $adminPorCampus[$estudiante->campus_id];
            $antigua = $tutoria->fecha->lt(today()->subDays(14));
            $this->evento($estudiante, 'TUTORIA_RESERVADA', 'tutorias', $tutoria->id);

            switch ($tutoria->estado) {
                case 'CONFIRMADA':
                    $this->notificar($tutor, TutoriaReservada::class, [
                        'tutoria_id' => $tutoria->id, 'titulo' => 'Nueva tutoría reservada',
                        'mensaje' => "{$estudiante->name} reservó una tutoría de {$tutoria->materia->nombre}.",
                        'fecha' => $tutoria->fecha->format('Y-m-d'), 'hora_inicio' => $tutoria->hora_inicio,
                    ], mt_rand(0, 1) === 1);
                    break;

                case 'COMPLETADA':
                    $this->evento($estudiante, 'ASISTENCIA_CONFIRMADA', 'tutorias', $tutoria->id);
                    if (mt_rand(1, 100) <= 75) {
                        $nota = [5, 5, 5, 4, 4, 4, 4, 3, 3, 2][mt_rand(0, 9)];
                        $comentarios = self::COMENTARIOS[$nota];
                        $evaluacion = Evaluacion::create([
                            'tutoria_id' => $tutoria->id, 'estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id,
                            'puntuacion' => $nota, 'comentario' => $comentarios[mt_rand(0, count($comentarios) - 1)],
                        ]);
                        $this->evento($estudiante, 'TUTORIA_CALIFICADA', 'evaluaciones', $evaluacion->id);
                    }
                    break;

                case 'SIN_CONFIRMAR':
                    $this->noRealizada($tutoria, null, null, $antigua ? $admin : null);
                    break;

                default:
                    $reporta = in_array($tutoria->estado, ['CANCELADA_TUTOR', 'NO_ASISTIO_ESTUDIANTE'], true) ? $tutor : $estudiante;
                    $this->noRealizada($tutoria, $reporta, self::MOTIVOS[$tutoria->estado], $antigua ? $admin : null);
                    $this->evento($reporta, str_starts_with($tutoria->estado, 'CANCELADA') ? 'TUTORIA_CANCELADA' : 'INASISTENCIA_REPORTADA',
                        'tutorias', $tutoria->id, ! $antigua && str_starts_with($tutoria->estado, 'NO_ASISTIO'));

                    if (str_starts_with($tutoria->estado, 'CANCELADA')) {
                        $contraparte = $reporta->is($tutor) ? $estudiante : $tutor;
                        $this->notificar($contraparte, TutoriaCancelada::class, [
                            'tutoria_id' => $tutoria->id, 'titulo' => 'Tutoría cancelada',
                            'mensaje' => "Se canceló la tutoría de {$tutoria->materia->nombre}.",
                            'fecha' => $tutoria->fecha->format('Y-m-d'), 'hora_inicio' => $tutoria->hora_inicio,
                        ], true);
                    }
                    if ($tutoria->estado === 'NO_ASISTIO_TUTOR') {
                        $citacion = Citacion::create([
                            'admin_id' => $admin->id, 'user_id' => $tutor->id, 'tutoria_id' => $tutoria->id,
                            'mensaje' => 'Pase por Bienestar Estudiantil para conversar sobre la tutoría a la que no asistió.',
                            'fecha_cita' => $tutoria->fecha->copy()->addDays(5)->setTime(10, 0),
                        ]);
                        if ($antigua) {
                            $citacion->forceFill(['enterado_at' => $tutoria->fecha->copy()->addDays(2)->setTime(8, 0)])->save();
                        }
                        $this->evento($admin, 'CITACION_CREADA', 'citaciones', $citacion->id);
                        $this->notificar($tutor, CitacionRecibida::class, [
                            'citacion_id' => $citacion->id, 'titulo' => 'Tiene una citación',
                            'mensaje' => $citacion->mensaje, 'fecha_cita' => $citacion->fecha_cita?->toIso8601String(),
                        ], $antigua);
                    }
            }
        }
    }

    /** @param  array{0: string, 1: string}|null  $motivo */
    private function noRealizada(Tutoria $tutoria, ?User $reporta, ?array $motivo, ?User $revisor): void
    {
        $registro = new TutoriaNoRealizada([
            'tutoria_id' => $tutoria->id, 'tipo' => $tutoria->estado,
        ]);
        $registro->forceFill([
            'reportado_por' => $reporta?->id,
            'categoria_motivo' => $motivo[0] ?? null,
            'motivo_para_admin' => $motivo[1] ?? null,
            'motivo_para_contraparte' => $motivo ? 'Disculpe el inconveniente.' : null,
            'revisado_at' => $revisor ? $tutoria->fecha->copy()->addDays(3)->setTime(9, 0) : null,
            'revisado_por' => $revisor?->id,
        ])->save();
    }

    /** @param  array<string, mixed>  $datos */
    private function notificar(User $usuario, string $tipo, array $datos, bool $leida): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(), 'type' => $tipo,
            'notifiable_type' => User::class, 'notifiable_id' => $usuario->id,
            'data' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            'read_at' => $leida ? now() : null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** @param  array<string, User>  $admins */
    private function avisos(array $admins): void
    {
        foreach ([
            ['isidro', 'TODOS', 'Semana de exámenes parciales', 'Recuerde reservar sus tutorías con anticipación durante la semana de parciales.'],
            ['isidro', 'TUTORES', 'Reunión de tutores', 'Se convoca a todos los tutores a una reunión el viernes a las 10:00 en el aula magna.'],
            ['pedro', 'ESTUDIANTES', 'Nuevas clases disponibles', 'Ya puede reservar tutorías de Contabilidad e Inglés en su campus.'],
            ['sagrado', 'TODOS', 'Cambio de horario de la biblioteca', 'La biblioteca atenderá de 7:00 a 19:00 durante este mes.'],
            ['rosa', 'TUTORES', 'Registre su asistencia', 'Confirme la asistencia al terminar cada tutoría para que cuente en sus horas.'],
        ] as [$sede, $destinatarios, $titulo, $mensaje]) {
            Aviso::updateOrCreate(['titulo' => $titulo], [
                'admin_id' => $admins[$sede]->id, 'destinatarios' => $destinatarios, 'mensaje' => $mensaje, 'enviar_correo' => false,
            ]);
        }
    }

    /**
     * Sugerencias y quejas en los tres estados del buzón.
     *
     * @param  array<string, Collection<int, User>>  $estudiantes
     * @param  array<string, User>  $admins
     * @param  Collection<int, Tutoria>  $tutorias
     */
    private function sugerencias(array $estudiantes, array $admins, Collection $tutorias): void
    {
        $sinTutor = $tutorias->firstWhere('estado', 'NO_ASISTIO_TUTOR');
        foreach ([
            ['isidro', 0, 'SUGERENCIA', 'SOBRE_EL_SISTEMA', 'Recordatorio por correo', 'Sería útil un correo el día anterior a cada tutoría.', 'ABIERTA', null, null],
            ['isidro', 1, 'SUGERENCIA', 'OTRO', 'Más horarios en la tarde', 'Hay pocos bloques después de las 16:00.', 'EN_REVISION', null, null],
            ['pedro', 0, 'QUEJA', 'SOBRE_TUTOR', 'Tutor ausente', 'El tutor no llegó y no avisó.', 'CERRADA', 'Se citó al tutor y se tomaron medidas. Gracias por avisar.', $sinTutor],
            ['sagrado', 0, 'SUGERENCIA', 'SOBRE_EL_SISTEMA', 'Modo oscuro en la aplicación', 'La aplicación sería más cómoda de noche con un modo oscuro.', 'CERRADA', 'Gracias. Lo consideraremos en una próxima versión.', null],
            ['rosa', 0, 'QUEJA', 'SOBRE_ESTUDIANTE', 'Estudiante sin preparar', 'El estudiante llegó sin el material de la clase.', 'ABIERTA', null, null],
        ] as [$sede, $i, $tipo, $categoria, $asunto, $descripcion, $estado, $respuesta, $tutoria]) {
            $autor = $estudiantes[$sede][$i];
            $sugerencia = Sugerencia::create([
                'autor_id' => $autor->id, 'campus_id' => $autor->campus_id, 'tipo' => $tipo, 'categoria' => $categoria,
                'asunto' => $asunto, 'descripcion' => $descripcion, 'tutoria_id' => $tutoria?->id,
            ]);
            $sugerencia->forceFill([
                'estado' => $estado, 'respuesta' => $respuesta,
                'atendida_por' => $estado === 'CERRADA' ? $admins[$sede]->id : null,
                'atendida_at' => $estado === 'CERRADA' ? now()->subDays(2) : null,
            ])->save();
        }
    }

    /** Deja el promedio, el total de calificaciones y las cumplidas iguales a los datos reales. */
    private function recalcularPerfiles(): void
    {
        foreach (PerfilTutor::where('estado', 'APROBADO')->get() as $perfil) {
            $evaluaciones = Evaluacion::where('tutor_id', $perfil->user_id);
            $total = (clone $evaluaciones)->count();
            $perfil->forceFill([
                'total_calificaciones' => $total,
                'promedio_calificacion' => $total > 0 ? round((float) $evaluaciones->avg('puntuacion'), 2) : null,
                'total_cumplidas' => Tutoria::where(['tutor_id' => $perfil->user_id, 'estado' => 'COMPLETADA'])->count(),
            ])->save();
        }
    }

    private function evento(User $actor, string $tipo, string $entidad, int $id, bool $atencion = false): void
    {
        Bitacora::create([
            'actor_id' => $actor->id, 'tipo_evento' => $tipo, 'entidad' => $entidad, 'entidad_id' => $id,
            'detalle' => 'Actividad de prueba.', 'requiere_atencion' => $atencion,
        ]);
    }
}
