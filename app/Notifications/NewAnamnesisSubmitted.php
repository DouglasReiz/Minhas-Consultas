<?php

namespace App\Notifications;

use App\Models\Anamnesis;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewAnamnesisSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Anamnesis $anamnesis) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** O alerta no painel é imediato; só o e-mail depende do worker da fila. */
    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
            'mail' => config('queue.default'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $patient = $this->anamnesis->patient;

        return (new MailMessage)
            ->subject("Nova anamnese recebida: {$patient->name}")
            ->greeting("Olá, {$notifiable->name}!")
            ->line("{$patient->name} acabou de preencher a anamnese e aguarda a sua avaliação.")
            ->action('Avaliar anamnese', route('anamneses.show', $this->anamnesis))
            ->line('Os dados de saúde ficam protegidos: só você acessa esta ficha.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'anamnesis_id' => $this->anamnesis->id,
            'patient_id' => $this->anamnesis->patient_id,
            'patient_name' => $this->anamnesis->patient->name,
            'message' => "{$this->anamnesis->patient->name} preencheu a anamnese.",
        ];
    }
}
