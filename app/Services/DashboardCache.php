<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardCache
{
    public static function version(int $fermeId): string
    {
        return (string) Cache::get("dashboard:version:{$fermeId}", '0');
    }

    public static function invalider(?int $fermeId): void
    {
        if ($fermeId === null) {
            return;
        }

        DB::afterCommit(fn () => Cache::forever("dashboard:version:{$fermeId}", (string) hrtime(true)));
    }

    public static function souvenir(int $fermeId, string $suffixe, int $secondes, callable $calcul): array
    {
        $cle = "dashboard:{$fermeId}:v" . self::version($fermeId) . ":{$suffixe}";

        return Cache::remember($cle, $secondes, $calcul);
    }
}