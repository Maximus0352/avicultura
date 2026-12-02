<?php

namespace App\Notifications;

use App\Models\Alerte;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class StockCritiqueNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Alerte $alerte)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Avicultura : stock critique')
            ->greeting('Bonjour ' . $notifiable->nom . ',')
            ->line($this->alerte->message)
            ->action('Consulter les alertes', route('alertes.index'))
            ->line('Cette alerte sera résolue automatiquement lorsque le stock repassera au-dessus du seuil.')
            ->salutation('L\'équipe Avicultura');
    }
}