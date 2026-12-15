<?php
// php tests/Integration/failed-ai-engine.php
use App\Jobs\ValidateQuestionJob;
use App\Models\Question;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$temp = sys_get_temp_dir().'/svr-engine-'.bin2hex(random_bytes(8));
mkdir($temp.'/logs', 0700, true);
foreach (['APP_ENV'=>'testing','DB_CONNECTION'=>'sqlite','DB_DATABASE'=>':memory:',
    'APP_CONFIG_CACHE'=>$temp.'/config.php','CACHE_STORE'=>'array','LOG_CHANNEL'=>'null',
    'SESSION_DRIVER'=>'array'] as $key=>$value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
    putenv("$key=$value");
}
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function checkEngine(bool $ok, string $case): void {
    if (!$ok) throw new RuntimeException($case);
    echo "OK $case\n";
}
checkEngine(DB::connection()->getDatabaseName() === ':memory:', 'Base temporal');
DB::statement('CREATE TABLE questions (id integer primary key, code text, status text, validation_report text, revision_feedback text, updated_at timestamp, created_at timestamp)');
$time = now()->format('Y-m-d H:i:s');
foreach ([6,8,9,10] as $id) {
    DB::table('questions')->insert(['id'=>$id,'code'=>"AU-$id",'status'=>$id<9?'en_validacion_ai':'error_validacion_ai',
        'validation_report'=>'{"originality_review":{"decision":"ok"}}','revision_feedback'=>'Timeout','updated_at'=>$time]);
}
foreach ([6=>'gemini',8=>'chatgpt'] as $id=>$provider) {
    (new ValidateQuestionJob($id,$provider))->failed(new RuntimeException('Timeout'));
    $q=Question::findOrFail($id);
    checkEngine($q->status==='error_validacion_ai' && $q->failedAiEngine()===$provider
        && $q->validation_report['originality_review']['decision']==='ok',"Fallo $provider sin perder dictamen");
}
$view=file_get_contents(resource_path('views/admin/questions/index.blade.php'));
$start=strrpos(substr($view,0,strpos($view,'$hasAiError =')), '@php');
$snippet=substr($view,$start,strpos($view,'</select>',$start)+9-$start);
foreach ([6=>'gemini',8=>'chatgpt',9=>''] as $id=>$value) {
    $html=Blade::render($snippet,['question'=>Question::findOrFail($id)]);
    checkEngine(substr_count($html,' selected')===1 && str_contains($html,'value="'.$value.'" selected')
        && str_contains($html,'form="validate-question-'.$id.'"'), "Selector fila $id");
}
$q=Question::findOrFail(9);
$q->revision_feedback='No se pudo almacenar la validación de Gemini para la pregunta #9.';
checkEngine($q->failedAiEngine()==='gemini','Mensaje Gemini');
$q->revision_feedback='OpenAI: invalid project';
checkEngine($q->failedAiEngine()==='chatgpt','Mensaje OpenAI');
$q->revision_feedback='Gemini y ChatGPT';
checkEngine($q->failedAiEngine()===null,'Mensaje ambiguo');
$q=Question::findOrFail(6);
$q->status='borrador';
checkEngine(str_contains(Blade::render($snippet,['question'=>$q]),'value="chatgpt" selected'),'Borrador mantiene el valor habitual');
$app->useStoragePath($temp);
$file=$temp.'/logs/laravel.log';
foreach ([[9,'gemini'],[10,'gemini'],[10,'chatgpt']] as [$id,$name]) {
    file_put_contents($file,"[$time] local.WARNING: Pregunta movida a error_validacion_ai. ".json_encode(['question_id'=>$id,'engine'=>$name,'message'=>'Timeout']).PHP_EOL,FILE_APPEND);
}
Artisan::call('svr:motores-fallidos');
checkEngine(Question::find(9)->failedAiEngine()===null,'Simulación sin escritura');
Artisan::call('svr:motores-fallidos',['--aplicar'=>true]);
checkEngine(Question::find(9)->failedAiEngine()==='gemini' && Question::find(9)->getRawOriginal('updated_at')===$time,'Recuperación desde log');
checkEngine(Question::find(10)->failedAiEngine()===null,'Conflicto entre registros');
unlink($file);
rmdir($temp.'/logs');
rmdir($temp);
