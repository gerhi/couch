<?php
declare(strict_types=1);

/**
 * Minimal client for OpenAI-compatible chat completion endpoints
 * (OpenAI, Mistral, OpenRouter, Ollama, Open WebUI, vLLM, LiteLLM …).
 * Calls are made from the server; the browser never talks to the provider.
 */
final class LlmClient
{
    /**
     * @param array $messages list of ['role' => system|user|assistant, 'content' => string]
     * @return array{text: string, model: string, latency_ms: int}
     * @throws RuntimeException on network, HTTP or format errors
     */
    public static function chat(array $messages, ?string $model = null, ?float $temperature = null, ?int $maxTokens = null): array
    {
        $budget = Settings::int('llm_budget');
        if ($budget > 0 && Settings::int('llm_calls') >= $budget) {
            throw new LlmBudgetException('Budget exhausted');
        }
        $model = $model ?: Settings::get('llm_model');
        $maxTokens = $maxTokens ?? max(16, Settings::int('llm_max_tokens'));
        $temperature = $temperature ?? (float)Settings::get('llm_temperature');
        $url = rtrim(Settings::get('llm_base_url'), '/') . '/chat/completions';
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        $key = Settings::apiKey();
        if ($key !== '') {
            $headers[] = 'Authorization: Bearer ' . $key;
        }
        $timeout = max(5, Settings::int('llm_timeout'));
        @set_time_limit($timeout + 30);

        // Reasoning models (e.g. OpenAI gpt-5, o-series) reject some parameters. COUCH learns per model
        // which parameters to change from the error message and remembers it.
        $compat = self::compat($model);
        $t0 = microtime(true);
        for ($attempt = 0; ; $attempt++) {
            $body = ['model' => $model, 'messages' => $messages, 'stream' => false];
            if (empty($compat['no_temperature'])) {
                $body['temperature'] = $temperature;
            }
            if (!empty($compat['max_completion_tokens'])) {
                // Reasoning tokens count against this limit, so leave room for them.
                $body['max_completion_tokens'] = $maxTokens + 2000;
                if (empty($compat['no_reasoning_effort'])) {
                    $body['reasoning_effort'] = 'minimal';
                }
            } else {
                $body['max_tokens'] = $maxTokens;
            }
            $body = array_merge($body, self::extraParams());

            Settings::increment('llm_calls');
            [$status, $raw] = self::post($url, json_encode($body, JSON_UNESCAPED_UNICODE), $headers, $timeout);
            $data = json_decode($raw, true);
            if ($status >= 200 && $status < 300) {
                break;
            }
            $msg = is_array($data) ? ($data['error']['message'] ?? $data['error'] ?? $data['message'] ?? '') : '';
            if (is_array($msg)) {
                $msg = json_encode($msg);
            }
            $msg = (string)$msg;
            $param = is_array($data) ? (string)($data['error']['param'] ?? '') : '';
            $changed = false;
            if ($status === 400 && $attempt < 3) {
                if (($param === 'max_tokens' || str_contains($msg, 'max_completion_tokens')) && empty($compat['max_completion_tokens'])) {
                    $compat['max_completion_tokens'] = true;
                    $changed = true;
                } elseif (($param === 'temperature' || preg_match("~'?temperature'?~", $msg)) && empty($compat['no_temperature'])) {
                    $compat['no_temperature'] = true;
                    $changed = true;
                } elseif (($param === 'reasoning_effort' || str_contains($msg, 'reasoning_effort')) && empty($compat['no_reasoning_effort'])) {
                    $compat['no_reasoning_effort'] = true;
                    $changed = true;
                }
            }
            if (!$changed) {
                throw new RuntimeException('HTTP ' . $status . ($msg !== '' ? ': ' . mb_substr($msg, 0, 300) : ''));
            }
            self::saveCompat($model, $compat);
        }
        $latency = (int)round((microtime(true) - $t0) * 1000);
        $text = $data['choices'][0]['message']['content'] ?? null;
        if (is_array($text)) { // some providers return content parts
            $text = implode('', array_map(fn($p) => is_array($p) ? ($p['text'] ?? '') : (string)$p, $text));
        }
        if (!is_string($text)) {
            throw new RuntimeException('Unexpected response format from the endpoint.');
        }
        // Remove "thinking" blocks some open models emit.
        $text = trim((string)preg_replace('~<think>.*?</think>~s', '', $text));
        if ($text === '') {
            throw new RuntimeException('The model returned an empty answer (with reasoning models: raise "Max. tokens per answer").');
        }
        return ['text' => $text, 'model' => (string)($data['model'] ?? $model), 'latency_ms' => $latency];
    }

    /** Parameter adjustments learned for a model (see chat()). */
    private static function compat(string $model): array
    {
        $all = json_decode(Settings::get('llm_compat'), true) ?: [];
        return is_array($all[$model] ?? null) ? $all[$model] : [];
    }

    private static function saveCompat(string $model, array $compat): void
    {
        $all = json_decode(Settings::get('llm_compat'), true) ?: [];
        $all[$model] = $compat;
        Settings::set('llm_compat', json_encode($all));
    }

    /** Additional request parameters from the settings (JSON object), e.g. {"reasoning_effort": "low"}. */
    private static function extraParams(): array
    {
        $extra = json_decode(Settings::get('llm_extra_params'), true);
        return is_array($extra) ? $extra : [];
    }

    /** @return array{0: int, 1: string} */
    private static function post(string $url, string $payload, array $headers, int $timeout): array
    {
        if (!preg_match('~^https?://~i', $url)) {
            throw new RuntimeException('The endpoint URL must start with http:// or https://');
        }
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $raw = curl_exec($ch);
            if ($raw === false) {
                $err = curl_error($ch);
                curl_close($ch);
                throw new RuntimeException('Connection failed: ' . $err);
            }
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            return [$status, (string)$raw];
        }
        if (!ini_get('allow_url_fopen')) {
            throw new RuntimeException('Neither the curl extension nor allow_url_fopen is available on this server.');
        }
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $payload,
            'timeout' => $timeout,
            'ignore_errors' => true,
        ]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            throw new RuntimeException('Connection failed.');
        }
        $status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~', $h, $m)) {
                $status = (int)$m[1];
            }
        }
        return [$status, $raw];
    }
}

final class LlmBudgetException extends RuntimeException
{
}
