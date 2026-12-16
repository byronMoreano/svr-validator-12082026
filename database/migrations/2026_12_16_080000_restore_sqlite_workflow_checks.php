<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // SQLite pierde los CHECK de columna al reconstruir tablas para añadir claves foráneas.
    private const RULES = [
        'questions' => ['status', [
            'borrador', 'en_validacion_ai', 'revisado_por_ai', 'error_validacion_ai',
            'en_revision_humana', 'necesita_correccion', 'aprobado', 'en_validacion_comparativa',
            'revisado_comparativo', 'fallo_comparativo', 'rechazado', 'activo',
            'pendiente_de_revision', 'rechazado_permanentemente',
        ]],
        'validations' => ['status', ['pendiente', 'completado', 'failed']],
        'users' => ['role', [
            'autor', 'validador', 'administrador', 'tester', 'tecnico', 'jefe_carrera',
            'operador_gemini', 'operador_chatgpt', 'lector_global',
        ]],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::RULES as $table => [$column, $values]) {
            $list = implode(', ', array_map(fn ($v) => DB::getPdo()->quote($v), $values));
            foreach (['insert', 'update'] as $event) {
                $name = "{$table}_{$column}_check_{$event}";
                DB::statement("CREATE TRIGGER {$name} BEFORE {$event} ON {$table}
                    WHEN NEW.{$column} NOT IN ({$list})
                    BEGIN SELECT RAISE(ABORT, '{$name}'); END");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::RULES as $table => [$column]) {
            foreach (['insert', 'update'] as $event) {
                DB::statement("DROP TRIGGER IF EXISTS {$table}_{$column}_check_{$event}");
            }
        }
    }
};
