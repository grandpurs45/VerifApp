<?php
declare(strict_types=1);
namespace App\Core;

final class VerificationGuard
{
    public static function label(array $verification): string
    {
        if ((int) ($verification['garde_duree_heures'] ?? 12) === 24) return '24 h';
        return match ($verification['garde_creneau'] ?? null) {
            'jour' => '12 h jour',
            'nuit' => '12 h nuit',
            default => '12 h',
        };
    }
}
