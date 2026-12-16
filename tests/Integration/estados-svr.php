<?php
// php tests/Integration/estados-svr.php
use App\Http\Controllers\Admin\{QuestionStateController,QuestionAssignmentController};
use App\Http\Controllers\ValidationController;
use App\Jobs\{FinalizeQuestionValidationJob,ValidateQuestionJob};
use App\Models\{Question,User};
use App\Services\{ValidationProcessorService,QuestionOriginality,ValidatorDashboardFilters};
use Illuminate\Support\Facades\{Auth,DB,Notification};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
require dirname(__DIR__,2).'/vendor/autoload.php';
foreach (['APP_ENV'=>'testing','DB_CONNECTION'=>'sqlite','DB_DATABASE'=>':memory:',
    'APP_CONFIG_CACHE'=>sys_get_temp_dir().'/svr-'.bin2hex(random_bytes(8)).'.php',
    'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)), 'LOG_CHANNEL'=>'stderr','LOG_LEVEL'=>'emergency',
    'CACHE_STORE'=>'array','SESSION_DRIVER'=>'array','QUEUE_CONNECTION'=>'sync'] as $k=>$v) {
    $_SERVER[$k]=$_ENV[$k]=$v;
    putenv("$k=$v");
}
$app=require dirname(__DIR__,2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function checkSvr(bool $ok,string $case):void {
    if (!$ok) throw new RuntimeException($case);
    echo "OK $case\n";
}
function reqSvr(int $uid,array $form=[]):Request {
    $u=User::findOrFail($uid);
    Auth::setUser($u);
    $r=Request::create('/','PATCH',$form);
    $r->setUserResolver(fn()=>$u);
    return $r;
}
function deniedSvr(Closure $fn,int $status):void {
    try {$fn();} catch (HttpException|ValidationException $e) {
        checkSvr(($e instanceof HttpException?$e->getStatusCode():422)===$status,"Bloqueo HTTP $status");
        return;
    }
    throw new RuntimeException("Faltó bloqueo $status");
}
checkSvr(DB::connection()->getDatabaseName()===':memory:', 'Base aislada');
Notification::fake();
DB::statement('CREATE TABLE users(id integer primary key, name text, role text, career_id integer, activo boolean)');
DB::statement("INSERT INTO users VALUES (1,'Admin','administrador',1,true),(2,'Autor','autor',1,true),(3,'Revisor','validador',1,true),(4,'Otro','validador',2,true)");
DB::statement('CREATE TABLE careers(id integer primary key, name text, is_active boolean)');
DB::statement("INSERT INTO careers VALUES (1,'Medicina',true)");
DB::statement('CREATE TABLE questions(id integer primary key, author_id integer, code text, career_id integer, assigned_validator_id integer, status text, revision_feedback text, validation_report json, stem text, bibliography text, tema text, grado_dificultad text, poder_discriminacion text, embedding_vector text, created_at timestamp, updated_at timestamp)');
DB::statement('CREATE TABLE criteria(id integer primary key, is_active boolean, category text, sort_order integer)');
Illuminate\Support\Facades\Schema::create('options', function ($table) {
    $table->id();
    $table->integer('question_id');
    $table->text('option_text');
    $table->text('argumentation')->nullable();
    $table->boolean('is_correct');
});
(require glob(database_path('migrations/*_create_question_revisions_table.php'))[0])->up();
DB::statement('CREATE TABLE validations(id integer primary key, question_id integer, ai_engine text, status text)');
DB::statement('CREATE TABLE parametrizations(id integer primary key, key text, value text, is_active boolean)');
cache()->forever('parametrization.validation.notifications.enabled',false);
foreach ([1=>'en_validacion_comparativa',2=>'revisado_por_ai',3=>'revisado_comparativo',4=>'en_validacion_comparativa',5=>'en_validacion_ai'] as $id=>$state) {
    DB::table('questions')->insert(['id'=>$id,'code'=>"T-$id",'career_id'=>1,'author_id'=>2,'stem'=>Illuminate\Support\Facades\Crypt::encryptString("Control $id"),'status'=>$state,'validation_report'=>'{"control":1}']);
}
$a=app(QuestionStateController::class);
$v=app(ValidationController::class);
$m=app(QuestionAssignmentController::class);
$s=app(ValidationProcessorService::class);
$q=fn($id)=>Question::findOrFail($id);
(new FinalizeQuestionValidationJob(1,'comparative',false,null,'429 token-privado'))->handle($s);
checkSvr($q(1)->status==='fallo_comparativo' && str_contains($q(1)->revision_feedback,'cuota') && !str_contains($q(1)->revision_feedback,'privado'),'Fallo del lote y motivo sin secretos');
(new FinalizeQuestionValidationJob(1,'comparative',true,'revisado_comparativo'))->handle($s);
checkSvr($q(1)->status==='fallo_comparativo','Finalizador tardío ignorado');
(new ValidateQuestionJob(4,'comparative'))->failed(new RuntimeException('timeout'));
checkSvr($q(4)->status==='fallo_comparativo','Fallo de orquestador');
reqSvr(1);
$a->sendToReview($q(5));
checkSvr($q(5)->status==='en_validacion_ai','No interrumpir validación en curso');
$a->sendToReview($q(2));
checkSvr($q(2)->status==='pendiente_de_revision','Envío administrativo');
$m->assign(reqSvr(1,['validator_id'=>4]),$q(2));
checkSvr(!$q(2)->assigned_validator_id,'Otra carrera no recibe el reactivo');
foreach ([2=>'aprobar',3=>'rechazar'] as $id=>$decision) {
    $m->assign(reqSvr(1,['validator_id'=>3]),$q($id));
    $reviewer=User::findOrFail(3);
    checkSvr($q($id)->status==='pendiente_de_revision' && ValidatorDashboardFilters::questions($reviewer,'pending_to_validate')->whereKey($id)->exists(),"Bandeja pendiente $id");
    reqSvr(3);
    $v->review($q($id));
    checkSvr($q($id)->status==='en_revision_humana',"Apertura $id");
    $v->processReview(reqSvr(3,['decision'=>$decision,'revision_feedback'=>'Observación original']),$q($id));
    checkSvr($q($id)->status===($id===2?'aprobado':'rechazado'),"Decisión $decision");
}
deniedSvr(fn()=>$a->activate(reqSvr(2),$q(2)),403);
deniedSvr(fn()=>$a->activate(reqSvr(1),$q(3)),409);
$a->activate(reqSvr(1),$q(2));
checkSvr($q(2)->status==='activo' && app(QuestionOriginality::class)->assess($q(3))['compared']===1,'Activo participa en originalidad');
deniedSvr(fn()=>$a->rejectPermanently(reqSvr(1,['confirmar'=>1]),$q(3)),422);
deniedSvr(fn()=>$a->rejectPermanently(reqSvr(1,['motivo'=>'Cierre']),$q(3)),422);
$form=['motivo'=>'Justificación administrativa','confirmar'=>1];
deniedSvr(fn()=>$a->rejectPermanently(reqSvr(3,$form),$q(3)),403);
$a->rejectPermanently(reqSvr(1,$form),$q(3));
$r=$q(3)->validation_report;
checkSvr($q(3)->status==='rechazado_permanentemente' && $q(3)->revision_feedback==='Observación original' && $r['control']===1 && $r['originality_review']['decision']==='rechazar' && $r['administrative_decisions'][0]['reason']===$form['motivo'],'Cierre con motivo y dictamen conservado');
deniedSvr(fn()=>$a->rejectPermanently(reqSvr(1,$form),$q(3)),409);
(new FinalizeQuestionValidationJob(3,'comparative',false))->handle($s);
checkSvr($q(3)->status==='rechazado_permanentemente','Fallo tardío no reabre el cierre');
foreach (['activate','reject_permanently','assign_validator','send_to_review'] as $name) {
    checkSvr(in_array('role:administrador',app('router')->getRoutes()->getByName('admin.questions.'.$name)->middleware(),true),"Ruta administrativa $name");
}
reqSvr(2);
checkSvr(Auth::user()->can('submit',$q(1)) && !Auth::user()->can('submit',$q(3)),'Solo el fallo permite reintento entre estos casos');
DB::table('questions')->where('id',4)->update(['status'=>'en_validacion_comparativa']);
(new FinalizeQuestionValidationJob(4,'comparative',true,'revisado_comparativo'))->handle($s);
checkSvr($q(4)->status==='revisado_comparativo','Comparación correcta');
(new FinalizeQuestionValidationJob(5,'gemini',true,'revisado_por_ai'))->handle($s);
checkSvr($q(5)->status==='revisado_por_ai','Validación individual correcta');
foreach (['admin/questions/index','questions/show','livewire/validation-progress'] as $view) {
    $compiled=app('blade.compiler')->compileString(file_get_contents(resource_path("views/$view.blade.php")));
    token_get_all($compiled,TOKEN_PARSE);
    checkSvr(true,"Sintaxis de $view");
}

// Los enlaces de recordatorio no deben modificar la fecha ni reabrir decisiones.
$alias = app('router')->getRoutes()->getByName('questions.submit-for-ai');
checkSvr($alias->getControllerClass() === App\Http\Controllers\QuestionSubmissionController::class, 'Envío alternativo usa el controlador de envío');
$actions = app(App\Http\Controllers\QuestionActionController::class);
deniedSvr(fn() => $actions->resume(reqSvr(2), $q(3)), 409);
$old = now()->subDays(5)->startOfSecond();
foreach ([6 => $old, 7 => now()] as $id => $edited) {
    DB::table('questions')->insert([
        'id' => $id, 'code' => "T-$id", 'career_id' => 1, 'author_id' => 2,
        'status' => 'borrador', 'created_at' => $old, 'updated_at' => $edited,
    ]);
}
$notice = App\Notifications\StaleQuestionNotification::class;
foreach ([1, 2] as $run) {
    checkSvr(Illuminate\Support\Facades\Artisan::call('app:check-stale-questions') === 0, "Recordatorios ejecución $run");
}
$messages = Notification::sent(User::findOrFail(2), $notice);
checkSvr($messages->count() === 1 && str_contains($messages->first()->toArray(User::find(2))['url'], '/resume/6?'), 'Un único aviso para el borrador inactivo');
deniedSvr(fn() => $actions->resume(reqSvr(3), $q(6)), 403);
$actions->resume(reqSvr(2), $q(6));
checkSvr($q(6)->status === 'borrador' && $q(6)->created_at->eq($old) && $q(6)->updated_at->eq($old), 'Retomar conserva estado y fechas');

$events = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events())
    ->filter(fn($event) => str_contains((string) $event->command, 'app:check-stale-questions'));
checkSvr($events->count() === 1 && $events->first()->expression === '0 8 * * *', 'Un recordatorio diario programado a las 08:00');

DB::table('questions')->where('id', 6)->update([
    'status' => 'necesita_correccion', 'revision_feedback' => 'Precisar el enunciado',
]);
$edit = reqSvr(2, [
    'edit_version' => $q(6)->editVersion(),
    'career_id' => 1, 'stem' => 'Enunciado corregido para la prueba de revisión.',
    'bibliography' => 'Referencia de prueba', 'grado_dificultad' => 'facil',
    'poder_discriminacion' => 'alto', 'correct_option' => 0,
    'options' => array_map(fn($text) => ['text' => $text], ['A','B','C','D']),
]);
app()->call([app(App\Http\Controllers\QuestionController::class), 'update'], [
    'request' => $edit, 'question' => $q(6),
]);
$edited = $q(6);
checkSvr($edited->status === 'borrador' && $edited->stem === $edit->input('stem')
    && $edited->revision_feedback === 'Precisar el enunciado'
    && $edited->revisions()->count() === 1, 'Corrección guardada como borrador con observaciones e historial');
