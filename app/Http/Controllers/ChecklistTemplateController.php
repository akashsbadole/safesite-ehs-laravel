<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use Illuminate\Http\Request;

class ChecklistTemplateController extends Controller
{
    public function index()
    {
        $this->allow('view', 'inspections');

        return view('inspections.templates', ['items' => ChecklistTemplate::withCount('items')->orderBy('name')->get()]);
    }

    public function create()
    {
        $this->allow('create', 'templates');

        return view('inspections.template-form', ['item' => null, 'text' => '']);
    }

    public function edit(ChecklistTemplate $template)
    {
        $this->allow('update', 'templates');
        $text = $template->items->map(fn ($i) => ($i->section ?: 'General').' :: '.$i->text.($i->critical ? ' :: critical' : ''))->implode(PHP_EOL);

        return view('inspections.template-form', ['item' => $template, 'text' => $text]);
    }

    private function save(Request $r, ?ChecklistTemplate $t): ChecklistTemplate
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'type' => 'required|in:inspection,audit,pre_use', 'description' => 'nullable|string|max:1000', 'items' => 'required|string|max:20000', 'is_active' => 'nullable|boolean']);
        $t = $t ?? new ChecklistTemplate;
        $t->fill(['name' => $d['name'], 'type' => $d['type'], 'description' => $d['description'] ?? null, 'is_active' => $r->boolean('is_active', true)])->save();
        $t->items()->delete();
        $n = 0;
        foreach (preg_split('/\R/', $d['items']) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $p = array_map('trim', explode('::', $line));
            if (count($p) === 1) {
                $p = ['General', $p[0]];
            }
            ChecklistItem::create(['template_id' => $t->id, 'section' => $p[0], 'text' => $p[1], 'critical' => isset($p[2]) && str_starts_with(strtolower($p[2]), 'crit'), 'sort' => $n++]);
        }

        return $t;
    }

    public function store(Request $r)
    {
        $this->allow('create', 'templates');
        $t = $this->save($r, null);

        return redirect()->route('templates.index')->with('status', "Template “{$t->name}” created.");
    }

    public function update(Request $r, ChecklistTemplate $template)
    {
        $this->allow('update', 'templates');
        $this->save($r, $template);

        return redirect()->route('templates.index')->with('status', 'Template updated.');
    }

    public function destroy(ChecklistTemplate $template)
    {
        $this->allow('delete', 'templates');
        $template->items()->delete();
        $template->delete();

        return redirect()->route('templates.index')->with('status', 'Template deleted.');
    }
}
