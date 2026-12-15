<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class WindowsQueueTask
{
    public function name(): string
    {
        return 'SVR-Cola-'.substr(hash('sha256', strtolower(base_path())), 0, 12);
    }

    private function scheduler(array $args): Process
    {
        $exe = getenv('SystemRoot').'\\System32\\schtasks.exe';
        $process = new Process([$exe, ...$args]);
        $process->setTimeout(10)->run();
        return $process;
    }

    public function xml(string $php, string $sid): string
    {
        $escape = fn ($v) => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $exe = $escape($php);
        $dir = $escape(base_path());
        $user = $escape($sid);
        $start = gmdate('Y-m-d\TH:i:s\Z', time() + 60);

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Task version="1.2" xmlns="http://schemas.microsoft.com/windows/2004/02/mit/task">
  <Triggers>
    <TimeTrigger>
      <Repetition><Interval>PT1M</Interval></Repetition>
      <StartBoundary>{$start}</StartBoundary>
      <Enabled>true</Enabled>
    </TimeTrigger>
  </Triggers>
  <Principals><Principal id="Usuario">
    <UserId>{$user}</UserId><LogonType>InteractiveToken</LogonType><RunLevel>LeastPrivilege</RunLevel>
  </Principal></Principals>
  <Settings>
    <MultipleInstancesPolicy>IgnoreNew</MultipleInstancesPolicy>
    <DisallowStartIfOnBatteries>false</DisallowStartIfOnBatteries>
    <StopIfGoingOnBatteries>false</StopIfGoingOnBatteries>
    <StartWhenAvailable>true</StartWhenAvailable>
    <ExecutionTimeLimit>PT0S</ExecutionTimeLimit>
  </Settings>
  <Actions Context="Usuario"><Exec>
    <Command>{$exe}</Command><Arguments>artisan svr:cola --no-interaction</Arguments>
    <WorkingDirectory>{$dir}</WorkingDirectory>
  </Exec></Actions>
</Task>
XML;
    }

    public function start(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || !config('svr_worker.enabled')) {
            throw new RuntimeException('Se requiere Windows y SVR_WINDOWS_WORKER=true.');
        }
        if ((int) config('queue.connections.database.retry_after') <= 600) {
            throw new RuntimeException('Configure DB_QUEUE_RETRY_AFTER=660 antes de iniciar.');
        }
        $task = $this->name();
        $run = ['/Run', '/TN', $task];
        if ($this->scheduler($run)->isSuccessful()) {
            return;
        }
        if (!$this->scheduler(['/Query', '/TN', $task])->isSuccessful()) {
            $php = config('svr_worker.php') ?: dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'php.exe';
            if (!is_file($php) || !preg_match('~^[a-z]:[\\\\/]~i', $php) || strtolower(basename($php)) !== 'php.exe') {
                throw new RuntimeException('Indique la ruta absoluta de php.exe en SVR_WORKER_PHP.');
            }
            $who = new Process([getenv('SystemRoot').'\\System32\\whoami.exe', '/user', '/fo', 'csv', '/nh']);
            $who->setTimeout(5)->mustRun();
            if (!preg_match('/S-1-\\d+(?:-\\d+)+/i', $who->getOutput(), $m)) {
                throw new RuntimeException('No se pudo identificar al usuario de Windows.');
            }
            $file = tempnam(storage_path('framework'), 'svr');
            try {
                $xml = str_replace('encoding="UTF-8"', 'encoding="UTF-16"', $this->xml($php, $m[0]));
                $bytes = "\xFF\xFE".mb_convert_encoding($xml, 'UTF-16LE', 'UTF-8');
                if (file_put_contents($file, $bytes) !== strlen($bytes)) {
                    throw new RuntimeException('No se pudo escribir la definición de la tarea.');
                }
                // Sin /F para no reemplazar una tarea existente.
                $create = $this->scheduler(['/Create', '/TN', $task, '/XML', $file]);
                if (!$create->isSuccessful() && !$this->scheduler(['/Query', '/TN', $task])->isSuccessful()) {
                    throw new RuntimeException('No se pudo registrar la tarea. '.$create->getErrorOutput());
                }
            } finally {
                unlink($file);
            }
        }
        $result = $this->scheduler($run);
        if (!$result->isSuccessful()) {
            throw new RuntimeException('Windows no pudo iniciar la tarea. '.$result->getErrorOutput());
        }
    }
}
