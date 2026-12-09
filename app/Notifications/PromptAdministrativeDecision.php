<?php

namespace App\Notifications;

use App\Models\Prompt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PromptAdministrativeDecision extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Prompt $prompt,
        public string $decision,
        public string $reason
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'prompt_id' => $this->prompt->id,
            'decision' => $this->decision,
            'message' => "El administrador marcó el prompt '{$this->prompt->name}' como {$this->decision}.",
            'reason' => $this->reason,
            'link' => $notifiable->role === 'validador'
                ? route('prompts.mine.show', $this->prompt)
                : route('dashboard'),
        ];
    }
}
