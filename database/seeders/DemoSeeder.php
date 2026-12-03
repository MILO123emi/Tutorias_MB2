<?php

namespace Database\Seeders;

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\Citacion;
use App\Models\Disponibilidad;
use App\Models\Evaluacion;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\SolicitudEdicionPerfil;
use App\Models\SolicitudFoto;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use App\Models\ValidacionCuenta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $clave = env('DEMO_PASSWORD');
        if (! is_string($clave) || trim($clave) === '') {
            $this->command?->warn('Configure DEMO_PASSWORD antes de cargar los datos de demostración.');

            return;
        }

        $catalogo = require __DIR__.'/campus.php';
        $local = Campus::where('nombre', 'San Isidro')->first();
        $otro = Campus::where('nombre', $catalogo[1]['nombre'])->first();
        $materia = Materia::whereHas('carrera')->orderBy('id')->first();
        if (! $local || ! $otro || ! $materia) {
            $this->command?->warn('Primero ejecute DatabaseSeeder para cargar campus, carreras y materias.');

            return;
        }

        if (app()->isProduction() && ! $this->command?->option('force')
            && ! $this->command?->confirm('¿Querés cargar cuentas de demostración en este entorno?')) {
            return;
        }

        $disco = Storage::disk('public');
        $archivo = 'fotos/demo-cuenta.png';
        $contenido = file_get_contents(public_path('apple-touch-icon.png'));
        if ($contenido === false || ! $disco->put($archivo, $contenido)) {
            throw new RuntimeException('No se pudo guardar la imagen de demostración.');
        }

        DB::transaction(function () use ($clave, $local, $otro, $materia, $disco, $archivo): void {
            $this->callWith(TutoresPruebaSeeder::class, ['claveDemo' => $clave]);
            foreach ([[$local, 'isidro', 10, 6, 3], [$otro, 'pedro', 40, 3, 2]] as [$campus, $sede, $numero, $aprobados, $pendientes]) {
                $cuenta = fn (string $alias, string $nombre, int $indice, array $datos = []) => $this->cuenta(
                    "$alias.$sede", $nombre, $numero + $indice, $campus, $materia, $clave, $datos,
                );

                $nombreAdmin = $sede === 'isidro' ? 'Marta Carolina Izaguirre' : 'Óscar Manuel Sierra';
                $nombreValidador = $sede === 'isidro' ? 'Mariela Sofía Pineda' : 'Andrea Lucila Ponce';
                $admin = $cuenta('admin', $nombreAdmin, 0, ['rol' => 'ADMIN']);
                $validador = $cuenta('validador', $nombreValidador, 1, ['rol' => 'VALIDADOR']);
                $this->evento($admin, 'VALIDADOR_CREADO', 'users', $validador->id);

                $estudiantes = [];
                foreach (array_slice(['Andrea Reyes', 'Bruno Flores', 'Camila Mejía', 'Diego López', 'Elena Paz', 'Fabián Cruz'], 0, $aprobados) as $i => $nombre) {
                    $estudiantes[] = $cuenta('estudiante'.($i + 1), $nombre, 2 + $i);
                }

                for ($i = 1; $i <= $pendientes; $i++) {
                    $pendiente = $cuenta('pendiente'.$i, ['Gabriela Isabel Membreño', 'Héctor Alejandro Cáceres', 'Noelia Fernanda Barahona'][$i - 1], 8 + $i, [
                        'estado_cuenta' => 'PENDIENTE',
                        'revision_solicitada_at' => now()->subDays($i),
                        'foto_url' => $disco->url($archivo),
                    ]);
                    $this->evento($pendiente, 'CUENTA_SOLICITADA', 'users', $pendiente->id, true);
                }

                $postulante = $estudiantes[0];
                $perfil = PerfilTutor::updateOrCreate(['user_id' => $postulante->id], [
                    'estado' => 'PENDIENTE',
                    'bio' => 'Quiero ayudar a estudiantes de mi carrera.',
                ]);
                $postulante->materias()->sync([$materia->id]);
                $this->evento($postulante, 'TUTOR_POSTULADO', 'perfil_tutor', $perfil->id, true);

                if ($sede === 'pedro') {
                    foreach (['Lucía Aguilar', 'Mario Rivera'] as $i => $nombre) {
                        $tutor = $cuenta('tutor'.($i + 1), $nombre, 15 + $i);
                        $perfil = PerfilTutor::updateOrCreate(['user_id' => $tutor->id], [
                            'estado' => 'APROBADO', 'bio' => 'Doy tutorías de mi carrera.',
                            'fecha_aprobacion' => now(), 'aprobado_por' => $admin->id,
                        ]);
                        $tutor->materias()->sync([$materia->id]);
                        Disponibilidad::updateOrCreate(
                            ['tutor_id' => $tutor->id, 'dia_semana' => 3, 'hora_inicio' => 14],
                            ['modalidad' => 'PRESENCIAL', 'lugar_o_enlace' => 'Biblioteca'],
                        );
                        $this->evento($admin, 'TUTOR_APROBADO', 'perfil_tutor', $perfil->id);
                    }

                    $this->tutoriaComparacion($estudiantes[1]);

                    continue;
                }

                $cuenta('rectora', 'Claudia Marisol Amador', 12, ['rol' => 'ADMIN']);
                $rechazada = $cuenta('rechazada', 'Sofía Alejandra Zúñiga', 13, ['estado_cuenta' => 'RECHAZADA']);
                ValidacionCuenta::updateOrCreate(
                    ['user_id' => $rechazada->id, 'resultado' => 'RECHAZADA'],
                    ['categoria_motivo' => 'FOTO', 'motivo' => 'Suba una foto donde se vea su rostro.', 'revisado_por' => $validador->id],
                );
                $this->evento($validador, 'CUENTA_RECHAZADA', 'users', $rechazada->id);

                $foto = SolicitudFoto::updateOrCreate(
                    ['user_id' => $estudiantes[1]->id],
                    ['foto_nueva_url' => $disco->url($archivo), 'estado' => 'PENDIENTE', 'revisado_por' => null, 'motivo_rechazo' => null],
                );
                $this->evento($estudiantes[1], 'FOTO_SOLICITADA', 'solicitudes_foto', $foto->id, true);

                $cuenta('validador.inactivo', 'Tomás Enrique Valladares', 14, ['rol' => 'VALIDADOR', 'activo' => false]);
                $cuenta('admin.inactivo', 'Rolando José Matamoros', 15, ['rol' => 'ADMIN', 'activo' => false]);

                $edicion = SolicitudEdicionPerfil::updateOrCreate(
                    ['user_id' => $estudiantes[1]->id, 'estado' => 'PENDIENTE'],
                    ['campus_id' => $campus->id, 'motivo' => 'Mi número de cuenta quedó con un dígito equivocado.', 'cambios' => [
                        'numero_cuenta' => ['antes' => $estudiantes[1]->numero_cuenta, 'despues' => '9900000000099'],
                    ]],
                );
                $this->evento($estudiantes[1], 'EDICION_PERFIL_SOLICITADA', 'solicitudes_edicion_perfil', $edicion->id, true);

                $this->tutorias($estudiantes[1], $admin);
                $this->tutoriasPruebaAsistencia($admin);
            }
        });

        $this->command?->table(['Correo', 'Rol'], User::where('email', 'like', '%@demo.unicah.edu')
            ->with('perfilTutor')->orderBy('email')->get()
            ->map(fn (User $user) => [$user->email, match (true) {
                $user->esValidador() => 'VALIDADOR',
                $user->esTutorAprobado() => 'TUTOR',
                default => $user->rol,
            }])->all());
    }

    private function cuenta(string $alias, string $nombre, int $numero, Campus $campus, Materia $materia, string $clave, array $datos): User
    {
        return User::updateOrCreate(['email' => "$alias@demo.unicah.edu"], $datos + [
            'name' => $nombre, 'password' => $clave, 'numero_cuenta' => sprintf('990000000%04d', $numero),
            'rol' => 'ESTUDIANTE', 'estado_cuenta' => 'APROBADA',
            'activo' => true, 'email_verified_at' => now(), 'campus_id' => $campus->id,
            'carrera_id' => $materia->carrera_id, 'revision_solicitada_at' => null,
        ]);
    }

    private function tutorias(User $estudiante, User $admin): void
    {
        $tutor = User::where('email', 'ana.martinez@demo.unicah.edu')->firstOrFail();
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
            if (in_array($estado, ['CANCELADA_ESTUDIANTE', 'NO_ASISTIO_TUTOR'], true)) {
                $inasistencia = $estado === 'NO_ASISTIO_TUTOR';
                TutoriaNoRealizada::updateOrCreate(['tutoria_id' => $tutoria->id], [
                    'tipo' => $estado, 'reportado_por' => $estudiante->id,
                    'motivo_para_admin' => $inasistencia ? 'El tutor no llegó al lugar acordado.' : 'Choque con otra actividad académica.',
                    'revisado_at' => null, 'revisado_por' => null,
                ]);
                $this->evento($estudiante, $inasistencia ? 'INASISTENCIA_REPORTADA' : 'TUTORIA_CANCELADA', 'tutorias', $tutoria->id, $inasistencia);
                if ($inasistencia) {
                    $citacion = Citacion::updateOrCreate(['tutoria_id' => $tutoria->id, 'admin_id' => $admin->id], [
                        'user_id' => $tutor->id, 'mensaje' => 'Pase por Bienestar Estudiantil para conversar sobre la tutoría.',
                        'fecha_cita' => now()->addDays(3)->setTime(10, 0),
                    ]);
                    $this->evento($admin, 'CITACION_CREADA', 'citaciones', $citacion->id);
                }
            }
        }
    }

    private function tutoriasPruebaAsistencia(User $admin): void
    {
        $estudiante = User::where('email', 'estudiante1.isidro@demo.unicah.edu')->firstOrFail();
        $estudianteInasistencia = User::where('email', 'estudiante2.isidro@demo.unicah.edu')->firstOrFail();
        $tutorConfirmacion = User::where('email', 'carlos.reyes@demo.unicah.edu')->firstOrFail();
        $tutoraInasistencia = User::where('email', 'ana.martinez@demo.unicah.edu')->firstOrFail();
        $inicio = now()->subMinutes(30)->startOfHour();
        $hora = max(7, min(20, $inicio->hour));

        foreach ([
            [$estudiante, $tutorConfirmacion, 'Confirmar asistencia de demostración'],
            [$estudianteInasistencia, $tutoraInasistencia, 'Reportar inasistencia de demostración'],
        ] as [$persona, $tutor, $tema]) {
            $materia = $tutor->materias()->orderBy('materias.id')->firstOrFail();
            Tutoria::updateOrCreate(['estudiante_id' => $persona->id, 'tema' => $tema], [
                'tutor_id' => $tutor->id, 'materia_id' => $materia->id, 'fecha' => today()->toDateString(),
                'hora_inicio' => $hora, 'modalidad' => 'PRESENCIAL', 'lugar_o_enlace' => 'Biblioteca',
                'estado' => 'CONFIRMADA', 'asistencia_confirmada_at' => null,
            ]);
        }
    }

    private function tutoriaComparacion(User $estudiante): void
    {
        $tutor = User::where('email', 'tutor1.pedro@demo.unicah.edu')->firstOrFail();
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
            'puntuacion' => 4,
            'comentario' => 'Explicó con ejemplos sencillos.',
        ]);
        $this->evento($estudiante, 'ASISTENCIA_CONFIRMADA', 'tutorias', $tutoria->id);
        $this->evento($estudiante, 'TUTORIA_CALIFICADA', 'evaluaciones', $evaluacion->id);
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
