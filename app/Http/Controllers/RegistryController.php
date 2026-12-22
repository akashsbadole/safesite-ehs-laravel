<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RegistryController extends Controller
{
    private function def(string $key): array
    {
        $d = config("registers.$key");
        abort_unless($d, 404);

        return $d + ['key' => $key];
    }

    public static function options(array $f): array
    {
        if ($f['type'] === 'zone') {
            return Zone::orderBy('name')->pluck('name', 'id')->all();
        }
        $o = $f['options'] ?? [];
        if ($o === 'users') {
            return User::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
        }
        if (is_string($o) && str_starts_with($o, 'config:')) {
            $o = config(substr($o, 7));
        }

        return array_is_list($o) ? array_combine($o, $o) : $o;
    }

    private function fields(array $d): array
    {
        return array_map(fn ($f) => $f + ['options_resolved' => in_array($f['type'], ['select', 'multi', 'zone'], true) ? self::options($f) : []], $d['fields']);
    }

    public function index(Request $r, string $register)
    {
        $d = $this->def($register);
        $this->allow('view', $d['module']);
        $q = $d['model']::query()->with($d['with'] ?? []);
        if ($s = trim((string) $r->query('q'))) {
            $q->where(function ($w) use ($d, $s) {
                foreach ($d['search'] ?? [] as $col) {
                    $w->orWhere($col, 'like', "%{$s}%");
                }
            });
        }
        foreach ($d['filters'] ?? [] as $f) {
            if ($r->filled($f['name'])) {
                $q->where($f['name'], $r->query($f['name']));
            }
        }
        if (collect($d['fields'])->contains('name', 'zone_id') && $r->filled('zone_id')) {
            $q->where('zone_id', $r->query('zone_id'));
        }
        $q->orderBy($d['order'][0] ?? 'id', $d['order'][1] ?? 'desc');

        if ($r->query('export') === 'csv') {
            $this->allow('export', $d['module']);

            return $this->csv($d, $q->get());
        }
        $rows = $q->paginate(20)->withQueryString();
        $extras = isset($d['extras']) ? call_user_func($d['extras']) : [];

        return view('registers.index', ['d' => $d, 'rows' => $rows, 'extras' => $extras, 'zones' => Zone::orderBy('name')->pluck('name', 'id'),
            'filters' => array_map(fn ($f) => $f + ['opts' => self::options($f + ['type' => 'select'])], $d['filters'] ?? [])]);
    }

    private function csv(array $d, $rows)
    {
        $cols = $d['columns'];

        return response()->streamDownload(function () use ($cols, $rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, array_column($cols, 'label'));
            foreach ($rows as $row) {
                fputcsv($h, array_map(function ($c) use ($row) {
                    $v = data_get($row, $c['key']);

                    return is_array($v) ? implode('; ', $v) : ($v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : (is_bool($v) ? ($v ? 'Yes' : 'No') : $v));
                }, $cols));
            }
            fclose($h);
        }, $d['key'].'-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function create(string $register)
    {
        $d = $this->def($register);
        $this->allow('create', $d['module']);

        return view('registers.form', ['d' => $d, 'item' => null, 'fields' => $this->fields($d)]);
    }

    private function payload(Request $r, array $d, ?int $id = null): array
    {
        $rules = [];
        foreach ($d['fields'] as $f) {
            $rules[$f['name']] = str_replace('{id}', (string) $id, $f['rules']);
            if ($f['type'] === 'multi') {
                $rules[$f['name'].'.*'] = 'string|max:80';
            }
        }
        $data = Validator::make($r->all(), $rules)->validate();
        foreach ($d['fields'] as $f) {
            $n = $f['name'];
            if ($f['type'] === 'bool') {
                $data[$n] = $r->boolean($n);
            } elseif ($f['type'] === 'lines') {
                $data[$n] = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($data[$n] ?? '')))));
            } elseif ($f['type'] === 'multi') {
                $data[$n] = array_values($data[$n] ?? []);
            }
        }
        foreach ($d['defaults'] ?? [] as $k => $v) {
            if ($id === null) {
                $data[$k] = $v === '@user' ? auth()->id() : $v;
            }
        }
        if (isset($d['before_save'])) {
            $data = call_user_func($d['before_save'], $data);
        }

        return $data;
    }

    public function store(Request $r, string $register)
    {
        $d = $this->def($register);
        $this->allow('create', $d['module']);
        $item = $d['model']::create($this->payload($r, $d));

        return redirect()->route('registry.show', [$register, $item])->with('status', $d['singular'].' created.');
    }

    public function show(string $register, int $id)
    {
        $d = $this->def($register);
        $this->allow('view', $d['module']);
        $item = $d['model']::findOrFail($id);

        return view('registers.show', ['d' => $d, 'item' => $item, 'fields' => $this->fields($d)]);
    }

    public function edit(string $register, int $id)
    {
        $d = $this->def($register);
        $this->allow('update', $d['module']);

        return view('registers.form', ['d' => $d, 'item' => $d['model']::findOrFail($id), 'fields' => $this->fields($d)]);
    }

    public function update(Request $r, string $register, int $id)
    {
        $d = $this->def($register);
        $this->allow('update', $d['module']);
        $item = $d['model']::findOrFail($id);
        $item->update($this->payload($r, $d, $id));

        return redirect()->route('registry.show', [$register, $item])->with('status', $d['singular'].' updated.');
    }

    public function destroy(string $register, int $id)
    {
        $d = $this->def($register);
        $this->allow('delete', $d['module']);
        $d['model']::findOrFail($id)->delete();

        return redirect()->route('registry.index', $register)->with('status', $d['singular'].' deleted.');
    }

    public function action(Request $r, string $register, int $id, string $action)
    {
        $d = $this->def($register);
        $a = $d['actions'][$action] ?? abort(404);
        $this->allow($a['verb'] ?? 'update', $d['module']);
        $msg = call_user_func($a['handler'], $d['model']::findOrFail($id));

        return back()->with('status', $msg);
    }
}
