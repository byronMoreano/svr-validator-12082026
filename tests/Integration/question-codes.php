<?php

// Ejecutar con php tests/Integration/question-codes.php. Prueba sin servicios de IA.
use App\Http\Controllers\QuestionController;
use App\Jobs\ProcessBatchFile;
use App\Jobs\ProcessQuestionsCsv;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function checkCode(bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
    echo "OK $case\n";
}
foreach (['APP_ENV'=>'testing', 'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),
    'DB_CONNECTION'=>'sqlite', 'DB_DATABASE'=>':memory:', 'LOG_CHANNEL'=>'stderr',
    'LOG_LEVEL'=>'error', 'CACHE_STORE'=>'array', 'SESSION_DRIVER'=>'array',
    'APP_CONFIG_CACHE'=>sys_get_temp_dir().'/svr-'.bin2hex(random_bytes(8)).'.php'] as $k=>$v) {
    $_SERVER[$k] = $_ENV[$k] = $v;
    putenv("$k=$v");
}
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
checkCode(DB::connection()->getDatabaseName() === ':memory:', 'SQLite temporal');
Carbon::setTestNow('2026-12-15 10:35:28');
$disk = 'codes-'.bin2hex(random_bytes(6));
Storage::fake($disk);
config(['filesystems.default'=>$disk]);
DB::statement('CREATE TABLE users (id integer primary key, name text, role text, career_id integer)');
DB::statement("INSERT INTO users VALUES (5,'Byron  Autor','autor',1),(6,'Beatriz Andrade','autor',1),(7,'Ángela Ñuñez','autor',1)");
DB::statement('CREATE TABLE careers (id integer primary key)');
DB::statement('INSERT INTO careers VALUES (1),(2)');
DB::statement("CREATE TABLE questions (id integer primary key, author_id integer, career_id integer, code text unique not null,
    assigned_validator_id integer, stem text, bibliography text, status text, tema text, revision_feedback text,
    content_hash text, embedding_vector text, validation_report json, grado_dificultad text,
    poder_discriminacion text not null default 'moderado', created_at text, updated_at text)");
DB::statement('CREATE TABLE options (id integer primary key, question_id integer, option_text text, argumentation text, is_correct boolean)');
(require glob(database_path('migrations/*_create_question_revisions_table.php'))[0])->up();

DB::table('questions')->insert(['author_id'=>5,'code'=>'QST-anterior','career_id'=>1]);
$author = User::findOrFail(5);
Auth::setUser($author);
$request = Request::create('/questions','POST',[
    'career_id'=>1, 'stem'=>'Reactivo individual de prueba', 'bibliography'=>'Bibliografía de prueba',
    'grado_dificultad'=>'facil', 'poder_discriminacion'=>'alto', 'correct_option'=>0,
    'options'=>array_map(fn ($v)=>['text'=>$v], ['A','B','C','D']),
]);
$request->setUserResolver(fn ()=>$author);
app()->call([app(QuestionController::class),'store'],['request'=>$request]);
checkCode(Question::orderByDesc('id')->first()->code === 'BA-2-1.15122026_10_35_28','Formulario y conteo de históricos');
$csv = "stem;bibliography;grado_dificultad;poder_discriminacion;opcion_1;argumentacion_1;opcion_2;argumentacion_2;opcion_3;argumentacion_3;opcion_4;argumentacion_4;respuesta_correcta;career_id\n";
foreach (range(1,15) as $n) {
    $csv .= "Pregunta $n;Referencia;facil;alto;A;a;B;b;C;c;D;d;1;2\n";
}
foreach ([1,2] as $attempt) {
    Storage::put('preguntas.csv',$csv);
    (new ProcessQuestionsCsv('preguntas.csv',5))->handle();
    checkCode(Question::count() === 17, "CSV intento $attempt con 15 reactivos, sin duplicados");
}
checkCode(Question::where('career_id',2)->orderBy('id')->pluck('code')->all() ===
    array_map(fn ($n)=>"BA-$n-2.15122026_10_35_28",range(3,17)), 'Secuencia compartida, misma hora y carrera del CSV');
$job = new ProcessBatchFile('demo.tsv',5,'gemini');
$q = (new ReflectionMethod($job,'createQuestionFromRecord'))->invoke($job, [
    'stem'=>'Ejemplo TSV','correcta'=>'B','opcion_a'=>'A','opcion_b'=>'B','opcion_c'=>'C','opcion_d'=>'D',
], 2);
checkCode($q->code === 'BA-18-1.15122026_10_35_28', 'TSV sin carrera usa el perfil');
$file = tempnam(sys_get_temp_dir(),'ehep');
try {
    file_put_contents($file,"ID,Componente,Subcomponente,Tema,Dificultad,Nivel_cognitivo,Enunciado,A,B,C,D,Correcta,Justificacion,Bibliografia,Fuente_estructura_CACES\nEXT-1,C,S,T,facil,N,Ejemplo,A,B,C,D,B,Justificación,Bibliografía,F\n");
    foreach ([false,false,true] as $replace) {
        $exit = Artisan::call('questions:import-ehep',['file'=>$file,'--career_id'=>1,'--author_id'=>5,'--replace'=>$replace]);
        checkCode($exit === 0 && Question::count() === 19 &&
            Question::where('validation_report->source_code','EXT-1')->value('code') === 'BA-19-1.15122026_10_35_28',
            $replace ? 'EHEP conserva el código al reemplazar' : 'EHEP conserva el ID de origen y evita duplicados');
    }
} finally {
    unlink($file);
}
$create = fn ($id) => DB::transaction(fn () => Question::create(['author_id'=>$id,'career_id'=>1,'stem'=>'Prueba']));
checkCode($create(6)->code === 'BA-1-1.15122026_10_35_28' && $create(6)->code === 'BA-3-1.15122026_10_35_28','Iniciales coincidentes');
checkCode($create(7)->code === 'ÁÑ-1-1.15122026_10_35_28','Iniciales UTF-8');
checkCode(Question::where('code','QST-anterior')->exists(),'Se conserva el histórico');
