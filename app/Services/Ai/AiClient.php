<?php

namespace App\Services\Ai;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AiClient
{
    /** @return array{provider:string,key:string,model:string}|null */
    public static function config(): ?array
    {
        $gem = Setting::get('gemini_key', null, true) ?: config('services.gemini.key');
        $oai = Setting::get('openai_key', null, true) ?: config('services.openai.key');
        $pref = Setting::get('ai_provider');
        $provider = match (true) {
            $pref === 'openai' && $oai => 'openai',
            $pref === 'gemini' && $gem => 'gemini',
            (bool) $gem => 'gemini',
            (bool) $oai => 'openai',
            default => null,
        };
        if (! $provider) {
            return null;
        }

        return $provider === 'gemini'
            ? ['provider' => 'gemini', 'key' => $gem, 'model' => Setting::get('gemini_model') ?: config('ehs.ai.gemini_model')]
            : ['provider' => 'openai', 'key' => $oai, 'model' => Setting::get('openai_model') ?: config('ehs.ai.openai_model')];
    }

    public static function enabled(): bool
    {
        return self::config() !== null;
    }

    /** Ask for a JSON object. $image = ['mime'=>..,'base64'=>..] enables vision. @return array{0:array,1:string} [data, model] */
    public static function json(string $system, string $user, ?array $image = null): array
    {
        $c = self::config() ?? throw new AiException('No AI key configured.', 501);
        $text = $c['provider'] === 'gemini' ? self::gemini($c, $system, [['role' => 'user', 'content' => $user, 'image' => $image]], true) : self::openai($c, $system, [['role' => 'user', 'content' => $user, 'image' => $image]], true);

        return [self::parse($text), $c['model']];
    }

    /** @param array<int,array{role:string,content:string}> $messages */
    public static function chat(string $system, array $messages): array
    {
        $c = self::config() ?? throw new AiException('No AI key configured.', 501);
        $text = $c['provider'] === 'gemini' ? self::gemini($c, $system, $messages, false) : self::openai($c, $system, $messages, false);

        return [trim($text), $c['model']];
    }

    private static function gemini(array $c, string $system, array $messages, bool $json): string
    {
        $contents = [];
        foreach ($messages as $m) {
            $parts = [];
            if (! empty($m['image'])) {
                $parts[] = ['inlineData' => ['mimeType' => $m['image']['mime'], 'data' => $m['image']['base64']]];
            }
            $parts[] = ['text' => $m['content']];
            $contents[] = ['role' => $m['role'] === 'assistant' ? 'model' : 'user', 'parts' => $parts];
        }
        while ($contents && $contents[0]['role'] !== 'user') {
            array_shift($contents);
        }
        $gen = ['temperature' => 0.2] + ($json ? ['responseMimeType' => 'application/json'] : []);
        try {
            $r = Http::withHeaders(['x-goog-api-key' => $c['key']])->timeout(90)->acceptJson()
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$c['model']}:generateContent", ['systemInstruction' => ['parts' => [['text' => $system]]], 'contents' => $contents, 'generationConfig' => $gen]);
        } catch (ConnectionException $e) {
            throw new AiException('Could not reach Gemini: '.$e->getMessage());
        }
        if ($r->failed()) {
            self::fail('Gemini', $r->status(), (string) data_get($r->json(), 'error.message', ''));
        }
        $t = data_get($r->json(), 'candidates.0.content.parts.0.text');

        return is_string($t) && $t !== '' ? $t : throw new AiException('The model returned an empty response.');
    }

    private static function openai(array $c, string $system, array $messages, bool $json): string
    {
        $msgs = [['role' => 'system', 'content' => $system]];
        foreach ($messages as $m) {
            if (! empty($m['image'])) {
                $msgs[] = ['role' => 'user', 'content' => [['type' => 'text', 'text' => $m['content']], ['type' => 'image_url', 'image_url' => ['url' => 'data:'.$m['image']['mime'].';base64,'.$m['image']['base64'], 'detail' => 'high']]]];
            } else {
                $msgs[] = ['role' => $m['role'], 'content' => $m['content']];
            }
        }
        $body = ['model' => $c['model'], 'temperature' => 0.2, 'messages' => $msgs] + ($json ? ['response_format' => ['type' => 'json_object']] : []);
        try {
            $r = Http::withToken($c['key'])->timeout(90)->acceptJson()->post('https://api.openai.com/v1/chat/completions', $body);
        } catch (ConnectionException $e) {
            throw new AiException('Could not reach OpenAI: '.$e->getMessage());
        }
        if ($r->failed()) {
            self::fail('OpenAI', $r->status(), (string) data_get($r->json(), 'error.message', ''));
        }
        $t = data_get($r->json(), 'choices.0.message.content');

        return is_string($t) && $t !== '' ? $t : throw new AiException('The model returned an empty response.');
    }

    private static function fail(string $who, int $status, string $msg): never
    {
        throw match (true) {
            in_array($status, [401, 403], true) || str_contains(strtolower($msg), 'api key') => new AiException("{$who} rejected the API key. Check it under Settings → AI.", 401),
            $status === 429 => new AiException("{$who} rate limit or quota reached. Try again shortly.", 429),
            default => new AiException("{$who} error ({$status}): ".mb_substr($msg, 0, 200)),
        };
    }

    public static function parse(string $text): array
    {
        $t = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text)));
        $d = json_decode($t, true);
        if (! is_array($d) && preg_match('/\{.*\}/s', $t, $m)) {
            $d = json_decode($m[0], true);
        }

        return is_array($d) ? $d : throw new AiException('The model returned invalid JSON. Please retry.');
    }
}
