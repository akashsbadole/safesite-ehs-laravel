<?php

namespace App\Services\Ai;

/** Deterministic, always-available insights derived from the KPI snapshot (no AI key required). */
class Insights
{
    public static function heuristic(array $k): array
    {
        $o = [];
        $add = function ($title, $detail, $tone, $action, $url = null) use (&$o) {
            $o[] = compact('title', 'detail', 'tone', 'action', 'url');
        };
        if ($k['capa']['critical_open']) {
            $add("{$k['capa']['critical_open']} critical hazard(s) still open", 'Critical items need a same-day owner and verified interim controls.', 'risk', 'Review each critical CAPA and confirm controls on the floor.', route('capas.index', ['severity' => 'critical']));
        }
        if ($k['capa']['overdue']) {
            $add("{$k['capa']['overdue']} corrective action(s) past due", 'Overdue actions erode trust in the system and leave hazards uncontrolled.', 'warn', 'Escalate in the daily huddle and reset dates with owners.', route('capas.index', ['overdue' => 1]));
        }
        $cat = $k['capa']['by_category'];
        if ($cat && reset($cat) >= 2) {
            $name = key($cat);
            $add("Recurring theme: {$name}", reset($cat).' open actions share this category.', 'warn', 'Look for a systemic fix (standard, training or design) instead of one-off repairs.');
        }
        $worst = collect($k['zones'])->whereNotNull('score')->sortBy('score')->first();
        if ($worst && $worst['score'] < 70) {
            $add("{$worst['zone']} is the weakest zone", "Average AI audit score {$worst['score']}/100.", 'risk', 'Run a focused walkthrough and raise inspection frequency there.', route('ai.photo.index'));
        }
        $s = $k['safety'];
        if ($s['near_miss'] + $s['injuries'] > 0) {
            $healthy = $s['injuries'] === 0 || $s['near_miss'] >= $s['injuries'] * 3;
            $add("Near-miss to injury ratio {$s['near_miss']}:{$s['injuries']}", $healthy ? 'Healthy reporting culture — keep investigating near-misses.' : 'Few near-misses are reported relative to injuries — encourage reporting.', $healthy ? 'ok' : 'warn', 'Recognise reporters and close near-miss actions quickly.', route('incidents.index'));
        }
        if ($k['training']['gaps']) {
            $add("{$k['training']['gaps']} competency gap(s)", "{$k['training']['expired']} missing or expired certificates for required courses.", $k['training']['expired'] ? 'risk' : 'warn', 'Book refreshers and restrict the related tasks until renewed.', route('training.index'));
        }
        if ($k['compliance']['expired'] || $k['compliance']['soon']) {
            $add('Statutory renewals needed', "{$k['compliance']['expired']} expired, {$k['compliance']['soon']} due soon.", $k['compliance']['expired'] ? 'risk' : 'warn', 'Start renewal paperwork now; expired licences can halt operations.', route('registry.index', 'compliance'));
        }
        if ($k['chemicals']['conflicts']) {
            $add(count($k['chemicals']['conflicts']).' chemical storage conflict(s)', $k['chemicals']['conflicts'][0]['a'].' ↔ '.$k['chemicals']['conflicts'][0]['b'].' in '.$k['chemicals']['conflicts'][0]['zone'], 'risk', 'Segregate incompatible materials immediately.', route('registry.index', 'chemicals'));
        }
        if ($k['drills']['overdue']) {
            $add('Emergency drill overdue', $k['drills']['last'] ? 'Last drill '.$k['drills']['last']->held_at->format('d M Y').'.' : 'No drill recorded.', 'warn', 'Schedule an unannounced evacuation drill this month.', route('registry.index', 'drills'));
        }
        if ($k['equipment']['overdue'] || $k['equipment']['soon']) {
            $add('Equipment inspections due', "{$k['equipment']['overdue']} overdue, {$k['equipment']['soon']} due soon.", $k['equipment']['overdue'] ? 'risk' : 'warn', 'Inspect or calibrate before further use.', route('registry.index', 'equipment'));
        }
        if ($k['inspections']['schedules_overdue']) {
            $add("{$k['inspections']['schedules_overdue']} scheduled inspection(s) overdue", 'Missed inspections reduce hazard detection.', 'warn', 'Assign and complete them this week.', route('schedules.index'));
        }
        if (! $o) {
            $add('No major gaps detected', 'Leading indicators look healthy.', 'ok', 'Keep up inspections and share good practice.');
        }

        return $o;
    }

    /** Plain-text fact sheet handed to the LLM for the weekly briefing. */
    public static function facts(array $k): string
    {
        $s = $k['safety'];
        $l = [
            "Days since last LTI: ".($s['days_since_lti'] ?? 'n/a').'; TRIR '.($s['trir'] ?? 'n/a').'; LTIFR '.($s['ltifr'] ?? 'n/a').'; recordables (12m) '.$s['recordables'].'; near-misses (12m) '.$s['near_miss'],
            "CAPA: {$k['capa']['open']} open, {$k['capa']['overdue']} overdue, {$k['capa']['critical_open']} critical; on-time closure ".($k['capa']['on_time_pct'] ?? 'n/a').'%',
            "Inspections (30d): {$k['inspections']['done_30']} done, avg score ".($k['inspections']['avg_score'] ?? 'n/a').", {$k['inspections']['schedules_overdue']} schedules overdue; AI photo avg ".($k['inspections']['ai_avg'] ?? 'n/a'),
            "Permits: {$k['permits']['active']} active, {$k['permits']['pending']} pending, {$k['permits']['expired']} expired-but-open",
            "Training compliance ".($k['training']['pct'] ?? 'n/a')."%, {$k['training']['gaps']} gaps",
            "Equipment: {$k['equipment']['overdue']} overdue, {$k['equipment']['soon']} due soon, {$k['equipment']['low_stock']} low stock",
            "Compliance register: {$k['compliance']['expired']} expired, {$k['compliance']['soon']} due soon",
            'Chemical conflicts: '.count($k['chemicals']['conflicts']).", SDS reviews due: {$k['chemicals']['sds_due']}",
            'Emergency drill overdue: '.($k['drills']['overdue'] ? 'yes' : 'no'),
            'Observations (30d): safe/positive '.$k['observations']['safe_30'].', unsafe '.$k['observations']['unsafe_30'],
        ];
        foreach ($k['zones'] as $z) {
            $l[] = "Zone {$z['zone']}: {$z['open']} open actions (critical {$z['critical']}), audit score ".($z['score'] ?? 'n/a');
        }
        foreach ($k['capa']['urgent'] as $c) {
            $l[] = "Urgent CAPA {$c->reference} [{$c->severity}] {$c->title} due {$c->due_date->format('Y-m-d')}";
        }

        return implode("\n", $l);
    }
}
