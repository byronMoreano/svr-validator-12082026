<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // PostgreSQL executes this migration in a transaction.
            DB::statement('LOCK TABLE users IN ACCESS EXCLUSIVE MODE');
            $existing = DB::selectOne("SELECT pg_get_expr(conbin, conrelid) AS predicate
                FROM pg_constraint WHERE conrelid = 'users'::regclass
                AND conname = 'users_role_check' AND contype = 'c'");
            if ($existing) {
                DB::statement("ALTER TABLE users DROP CONSTRAINT users_role_check,
                    ADD CONSTRAINT users_role_check CHECK (({$existing->predicate})
                    OR role IN ('operador_gemini', 'operador_chatgpt', 'lector_global'))");
            }
        }

        foreach ([
            'ai_gemini@example.com' => 'operador_gemini',
            'ai_chatgpt@example.com' => 'operador_chatgpt',
            'ai@svr.com' => 'lector_global',
        ] as $email => $role) {
            $account = DB::table('users')->where('email', $email);
            $current = $account->value('role');
            if ($current === null) {
                DB::table('users')->insert([
                    'email' => $email, 'name' => $role, 'role' => $role,
                    'password' => Hash::make(Str::random(64)),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            } elseif ($current === 'validador') {
                $account->update(['role' => $role]);
            } elseif ($current !== $role) {
                throw new RuntimeException("Rol inesperado para {$email}. Verifique la cuenta.");
            }
        }
        $byron = DB::table('users')->where('email', 'byron.moreano@gmail.com')->value('role');
        if ($byron !== null && $byron !== 'validador') {
            throw new RuntimeException('Byron debe conservar el rol validador. Verifique la cuenta.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('La reversión de estos permisos requiere una migración explícita para preservar cuentas e historial.');
    }
};
