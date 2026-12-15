<?php
// Ejecutar con php tests/Integration/gemini-response.php. Sin red ni datos reales.
use App\Models\Question;
use App\Models\User;
use App\Services\AiProfiles;
use App\Services\ValidationParserService;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
foreach (['APP_ENV'=>'testing','DB_CONNECTION'=>'sqlite','DB_DATABASE'=>':memory:',
    'APP_CONFIG_CACHE'=>sys_get_temp_dir().'/'.bin2hex(random_bytes(10)).'.php',
    'LOG_CHANNEL'=>'stderr','CACHE_STORE'=>'array','SESSION_DRIVER'=>'array'] as $key=>$value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
    putenv("$key=$value");
}
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== ':memory:') throw new RuntimeException('Base inesperada');
DB::statement('CREATE TABLE validations (id integer primary key, question_id integer, validator_id integer, status text, ai_engine text, prompt_id integer, created_at timestamp, updated_at timestamp)');
DB::statement('CREATE TABLE validation_responses (id integer primary key, validation_id integer, criterion_id integer, response text, comment text, unique(validation_id,criterion_id))');
$profiles = new class extends AiProfiles {
    public function __construct() {}
    public function account(string $engine): User { return (new User)->forceFill(['id'=>7]); }
};
$parser = new ValidationParserService($profiles);
$question = (new Question)->forceFill(['id'=>5]);
$items = [['criterion_id'=>23,'response'=>'si','comment'=>'Correcto'],['criterion_id'=>27,'response'=>'no','comment'=>'Revisar']];
foreach (['criteria','evaluacion','criterios','lista'] as $key) {
    $payload = json_encode($key === 'lista' ? $items : [$key=>$items], JSON_THROW_ON_ERROR);
    if (!$parser->saveAiValidation($question, $payload, 'Gemini')) throw new RuntimeException("Fallo en $key");
    $id = DB::table('validations')->max('id');
    $saved = DB::table('validation_responses')->where('validation_id',$id)->orderBy('id')->get(['criterion_id','response','comment']);
    if ($saved->map(fn($row)=>(array)$row)->all() !== $items) throw new RuntimeException("Datos incorrectos en $key");
    echo "OK $key\n";
}
