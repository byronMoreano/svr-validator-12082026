<?php

// El escenario base inicia SQLite en memoria y crea casos ajenos al lote.
require __DIR__.'/question-codes.php';

use App\Jobs\ProcessQuestionsCsv;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

$run = fn (array $args = []) => Artisan::call('svr:medicina-15', $args);
$apply = ['--aplicar'=>true];
$before = DB::table('questions')->count();
checkCode($run($apply) === 1, 'Un lote incompleto se rechaza');
Storage::put('original.csv', file_get_contents(base_path('tools/diagnostico/Medicina-15-reactivos-svr.csv')));
(new ProcessQuestionsCsv('original.csv', 5))->handle();
$ids = DB::table('questions')->orderBy('id')->skip($before)->take(15)->pluck('id');
checkCode($ids->count() === 15, 'CSV original de Medicina');
foreach ($ids as $id) {
    DB::table('questions')->where('id',$id)->update(['code'=>'QST-'.Str::uuid()]);
}
$snapshot = fn () => DB::table('questions')->orderBy('id')->get()->keyBy('id')->toArray();
$original = $snapshot();
checkCode($run() === 0 && $original == $snapshot(), 'Simulación sin escrituras');
checkCode($run($apply) === 0, 'Aplicación transaccional');
preg_match('/medicina-[0-9-]+[a-f0-9]{10}\.json/', Artisan::output(), $match);
$after = $snapshot();
foreach ($ids as $id) {
    if (!preg_match('/^BA-\d+-1\.15122026_10_35_28$/', $after[$id]->code)) {
        throw new RuntimeException("Código incorrecto en $id");
    }
    $after[$id]->code = $original[$id]->code;
}
checkCode($original == $after, 'Solo cambian los 15 códigos');
$current = $snapshot();
checkCode($run($apply) === 0 && $current == $snapshot(), 'Segunda ejecución sin cambios');
checkCode($run($apply + ['--revertir'=>$match[0]]) === 0 && $original == $snapshot(), 'Restauración exacta desde el respaldo firmado');
