<?php

namespace App\Support;

/**
 * Source unique de la sémantique des couleurs d'état.
 *
 * Les couleurs vives sont réservées aux états : une même couleur garde
 * le même sens dans tout le logiciel (rouge = danger, ambre = à surveiller…).
 */
final class StatusStyle
{
    public const TONES = ['success', 'info', 'warning', 'danger', 'neutral', 'brand'];

    /** @var array<string, string> */
    private const STATUS_TONES = [
        // Équipements (equipements.etat)
        'en stock' => 'success',
        'distribué' => 'info',
        'en maintenance' => 'warning',
        'en panne' => 'danger',
        'retiré' => 'neutral',
        // Maintenances (maintenances.statut)
        'planifiée' => 'info',
        'en cours' => 'warning',
        'terminée' => 'success',
        'annulée' => 'neutral',
        'en retard' => 'danger',
        // Demandes d'intervention (statut, urgence)
        'nouvelle' => 'warning',
        'acceptée' => 'success',
        'rejetée' => 'neutral',
        'urgente' => 'danger',
        'normale' => 'neutral',
    ];

    /** @var array<string, array{badge: string, dot: string}> */
    private const TONE_CLASSES = [
        'success' => ['badge' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'dot' => 'bg-emerald-600'],
        'info' => ['badge' => 'bg-sky-50 text-sky-800 ring-sky-200', 'dot' => 'bg-sky-600'],
        'warning' => ['badge' => 'bg-amber-50 text-amber-900 ring-amber-200', 'dot' => 'bg-amber-500'],
        'danger' => ['badge' => 'bg-red-50 text-red-800 ring-red-200', 'dot' => 'bg-red-600'],
        'neutral' => ['badge' => 'bg-slate-100 text-slate-700 ring-slate-200', 'dot' => 'bg-slate-500'],
        'brand' => ['badge' => 'bg-brand-50 text-brand-800 ring-brand-200', 'dot' => 'bg-brand-600'],
    ];

    public static function tone(?string $status): string
    {
        return self::STATUS_TONES[mb_strtolower(trim((string) $status))] ?? 'neutral';
    }

    public static function badgeClasses(string $tone): string
    {
        return self::TONE_CLASSES[self::normalizeTone($tone)]['badge'];
    }

    public static function dotClasses(string $tone): string
    {
        return self::TONE_CLASSES[self::normalizeTone($tone)]['dot'];
    }

    private static function normalizeTone(string $tone): string
    {
        return in_array($tone, self::TONES, true) ? $tone : 'neutral';
    }
}
