<?php

namespace App\Http\Controllers;

use App\Models\ChecklistTemplate;
use App\Models\InspectionSchedule;
use App\Models\User;
use App\Models\Zone;
use App\Services\Notifier;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index()
    {
        $this->allow('view', 'inspections');

        return view('inspections.schedules', [
            'items' => InspectionSchedule::with('template', 'zone', 'assignee')->orderBy('next_due')->get(), 'templates' => ChecklistTemplate::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'zones' => Zone::orderBy('name')->pluck('name', 'id'), 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $r)
    {
        $this->allow('create', 'schedules');
        $d = $r->validate(['template_id' => 'required|integer|exists:checklist_templates,id', 'zone_id' => 'nullable|integer|exists:zones,id', 'assigned_to' => 'nullable|integer|exists:users,id',
            'frequency' => 'required|in:'.implode(',', array_keys(config('ehs.check_frequencies'))), 'next_due' => 'required|date|after_or_equal:today']);
        $s = InspectionSchedule::create($d + ['is_active' => true]);
        if ($s->assigned_to) {
            Notifier::send(User::find($s->assigned_to), 'Recurring inspection assigned', $s->template->name.' — '.$s->frequency.', next due '.$s->next_due->format('d M'), route('schedules.index', [], false));
        }

        return back()->with('status', 'Schedule created.');
    }

    public function toggle(InspectionSchedule $schedule)
    {
        $this->allow('update', 'schedules');
        $schedule->update(['is_active' => ! $schedule->is_active]);

        return back()->with('status', $schedule->is_active ? 'Schedule resumed.' : 'Schedule paused.');
    }

    public function destroy(InspectionSchedule $schedule)
    {
        $this->allow('delete', 'schedules');
        $schedule->delete();

        return back()->with('status', 'Schedule deleted.');
    }
}
