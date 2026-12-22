<?php

namespace App\Console\Commands;

use App\Models\Capa;
use App\Models\Incident;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiTasks;
use App\Services\Ai\Copilot;
use App\Services\Ai\Fallbacks;
use App\Services\Kpi;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Self-verification of a fresh install: permissions, site isolation, KPI maths, every page for every role,
 * AI provider integration (HTTP faked — no key or network needed) and reminder idempotency.
 * WARNING: runs migrate:fresh --seed on the configured database. Use a scratch DB:  DB_DATABASE=/tmp/ehs-test.sqlite php artisan ehs:selftest
 */
class SelfTest extends Command
{
    protected $signature = 'ehs:selftest';

    protected $description = 'Run built-in verification checks (WIPES the configured database and re-seeds demo data).';

    private int $ok = 0;

    private int $fail = 0;

    private function check(string $name, bool $pass, string $info = ''): void
    {
        $pass ? $this->ok++ : $this->fail++;
        $this->line(($pass ? '  <info>PASS</info> ' : '  <error>FAIL</error> ').$name.($pass || $info === '' ? '' : "  → {$info}"));
    }

    private function fake(array $stubs): void
    {
        Http::swap(new HttpFactory);   // fresh recorder + stubs for each scenario
        Http::fake($stubs);
    }

    private function page(User $u, string $path): int
    {
        Auth::login($u);
        $site = $u->site_id && ! $u->isAdmin() ? $u->site_id : null;
        app()->instance('current_site', $site);
        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $res = $kernel->handle(Request::create($path, 'GET'));
        $kernel->terminate(Request::create($path), $res);

        return $res->getStatusCode();
    }

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusing to run in production.');

            return self::FAILURE;
        }
        $this->warn('Wiping '.config('database.connections.'.config('database.default').'.database').' and re-seeding demo data…');
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        Setting::query()->whereIn('key', ['gemini_key', 'openai_key', 'ai_provider'])->delete();
        config(['services.gemini.key' => null, 'services.openai.key' => null]);

        $this->info('Permission matrix');
        $u = fn (string $email) => User::where('email', $email)->firstOrFail();
        $matrix = [
            ['admin@safesite.test', 'delete', 'users', true], ['manager@safesite.test', 'delete', 'users', false], ['manager@safesite.test', 'approve', 'permits', true],
            ['supervisor@safesite.test', 'delete', 'incidents', false], ['supervisor@safesite.test', 'approve', 'capas', true], ['worker@safesite.test', 'create', 'incidents', true],
            ['worker@safesite.test', 'create', 'capas', false], ['worker@safesite.test', 'view', 'reports', false], ['auditor@safesite.test', 'view', 'incidents', true],
            ['auditor@safesite.test', 'create', 'incidents', false], ['auditor@safesite.test', 'export', 'capas', true],
        ];
        foreach ($matrix as [$e, $a, $m, $exp]) {
            $this->check("{$e} {$a} {$m} = ".($exp ? 'allow' : 'deny'), $u($e)->allows($a, $m) === $exp);
        }
        $inactive = $u('worker@safesite.test');
        $inactive->is_active = false;
        $this->check('deactivated user is denied everything', ! $inactive->allows('view', 'incidents'));

        $this->info('Every page renders for every role');
        $pages = ['/dashboard', '/incidents', '/incidents/create', '/capas', '/capas?view=board', '/inspections', '/schedules', '/templates', '/permits', '/permits/create', '/risk', '/risk/create', '/training', '/talks', '/r/chemicals', '/r/equipment', '/r/compliance', '/r/contractors', '/r/observations', '/r/drills', '/r/contacts', '/ai/photo', '/ai/copilot', '/ai/tools', '/reports', '/notifications', '/profile'];
        $adminPages = ['/admin/users', '/admin/audit', '/admin/settings', '/r/sites'];
        $deny = [
            'admin' => [], 'manager' => $adminPages, 'supervisor' => $adminPages,
            'worker' => array_merge($adminPages, ['/reports', '/risk/create', '/r/work-hours']),
            'auditor' => array_merge($adminPages, ['/incidents/create', '/permits/create', '/risk/create', '/ai/copilot', '/ai/tools']),
        ];
        $all = array_merge($pages, $adminPages, ['/r/work-hours']);
        foreach (['admin' => 'admin@safesite.test', 'manager' => 'manager@safesite.test', 'supervisor' => 'supervisor@safesite.test', 'worker' => 'worker@safesite.test', 'auditor' => 'auditor@safesite.test'] as $role => $e) {
            $user = $u($e);
            $bad = [];
            foreach ($all as $p) {
                $want = in_array($p, $deny[$role], true) ? 403 : 200;
                $got = $this->page($user, $p);
                if ($got !== $want) {
                    $bad[] = "{$p}={$got} (want {$want})";
                }
            }
            $this->check("{$role}: ".count($all).' pages return the expected status (200 / 403)', ! $bad, implode(', ', $bad));
        }

        $this->info('Site isolation');
        $k = $u('kiran@safesite.test');
        $this->page($k, '/dashboard');   // binds current_site = site 2
        $this->check('site-2 user cannot load a site-1 incident', Incident::find(1) === null);
        $this->check('site-2 user only sees site-2 incidents', Incident::pluck('site_id')->unique()->all() === [2]);
        app()->instance('current_site', null);
        $this->check('admin (all sites) sees both sites', Incident::pluck('site_id')->unique()->count() === 2);

        $this->info('KPI mathematics');
        app()->instance('current_site', null);
        $s = Kpi::snapshot()['safety'];
        $hours = (float) DB::table('work_hours')->where('month', '>=', now()->subMonths(12)->startOfMonth())->sum('hours');
        $rec = Incident::where('occurred_at', '>=', now()->subMonths(12)->startOfMonth())->where('is_recordable', true)->count();
        $this->check('TRIR = recordables × 200,000 ÷ hours', abs($s['trir'] - round($rec * 200000 / $hours, 2)) < 0.001, json_encode([$s['trir'], $rec, $hours]));
        $this->check('LTIFR and days-since-LTI present', $s['ltifr'] !== null && $s['days_since_lti'] !== null);

        $this->info('Offline AI (no key)');
        $this->check('AI disabled without a key', ! AiClient::enabled());
        $this->check('photo fallback has score, hazards, risk', ($p = Fallbacks::photo('Welding Bay', 'PPE Check'))['overall_score'] > 0 && count($p['hazards']) >= 2);
        $this->check('RCA fallback returns whys + actions', count(Fallbacks::rca('forklift hit a pedestrian')['whys']) >= 3);
        $this->check('JSA fallback steps within 1–5 and residual ≤ inherent', collect(Fallbacks::jsa('hot work welding')['steps'])->every(fn ($x) => $x['residual_likelihood'] <= $x['likelihood'] && $x['residual_severity'] <= $x['severity'] && $x['likelihood'] <= 5));
        $this->check('chemical fallback: known vs unknown', Fallbacks::chemical('Acetone') !== null && Fallbacks::chemical('Unobtainium') === null);
        $this->check('copilot offline answers from live data', str_contains(Copilot::offline('what is overdue?'), 'Overdue'));

        $this->info('AI provider integration (HTTP faked)');
        Setting::put('gemini_key', 'test-gemini-key', true);
        $this->check('API key stored encrypted at rest', DB::table('settings')->where('key', 'gemini_key')->value('value') !== 'test-gemini-key' && Setting::get('gemini_key', null, true) === 'test-gemini-key');
        $this->check('AI enabled once a key exists', AiClient::enabled() && AiClient::config()['provider'] === 'gemini');
        $hostile = ['overall_score' => 999, 'risk_level' => 'LOW', 'summary' => 'x', 'hazards' => [['title' => 'Open panel', 'category' => 'nonsense', 'severity' => 'CRITICAL', 'description' => 'd', 'standard' => '', 'actions' => "1. Isolate; 2. Close", 'ppe' => ['Hard Hat', 'Laser Cannon']], 'junk', null]];
        $this->fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => "```json\n".json_encode($hostile)."\n```"]]]]]])]);
        [$a, $offline, $model] = AiTasks::run('photo', ['zone' => 'Z', 'type' => 'PPE Check'], ['mime' => 'image/jpeg', 'base64' => 'AAAA']);
        $this->check('Gemini photo request: key header, system prompt, inline image, JSON mode', Http::recorded(fn ($r) => $r->hasHeader('x-goog-api-key', 'test-gemini-key') && str_contains($r->url(), 'generateContent') && data_get($r->data(), 'contents.0.parts.0.inlineData.data') === 'AAAA' && data_get($r->data(), 'generationConfig.responseMimeType') === 'application/json' && ! empty(data_get($r->data(), 'systemInstruction.parts.0.text')))->isNotEmpty());
        $this->check('code-fenced JSON parsed; not marked offline', ! $offline && $model !== null);
        $this->check('sanitizer clamps score, fixes enums, drops junk', $a['overall_score'] === 100 && $a['hazards'][0]['category'] === 'Other' && $a['hazards'][0]['severity'] === 'critical' && count($a['hazards']) === 1);
        $this->check('sanitizer never lowers risk below what hazards imply', $a['risk_level'] === 'critical');
        $this->check('sanitizer splits action text, strips numbering, keeps PPE as plain text', $a['hazards'][0]['actions'] === ['Isolate', 'Close'] && $a['hazards'][0]['ppe'] === ['Hard Hat', 'Laser Cannon']);
        $this->fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode(['title' => 'T', 'steps' => [['step' => 's', 'hazard' => 'h', 'likelihood' => 9, 'severity' => 0, 'residual_likelihood' => 9, 'residual_severity' => 9, 'controls' => [['level' => 'Magic', 'text' => 'c']]]]])]]]]]])]);
        [$j] = AiTasks::run('jsa', ['task' => 'x']);
        $st = $j['steps'][0];
        $this->check('JSA sanitizer: ratings 1–5, residual ≤ inherent, control level repaired', $st['likelihood'] === 5 && $st['severity'] === 1 && $st['residual_likelihood'] === 5 && $st['residual_severity'] === 1 && $st['controls'][0]['level'] === 'Administrative');
        foreach ([[401, 'rejected the API key', 401], [403, 'rejected the API key', 401], [429, 'rate limit', 429], [500, 'error (500)', 502]] as [$code, $needle, $status]) {
            $this->fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'nope']], $code)]);
            try {
                AiTasks::run('rca', ['description' => 'x']);
                $this->check("HTTP {$code} maps to a clear error", false, 'no exception');
            } catch (AiException $e) {
                $this->check("HTTP {$code} maps to a clear error", str_contains($e->getMessage(), $needle) && $e->status === $status, $e->getMessage().' / '.$e->status);
            }
        }
        $this->fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'this is not json']]]]]])]);
        try {
            AiTasks::run('rca', ['description' => 'x']);
            $this->check('invalid JSON from model is rejected', false);
        } catch (AiException $e) {
            $this->check('invalid JSON from model is rejected', str_contains($e->getMessage(), 'invalid JSON'));
        }
        $this->fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Open CAPA-0001 first.']]]]]])]);
        [$text] = AiClient::chat('sys', [['role' => 'assistant', 'content' => 'stale'], ['role' => 'user', 'content' => 'hi']]);
        $this->check('Gemini chat: first turn must be user, text returned', $text === 'Open CAPA-0001 first.' && Http::recorded(fn ($r) => data_get($r->data(), 'contents.0.role') === 'user')->isNotEmpty());
        Setting::put('ai_provider', 'openai');
        Setting::put('openai_key', 'test-openai-key', true);
        $this->fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode(['headline' => 'H', 'priorities' => ['a'], 'insights' => [['title' => 'T', 'tone' => 'weird', 'detail' => 'd', 'action' => 'x']]])]]]])]);
        [$ins, , $m] = AiTasks::run('insights', ['facts' => 'f']);
        $this->check('OpenAI request: bearer auth, json mode, system+user messages', Http::recorded(fn ($r) => $r->hasHeader('Authorization', 'Bearer test-openai-key') && data_get($r->data(), 'response_format.type') === 'json_object' && data_get($r->data(), 'messages.0.role') === 'system')->isNotEmpty());
        $this->check('OpenAI response parsed + tone enum repaired', $ins['headline'] === 'H' && $ins['insights'][0]['tone'] === 'warn' && $m === config('ehs.ai.openai_model'));
        $this->fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode(['overall_score' => 40, 'risk_level' => 'high', 'summary' => 's', 'hazards' => [], 'positives' => ['ok']])]]]])]);
        AiTasks::run('photo', ['zone' => 'Z', 'type' => 'PPE Check'], ['mime' => 'image/jpeg', 'base64' => 'BBBB']);
        $this->check('OpenAI vision sends data-URL image', Http::recorded(fn ($r) => str_starts_with((string) data_get($r->data(), 'messages.1.content.1.image_url.url'), 'data:image/jpeg;base64,BBBB'))->isNotEmpty());
        Setting::put('gemini_key', null);
        Setting::put('openai_key', null);
        Setting::put('ai_provider', null);

        $this->info('Workflows & reminders');
        $capa = Capa::where('status', 'pending_verification')->first();
        $this->check('seed contains a CAPA awaiting verification', $capa !== null);
        Auth::login($u('manager@safesite.test'));
        $first = Artisan::call('ehs:send-reminders') === 0 ? (int) DB::table('notifications')->count() : -1;
        Artisan::call('ehs:send-reminders');
        $this->check('reminders generated and idempotent on re-run', $first > 0 && (int) DB::table('notifications')->count() === $first, "first={$first}");
        $this->check('audit trail captured record changes', DB::table('audit_logs')->where('auditable_type', Capa::class)->exists());

        $this->newLine();
        $this->info('New feature checks');
        // analyze-safety JSON/base64 contract
        $admin = $u('admin@safesite.test');
        Auth::login($admin); app()->instance('current_site', null);
        $im = imagecreatetruecolor(100, 100); $bg = imagecolorallocate($im, 90, 110, 130); imagefill($im, 0, 0, $bg); ob_start(); imagejpeg($im); $img = base64_encode((string) ob_get_clean()); imagedestroy($im);
        $req = Request::create('/api/analyze-safety', 'POST', ['inspection_type' => 'PPE Check', 'zone' => 'Welding Bay', 'demo' => 1, 'photo_base64' => $img]);
        $req->setUserResolver(fn () => $admin);
        $res = app(\App\Http\Controllers\Api\AnalyzeSafetyController::class)($req, app(\App\Services\SafetyVisionService::class));
        $payload = json_decode((string) $res->getContent(), true);
        $this->check('analyze-safety returns JSON contract', $res->getStatusCode() === 200 && isset($payload['overallScore'], $payload['riskLevel'], $payload['hazards'], $payload['positiveObservations']) && is_array($payload['hazards']), 'status='.$res->getStatusCode());
        // shift audit download
        Auth::login($admin); app()->instance('current_site', null);
        $res2 = $this->page($admin, '/reports/shift-audit?date='.now()->toDateString().'&download=1');
        $this->check('shift audit download route returns 200', $res2 === 200, 'status='.$res2);
        // gas log / closeout checklist persistence
        $permit = \App\Models\Permit::first();
        $permit->update(['gas_readings_log' => [['at' => now()->toDateTimeString(), 'stage' => 'test', 'readings' => ['o2' => 20.9]]], 'closeout_checklist' => ['Work complete and area made safe']]);
        $fresh = $permit->fresh();
        $this->check('permit gas log + closeout checklist persist', is_array($fresh->gas_readings_log) && ($fresh->gas_readings_log[0]['stage'] ?? '') === 'test' && is_array($fresh->closeout_checklist) && count($fresh->closeout_checklist) === 1);
        // webhook no-op when unconfigured
        try { \App\Services\Notifier::webhook('t','b','/'); $hookOk = true; } catch (\Throwable $e) { $hookOk = false; }
        $this->check('webhook is a safe no-op when unconfigured', $hookOk);

        $this->line("<info>{$this->ok} passed</info>, ".($this->fail ? "<error>{$this->fail} failed</error>" : '0 failed'));

        return $this->fail ? self::FAILURE : self::SUCCESS;
    }
}
