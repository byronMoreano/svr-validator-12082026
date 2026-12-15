<?php

namespace App\Console\Commands;

use App\Services\QueueActivity;
use App\Services\WindowsQueueTask;
use Illuminate\Console\Command;
use Throwable;

class RunSvrQueue extends Command
{
    protected $signature = 'svr:cola {--instalar : Registrar e iniciar la tarea de Windows} {--estado : Consultar sin procesar}';
    protected $description = 'Procesa la cola de SVR hasta que no haya trabajos disponibles';

    public function handle(QueueActivity $activity, WindowsQueueTask $task): int
    {
        if ($this->option('estado')) {
            $this->line($task->name().' '.json_encode($activity->status()));
            return self::SUCCESS;
        }
        if ($this->option('instalar')) {
            try {
                $task->start();
                $this->info('Inicio solicitado a Windows para '.$task->name());
                return self::SUCCESS;
            } catch (Throwable $error) {
                $this->error($error->getMessage());
                return self::FAILURE;
            }
        }
        if (!config('svr_worker.enabled') || app()->isDownForMaintenance()) {
            return self::SUCCESS;
        }
        if ((int) config('queue.connections.database.retry_after') <= 600) {
            $this->error('Configure DB_QUEUE_RETRY_AFTER=660.');
            return self::FAILURE;
        }
        if (in_array($activity->status()['state'], ['idle', 'delayed'], true)) {
            return self::SUCCESS;
        }
        $lock = $activity->lock();
        if (!$lock) {
            return self::SUCCESS;
        }
        try {
            return $this->call('queue:work', [
                'connection' => 'database',
                '--queue' => implode(',', $activity->queues()),
                '--timeout' => 600,
                '--sleep' => 0,
                '--stop-when-empty' => true,
            ]);
        } finally {
            fclose($lock);
        }
    }
}
