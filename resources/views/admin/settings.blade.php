@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<x-page-header title="Settings" subtitle="Organisation profile and AI configuration (bring your own key — stored encrypted)." />
<div class="grid gap-4 lg:grid-cols-3">
<form method="POST" action="{{ route('settings.update') }}" class="card grid gap-4 p-5 lg:col-span-2 md:grid-cols-2">@csrf @method('PUT')
    <x-field name="org_name" label="Organisation name" :value="$org" required class="md:col-span-2" />
    <h2 class="font-bold md:col-span-2">AI configuration</h2>
    <x-field name="ai_provider" label="Preferred provider" type="select" :options="['gemini' => 'Google Gemini', 'openai' => 'OpenAI']" :value="$provider" hint="Auto: Gemini if a Gemini key exists, else OpenAI." />
    <div></div>
    <div><x-field name="gemini_key" label="Gemini API key" type="password" :hint="$hasGemini ? 'A key is saved. Enter a new one to replace it.' : 'Not set'" autocomplete="off" />@if ($hasGemini)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="clear_gemini" value="1"> Remove saved key</label>@endif</div>
    <x-field name="gemini_model" label="Gemini model" :value="$gm" :hint="'Default: '.config('ehs.ai.gemini_model')" />
    <div><x-field name="openai_key" label="OpenAI API key" type="password" :hint="$hasOpenai ? 'A key is saved. Enter a new one to replace it.' : 'Not set'" autocomplete="off" />@if ($hasOpenai)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="clear_openai" value="1"> Remove saved key</label>@endif</div>
    <x-field name="openai_model" label="OpenAI model" :value="$om" :hint="'Default: '.config('ehs.ai.openai_model')" />
    <h2 class="font-bold md:col-span-2 pt-2 border-t border-slate-200">Notification delivery</h2>
    <div class="md:col-span-2 space-y-3">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notification_mail" value="1" class="h-4 w-4 accent-amber-500" @checked($notificationMail)> Send email notifications (in addition to in-app) when a mailer is configured</label>
        <x-field name="notification_webhook_url" label="Webhook URL (optional)" :value="$webhookUrl" hint="POSTed with JSON {title, body, url, key, app, sent_at}. Use for SMS/Teams/Slack gateways." />
        <div>
            <x-field name="notification_webhook_token" label="Webhook bearer token (optional)" type="password" :hint="$hasWebhookToken ? 'A token is saved. Enter a new one to replace it.' : 'Not set'" autocomplete="off" />
            @if ($hasWebhookToken)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="clear_webhook_token" value="1"> Remove saved token</label>@endif
        </div>
        <p class="text-xs text-slate-500">Mail delivery uses your configured Laravel mailer (<code>MAIL_MAILER</code>). Webhook failures are logged and never block the main workflow.</p>
    </div>
    <div class="md:col-span-2"><button class="btn btn-primary">Save settings</button></div>
</form>
<div class="card h-fit space-y-3 p-5 text-sm"><h2 class="font-bold">AI status</h2>
    @if ($active)<p>✅ Active: <b>{{ $active['provider'] }}</b> · model <b>{{ $active['model'] }}</b></p><form method="POST" action="{{ route('settings.test') }}">@csrf<button class="btn btn-dark btn-sm">Test connection</button></form>
    @else<p>⚪ No key configured. All AI features run in offline mode using the built-in rule-based library.</p>@endif
    <p class="text-xs text-slate-500">Keys can also come from <code>GEMINI_API_KEY</code> / <code>OPENAI_API_KEY</code> in <code>.env</code>. Keys saved here override the environment and are encrypted with your <code>APP_KEY</code>.</p></div>
</div>
@endsection
