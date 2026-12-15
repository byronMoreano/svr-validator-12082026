<?php

// Ejecutar desde CLI. Sin bootstrap de Laravel, .env ni conexiones externas.
use App\Http\Controllers\ValidationController;
use App\Models\Question;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Support\Facades\Facade;

require dirname(__DIR__, 2).'/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || !extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Se requiere PHP CLI con pdo_sqlite.\n");
    exit(1);
}
$db = new Manager();
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]);
$db->bootEloquent();
$conn = $db->getConnection();
$app = $db->getContainer();
$app->instance('db.schema', $conn->getSchemaBuilder());
$app->instance('auth', new class {
    public function id(): int { return 6; }
});
Facade::setFacadeApplication($app);

foreach (['users' => 6, 'questions' => 4, 'criteria' => 23] as $table => $id) {
    $conn->statement("CREATE TABLE $table (id INTEGER PRIMARY KEY)");
    $conn->table($table)->insert(['id' => $id]);
}
$conn->statement('CREATE TABLE validations (id INTEGER PRIMARY KEY, question_id INTEGER, ai_engine TEXT, status TEXT)');
$conn->statement('CREATE TABLE validation_responses (id INTEGER PRIMARY KEY, validation_id INTEGER, criterion_id INTEGER, response TEXT)');
$migration = require dirname(__DIR__, 2).'/database/migrations/2025_08_21_200820_create_validation_disagreements_table.php';
$migration->up();
$q = Question::findOrFail(4);
$controller = new ValidationController();
$method = new ReflectionMethod($controller, 'logDisagreements');
$review = fn ($value) => $method->invoke($controller, $q, [23 => $value]);
$add = function ($engine, $status = 'completado') use ($conn) {
    $id = $conn->table('validations')->insertGetId(['question_id'=>4, 'ai_engine'=>$engine, 'status'=>$status]);
    $conn->table('validation_responses')->insert(['validation_id'=>$id, 'criterion_id'=>23, 'response'=>'si']);
};
$rows = fn () => $conn->table('validation_disagreements');
$check = function ($ok, $label) {
    if (!$ok) {
        throw new RuntimeException("FALLO: $label");
    }
    echo "OK  $label\n";
};
$add('chatgpt');
$review('no');
$check($rows()->where(['question_id'=>4, 'criterion_id'=>23, 'human_validator_id'=>6,
    'ai_engine'=>'chatgpt', 'ai_response'=>'si', 'human_response'=>'no'])->count() === 1, 'Registro del desacuerdo');
$review('adecuar');
$check($rows()->count() === 1 && $rows()->value('human_response') === 'adecuar', 'Actualización sin duplicado');
$add('gemini');
$review('si');
$review(null);
$check($rows()->count() === 1, 'Coincidencia y respuesta omitida');
$add('chatgpt', 'pendiente');
$review('no');
$check($rows()->count() === 2 && $rows()->where('ai_engine','gemini')->value('human_response') === 'no'
    && $rows()->where('ai_engine','chatgpt')->value('human_response') === 'adecuar', 'Motores separados y evaluación pendiente ignorada');
$conn->beginTransaction();
try {
    $review('adecuar');
    $check($rows()->where('ai_engine','gemini')->value('human_response') === 'adecuar', 'Escritura dentro de transacción');
} finally {
    $conn->rollBack();
}
$check($rows()->where('ai_engine','gemini')->value('human_response') === 'no', 'Reversión de la escritura');
