<?php

namespace App\Support;

class Ui
{
    public static function tone(?string $v): string
    {
        return match (strtolower((string) $v)) {
            'critical', 'expired', 'overdue', 'rejected', 'fail', 'failed', 'denied', 'suspended', 'unsafe', 'unsafe_act', 'unsafe_condition', 'lost_time', 'open', 'missing' => 'bg-red-100 text-red-700',
            'high', 'investigating', 'medical_treatment', 'actions' => 'bg-orange-100 text-orange-800',
            'medium', 'soon', 'pending', 'in_progress', 'draft', 'reported', 'near_miss', 'first_aid', 'low_stock', 'due_soon' => 'bg-amber-100 text-amber-800',
            'pending_verification', 'approved', 'active', 'info', 'scheduled' => 'bg-sky-100 text-sky-800',
            'low', 'valid', 'closed', 'pass', 'passed', 'resolved', 'safe', 'positive', 'completed' => 'bg-emerald-100 text-emerald-800',
            default => 'bg-slate-100 text-slate-700',
        };
    }

    public static function label(?string $v): string
    {
        $map = array_merge(config('ehs.incident_types'), config('ehs.capa_statuses'), config('ehs.permit_statuses'), config('ehs.incident_statuses'), config('ehs.severities'));

        return $map[$v] ?? ucfirst(str_replace('_', ' ', (string) $v));
    }

    public static function score(int $s): string
    {
        return $s >= 80 ? 'text-emerald-600' : ($s >= 60 ? 'text-amber-600' : 'text-red-600');
    }

    public static function riskTone(int $score): string
    {
        return match (true) {
            $score >= 17 => 'bg-red-500 text-white', $score >= 10 => 'bg-orange-500 text-white',
            $score >= 5 => 'bg-amber-400 text-slate-900', default => 'bg-emerald-500 text-white',
        };
    }

    public static function riskLabel(int $score): string
    {
        return match (true) {
            $score >= 17 => 'Extreme', $score >= 10 => 'High', $score >= 5 => 'Medium', default => 'Low',
        };
    }
}
