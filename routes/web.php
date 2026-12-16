<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\BatchValidationController;
use App\Http\Controllers\BulkUploadController;
use App\Http\Controllers\CareerDashboardController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\ComparisonSubmissionController;
use App\Http\Controllers\CriteriaUploadController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocxConverterController;
use App\Http\Controllers\FileValidationController;
use App\Http\Controllers\PromptExecutionController;
use App\Http\Controllers\PromptProposalController;
use App\Http\Controllers\QuestionActionController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionImageController;
use App\Http\Controllers\QuestionSubmissionController;
use App\Http\Controllers\TextSanitizerController;
use App\Http\Controllers\ValidationController;

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CareerController;
use App\Http\Controllers\Admin\CriterionController as AdminCriterionController;
use App\Http\Controllers\Admin\PromptController;
use App\Http\Controllers\Admin\QuestionAssignmentController;
use App\Http\Controllers\Admin\QuestionStateController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;

/*
|--------------------------------------------------------------------------
| Rutas Web
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| 1. RUTAS PÚBLICAS
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('components.welcome');
});

Route::get(
    '/validations/{question}/review',
    [ValidationController::class, 'show']
)
    ->middleware(['signed', 'auth.signed'])
    ->name('validations.show.signed');


/*
|--------------------------------------------------------------------------
| 2. RUTAS PROTEGIDAS
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'verified'])
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | A. TODOS LOS USUARIOS AUTENTICADOS
        |--------------------------------------------------------------------------
        */

        foreach (['preguntas' => 'questions', 'prompts' => 'prompts'] as $collection => $name) {
            Route::get("catalogo/{$collection}/{id?}", [\App\Http\Controllers\CatalogController::class, 'show'])
                ->whereNumber('id')
                ->name('catalog.'.$name);
        }

        Route::get(
            '/dashboard',
            DashboardController::class
        )->name('dashboard');

        Route::get(
            'questions/{question}/progress',
            [QuestionController::class, 'progress']
        )->name('questions.progress');

        Route::get(
            '/questions/{question}/compare',
            [ComparisonController::class, 'show']
        )->name('questions.compare');

        /*
         * Mantener esta ruta dinámica DESPUÉS de las rutas estáticas
         * /questions/create, /questions/batch-upload, etc.
         * Las rutas específicas de autor se declaran más abajo antes de
         * esta ruta de detalle.
         */

        Route::get(
            '/prompts/propose',
            [PromptProposalController::class, 'create']
        )->name('prompts.propose');

        Route::post(
            '/prompts/propose',
            [PromptProposalController::class, 'store']
        )->name('prompts.propose.store');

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

        Route::get(
            '/questions/action/withdraw',
            [QuestionActionController::class, 'withdraw']
        )
            ->name('questions.action.withdraw')
            ->middleware('signed');

        Route::get(
            '/questions/action/resume/{question}',
            [QuestionActionController::class, 'resume']
        )
            ->name('questions.action.resume')
            ->middleware('signed');


        /*
        |--------------------------------------------------------------------------
        | B. AUTOR
        |--------------------------------------------------------------------------
        */

        Route::middleware(['role:autor'])
            ->group(function () {

                Route::get(
                    '/questions/create',
                    [QuestionController::class, 'create']
                )->name('questions.create');

                Route::post(
                    '/questions',
                    [QuestionController::class, 'store']
                )->name('questions.store');

                Route::post(
                    'questions/{question}/submit',
                    QuestionSubmissionController::class
                )->name('questions.submit');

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
        | C. AUTOR Y ADMINISTRADOR
        |--------------------------------------------------------------------------
        */

        Route::middleware(['role:autor,administrador'])
            ->group(function () {

                Route::get(
                    '/questions',
                    [QuestionController::class, 'index']
                )->name('questions.index');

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

                Route::post(
                    'questions/{question}/compare-submit',
                    ComparisonSubmissionController::class
                )->name('questions.compare.submit');

                Route::post(
                    '/questions/{question}/submit-for-ai-validation',
                    QuestionSubmissionController::class
                )->name('questions.submit-for-ai');


                /*
                |--------------------------------------------------------------------------
                | IMÁGENES DEL ENUNCIADO
                |--------------------------------------------------------------------------
                |
                | Se reutiliza QuestionPolicy::update para asegurar que únicamente
                | el usuario autorizado a modificar el reactivo pueda agregar o
                | eliminar imágenes.
                |
                */

                Route::post(
                    '/questions/{question}/images',
                    [QuestionImageController::class, 'store']
                )->name('questions.images.store');

                Route::delete(
                    '/questions/{question}/images/{image}',
                    [QuestionImageController::class, 'destroy']
                )->name('questions.images.destroy');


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
        | D. DETALLE DE PREGUNTA
        |--------------------------------------------------------------------------
        |
        | Se declara después de /questions/create y otras rutas estáticas.
        |
        */

        Route::get(
            'questions/{question}',
            [QuestionController::class, 'show']
        )->name('questions.show');


        /*
        |--------------------------------------------------------------------------
        | E. AUTOR, VALIDADOR Y ADMINISTRADOR
        |--------------------------------------------------------------------------
        */

        Route::middleware(['role:autor,validador,administrador'])
            ->group(function () {

                Route::post(
                    'questions/{question}/submit-validation',
                    QuestionSubmissionController::class
                )->name('questions.submit_validation');
            });


        /*
        |--------------------------------------------------------------------------
        | F. VALIDADOR
        |--------------------------------------------------------------------------
        */

        Route::middleware(['role:validador'])
            ->group(function () {

                Route::get('dashboard/preguntas/{filter}', [DashboardController::class, 'validatorQuestions'])
                    ->name('dashboard.validator.questions');

                Route::prefix('prompts/mine')
                    ->name('prompts.mine.')
                    ->controller(PromptProposalController::class)
                    ->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::get('/{prompt}', 'show')->name('show');
                        Route::get('/{prompt}/edit', 'edit')->name('edit');
                        Route::put('/{prompt}', 'update')->name('update');
                        Route::post('/{prompt}/retry', 'retry')->name('retry');
                        Route::post('/{prompt}/preview', 'preview')->name('preview');
                    });

                Route::get(
                    'validations/{question}',
                    [ValidationController::class, 'review']
                )->name('validations.show');

                Route::post(
                    'validations/{question}',
                    [ValidationController::class, 'processReview']
                )->name('validations.store');
            });


        /*
        |--------------------------------------------------------------------------
        | G. VALIDADOR Y ADMINISTRADOR
        |--------------------------------------------------------------------------
        */

        Route::middleware(['role:validador,administrador'])
            ->group(function () {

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
        | H. TÉCNICO Y ADMINISTRADOR
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard/tecnico/{filter}', [DashboardController::class, 'technicalRecords'])
            ->middleware('role:tecnico')
            ->name('dashboard.technical.records');

        Route::middleware(['role:tecnico,administrador'])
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
        | I. JEFE DE CARRERA Y ADMINISTRADOR
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/career-dashboard',
            [CareerDashboardController::class, 'index']
        )
            ->middleware(['role:jefe_carrera,administrador'])
            ->name('career-dashboard.index');


        /*
        |--------------------------------------------------------------------------
        | J. ADMINISTRACIÓN
        |--------------------------------------------------------------------------
        */

        Route::middleware(['role:administrador'])
            ->prefix('admin')
            ->name('admin.')
            ->group(function () {

                Route::resource(
                    'users',
                    AdminUserController::class
                )->names('users');

                Route::resource(
                    'prompts',
                    PromptController::class
                )->names('prompts');

                Route::post('prompts/{prompt}/approve', [PromptController::class, 'approve'])->name('prompts.approve');
                Route::post('prompts/{prompt}/reject', [PromptController::class, 'reject'])->name('prompts.reject');
                Route::post('prompts/{prompt}/retry', [PromptController::class, 'retry'])->name('prompts.retry');

                Route::resource(
                    'careers',
                    CareerController::class
                )->names('careers');

                Route::resource(
                    'criteria',
                    AdminCriterionController::class
                )->names('criteria');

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

                Route::patch('/questions/{question}/activate', [QuestionStateController::class, 'activate'])
                    ->name('questions.activate');
                Route::patch('/questions/{question}/reject-permanently', [QuestionStateController::class, 'rejectPermanently'])
                    ->name('questions.reject_permanently');

                Route::patch(
                    '/questions/{question}/assign-validator',
                    [QuestionAssignmentController::class, 'assign']
                )->name('questions.assign_validator');

                /*
                 * Se conserva la ruta existente del proyecto.
                 * Si QuestionStateController fue retirado en tu versión actual,
                 * no copies esta ruta hasta confirmar el controlador.
                 */
                Route::patch(
                    '/questions/{question}/send-to-review',
                    [QuestionStateController::class, 'sendToReview']
                )->name('questions.send_to_review');

                Route::get(
                    '/analytics',
                    [AnalyticsController::class, 'index']
                )->name('analytics.index');

                Route::get(
                    '/reports',
                    [ReportController::class, 'index']
                )->name('reports.index');
            });
    });
