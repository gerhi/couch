<?php
declare(strict_types=1);

/**
 * JSON endpoint for the chat pages.
 * POST {action: "send", c: <conversation id>, text: "...", csrf: "..."}
 * POST {action: "end",  c: <conversation id>, csrf: "..."}
 */
require __DIR__ . '/src/bootstrap.php';
couch_boot();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required'], 405);
}
$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) {
    $in = $_POST;
}
if (!csrf_valid($in['csrf'] ?? null)) {
    json_out(['ok' => false, 'error' => t('error_csrf')], 400);
}
if (!Settings::bool('open') && Auth::admin() === null) {
    json_out(['ok' => false, 'error' => t('closed_text')], 403);
}
$participant = Participant::current();
if ($participant === null) {
    json_out(['ok' => false, 'error' => t('error_session')], 403);
}
$conv = Participant::conversation($participant, (int)($in['c'] ?? 0));
if ($conv === null) {
    json_out(['ok' => false, 'error' => t('error_not_found')], 404);
}

$action = (string)($in['action'] ?? '');

if ($action === 'end') {
    if ($conv['ended_at'] === null) {
        Db::run('UPDATE {t:conversations} SET ended_at = ? WHERE id = ?', [now_utc(), $conv['id']]);
    }
    json_out(['ok' => true]);
}

if ($action !== 'send') {
    json_out(['ok' => false, 'error' => 'Unknown action'], 400);
}

if ($conv['ended_at'] !== null) {
    json_out(['ok' => false, 'error' => t('error_ended'), 'ended' => true], 409);
}
$system = $conv['sys'];
if (!in_array($system, Systems::enabled(), true)) {
    json_out(['ok' => false, 'error' => t('error_system_off')], 409);
}

$text = trim((string)($in['text'] ?? ''));
$text = (string)preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~u', '', $text);
if ($text === '') {
    json_out(['ok' => false, 'error' => t('error_empty')], 400);
}
$maxChars = max(50, Settings::int('max_input_chars'));
if (mb_strlen($text) > $maxChars) {
    json_out(['ok' => false, 'error' => t('error_too_long', $maxChars)], 400);
}

// Minimum interval between two messages in the same conversation.
$minSec = Settings::int('min_seconds');
if ($minSec > 0) {
    $last = Db::value("SELECT MAX(created_at) FROM {t:messages} WHERE conversation_id = ? AND role = 'user'", [$conv['id']]);
    $elapsed = $last !== null ? time() - strtotime($last . ' UTC') : PHP_INT_MAX;
    if ($elapsed < $minSec) {
        json_out(['ok' => false, 'error' => t('error_too_fast'), 'retry' => true, 'retry_after' => $minSec - $elapsed], 429);
    }
}

$history = Db::all('SELECT role, text FROM {t:messages} WHERE conversation_id = ? ORDER BY id', [$conv['id']]);
$state = json_decode((string)$conv['state'], true) ?: [];

$userAt = now_utc();
try {
    $reply = Systems::reply($system, $history, $text, $state);
} catch (LlmBudgetException $e) {
    json_out(['ok' => false, 'error' => t('error_budget')], 503);
} catch (Throwable $e) {
    error_log('COUCH LLM error: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => t('error_llm'), 'retry' => true], 502);
}

$pdo = Db::pdo();
$pdo->beginTransaction();
Db::insert('messages', [
    'conversation_id' => $conv['id'], 'role' => 'user', 'text' => $text,
    'safety' => null, 'model' => null, 'latency_ms' => null, 'created_at' => $userAt,
]);
Db::insert('messages', [
    'conversation_id' => $conv['id'], 'role' => 'assistant', 'text' => $reply['text'],
    'safety' => $reply['safety'], 'model' => $reply['model'], 'latency_ms' => $reply['latency_ms'], 'created_at' => now_utc(),
]);
$turns = (int)$conv['turns'] + 1;
$maxTurns = Settings::int('max_turns');
$ended = $maxTurns > 0 && $turns >= $maxTurns;
Db::run(
    'UPDATE {t:conversations} SET turns = ?, state = ?, ended_at = ? WHERE id = ?',
    [$turns, json_encode($state, JSON_UNESCAPED_UNICODE), $ended ? now_utc() : null, $conv['id']]
);
$pdo->commit();

json_out([
    'ok' => true,
    'reply' => ['text' => $reply['text'], 'notice' => Systems::notice($system, $reply['safety'])],
    'progress' => Interventions::progress($state),
    'ended' => $ended,
    'ended_text' => $ended ? t('max_turns_reached') : null,
]);
