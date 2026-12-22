<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        $this->allow('view', 'settings');

        return view('admin.settings', [
            'org' => Setting::get('org_name', ''),
            'provider' => Setting::get('ai_provider', ''),
            'gm' => Setting::get('gemini_model', ''),
            'om' => Setting::get('openai_model', ''),
            'hasGemini' => (bool) Setting::get('gemini_key', null, true),
            'hasOpenai' => (bool) Setting::get('openai_key', null, true),
            'active' => AiClient::config(),
            'notificationMail' => Setting::get('notification_mail', '1') !== '0',
            'webhookUrl' => Setting::get('notification_webhook_url', ''),
            'hasWebhookToken' => (bool) Setting::get('notification_webhook_token', null, true),
        ]);
    }

    public function update(Request $r)
    {
        $this->allow('update', 'settings');
        $d = $r->validate([
            'org_name' => 'required|string|max:120',
            'ai_provider' => 'nullable|in:gemini,openai',
            'gemini_model' => 'nullable|string|max:60',
            'openai_model' => 'nullable|string|max:60',
            'gemini_key' => 'nullable|string|max:200',
            'openai_key' => 'nullable|string|max:200',
            'notification_mail' => 'nullable|boolean',
            'notification_webhook_url' => 'nullable|url|max:500',
            'notification_webhook_token' => 'nullable|string|max:500',
        ]);
        Setting::put('org_name', $d['org_name']);
        Setting::put('ai_provider', $d['ai_provider'] ?? null);
        Setting::put('gemini_model', $d['gemini_model'] ?? null);
        Setting::put('openai_model', $d['openai_model'] ?? null);
        Setting::put('notification_mail', $r->boolean('notification_mail') ? '1' : '0');
        Setting::put('notification_webhook_url', $d['notification_webhook_url'] ?? '');

        if ($r->boolean('clear_webhook_token')) {
            Setting::put('notification_webhook_token', null);
        } elseif (! empty($d['notification_webhook_token'])) {
            Setting::put('notification_webhook_token', trim($d['notification_webhook_token']), true);
        }

        foreach (['gemini', 'openai'] as $p) {
            if ($r->boolean("clear_{$p}")) {
                Setting::put("{$p}_key", null);
            } elseif (! empty($d["{$p}_key"])) {
                Setting::put("{$p}_key", trim($d["{$p}_key"]), true);   // stored encrypted
            }
        }

        return back()->with('status', 'Settings saved.');
    }

    public function testAi()
    {
        $this->allow('update', 'settings');
        if (! AiClient::enabled()) {
            return back()->with('error', 'No AI key is configured yet.');
        }
        try {
            [$text, $model] = AiClient::chat('Reply with the single word OK.', [['role' => 'user', 'content' => 'ping']]);
        } catch (AiException $e) {
            return back()->with('error', 'AI test failed: '.$e->getMessage());
        }

        return back()->with('status', "AI connection works ({$model}): ".mb_substr($text, 0, 60));
    }
}
