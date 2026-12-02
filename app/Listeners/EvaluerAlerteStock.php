<?php

namespace App\Listeners;

use App\Events\StockModifie;
use App\Models\User;
use App\Notifications\StockCritiqueNotification;
use App\Services\AlerteService;
use Illuminate\Support\Facades\Notification;

class EvaluerAlerteStock
{
    public function __construct(private AlerteService $alertes)
    {
    }

    public function handle(StockModifie $evenement): void
    {
        $alerte = $this->alertes->evaluer($evenement->intrantId);

        if ($alerte === null) {
            return;
        }

        $destinataires = User::where('exploitation_id', $alerte->exploitation_id)
            ->where('role', 'responsable')
            ->where('actif', true)
            ->get();

        Notification::send($destinataires, new StockCritiqueNotification($alerte));
    }
}