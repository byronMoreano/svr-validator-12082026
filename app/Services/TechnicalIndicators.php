<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TechnicalIndicators
{
    public const ERROR_STATUSES = ['error_validacion_ai', 'fallo_comparativo'];

    public const LABELS = [
        'technical_incidents' => 'Incidencias técnicas',
        'questions_with_errors' => 'Preguntas con error IA',
        'questions_processing_ai' => 'Procesando IA',
        'queued_jobs' => 'Jobs pendientes',
        'running_jobs' => 'Jobs en ejecución',
        'failed_jobs' => 'Jobs fallidos',
        'validation_failures' => 'Fallos registrados',
    ];

    public static function records(string $filter): Builder
    {
        $questions = Question::query()->toBase()
            ->selectRaw("'Pregunta' as tipo, id, code as referencia, status as detalle");

        switch ($filter) {
            case 'technical_incidents':
                return self::records('questions_with_errors')->unionAll(self::records('failed_jobs'));
            case 'questions_with_errors':
                return $questions->whereIn('status', self::ERROR_STATUSES);
            case 'questions_processing_ai':
                return $questions->whereIn('status', ['en_validacion_ai', 'en_validacion_comparativa']);
            case 'queued_jobs':
            case 'running_jobs':
                if (Schema::hasTable('jobs')) {
                    $jobs = DB::table('jobs')->selectRaw(
                        "'Trabajo' as tipo, id, queue as referencia, cast(attempts as varchar) as detalle"
                    );
                    return $filter === 'queued_jobs'
                        ? $jobs->whereNull('reserved_at')
                        : $jobs->whereNotNull('reserved_at');
                }
                break;
            case 'failed_jobs':
                if (Schema::hasTable('failed_jobs')) {
                    return DB::table('failed_jobs')->selectRaw(
                        "'Trabajo fallido' as tipo, id, queue as referencia, cast(failed_at as varchar) as detalle"
                    );
                }
                break;
            case 'validation_failures':
                if (Schema::hasColumn('validations', 'failure_reason')) {
                    return DB::table('validations as v')
                        ->leftJoin('questions as q', 'q.id', '=', 'v.question_id')
                        ->whereNotNull('v.failure_reason')->where('v.failure_reason', '<>', '')
                        ->selectRaw("'Validación' as tipo, v.id, q.code as referencia, v.failure_reason as detalle");
                }
                break;
            default:
                abort(404);
        }

        return $questions->whereRaw('1 = 0');
    }
}
