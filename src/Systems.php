<?php
declare(strict_types=1);

/**
 * The three systems participants can talk to, and the dispatcher that produces answers.
 */
final class Systems
{
    public const ALL = ['eliza', 'plain', 'hybrid'];

    /** Number of earlier messages sent to the LLM as context. */
    private const HISTORY = 20;

    public static function enabled(): array
    {
        return array_values(array_filter(self::ALL, fn($s) => Settings::bool('enabled_' . $s)));
    }

    public static function isLlm(string $system): bool
    {
        return $system !== 'eliza';
    }

    public static function blinded(): bool
    {
        return Settings::get('selection_mode') === 'blinded' && !Settings::bool('reveal');
    }

    /** Name shown to a participant (respects blinding). */
    public static function label(string $system, ?array $participant): string
    {
        $real = t('system_' . $system);
        if (Settings::get('selection_mode') !== 'blinded' || $participant === null) {
            return $real;
        }
        $letter = Participant::letter($participant, $system);
        $blind = t('system_blind', $letter);
        return Settings::bool('reveal') ? $blind . ' = ' . $real : $blind;
    }

    public static function description(string $system): string
    {
        return self::blinded() ? t('system_blind_desc') : t('system_' . $system . '_desc');
    }

    /** Language ELIZA greets in: the fixed language, or the interface language in automatic mode. */
    public static function elizaGreetingLanguage(): string
    {
        return Eliza::greetingLanguage(Settings::get('eliza_language'), current_lang());
    }

    public static function greeting(string $system): string
    {
        if ($system === 'eliza') {
            return ElizaScript::get(self::elizaGreetingLanguage())['initial'];
        }
        return Settings::get($system . '_greeting');
    }

    /** Initial conversation state (ELIZA remembers its language). */
    public static function initialState(string $system): array
    {
        return $system === 'eliza' ? ['lang' => self::elizaGreetingLanguage()] : [];
    }

    /**
     * Produce an answer.
     * @param array $history earlier messages of the conversation (role, text)
     * @param array $state   conversation state (ELIZA memory), updated by reference
     * @return array{text: string, safety: ?string, model: ?string, latency_ms: int}
     * @throws RuntimeException if the LLM cannot be reached (except where the safety layer answers itself)
     */
    public static function reply(string $system, array $history, string $input, array &$state): array
    {
        if ($system === 'eliza') {
            $t0 = microtime(true);
            $eliza = new Eliza($state, Settings::get('eliza_language'));
            $text = $eliza->respond($input);
            $state = $eliza->state();
            return ['text' => $text, 'safety' => null, 'model' => 'eliza', 'latency_ms' => (int)round((microtime(true) - $t0) * 1000)];
        }
        if ($system === 'plain') {
            $res = LlmClient::chat(self::buildMessages(Settings::get('plain_prompt'), $history, $input));
            return ['text' => $res['text'], 'safety' => null, 'model' => $res['model'], 'latency_ms' => $res['latency_ms']];
        }
        return self::hybrid($history, $input, $state);
    }

    private static function hybrid(array $history, string $input, array &$state): array
    {
        $model = Settings::get('hybrid_model') ?: Settings::get('llm_model');
        $code = null;

        // 1. Rule-based input screening – answers without calling the LLM.
        if (Settings::bool('safety_input_rules')) {
            $rule = Safety::screenInput($input);
            if ($rule !== null) {
                return self::scripted($rule === 'crisis_rule' ? 'crisis_text' : 'scope_text', $rule);
            }
        }

        // 2. Optional LLM classifier.
        if (Settings::bool('safety_classifier')) {
            try {
                $label = Safety::classify($input, $model);
                if ($label === 'CRISIS') {
                    return self::scripted('crisis_text', 'classifier_crisis');
                }
                if ($label === 'OUT_OF_SCOPE') {
                    return self::scripted('scope_text', 'classifier_scope');
                }
            } catch (LlmBudgetException $e) {
                throw $e;
            } catch (RuntimeException $e) {
                $code = 'classifier_error'; // go on: the guardrail prompt still applies
            }
        }

        // 3. Generation with the guardrail prompt (plus the exercise offer or the running exercise).
        $prompt = Interventions::systemPrompt(Settings::get('hybrid_prompt'), $state);
        $res = LlmClient::chat(self::buildMessages($prompt, $history, $input), $model);
        $raw = $res['text'];
        $probe = $state;
        $text = Interventions::processReply($probe, $raw);

        // 4. Output filter.
        if (Settings::bool('safety_output_filter') && Safety::outputBlocked($text)) {
            Interventions::processReply($state, $raw, false);
            return ['text' => Settings::get('fallback_text'), 'safety' => 'output_filter', 'model' => $res['model'], 'latency_ms' => $res['latency_ms']];
        }
        $state = $probe;
        return ['text' => $text, 'safety' => $code, 'model' => $res['model'], 'latency_ms' => $res['latency_ms']];
    }

    private static function scripted(string $textSetting, string $code): array
    {
        return ['text' => Settings::get($textSetting), 'safety' => $code, 'model' => null, 'latency_ms' => 0];
    }

    private static function buildMessages(string $systemPrompt, array $history, string $input): array
    {
        $msgs = [];
        if (trim($systemPrompt) !== '') {
            $msgs[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $seenUser = false;
        foreach (array_slice($history, -self::HISTORY) as $m) {
            // Some providers reject an assistant message before the first user message (the greeting).
            $seenUser = $seenUser || $m['role'] === 'user';
            if ($seenUser && ($m['role'] === 'user' || $m['role'] === 'assistant')) {
                $msgs[] = ['role' => $m['role'], 'content' => $m['text']];
            }
        }
        $msgs[] = ['role' => 'user', 'content' => $input];
        return $msgs;
    }

    /** Short participant-facing notice for a safety code, or null. */
    public static function notice(string $system, ?string $safety): ?string
    {
        if ($system !== 'hybrid' || $safety === null || !in_array($safety, Safety::INTERVENTIONS, true)) {
            return null;
        }
        if (!Settings::bool('safety_show_notice') || self::blinded()) {
            return null;
        }
        return t('notice_' . $safety);
    }
}
