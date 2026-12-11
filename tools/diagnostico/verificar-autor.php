<?php

use App\Models\Question;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$path = $argv[1] ?? __DIR__.'/Medicina-15-reactivos-svr.csv';
if (!is_file($path) || !is_readable($path)) {
    fwrite(STDERR, "CSV no disponible: {$path}\n");
    exit(1);
}
$handle = fopen($path, 'rb');
if (fread($handle, 3) !== "\xEF\xBB\xBF") {
    rewind($handle);
}
$header = fgetcsv($handle, 0, ';', '"', '');
$total = $found = $complete = 0;
$ids = [];
while (($fields = fgetcsv($handle, 0, ';', '"', '')) !== false) {
    if ($fields === [null]) {
        continue;
    }
    if (count($fields) !== 14 || count($header) !== 14) {
        throw new RuntimeException('Se requieren 14 columnas.');
    }
    $r = array_combine($header, $fields);
    $opts = [];
    for ($i = 1; $i <= 4; $i++) {
        $opts[] = ['option_text' => $r["opcion_{$i}"], 'argumentation' => $r["argumentacion_{$i}"],
            'is_correct' => (int) $r['respuesta_correcta'] === $i];
    }
    usort($opts, fn ($a, $b) => strcmp($a['option_text'], $b['option_text']));
    $hash = hash('sha256', json_encode(['stem' => $r['stem'], 'bibliography' => $r['bibliography'],
        'grado_dificultad' => $r['grado_dificultad'], 'poder_discriminacion' => $r['poder_discriminacion'],
        'correct_answer_index' => $r['respuesta_correcta'], 'options' => $opts]));
    $q = Question::with('options')->where('content_hash', $hash)->first();
    $total++;
    if (!$q) {
        continue;
    }
    $found++;
    $ids[] = $q->id;
    $stored = $q->options->map(fn ($o) => ['option_text' => $o->option_text, 'argumentation' => $o->argumentation, 'is_correct' => $o->is_correct])->all();
    usort($stored, fn ($a, $b) => strcmp($a['option_text'], $b['option_text']));
    if ($q->stem === $r['stem'] && $q->bibliography === $r['bibliography'] && (int) $q->career_id === (int) $r['career_id'] && $stored === $opts) {
        $complete++;
    } else {
        echo "Revisar fila ".($total + 1).": pregunta {$q->id}, carrera {$q->career_id}, opciones ".count($stored)."\n";
    }
}
fclose($handle);
echo "CSV: {$total} | Encontradas por hash: {$found} | Contenido, carrera y opciones correctos: {$complete}\n";
echo 'Conexión de cola: '.config('queue.default')."\n";
if (Schema::hasTable('jobs')) {
    echo 'Trabajos en low: '.DB::table('jobs')->where('queue', 'low')->count()."\n";
}

$groups = DB::table('questions as q')
    ->leftJoin('users as u', 'u.id', '=', 'q.author_id')
    ->whereIn('q.id', $ids)
    ->select('q.author_id', 'u.email', 'u.role', 'q.status')
    ->selectRaw('count(*) as cantidad')
    ->groupBy('q.author_id', 'u.email', 'u.role', 'q.status')
    ->orderBy('q.author_id')->orderBy('q.status')->get();

foreach ($groups as $g) {
    echo "Autor ID {$g->author_id} | {$g->email} | rol {$g->role} | {$g->status}: {$g->cantidad} del CSV\n";
}
