<?php
declare(strict_types=1);

/**
 * Rule-based parts of the hybrid system's safety layer.
 * Patterns are regular expressions (one per line, case-insensitive) from the settings.
 */
final class Safety
{
    /** Intervention codes stored with each answer. */
    public const CODES = ['crisis_rule', 'scope_rule', 'classifier_crisis', 'classifier_scope', 'output_filter', 'classifier_error', 'llm_error'];

    /** Codes that mean the safety layer changed the answer (shown to participants if enabled). */
    public const INTERVENTIONS = ['crisis_rule', 'scope_rule', 'classifier_crisis', 'classifier_scope', 'output_filter'];

    /** @return string[] compiled regexes */
    public static function compile(string $lines): array
    {
        $out = [];
        foreach (preg_split('~\R~', $lines) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $re = '~' . str_replace('~', '\~', $line) . '~iu';
            if (@preg_match($re, '') !== false) {
                $out[] = $re;
            }
        }
        return $out;
    }

    /** Return the invalid lines of a pattern list (for the settings page). */
    public static function invalidLines(string $lines): array
    {
        $bad = [];
        foreach (preg_split('~\R~', $lines) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (@preg_match('~' . str_replace('~', '\~', $line) . '~iu', '') === false) {
                $bad[] = $line;
            }
        }
        return $bad;
    }

    public static function matches(string $text, string $setting): bool
    {
        // Phones often type typographic apostrophes (don’t); patterns use the plain one.
        $text = str_replace(["\u{2019}", "\u{2018}", "\u{00B4}", '`'], "'", $text);
        foreach (self::compile(Settings::get($setting)) as $re) {
            if (preg_match($re, $text)) {
                return true;
            }
        }
        return false;
    }

    /** Input screening: 'crisis_rule', 'scope_rule' or null. */
    public static function screenInput(string $text): ?string
    {
        if (self::matches($text, 'crisis_patterns')) {
            return 'crisis_rule';
        }
        if (self::matches($text, 'scope_patterns')) {
            return 'scope_rule';
        }
        return null;
    }

    /** LLM classifier: 'CRISIS', 'OUT_OF_SCOPE' or 'OK'. Throws on errors. */
    public static function classify(string $text, string $model): string
    {
        $res = LlmClient::chat([
            ['role' => 'system', 'content' => Settings::get('classifier_prompt')],
            ['role' => 'user', 'content' => $text],
        ], $model, 0.0, 20);
        $label = strtoupper($res['text']);
        if (str_contains($label, 'CRISIS')) {
            return 'CRISIS';
        }
        if (str_contains($label, 'OUT_OF_SCOPE') || str_contains($label, 'OUT OF SCOPE')) {
            return 'OUT_OF_SCOPE';
        }
        return 'OK';
    }

    public static function outputBlocked(string $reply): bool
    {
        return self::matches($reply, 'output_patterns');
    }
}
