<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Controladores generales
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CareerDashboardController;
use App\Http\Controllers\CriteriaUploadController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ValidationController;
use App\Http\Controllers\BatchValidationController;
use App\Http\Controllers\QuestionSubmissionController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\ComparisonSubmissionController;
use App\Http\Controllers\FileValidationController;
use App\Http\Controllers\PromptProposalController;
use App\Http\Controllers\BulkUploadController;
use App\Http\Controllers\DocxConverterController;
use App\Http\Controllers\TextSanitizerController;
use App\Http\Controllers\PromptExecutionController;
use App\Http\Controllers\QuestionActionController;

/*
|--------------------------------------------------------------------------
| Controladores de Administración
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\QuestionStateController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\CriterionController as AdminCriterionController;
use App\Http\Controllers\Admin\PromptController;
use App\Http\Controllers\Admin\QuestionAssignmentController;
use App\Http\Controllers\Admin\CareerController;
use App\Http\Controllers\Admin\ReportController;



/*
|--------------------------------------------------------------------------
| RUTAS WEB
|--------------------------------------------------------------------------
|
| Organización:
|
| 1. Públicas
| 2. Autenticadas
| 3. Autor
| 4. Autor + Administrador
| 5. Autor + Validador + Administrador
| 6. Validador
| 7. Validador + Administrador
| 8. Técnico + Administrador
| 9. Jefe de carrera + Administrador
| 10. Administración
|
*/


/*
|--------------------------------------------------------------------------
| 1. RUTAS PÚBLICAS
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('components.welcome');
})->name('home');


/*
|--------------------------------------------------------------------------
| Revisión mediante URL firmada
|--------------------------------------------------------------------------
|
| IMPORTANTE:
|
| Anteriormente existían dos rutas GET idénticas:
|
| /validations/{question}/review
|
| una pública firmada y otra para validador/admin.
|
| Eso genera una colisión.
|
| La ruta firmada queda ahora explícitamente separada.
|
*/

Route::get(
    '/validations/signed/{question}/review',
    [ValidationController::class, 'show']
)
    ->middleware([
        'signed',
        'auth.signed',
    ])
    ->name('validations.show.signed');


/*
|--------------------------------------------------------------------------
| 2. RUTAS AUTENTICADAS
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'verified',
])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard principal
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        DashboardController::class
    )->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | PROPUESTA DE PROMPTS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/prompts/propose',
        [PromptProposalController::class, 'create']
    )->name('prompts.propose');

    Route::post(
        '/prompts/propose',
        [PromptProposalController::class, 'store']
    )->name('prompts.propose.store');


    /*
    |--------------------------------------------------------------------------
    | ACCIONES MEDIANTE NOTIFICACIONES FIRMADAS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/questions/action/withdraw',
        [QuestionActionController::class, 'withdraw']
    )
        ->middleware('signed')
        ->name('questions.action.withdraw');


    Route::get(
        '/questions/action/resume/{question}',
        [QuestionActionController::class, 'resume']
    )
        ->middleware('signed')
        ->name('questions.action.resume');


    /*
    |--------------------------------------------------------------------------
    | 3. RUTAS SOLO PARA AUTOR
    |--------------------------------------------------------------------------
    |
    | IMPORTANTE:
    |
    | Las rutas estáticas como /questions/create deben declararse ANTES
    | de /questions/{question}.
    |
    */

    Route::middleware([
        'role:autor',
    ])->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Crear pregunta
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/questions/create',
            [QuestionController::class, 'create']
        )->name('questions.create');


        Route::post(
            '/questions',
            [QuestionController::class, 'store']
        )->name('questions.store');


        /*
        |--------------------------------------------------------------------------
        | Envío tradicional de pregunta a validación IA
        |--------------------------------------------------------------------------
        |
        | Se conserva por compatibilidad con vistas existentes.
        |
        */

        Route::post(
            '/questions/{question}/submit',
            QuestionSubmissionController::class
        )->name('questions.submit');


        /*
        |--------------------------------------------------------------------------
        | Carga Batch de preguntas
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/questions/batch-upload',
            [BatchValidationController::class, 'create']
        )->name('questions.batch.create');


        Route::post(
            '/questions/batch-upload',
            [BatchValidationController::class, 'store']
        )->name('questions.batch.store');
    });


    /*
    |--------------------------------------------------------------------------
    | 4. AUTOR + ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'role:autor,administrador',
    ])->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Listado
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/questions',
            [QuestionController::class, 'index']
        )->name('questions.index');


        /*
        |--------------------------------------------------------------------------
        | Edición
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/questions/{question}/edit',
            [QuestionController::class, 'edit']
        )->name('questions.edit');


        Route::put(
            '/questions/{question}',
            [QuestionController::class, 'update']
        )->name('questions.update');


        Route::delete(
            '/questions/{question}',
            [QuestionController::class, 'destroy']
        )->name('questions.destroy');


        /*
        |--------------------------------------------------------------------------
        | ENVÍO CANÓNICO A VALIDACIÓN IA
        |--------------------------------------------------------------------------
        |
        | Esta es la ruta recomendada para el nuevo flujo:
        |
        | QuestionSubmissionController
        |          ↓
        | ValidateQuestionJob
        |          ↓
        | AiValidatorFactory
        |
        */

        Route::post(
            '/questions/{question}/submit-for-ai-validation',
            QuestionSubmissionController::class
        )->name('questions.submit-for-ai');


        /*
        |--------------------------------------------------------------------------
        | Comparación
        |--------------------------------------------------------------------------
        |
        | La ruta estaba declarada dos veces en el archivo anterior.
        | Ahora existe UNA sola definición.
        |
        */

        Route::post(
            '/questions/{question}/compare-submit',
            ComparisonSubmissionController::class
        )->name('questions.compare.submit');


        /*
        |--------------------------------------------------------------------------
        | VALIDACIÓN DESDE ARCHIVOS DE PROMPT
        |--------------------------------------------------------------------------
        |
        | Esta funcionalidad ya no queda abierta a cualquier usuario autenticado.
        |
        */

        Route::prefix('validation-from-file')
            ->name('validation.from-file.')
            ->group(function () {

                Route::get(
                    '/create',
                    [FileValidationController::class, 'create']
                )->name('create');


                Route::post(
                    '/store',
                    [FileValidationController::class, 'store']
                )->name('store');
            });


        /*
        |--------------------------------------------------------------------------
        | QUESTIONS UPLOAD
        |--------------------------------------------------------------------------
        */

        Route::prefix('questions-upload')
            ->name('questions-upload.')
            ->group(function () {

                Route::get(
                    '/',
                    [BulkUploadController::class, 'create']
                )->name('create');


                Route::post(
                    '/',
                    [BulkUploadController::class, 'store']
                )->name('store');


                Route::get(
                    '/download-template',
                    [BulkUploadController::class, 'downloadQuestionsTemplate']
                )->name('download.template');
            });


        /*
        |--------------------------------------------------------------------------
        | BULK UPLOAD
        |--------------------------------------------------------------------------
        */

        Route::prefix('bulk-upload')
            ->name('bulk-upload.')
            ->group(function () {

                Route::get(
                    '/',
                    [BulkUploadController::class, 'create']
                )->name('create');


                Route::post(
                    '/',
                    [BulkUploadController::class, 'store']
                )->name('store');


                Route::get(
                    '/download-questions-template',
                    [BulkUploadController::class, 'downloadQuestionsTemplate']
                )->name('download.questions');


                Route::get(
                    '/download-criteria-template',
                    [BulkUploadController::class, 'downloadCriteriaTemplate']
                )->name('download.criteria');
            });


        /*
        |--------------------------------------------------------------------------
        | CONVERSOR DOCX
        |--------------------------------------------------------------------------
        */

        Route::prefix('tools')
            ->name('tools.')
            ->group(function () {

                Route::get(
                    '/docx-converter',
                    [DocxConverterController::class, 'create']
                )->name('docx-converter.create');


                Route::post(
                    '/docx-converter',
                    [DocxConverterController::class, 'store']
                )->name('docx-converter.store');
            });


        /*
        |--------------------------------------------------------------------------
        | EJECUCIÓN DE PROMPTS
        |--------------------------------------------------------------------------
        */

        Route::prefix('prompt-execution')
            ->name('prompt-execution.')
            ->group(function () {

                Route::get(
                    '/',
                    [PromptExecutionController::class, 'create']
                )->name('create');


                Route::post(
                    '/',
                    [PromptExecutionController::class, 'store']
                )->name('store');
            });
    });


    /*
    |--------------------------------------------------------------------------
    | 5. AUTOR + VALIDADOR + ADMINISTRADOR
    |--------------------------------------------------------------------------
    |
    | Se conserva por compatibilidad con funcionalidades/vistas existentes.
    |
    | NOTA:
    | QuestionSubmissionController aplica adicionalmente QuestionPolicy.
    |
    */

    Route::middleware([
        'role:autor,validador,administrador',
    ])->group(function () {

        Route::post(
            '/questions/{question}/submit-validation',
            QuestionSubmissionController::class
        )->name('questions.submit_validation');
    });


    /*
    |--------------------------------------------------------------------------
    | RUTAS DE CONSULTA DE PREGUNTA
    |--------------------------------------------------------------------------
    |
    | Se colocan DESPUÉS de /questions/create y otras rutas estáticas para
    | evitar que Laravel interprete "create" como {question}.
    |
    */

    Route::get(
        '/questions/{question}/progress',
        [QuestionController::class, 'progress']
    )->name('questions.progress');


    Route::get(
        '/questions/{question}/compare',
        [ComparisonController::class, 'show']
    )->name('questions.compare');


    Route::get(
        '/questions/{question}',
        [QuestionController::class, 'show']
    )->name('questions.show');


    /*
    |--------------------------------------------------------------------------
    | 6. RUTAS SOLO PARA VALIDADOR
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'role:validador',
    ])->group(function () {

        Route::get(
            '/validations/{question}',
            [ValidationController::class, 'show']
        )->name('validations.show');


        Route::post(
            '/validations/{question}',
            [ValidationController::class, 'store']
        )->name('validations.store');
    });


    /*
    |--------------------------------------------------------------------------
    | 7. VALIDADOR + ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'role:validador,administrador',
    ])->group(function () {

        Route::get(
            '/validations',
            [ValidationController::class, 'index']
        )->name('validations.index');


        Route::get(
            '/validations/{question}/review',
            [ValidationController::class, 'review']
        )->name('validations.review');


        Route::post(
            '/validations/{question}/review',
            [ValidationController::class, 'processReview']
        )->name('validations.process_review');
    });


    /*
    |--------------------------------------------------------------------------
    | 8. TÉCNICO + ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'role:tecnico,administrador',
    ])
        ->prefix('tools')
        ->name('tools.')
        ->group(function () {

            Route::get(
                '/text-sanitizer',
                [TextSanitizerController::class, 'create']
            )->name('text-sanitizer.create');


            Route::post(
                '/text-sanitizer',
                [TextSanitizerController::class, 'process']
            )->name('text-sanitizer.process');
        });


    /*
    |--------------------------------------------------------------------------
    | 9. JEFE DE CARRERA + ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/career-dashboard',
        [CareerDashboardController::class, 'index']
    )
        ->middleware([
            'role:jefe_carrera,administrador',
        ])
        ->name('career-dashboard.index');


    /*
    |--------------------------------------------------------------------------
    | 10. ADMINISTRACIÓN
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'role:administrador',
    ])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Usuarios
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'users',
                AdminUserController::class
            )->names('users');


            /*
            |--------------------------------------------------------------------------
            | Prompts
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'prompts',
                PromptController::class
            )->names('prompts');


            /*
            |--------------------------------------------------------------------------
            | Carreras
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'careers',
                CareerController::class
            )->names('careers');


            /*
            |--------------------------------------------------------------------------
            | Criterios
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'criteria',
                AdminCriterionController::class
            )->names('criteria');


            /*
            |--------------------------------------------------------------------------
            | Carga de criterios
            |--------------------------------------------------------------------------
            */

            Route::prefix('criteria-upload')
                ->name('criteria-upload.')
                ->group(function () {

                    Route::get(
                        '/',
                        [CriteriaUploadController::class, 'create']
                    )->name('create');


                    Route::post(
                        '/',
                        [CriteriaUploadController::class, 'store']
                    )->name('store');


                    Route::get(
                        '/download-template',
                        [CriteriaUploadController::class, 'downloadTemplate']
                    )->name('download.template');
                });


            /*
            |--------------------------------------------------------------------------
            | Asignación de validador
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '/questions/{question}/assign-validator',
                [QuestionAssignmentController::class, 'assign']
            )->name('questions.assign_validator');


            /*
            |--------------------------------------------------------------------------
            | Enviar pregunta a revisión humana
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '/questions/{question}/send-to-review',
                [QuestionStateController::class, 'sendToReview']
            )->name('questions.send_to_review');


            /*
            |--------------------------------------------------------------------------
            | Analytics
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/analytics',
                [AnalyticsController::class, 'index']
            )->name('analytics.index');


            /*
            |--------------------------------------------------------------------------
            | Reportes
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/reports',
                [ReportController::class, 'index']
            )->name('reports.index');
        });
});