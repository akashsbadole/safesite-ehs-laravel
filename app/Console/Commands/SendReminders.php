<?php

namespace App\Console\Commands;

use App\Models\Capa;
use App\Models\ComplianceItem;
use App\Models\Equipment;
use App\Models\InspectionSchedule;
use App\Models\Permit;
use App\Services\Notifier;
use App\Services\TrainingService;
use App\Support\Expiry;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'ehs:send-reminders';

    protected $description = 'Notify owners and managers about overdue / expiring CAPA, permits, inspections, equipment, licences and training (idempotent per day).';

    public function handle(): int
    {
        $n = 0;
        $today = now()->toDateString();
        $mgr = Notifier::managers();

        foreach (Capa::withoutGlobalScopes()->where('status', '!=', 'closed')->whereNotNull('assigned_to')->with('assignee')->get() as $c) {
            $d = (int) now()->startOfDay()->diffInDays($c->due_date, false);
            if ($d < 0) {
                $n += Notifier::send($c->assignee, "CAPA overdue: {$c->reference}", "{$c->title} was due ".$c->due_date->format('d M'), route('capas.show', $c, false), "capa-{$c->id}-overdue-{$today}");
                if ($c->severity === 'critical') {
                    $n += Notifier::send($mgr, "Critical CAPA overdue: {$c->reference}", $c->title, route('capas.show', $c, false), "capa-{$c->id}-mgr-{$today}");
                }
            } elseif ($d <= 2) {
                $n += Notifier::send($c->assignee, "CAPA due soon: {$c->reference}", "{$c->title} is due ".$c->due_date->format('d M'), route('capas.show', $c, false), "capa-{$c->id}-soon-{$today}");
            }
        }
        foreach (Permit::withoutGlobalScopes()->whereIn('status', ['approved', 'active'])->where('valid_to', '<', now())->with('requester')->get() as $p) {
            $n += Notifier::send($p->requester, "Permit expired: {$p->reference}", 'Stop work and close out the permit.', route('permits.show', $p, false), "permit-{$p->id}-expired");
            $n += Notifier::send($mgr, "Permit expired but open: {$p->reference}", $p->title, route('permits.show', $p, false), "permit-{$p->id}-expired-mgr");
        }
        foreach (InspectionSchedule::withoutGlobalScopes()->where('is_active', true)->whereNotNull('assigned_to')->whereDate('next_due', '<=', $today)->with('template', 'assignee')->get() as $s) {
            $n += Notifier::send($s->assignee, "Inspection due: {$s->template->name}", 'Scheduled for '.$s->next_due->format('d M'), route('schedules.index', [], false), "sched-{$s->id}-{$today}");
        }
        foreach (ComplianceItem::withoutGlobalScopes()->get() as $c) {
            if (in_array($st = Expiry::status($c->expires_on, 30), ['expired', 'soon'], true)) {
                $n += Notifier::send($mgr, ($st === 'expired' ? 'Licence expired: ' : 'Licence expiring: ').$c->title, 'Expires '.$c->expires_on->format('d M Y'), route('registry.show', ['compliance', $c->id], false), "comp-{$c->id}-{$st}-".now()->format('Y-m'));
            }
        }
        foreach (Equipment::withoutGlobalScopes()->get() as $e) {
            if (in_array($st = Expiry::status($e->next_due_on, 7), ['expired', 'soon'], true)) {
                $n += Notifier::send($mgr, ($st === 'expired' ? 'Equipment overdue: ' : 'Equipment due this week: ').$e->name, 'Due '.$e->next_due_on->format('d M Y'), route('registry.show', ['equipment', $e->id], false), "eq-{$e->id}-{$st}-".now()->format('o-W'));
            }
        }
        foreach (TrainingService::gaps() as $g) {
            if (in_array($g['status'], ['expired', 'missing'], true) || ($g['record'] && Expiry::days($g['record']->expires_on) <= 30)) {
                $n += Notifier::send($g['user'], "Training {$g['status']}: {$g['course']->name}", 'Please book a refresher.', route('training.person', $g['user'], false), "train-{$g['user']->id}-{$g['course']->id}-".now()->format('Y-m'));
            }
        }
        $this->info("Sent {$n} notification(s).");

        return self::SUCCESS;
    }
}
