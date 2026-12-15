<?php

namespace App\Notifications;

use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class StaleQuestionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $question;

    /**
     * Crea una nueva instancia de notificación.
     */
    public function __construct(Question $question)
    {
        $this->question = $question;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database']; // Enviar a email y a la campana de BD
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::signedRoute('questions.action.resume', ['question' => $this->question->id]);

        return (new MailMessage)
            ->subject('Tienes un borrador pendiente')
            ->line("El reactivo {$this->question->code} lleva al menos 72 horas sin cambios.")
            ->line('Sigue disponible para editarlo y enviarlo a validación.')
            ->action('Continuar editando', $url);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'warning',
            'title' => 'Borrador pendiente',
            'body' => "El reactivo {$this->question->code} lleva al menos 72 horas sin cambios.",
            'url' => URL::signedRoute('questions.action.resume', ['question' => $this->question->id]),
        ];
    }
}
