<?php

namespace App\Console\Commands;

use App\Services\QuestionCodeGeneratorService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

class RecodificarMedicina extends Command
{
    protected $signature = 'svr:medicina-15 {--aplicar : Cambiar los códigos} {--revertir= : Nombre del respaldo JSON}';
    protected $description = 'Previsualiza o recodifica únicamente los 15 reactivos del CSV original de Medicina';

    // Huellas de tools/diagnostico/Medicina-15-reactivos-svr.csv según ProcessQuestionsCsv.
    private const HASHES = [
        'c9eb6ceae16f45712d04662acae7b53f26c6389d85a3af67044e9cb9e1e5da75',
        '9d193d19fad2e59fe71a38b89f1cefc5c659894905e2a6bda3020e83152e9109',
        '4933395920020edadbe241f7703d79be036efd1757fc0d456cdd37838372884a',
        '54ef4972edd49c38f7866a6995dcf15b8f675eb2dc38e5a0038b5ccb1eee8122',
        'c0d1ab33c5c71f6f35f53f8b078e26a572ca2e72a7d2429498607f70847bff62',
        '36065dfa906afaf268b144bcbf233a5e9e5da2429e4b0e6e4c7f7680fd8acbe2',
        '2c177a27d255907fe1e532e70b8fa46d62595529bbed90535a20cb04e1fc66ae',
        '9d150929997c003d45594a1f73ea498d71ccc9740cf94e39c04ef85e5e9ed719',
        'a594cafd803a01f7996604d8d19ec395656ca5e4c32da2f89f487eafa2dfec83',
        '233e7cd3f3c2b7ca2677fd32baa14d48bff75a3ca6f324f7f26685a49c88119d',
        'f7c8331b31179bc98c5e68e493b7963fd9f6c8ca84cb91425d48aad8107ee0a9',
        '8545225c682b09196249d9333d7c491066e753208308b97d75d616f88d65b5da',
        '9a117ac1c476ed53cb3a7ceca051d4f62550fc4463c591d34fabfe60dda93133',
        'f2826f89bc86a1629e8e8fcd4ee59e061f1d306e566d0ee69db0a2a15dfee7f5',
        '35a3b3d87472c41fb02127545d6cf1baa871d9846ab2bb262af3d0779e9ae6ba',
    ];
    private const STANDARD = '/^[^-]+-([0-9]{1,18})-[0-9]+[.][0-9]{8}_[0-9]{2}_[0-9]{2}_[0-9]{2}$/';
    private const LEGACY = '/^QST-[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/i';

    public function handle(QuestionCodeGeneratorService $generator): int
    {
        $restore = $this->option('revertir');
        $apply = $this->option('aplicar');
        try {
            $this->line('Base de datos: '.DB::connection()->getDatabaseName());
            $count = DB::transaction(function () use ($generator, $restore, $apply) {
                $query = DB::table('questions')->whereIn('content_hash', self::HASHES)
                    ->orderBy('created_at')->orderBy('id');
                $rows = ($apply ? $query->lockForUpdate() : $query)
                    ->get(['id','author_id','career_id','code','content_hash','created_at']);
                if ($rows->count() !== 15 || $rows->unique('content_hash')->count() !== 15
                    || $rows->contains(fn ($row) => (int) $row->career_id !== 1 || !$row->created_at)) {
                    throw new RuntimeException('Se requieren 15 huellas distintas de Medicina (carrera 1), sin duplicados y con fecha de creación.');
                }
                $legacy = $rows->filter(fn ($row) => preg_match(self::LEGACY, (string) $row->code))->count();
                if ($restore !== null) {
                    $plan = $this->readBackup($restore);
                } elseif ($legacy === 0 && $rows->every(fn ($row) => preg_match(self::STANDARD, (string) $row->code))) {
                    $this->info('Los 15 reactivos ya tienen el formato individual.');
                    return 0;
                } elseif ($legacy !== 15) {
                    throw new RuntimeException('El lote mezcla códigos o contiene un código inesperado. Se conserva íntegro.');
                } else {
                    $plan = [];
                    $used = [];
                    foreach ($rows->groupBy('author_id')->sortKeys() as $authorId => $group) {
                        $users = DB::table('users')->where('id', $authorId);
                        $name = ($apply ? $users->lockForUpdate() : $users)->value('name');
                        if (!is_string($name) || trim($name) === '') {
                            throw new RuntimeException("No se encontró el autor $authorId.");
                        }
                        $initials = $generator->generateInitials($name);
                        if ($apply && DB::getDriverName() === 'pgsql') {
                            DB::select('select pg_advisory_xact_lock(481101216, hashtext(?))', ["$initials-1"]);
                        }
                        $others = DB::table('questions')->where('author_id', $authorId)
                            ->whereNotIn('id', $group->pluck('id'))->pluck('code');
                        $seq = $others->count();
                        foreach ($others as $code) {
                            if (preg_match(self::STANDARD, (string) $code, $m)) {
                                $seq = max($seq, (int) $m[1]);
                            }
                        }
                        foreach ($group as $row) {
                            $time = Carbon::parse($row->created_at);
                            do {
                                $new = $generator->formatCode($initials, ++$seq, 1, $time);
                            } while (isset($used[$new]) || DB::table('questions')->where('code', $new)->exists());
                            $used[$new] = true;
                            $plan[$row->id] = [$row->content_hash, $row->author_id, $row->code, $new];
                        }
                    }
                }
                $changes = [];
                foreach ($rows as $row) {
                    [$hash,$author,$old,$new] = $plan[$row->id] ?? [null,null,null,null];
                    if ($restore !== null) {
                        [$old,$new] = [$new,$old];
                    }
                    if ($row->content_hash !== $hash || $row->author_id != $author || $row->code !== $old
                        || DB::table('questions')->where('code', $new)->exists()) {
                        throw new RuntimeException("El reactivo $row->id cambió o existe una colisión de códigos.");
                    }
                    $changes[] = [$row->id, $author, $old, $new];
                }
                $this->table(['ID','Autor','Anterior','Nuevo'], $changes);
                if (!$apply) {
                    $this->info('Vista previa. Use --aplicar para confirmar.');
                    return 0;
                }
                if ($restore === null) {
                    $this->saveBackup($plan);
                }
                foreach ($changes as [$id, $author, $old, $new]) {
                    $updated = DB::table('questions')->where('id', $id)->where('code', $old)
                        ->where('author_id', $author)->update(['code'=>$new]);
                    if ($updated !== 1 || DB::table('questions')->where('id', $id)->value('code') !== $new) {
                        throw new RuntimeException("No se pudo verificar la actualización de $id.");
                    }
                }
                return count($changes);
            });
            $this->info("Códigos modificados: $count");
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Operación cancelada: '.$e->getMessage());
            return self::FAILURE;
        }
    }

    private function saveBackup(array $plan): void
    {
        $dir = storage_path('app/private/recodificacion');
        File::ensureDirectoryExists($dir, 0700);
        $name = 'medicina-'.date('Ymd-His').'-'.bin2hex(random_bytes(5)).'.json';
        $payload = json_encode($plan, JSON_THROW_ON_ERROR);
        $data = json_encode(['plan'=>$plan, 'firma'=>$this->sign($payload)], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if (file_put_contents("$dir/$name", $data, LOCK_EX) !== strlen($data) || $this->readBackup($name) !== $plan) {
            throw new RuntimeException('No se pudo verificar el respaldo.');
        }
        $this->line("Respaldo: $dir/$name");
    }

    private function sign(string $payload): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new RuntimeException('Falta APP_KEY para firmar el respaldo.');
        }
        return hash_hmac('sha256', DB::connection()->getDatabaseName().':'.$payload, $key);
    }

    private function readBackup(string $name): array
    {
        if (!preg_match('/^medicina-[0-9]{8}-[0-9]{6}-[a-f0-9]{10}\.json$/D', $name)) {
            throw new RuntimeException('Indique el nombre del respaldo sin la ruta.');
        }
        $data = json_decode(File::get(storage_path("app/private/recodificacion/$name")), true, 512, JSON_THROW_ON_ERROR);
        if (!hash_equals($this->sign(json_encode($data['plan'], JSON_THROW_ON_ERROR)), $data['firma'])) {
            throw new RuntimeException('La firma del respaldo no coincide.');
        }
        return $data['plan'];
    }
}
