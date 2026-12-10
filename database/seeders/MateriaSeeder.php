<?php

namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Materia;
use Illuminate\Database\Seeder;

class MateriaSeeder extends Seeder
{
    /**
     * Clases generales (sin carrera): las ven los estudiantes de todas las carreras.
     * Son las de formación básica que se repetían en varios planes.
     */
    private const GENERALES = [
        'Español', 'Matemáticas', 'Precálculo', 'Cálculo I', 'Física I',
        'Química', 'Biología', 'Estadística I', 'Contabilidad I', 'Filosofía',
        'Sociología',
    ];

    /**
     * Carrera => clases propias, en orden del plan de estudio.
     * Solo clases teóricas o de ejercicios en las que se puede dar tutoría. De cada serie
     * (Física I, II, III...) queda solo la primera. No entran prácticas, internados,
     * laboratorios, talleres, estudios de diseño, clases clínicas, electivas, seminarios,
     * clases institucionales (ética, calidad, doctrina) ni especializaciones de último año.
     */
    private const POR_CARRERA = [
        'Administración de Empresas' => [
            'Administración I', 'Matemática Financiera', 'Contabilidad Administrativa', 'Microeconomía', 'Macroeconomía',
            'Métodos Cuantitativos para la Toma de Decisiones', 'Administración Financiera I', 'Formulación y Evaluación de Proyectos',
        ],
        'Finanzas' => [
            'Contabilidad Administrativa I', 'Matemática Financiera', 'Microeconomía', 'Administración Financiera I', 'Presupuesto',
            'Macroeconomía', 'Formulación, Análisis e Interpretación Financiera', 'Ingeniería Financiera', 'Formulación y Evaluación de Proyectos',
        ],
        'Arquitectura' => [
            'Teoría de la Arquitectura I', 'Geometría Descriptiva I', 'Estática', 'Topografía', 'Resistencia de Materiales',
            'Historia de la Arquitectura I', 'Análisis Estructural I',
        ],
        'Ingeniería Civil' => [
            'Estática', 'Dinámica', 'Álgebra Lineal', 'Topografía', 'Mecánica de Sólidos I',
            'Mecánica de Fluidos', 'Análisis Estructural I', 'Ecuaciones Diferenciales', 'Hidrología', 'Mecánica de Suelos',
            'Ingeniería Económica',
        ],
        'Ingeniería en Ciencias de la Computación' => [
            'Fundamentos y Lógica de Programación', 'Programación Estructurada I', 'Estructuras Discretas', 'Base de Datos I', 'Principios de Electrónica',
            'Redes I', 'Circuitos Lógicos', 'Análisis y Diseño de Sistemas', 'Sistemas Operativos I', 'Programación Móvil I',
            'Desarrollo de Portales Web I',
        ],
        'Ingeniería Industrial' => [
            'Álgebra Lineal', 'Investigación de Operaciones I', 'Ecuaciones Diferenciales', 'Ingeniería de Métodos I', 'Contabilidad de Costos para Ing. Industrial',
            'Estática', 'Mecánica de Sólidos I', 'Algoritmos y Lenguajes de Programación', 'Simulación de Procesos', 'Control Estadístico de la Calidad',
            'Ingeniería Económica',
        ],
        'Derecho' => [
            'Introducción al Estudio del Derecho', 'Teoría General del Proceso', 'Derecho Romano', 'Derecho Penal I', 'Derecho Civil I',
            'Derecho del Trabajo y Seguridad Social I', 'Derecho Procesal Civil I', 'Derecho Constitucional', 'Derecho Administrativo I', 'Lógica y Argumentación Jurídica',
            'Derecho Tributario', 'Derecho Internacional Público', 'Derecho Mercantil I',
        ],
        'Enfermería' => [
            'Fundamentos de Enfermería', 'Bioestadística', 'Histología para Enfermería', 'Anatomía General', 'Microbiología para Enfermería',
            'Parasitología para Enfermería', 'Fisiología para Enfermería', 'Epidemiología', 'Nutrición y Dietética', 'Fisiopatología para Enfermería',
            'Farmacología para Enfermería',
        ],
        'Psicología' => [
            'Introducción a la Psicología', 'Teorías de la Personalidad I', 'Psicofisiología I', 'Psicología del Desarrollo del Niño', 'Métodos y Técnicas de Investigación Psicológica',
            'Psicometría I', 'Psicología Social I', 'Psicopatología I', 'Psicología del Aprendizaje',
        ],
    ];

    public function run(): void
    {
        foreach (self::GENERALES as $nombre) {
            Materia::firstOrCreate(['nombre' => $nombre, 'carrera_id' => null]);
        }

        foreach (self::POR_CARRERA as $nombreCarrera => $materias) {
            $carrera = Carrera::where('nombre', $nombreCarrera)->firstOrFail();

            foreach ($materias as $nombre) {
                Materia::firstOrCreate(['nombre' => $nombre, 'carrera_id' => $carrera->id]);
            }
        }
    }
}
