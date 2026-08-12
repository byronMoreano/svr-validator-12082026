<?php

namespace App\Jobs;

use App\Models\Question;
use App\Services\ParameterService;
use App\Services\ValidationProcessorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class FinalizeQuestionValidationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    public function __construct(
        public readonly int $questionId,
        public readonly string $engineName,
        public readonly bool $successful = true,
        public readonly ?string $finalStatus = null,
        public readonly ?string $errorMessage = null
    ) {
        $this->onQueue(
            $this->resolveQueueName()
        );
    }

    public function handle(
        ValidationProcessorService $processor
    ): void {
        $question = Question::query()
            ->with('author')
            ->find($this->questionId);

        if ($question === null) {
            Log::error(
                'FinalizeQuestionValidationJob no encontró la pregunta.',
                [
                    'question_id' => $this->questionId,
                    'engine' => $this->engineName,
                ]
            );

            return;
        }

        if ($this->successful) {
            Log::info(
                'Finalizando correctamente validación agrupada.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engineName,
                    'final_status' => $this->finalStatus,
                ]
            );

            $processor->finalizeSuccessfulProcessing(
                question: $question,
                engineName: $this->engineName,
                finalStatus: $this->finalStatus
            );

            return;
        }

        Log::warning(
            'Finalizando validación agrupada con error.',
            [
                'question_id' => $question->id,
                'engine' => $this->engineName,
                'error' => $this->errorMessage,
            ]
        );

        $exception = new RuntimeException(
            $this->errorMessage
                ?: 'La validación agrupada no pudo completarse.'
        );

        $processor->finalizeFailedProcessing(
            question: $question,
            engineName: $this->engineName,
            exception: $exception
        );
    }

    public function backoff(): array
    {
        return [
            30,
            60,
            120,
        ];
    }

    public function tags(): array
    {
        return [
            'ai-validation-finalization',
            "question:{$this->questionId}",
            "engine:{$this->engineName}",
            $this->successful
                ? 'result:success'
                : 'result:failure',
        ];
    }

    public function failed(
        Throwable $exception
    ): void {
        Log::emergency(
            'FinalizeQuestionValidationJob falló permanentemente.',
            [
                'question_id' => $this->questionId,
                'engine' => $this->engineName,
                'successful' => $this->successful,
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
            ]
        );
    }

    private function resolveQueueName(): string
    {
        try {
            $queue = app(
                ParameterService::class
            )->string(
                'ai.queue',
                'high'
            );

            if (
                $queue !== null
                && trim($queue) !== ''
            ) {
                return trim($queue);
            }
        } catch (Throwable) {
            // Fallback si todavía no está disponible parametrización.
        }

        return 'high';
    }
}