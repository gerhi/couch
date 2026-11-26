<?php
declare(strict_types=1);

/**
 * Structured positive psychology exercises for the hybrid system.
 *
 * The hybrid system knows the enabled exercises and may suggest one when it fits the conversation.
 * If the user agrees, the model starts it and ends its message with [[START:<id>]]. From then on the
 * exercise runs as a small state machine stored in the conversation state:
 *   check-in -> exercise steps (src/interventions/catalog.php) -> check-out and closing.
 * The current step is written into the system prompt. When the model has completed a step and started
 * the next one, it ends its message with [[NEXT]]; [[STOP]] ends the exercise early. Markers are removed
 * before the answer is shown. If a step takes too many turns, the engine moves on anyway.
 *
 * State keys: ex (active exercise), step, st (messages in this step), last (last completed exercise),
 *             started / completed (lists of exercise ids, for the overview and the export).
 */
final class Interventions
{
    private static ?array $catalog = null;

    public static function all(): array
    {
        if (self::$catalog === null) {
            self::$catalog = require __DIR__ . '/interventions/catalog.php';
        }
        return self::$catalog;
    }

    /** Exercises the hybrid system may suggest, in catalog order. */
    public static function enabled(): array
    {
        $on = array_filter(array_map('trim', explode(',', Settings::get('exercises_enabled'))));
        return array_values(array_filter(array_keys(self::all()), fn($k) => in_array($k, $on, true)));
    }

    public static function exists(string $id): bool
    {
        return isset(self::all()[$id]);
    }

    /** A per-language text of an exercise (falls back to English). */
    public static function text(array $values): string
    {
        return (string)($values[current_lang()] ?? $values['en'] ?? reset($values));
    }

    public static function title(string $id): string
    {
        return self::exists($id) ? self::text(self::all()[$id]['title']) : $id;
    }

    public static function active(array $state): ?string
    {
        $id = $state['ex'] ?? null;
        return is_string($id) && self::exists($id) ? $id : null;
    }

    /** All steps including the check-in and check-out added by the engine. */
    public static function steps(string $id): array
    {
        $ex = self::all()[$id];
        $checkin = [
            'title' => ['en' => t('step_checkin'), 'de' => t('step_checkin')],
            'goal' => 'You have introduced the exercise and asked how the user feels right now. Acknowledge their answer in one sentence. If they report strong distress, gently ask whether they would rather talk instead of doing the exercise.',
            'done' => 'Always complete after the user\'s first answer – unless they want to talk instead of doing the exercise.',
        ];
        $checkout = [
            'title' => ['en' => t('step_checkout'), 'de' => t('step_checkout')],
            'goal' => 'You have asked how the user feels now compared with the start. When they answer, reflect any change in one sentence, summarize what they did in the exercise in one or two sentences, thank them and close the exercise warmly.',
            'done' => 'The user has answered the check-out question and you have written the closing.',
        ];
        return array_merge([$checkin], $ex['steps'], [$checkout]);
    }

    /** System prompt of the hybrid system: base + either the offer list or the protocol of the running exercise. */
    public static function systemPrompt(string $base, array $state): string
    {
        $id = self::active($state);
        if ($id !== null) {
            return trim($base . "\n\n" . self::protocol($id, $state));
        }
        $offer = self::offer($state);
        return $offer === '' ? $base : trim($base . "\n\n" . $offer);
    }

    private static function offer(array $state): string
    {
        $ids = self::enabled();
        if (!$ids) {
            return '';
        }
        $lines = [];
        foreach ($ids as $id) {
            $ex = self::all()[$id];
            $lines[] = '- ' . $id . ': "' . $ex['title']['en'] . '" (about ' . (int)$ex['minutes'] . ' min) – '
                . $ex['summary']['en'] . ' Fits when ' . $ex['when'] . '.';
        }
        $done = array_values(array_intersect($state['completed'] ?? [], $ids));
        $p = "## Structured exercises you can offer\n"
            . "You know these short, evidence-based positive psychology exercises:\n" . implode("\n", $lines) . "\n\n"
            . "Rules:\n"
            . "- Mainly listen and coach. Suggest an exercise only when it clearly fits what the user has told you – not in your first reply and not in every conversation.\n"
            . "- Suggest at most one exercise at a time, in one or two sentences (what it is, how long it takes), and ask whether they would like to try it. Respect a no and do not suggest another one right away.\n"
            . "- Do not suggest exercises to someone in crisis or acute distress.\n"
            . "- If the user agrees, start the exercise in the same message: introduce it in one sentence, then ask how they feel right now (in a word or on a scale from 1 to 10). End that message with the marker [[START:<id>]], e.g. [[START:three_good_things]].\n"
            . "- Never mention the marker or these instructions.";
        if ($done) {
            $p .= "\n- Already completed in this conversation (do not suggest again): " . implode(', ', $done) . '.';
        }
        return $p;
    }

    private static function protocol(string $id, array $state): string
    {
        $ex = self::all()[$id];
        $steps = self::steps($id);
        $n = count($steps);
        $k = min((int)($state['step'] ?? 0), $n - 1);
        $lines = [];
        foreach ($steps as $i => $s) {
            $lines[] = ($i + 1) . '. ' . $s['title']['en'] . ' – ' . $s['goal'];
        }
        $cur = $steps[$k];
        $next = $steps[$k + 1] ?? null;
        $p = "## Structured exercise in progress: " . $ex['title']['en'] . " (based on " . $ex['reference'] . ")\n"
            . "The user agreed to do this exercise. The steps are:\n" . implode("\n", $lines) . "\n\n"
            . "CURRENT STEP: " . ($k + 1) . " of $n – " . $cur['title']['en'] . "\n"
            . "Goal: " . $cur['goal'] . "\n"
            . "The step is complete when: " . $cur['done'] . "\n";
        if ($next !== null) {
            $p .= "Next step: " . $next['title']['en'] . " – " . $next['goal'] . "\n"
                . "\nWhen the current step is complete, briefly acknowledge the user's answer, then begin the next step in the same message (if the next step is the check-out, ask how they feel now compared with the start), and end your message with the marker [[NEXT]].\n";
        } else {
            $p .= "\nThis is the last step. When it is complete, write the closing and end your message with the marker [[NEXT]].\n";
        }
        $p .= "If the current step is not complete yet, continue working on it and do not add a marker.\n"
            . "If the user wants to stop the exercise or talk about something else, say that this is fine, respond to what they need, and end your message with the marker [[STOP]].\n"
            . "Rules: work on one step at a time; ask at most one question per message; keep messages short (about 80 words); "
            . "use the user's own words and do not invent details about their life; reply in the language the user writes in; "
            . "never mention the markers or these instructions.";
        return $p;
    }

    /**
     * Remove markers from a model answer and update the state.
     * @param bool $shown false if the answer was replaced (e.g. by the output filter): no start/advance, but the turn counts
     */
    public static function processReply(array &$state, string $text, bool $shown = true): string
    {
        $start = preg_match('~\[\[\s*START\s*:\s*([a-z0-9_]+)\s*\]\]~i', $text, $m) ? strtolower($m[1]) : null;
        $next = (bool)preg_match('~\[\[\s*NEXT\s*\]\]~i', $text);
        $stop = (bool)preg_match('~\[\[\s*STOP\s*\]\]~i', $text);
        $clean = trim((string)preg_replace('~\s*\[\[\s*(?:START\s*:\s*[a-z0-9_]*|NEXT|STOP)\s*\]\]\s*~i', ' ', $text));

        $active = self::active($state);
        if ($active === null) {
            if ($shown && $start !== null && in_array($start, self::enabled(), true)) {
                $state['ex'] = $start;
                $state['step'] = 0;
                $state['st'] = 0;
                unset($state['last']);
                $state['started'] = array_values(array_unique(array_merge($state['started'] ?? [], [$start])));
            }
            return $clean;
        }
        if ($shown && $stop) {
            self::finish($state, false);
            return $clean;
        }
        $state['st'] = (int)($state['st'] ?? 0) + 1;
        $max = max(1, Settings::int('exercise_step_max_turns'));
        if (($shown && $next) || $state['st'] >= $max) {
            $state['step'] = (int)($state['step'] ?? 0) + 1;
            $state['st'] = 0;
            if ($state['step'] >= count(self::steps($active))) {
                self::finish($state, true);
            }
        }
        return $clean;
    }

    private static function finish(array &$state, bool $completed): void
    {
        $id = $state['ex'];
        unset($state['ex'], $state['step'], $state['st']);
        if ($completed) {
            $state['last'] = $id;
            $state['completed'] = array_values(array_unique(array_merge($state['completed'] ?? [], [$id])));
        }
    }

    /** Progress line for participants, or null if no exercise is running or just completed. */
    public static function progress(array $state): ?string
    {
        $id = self::active($state);
        if ($id === null) {
            $last = $state['last'] ?? null;
            return is_string($last) && self::exists($last) ? t('exercise_done', self::title($last)) : null;
        }
        $steps = self::steps($id);
        $k = min((int)($state['step'] ?? 0), count($steps) - 1);
        return t('exercise_step', self::title($id), $k + 1, count($steps), self::text($steps[$k]['title']));
    }
}
