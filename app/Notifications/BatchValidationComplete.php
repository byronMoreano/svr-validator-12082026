<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Bus\Batch; // Importante

class BatchValidationComplete extends Notification implements ShouldQueue
{
    use Queueable;

    protected $batch;

    /**
     * Crea una nueva instancia de la notificación.
     */
    public function __construct(Batch $batch)
    {
        $this->batch = $batch;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->line('¡Buenas noticias! El lote de validación de preguntas ha finalizado.')
                    ->line('Se procesaron exitosamente ' . $this->batch->totalJobs . ' preguntas.')
                    ->action('Ver Dashboard', route('dashboard'))
                    ->line('Gracias por usar nuestra aplicación.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'check_circle',
            'title' => 'Lote Completado',
            'body' => 'Se procesaron ' . $this->batch->totalJobs . ' preguntas.',
            'url' => route('questions.index'),
        ];
    }
}