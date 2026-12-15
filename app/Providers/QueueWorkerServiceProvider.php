<?php

namespace App\Providers;

use App\Services\QueueActivity;
use App\Services\WindowsQueueTask;
use Illuminate\Bus\Events\BatchDispatched;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Throwable;

class QueueWorkerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (!$this->app->routesAreCached()) {
            Route::middleware(['web', 'auth:sanctum', 'verified', 'throttle:30,1'])
                ->get('/svr/estado-cola', \App\Http\Controllers\QueueStatusController::class)
                ->name('svr.worker.status');
        }

        if (PHP_OS_FAMILY !== 'Windows' || !config('svr_worker.enabled') || app()->environment('testing')) {
            return;
        }
        $this->listenForWork();
    }

    public function listenForWork(): void
    {
        Event::listen(JobQueued::class, function (JobQueued $event) {
            if ($event->connectionName === 'database') {
                $this->wake();
            }
        });
        // DatabaseQueue::bulk no emite JobQueued para los lotes.
        Event::listen(BatchDispatched::class, function (BatchDispatched $event) {
            if (($event->batch->options['connection'] ?? config('queue.default')) === 'database') {
                $this->wake();
            }
        });
    }

    private function wake(): void
    {
        $start = static function () {
            try {
                if (!app(QueueActivity::class)->running()) {
                    app(WindowsQueueTask::class)->start();
                }
            } catch (Throwable $error) {
                Log::error('SVR no pudo iniciar la tarea de Windows. El trabajo permanece en cola.', [
                    'error' => $error->getMessage(),
                ]);
            }
        };
        $db = DB::connection(config('queue.connections.database.connection'));
        if ($db->transactionLevel() > 0) {
            $db->afterCommit($start);
        } else {
            $start();
        }
    }
}
