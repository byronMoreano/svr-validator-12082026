<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class QueueActivity
{
    public function queues(): array
    {
        $names = explode(',', config('svr_worker.queues'));
        $names[] = config('queue.connections.database.queue', 'default');
        try {
            $names[] = app(ParameterService::class)->string('ai.queue', 'high');
        } catch (Throwable) {
            // La tabla de parámetros puede faltar durante la instalación.
        }
        return array_values(array_unique(array_filter(array_map('trim', $names), 'strlen')));
    }

    public function lock()
    {
        $file = fopen(storage_path('framework/svr-worker.lock'), 'c+');
        if (!$file) {
            throw new \RuntimeException('No se pudo abrir el bloqueo del trabajador.');
        }
        if (flock($file, LOCK_EX | LOCK_NB)) {
            return $file;
        }
        fclose($file);
        return null;
    }

    public function running(): bool
    {
        $file = $this->lock();
        if (!$file) {
            return true;
        }
        fclose($file);
        return false;
    }

    public function status(): array
    {
        $now = time();
        $cutoff = $now - (int) config('queue.connections.database.retry_after');
        $stats = DB::connection(config('queue.connections.database.connection'))
            ->table(config('queue.connections.database.table'))
            ->whereIn('queue', $this->queues())
            ->selectRaw('COUNT(*) AS total,
                MIN(CASE WHEN reserved_at IS NULL THEN available_at ELSE NULL END) AS next_due,
                COUNT(CASE WHEN reserved_at <= ? THEN 1 END) AS expired,
                COUNT(CASE WHEN reserved_at > ? THEN 1 END) AS busy', [$cutoff, $cutoff])
            ->first();

        $running = $this->running();
        $due = $stats->next_due === null ? null : (int) $stats->next_due;
        $state = match (true) {
            (int) $stats->expired > 0 => 'expired',
            (int) $stats->busy > 0 => $running ? 'busy' : 'reserved',
            $running => 'active',
            $due !== null && $due <= $now - 75 => 'stalled',
            $due !== null && $due <= $now => 'pending',
            $due !== null => 'delayed',
            default => 'idle',
        };

        return ['state' => $state, 'total' => (int) $stats->total];
    }
}
