<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AiProfiles
{
    public const ENGINES = ['operador_gemini' => 'gemini', 'operador_chatgpt' => 'chatgpt'];
    public const READER = 'lector_global';

    public static function catalogRole(string $role): bool
    {
        return $role === self::READER || isset(self::ENGINES[$role]);
    }

    public function __construct(private readonly ParameterService $parameters) {}

    public function account(string $engine): User
    {
        $engine = strtolower(trim($engine));
        $role = array_search($engine, self::ENGINES, true);
        if ($role === false) {
            throw new RuntimeException('Motor sin cuenta técnica específica: '.$engine);
        }

        $email = trim((string) $this->parameters->string("ai.{$engine}.validator_email", "ai_{$engine}@example.com"));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Correo de operador inválido para '.$engine);
        }
        $user = User::query()->firstOrCreate(['email' => $email], fn () => [
            'role' => $role, 'name' => 'IA '.ucfirst($engine),
            'password' => Hash::make(Str::random(64)), 'activo' => true,
        ]);
        if ($user->role !== $role || !$user->activo) {
            throw new RuntimeException('Verifique el rol y el estado de la cuenta operadora de '.$engine);
        }

        return $user;
    }
}
