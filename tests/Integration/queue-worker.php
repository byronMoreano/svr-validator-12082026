<?php

// php tests/Integration/queue-worker.php
use App\Services\QueueActivity;
use App\Services\WindowsQueueTask;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

require dirname(__DIR__, 2).'/vendor/autoload.php';

class SvrTestJob implements ShouldQueue
{
    public static array $done = [];

    public function __construct(public string $label) {}

    public function handle(): void
    {
        self::$done[] = [$this->label, app(QueueActivity::class)->status()['state']];
    }
}

function verifyWorker(bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
    echo "OK $case\n";
}

foreach (['APP_ENV'=>'testing', 'DB_CONNECTION'=>'sqlite', 'DB_DATABASE'=>':memory:',
    'CACHE_STORE'=>'array', 'SESSION_DRIVER'=>'array', 'QUEUE_CONNECTION'=>'database',
    'APP_CONFIG_CACHE'=>sys_get_temp_dir().'/svr-'.bin2hex(random_bytes(8)).'.php'] as $k=>$v) {
    $_SERVER[$k] = $_ENV[$k] = $v;
    putenv("$k=$v");
}
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['queue.connections.database.connection'=>'sqlite', 'queue.connections.database.table'=>'jobs',
    'queue.connections.database.retry_after'=>660, 'svr_worker.enabled'=>true,
    'svr_worker.queues'=>'high,default,low', 'queue.connections.database.queue'=>'default']);
verifyWorker(DB::connection()->getDatabaseName() === ':memory:', 'SQLite temporal');
(require glob(database_path('migrations/*_create_jobs_table.php'))[0])->up();
$task = new class extends WindowsQueueTask {
    public int $starts = 0;
    public function start(): void { $this->starts++; }
};
$app->instance(WindowsQueueTask::class, $task);
(new App\Providers\QueueWorkerServiceProvider($app))->listenForWork();
DB::beginTransaction();
Queue::pushOn('high', new SvrTestJob('rollback'));
verifyWorker($task->starts === 0, 'No inicia antes del commit');
DB::rollBack();
verifyWorker($task->starts === 0, 'Rollback sin arranque');
$activity = app(QueueActivity::class);
$state = fn () => $activity->status()['state'];
verifyWorker($state() === 'idle', 'Reposo');
foreach (['low', 'default', 'high'] as $queue) {
    Queue::pushOn($queue, new SvrTestJob($queue));
}
verifyWorker($state() === 'pending' && $task->starts === 3, 'Activación al encolar');
DB::beginTransaction();
Queue::laterOn('high', 300, new SvrTestJob('later'));
DB::commit();
verifyWorker($task->starts === 4, 'Activación tras commit');
DB::table('jobs')->where('available_at', '<=', time())->update(['available_at'=>time()-100]);
verifyWorker($state() === 'stalled', 'Espera prolongada');
$lock = $activity->lock();
verifyWorker($lock && $state() === 'active' && !$activity->lock(), 'Exclusión mutua');
fclose($lock);
verifyWorker(Artisan::call('svr:cola') === 0, 'Fin del proceso');
verifyWorker(SvrTestJob::$done === [['high','busy'],['default','busy'],['low','busy']], 'Orden y actividad');
verifyWorker($state() === 'delayed' && !$activity->running(), 'Cierre con trabajo futuro');
DB::table('jobs')->update(['reserved_at'=>time()]);
verifyWorker($state() === 'reserved', 'Reserva de otro proceso');
DB::table('jobs')->update(['reserved_at'=>time()-700]);
verifyWorker($state() === 'expired', 'Reserva vencida');
DB::table('jobs')->update(['reserved_at'=>null,'available_at'=>time()-1]);
verifyWorker(Artisan::call('svr:cola') === 0 && $state() === 'idle' && count(SvrTestJob::$done) === 4, 'Reactivación y salida');
$doc = new DOMDocument();
verifyWorker($doc->loadXML(app(WindowsQueueTask::class)->xml('C:\\PHP & SVR\\php.exe','S-1-5-21-1'))
    && $doc->getElementsByTagName('MultipleInstancesPolicy')->item(0)->textContent === 'IgnoreNew', 'XML y control de instancias');
$route = app('router')->getRoutes()->getByName('svr.worker.status');
verifyWorker($route && in_array('auth:sanctum',$route->middleware(),true), 'Ruta autenticada');
verifyWorker(str_contains(view('components.queue-status')->render(), '/svr/estado-cola'), 'Indicador Blade');
