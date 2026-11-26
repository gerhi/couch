<?php
declare(strict_types=1);

/**
 * Loads ELIZA rule sets from src/eliza/<lang>.php. The rules are written in the style of
 * Joseph Weizenbaum's DOCTOR script (1966): ranked keywords, decomposition patterns and
 * reassembly templates. To add a language, copy src/eliza/en.php and translate it.
 *
 * Keys of a rule set:
 *   initial, final     greeting and goodbye
 *   quit               words that end the conversation
 *   split              words that split a sentence into parts (like "but")
 *   stopwords          frequent words used to recognise the language
 *   pre / post         word replacements before matching / for reflected parts ("my" -> "your")
 *   pre_regex          optional regex replacements before matching (e.g. French elisions j' -> je)
 *   post_regex         optional regex replacements for reflected parts (e.g. Finnish -ni -> -si)
 *   tidy               optional regex replacements for the final answer (e.g. je ai -> j'ai)
 *   capitalize         optional words written with a capital letter in answers (German nouns)
 *   synon              synonym groups, used as @group in decompositions
 *   keys               [keyword, rank, [[decomposition, [reassembly, ...]], ...]]
 *
 * Decomposition syntax:  "*" = any words, "@group" = any word of a synonym group,
 *                        "word*" = any word starting with "word" (captured),
 *                        leading "$" = do not answer now, store the answer in memory.
 * Keywords may also end with "*" to match any word starting with them.
 * Reassembly syntax:     "(n)" = n-th captured part (pronouns reflected),
 *                        "goto key" = continue with the rules of another keyword.
 */
final class ElizaScript
{
    public const LANGUAGES = ['en', 'de', 'fi', 'fr'];

    private static array $cache = [];

    public static function get(string $lang = 'en'): array
    {
        if (!in_array($lang, self::LANGUAGES, true)) {
            $lang = 'en';
        }
        if (!isset(self::$cache[$lang])) {
            self::$cache[$lang] = require __DIR__ . '/eliza/' . $lang . '.php';
        }
        return self::$cache[$lang];
    }
}
