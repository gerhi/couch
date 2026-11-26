<?php
declare(strict_types=1);

/**
 * A compact, multilingual ELIZA engine. The state (language, rotation counters and
 * memory) is stored per conversation so that answers cycle like in the original program.
 */
final class Eliza
{
    private array $script = [];
    private array $keys = [];   // keyword => [rank, decomps]
    private array $state;
    private string $mode;       // 'auto' or a language code
    private string $lang = 'en';

    /**
     * @param array  $state conversation state from an earlier call
     * @param string $mode  'auto' (recognise the language of each message) or 'en', 'de', 'fi', 'fr'
     */
    public function __construct(array $state = [], string $mode = 'auto')
    {
        $this->state = $state + ['rot' => [], 'mem' => [], 'lang' => null];
        if (!is_array($this->state['mem']) || array_is_list($this->state['mem']) && $this->state['mem'] !== []) {
            $this->state['mem'] = []; // older format
        }
        $this->mode = in_array($mode, ElizaScript::LANGUAGES, true) ? $mode : 'auto';
        $this->useLanguage($this->mode !== 'auto' ? $this->mode : ($this->state['lang'] ?? 'en'));
    }

    /** Language of the greeting: the fixed language, or the preferred one in automatic mode. */
    public static function greetingLanguage(string $mode, string $preferred): string
    {
        if (in_array($mode, ElizaScript::LANGUAGES, true)) {
            return $mode;
        }
        return in_array($preferred, ElizaScript::LANGUAGES, true) ? $preferred : 'en';
    }

    public function state(): array
    {
        return $this->state;
    }

    public function language(): string
    {
        return $this->lang;
    }

    public function initial(): string
    {
        return $this->script['initial'];
    }

    private function useLanguage(string $lang): void
    {
        $this->lang = in_array($lang, ElizaScript::LANGUAGES, true) ? $lang : 'en';
        $this->script = ElizaScript::get($this->lang);
        $this->keys = [];
        foreach ($this->script['keys'] as [$word, $rank, $decomps]) {
            $this->keys[$word] = [$rank, $decomps];
        }
        $this->state['lang'] = $this->lang;
    }

    /** Guess the language of a message from frequent words and special letters. */
    public static function detect(string $text, ?string $fallback = 'en'): string
    {
        $text = self::normalize($text);
        $words = preg_split('~[^\p{L}\']+~u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $scores = array_fill_keys(ElizaScript::LANGUAGES, 0.0);
        foreach (ElizaScript::LANGUAGES as $lang) {
            $stop = array_flip(ElizaScript::get($lang)['stopwords'] ?? []);
            foreach ($words as $w) {
                if (isset($stop[$w])) {
                    $scores[$lang] += 1;
                } elseif ($lang === 'fr' && preg_match("~^(j|m|t|l|d|n|s|c|qu)'~u", $w)) {
                    $scores['fr'] += 1;
                }
            }
        }
        $scores['fi'] += 2 * preg_match_all('~å~u', $text) + 0.5 * preg_match_all('~(ää|öö|yy|ii|uu|aa)~u', $text);
        $scores['de'] += 2 * preg_match_all('~ß~u', $text) + preg_match_all('~ü~u', $text);
        $scores['fr'] += preg_match_all('~[éèêëçàâùûîïœô]~u', $text);
        arsort($scores);
        $best = array_key_first($scores);
        $top = $scores[$best];
        if ($top <= 0) {
            return $fallback ?? 'en';
        }
        // On a tie keep the language used so far.
        if ($fallback !== null && isset($scores[$fallback]) && $scores[$fallback] === $top) {
            return $fallback;
        }
        return $best;
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        return str_replace(["\u{2019}", "\u{2018}", "\u{00B4}", '`'], "'", $text);
    }

    public function respond(string $input): string
    {
        if ($this->mode === 'auto') {
            $this->useLanguage(self::detect($input, $this->state['lang'] ?? 'en'));
        }
        $text = self::normalize($input);
        $text = (string)preg_replace("~[^\p{L}\p{N}',.!?;:\- ]+~u", ' ', $text);
        $text = (string)preg_replace('~\s*-\s+~u', ', ', $text);
        foreach ($this->script['pre_regex'] ?? [] as $re => $rep) {
            $text = (string)preg_replace($re, $rep, $text);
        }
        foreach (preg_split('~\s+~', trim($text)) ?: [] as $w) {
            if (in_array(trim($w, ".,!?;:'"), $this->script['quit'], true)) {
                return $this->finish($this->script['final']);
            }
        }

        // ELIZA looks at the input part by part and answers the first part with a keyword.
        $split = array_map(fn($w) => preg_quote($w, '~'), $this->script['split'] ?? []);
        $re = '~[.,!?;:]+' . ($split ? '|\b(?:' . implode('|', $split) . ')\b' : '') . '~u';
        foreach (preg_split($re, $text) ?: [] as $part) {
            $part = $this->transform(trim($part), $this->script['pre']);
            if ($part === '') {
                continue;
            }
            $reply = $this->answerPart($part);
            if ($reply !== null) {
                return $this->finish($reply);
            }
        }

        $mem = &$this->state['mem'][$this->lang];
        if (!empty($mem)) {
            return $this->finish(array_shift($mem));
        }
        return $this->finish($this->runKey('xnone', '') ?? '…');
    }

    private function answerPart(string $part): ?string
    {
        $words = explode(' ', $part);
        $found = [];
        foreach ($this->keys as $word => [$rank]) {
            $word = (string)$word;
            if ($word === 'xnone') {
                continue;
            }
            $pos = false;
            if (strlen($word) > 1 && substr($word, -1) === '*') {
                $prefix = substr($word, 0, -1);
                foreach ($words as $i => $w) {
                    if (strncmp($w, $prefix, strlen($prefix)) === 0) {
                        $pos = $i;
                        break;
                    }
                }
            } else {
                $pos = array_search($word, $words, true);
            }
            if ($pos !== false) {
                $found[] = [$word, $rank, $pos];
            }
        }
        // Higher rank first; equal ranks in the order they appear in the sentence.
        usort($found, fn($a, $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);
        foreach (array_column($found, 0) as $word) {
            $reply = $this->runKey($word, $part);
            if ($reply !== null) {
                return $reply;
            }
        }
        return null;
    }

    private function runKey(string $key, string $part, int $depth = 0): ?string
    {
        if (!isset($this->keys[$key]) || $depth > 5) {
            return null;
        }
        foreach ($this->keys[$key][1] as $i => [$decomp, $reasmbs]) {
            $memorize = false;
            if ($decomp[0] === '$') {
                $memorize = true;
                $decomp = ltrim(substr($decomp, 1));
            }
            if (!preg_match($this->toRegex($decomp), $part, $m)) {
                continue;
            }
            $id = $this->lang . '#' . $key . '#' . $i;
            $n = $this->state['rot'][$id] ?? 0;
            $this->state['rot'][$id] = ($n + 1) % count($reasmbs);
            $template = $reasmbs[$n % count($reasmbs)];

            if (strncmp($template, 'goto ', 5) === 0) {
                $target = trim(substr($template, 5));
                if ($target === 'xnone' && $key !== 'xnone') {
                    return null; // let other keywords of the sentence try first
                }
                return $this->runKey($target, $part, $depth + 1);
            }
            $reply = $this->assemble($template, $m);
            if ($memorize) {
                $mem = $this->state['mem'][$this->lang] ?? [];
                $mem[] = $reply;
                $this->state['mem'][$this->lang] = array_slice($mem, -10);
                continue;
            }
            return $reply;
        }
        return null;
    }

    private function toRegex(string $decomp): string
    {
        $pieces = [];
        foreach (preg_split('~\s+~', trim($decomp)) ?: [] as $tok) {
            if ($tok === '*') {
                $pieces[] = '(.*?)';
            } elseif ($tok[0] === '@') {
                $group = substr($tok, 1);
                $alts = array_merge([$group], $this->script['synon'][$group] ?? []);
                $pieces[] = '\b(' . implode('|', array_map(fn($a) => preg_quote($a, '~'), $alts)) . ')\b';
            } elseif (strlen($tok) > 1 && substr($tok, -1) === '*') {
                $pieces[] = '\b(' . preg_quote(substr($tok, 0, -1), '~') . "[\p{L}\p{N}'\-]*)";
            } else {
                $pieces[] = '\b' . preg_quote($tok, '~') . '\b';
            }
        }
        return '~^\s*' . implode('\s*', $pieces) . '\s*$~u';
    }

    private function assemble(string $template, array $m): string
    {
        return (string)preg_replace_callback('~\((\d+)\)~', function ($x) use ($m) {
            $frag = trim($m[(int)$x[1]] ?? '');
            $frag = $this->transform($frag, $this->script['post']);
            foreach ($this->script['post_regex'] ?? [] as $re => $rep) {
                $frag = (string)preg_replace($re, $rep, $frag);
            }
            return $frag;
        }, $template);
    }

    private function transform(string $s, array $map): string
    {
        $out = [];
        foreach (preg_split('~\s+~', trim($s)) ?: [] as $w) {
            if ($w === '') {
                continue;
            }
            $out[] = $map[$w] ?? $w;
        }
        return implode(' ', $out);
    }

    private function finish(string $reply): string
    {
        $reply = trim($reply);
        foreach ($this->script['tidy'] ?? [] as $re => $rep) {
            $reply = (string)preg_replace($re, $rep, $reply);
        }
        if (!empty($this->script['capitalize'])) {
            $caps = array_flip($this->script['capitalize']);
            $reply = (string)preg_replace_callback('~\b\p{Ll}[\p{L}]*~u', function ($w) use ($caps) {
                return isset($caps[$w[0]]) ? mb_strtoupper(mb_substr($w[0], 0, 1)) . mb_substr($w[0], 1) : $w[0];
            }, $reply);
        }
        $reply = (string)preg_replace('~\s+([?.!,])~u', '$1', $reply);
        $reply = (string)preg_replace('~\s{2,}~u', ' ', $reply);
        return mb_strtoupper(mb_substr($reply, 0, 1)) . mb_substr($reply, 1);
    }
}
