<?php

use App\Models\Career;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$careers = Career::query()->where('is_active', true)
    ->whereRaw('lower(trim(name)) = ?', ['medicina'])->pluck('id');
if ($careers->count() !== 1) {
    fwrite(STDERR, "Se necesita una única carrera activa denominada Medicina. Revise el catálogo de carreras.\n");
    exit(1);
}
$id = (int) $careers->first();
$source = __DIR__.'/resources/demo/medicina/Medicina-EHEP-MIR-USMLE.csv';
$lines = file($source, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!$lines || count($lines) !== 16) {
    throw new RuntimeException('No se encontró la plantilla con sus 15 reactivos.');
}
$output = array_shift($lines)."\r\n";
foreach ($lines as $line) {
    $fields = str_getcsv($line, ';', '"', '');
    if (count($fields) !== 14) {
        throw new RuntimeException('La plantilla requiere 14 campos por registro.');
    }
    $fields[13] = (string) $id;
    $output .= implode(';', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $fields))."\r\n";
}
$target = __DIR__."/Medicina-listo-{$id}.csv";
if (is_file($target) && file_get_contents($target) !== $output) {
    throw new RuntimeException("El archivo de destino ya existe y contiene otros datos: {$target}");
}
if (file_put_contents($target, $output, LOCK_EX) !== strlen($output)) {
    throw new RuntimeException('No se pudo guardar el archivo completo.');
}
echo "Medicina: {$id}. Para cargar en la aplicación, seleccione {$target}\n";
