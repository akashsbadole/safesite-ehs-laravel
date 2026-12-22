<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Services\TrainingService;
use Illuminate\Http\Request;

class TrainingController extends Controller
{
    public function index(Request $r)
    {
        $this->allow('view', 'training');
        $m = TrainingService::matrix();
        if ($r->query('export') === 'csv') {
            $this->allow('export', 'training');

            return response()->streamDownload(function () use ($m) {
                $h = fopen('php://output', 'w');
                fputcsv($h, array_merge(['Employee', 'Job title'], $m['courses']->pluck('name')->all()));
                foreach ($m['users'] as $u) {
                    fputcsv($h, array_merge([$u->name, $u->job_title], $m['courses']->map(function ($c) use ($m, $u) {
                        $cell = $m['cells'][$u->id][$c->id];

                        return $cell['status'] ? ($cell['status'].($cell['record'] ? ' ('.$cell['record']->expires_on->format('Y-m-d').')' : '')) : '';
                    })->all()));
                }
                fclose($h);
            }, 'training-matrix-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv']);
        }

        return view('training.index', $m + ['pct' => TrainingService::compliancePct()]);
    }

    public function storeRecord(Request $r)
    {
        $this->allow('create', 'training');
        $d = $r->validate(['user_id' => 'required|integer|exists:users,id', 'course_id' => 'required|integer|exists:courses,id', 'completed_on' => 'required|date|before_or_equal:today', 'certificate_no' => 'nullable|string|max:80', 'trainer' => 'nullable|string|max:120']);
        $course = Course::findOrFail($d['course_id']);
        TrainingRecord::create($d + ['expires_on' => \Carbon\Carbon::parse($d['completed_on'])->addMonths($course->valid_months)->toDateString()]);

        return back()->with('status', 'Training record saved.');
    }

    public function destroyRecord(TrainingRecord $record)
    {
        $this->allow('delete', 'training');
        $record->delete();

        return back()->with('status', 'Record deleted.');
    }

    public function person(User $user)
    {
        $this->allow('view', 'training');

        return view('training.person', ['u' => $user->load('trainingRecords.course', 'requirements'), 'courses' => Course::orderBy('name')->get()]);
    }

    public function requirements(Request $r, User $user)
    {
        $this->allow('update', 'training');
        $d = $r->validate(['courses' => 'nullable|array', 'courses.*' => 'integer|exists:courses,id']);
        $user->requirements()->sync($d['courses'] ?? []);

        return back()->with('status', 'Required courses updated.');
    }
}
