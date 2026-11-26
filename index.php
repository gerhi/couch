<?php
declare(strict_types=1);

/** Pages for participants: info/consent, system choice, chat, compare. */
require __DIR__ . '/src/bootstrap.php';
couch_boot();

$p = (string)($_GET['p'] ?? 'home');
$isAdmin = Auth::admin() !== null;

// Closed: only the admin may try things out.
if (!Settings::bool('open') && !$isAdmin) {
    page_head(Settings::get('title'));
    render_header();
    echo '<main class="wrap narrow"><div class="card"><h1>' . e(t('closed_title')) . '</h1><p>' . e(t('closed_text')) . '</p></div></main>';
    page_foot();
    exit;
}

// Entry from a survey tool: keep the ID in the session and remove it from the URL.
if (isset($_GET['id'])) {
    $ext = (string)$_GET['id'];
    if (preg_match('~^[A-Za-z0-9_.\-]{1,64}$~', $ext)) {
        $_SESSION['external_id'] = $ext;
    }
    redirect(base_path() . 'index.php');
}

$participant = Participant::current();

// Optional access code for the participant site (people who already joined are not asked again).
$code = Settings::get('participant_password');
$needCode = $code !== '' && $participant === null && empty($_SESSION['code_ok']) && !$isAdmin;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_csrf();
    if ($p === 'code') {
        if (hash_equals($code, trim((string)($_POST['code'] ?? '')))) {
            $_SESSION['code_ok'] = true;
        } else {
            sleep(1); // slows down guessing
            flash(t('code_wrong'), 'error');
        }
        redirect(base_path() . 'index.php');
    }
    if ($needCode) {
        redirect(base_path() . 'index.php');
    }
    if ($p === 'consent') {
        if (empty($_POST['agree'])) {
            flash(t('consent_required'), 'error');
            redirect(base_path() . 'index.php');
        }
        if ($participant === null) {
            Participant::create($_SESSION['external_id'] ?? null);
        }
        redirect(base_path() . 'index.php');
    }
    if ($participant === null) {
        redirect(base_path() . 'index.php');
    }
    if ($p === 'start') {
        $system = (string)($_POST['system'] ?? '');
        if (!in_array($system, Systems::enabled(), true)) {
            redirect(base_path() . 'index.php');
        }
        $id = start_conversation($participant, $system, 'chat', null);
        redirect(base_path() . 'index.php?p=chat&c=' . $id);
    }
    if ($p === 'start_compare' && Settings::bool('compare_enabled')) {
        $group = bin2hex(random_bytes(8));
        foreach (Participant::orderedSystems($participant) as $system) {
            start_conversation($participant, $system, 'compare', $group);
        }
        redirect(base_path() . 'index.php?p=compare&g=' . $group);
    }
    redirect(base_path() . 'index.php');
}

if ($needCode) {
    render_code();
    exit;
}
if ($participant === null) {
    render_info();
    exit;
}

switch ($p) {
    case 'chat':
        $conv = Participant::conversation($participant, (int)($_GET['c'] ?? 0));
        if ($conv === null) {
            redirect(base_path() . 'index.php');
        }
        render_chat($participant, [$conv], 'chat');
        break;
    case 'compare':
        $group = (string)($_GET['g'] ?? '');
        $convs = preg_match('~^[a-f0-9]{16}$~', $group)
            ? Db::all('SELECT * FROM {t:conversations} WHERE group_key = ? AND participant_id = ? ORDER BY id', [$group, $participant['id']])
            : [];
        if (!$convs) {
            redirect(base_path() . 'index.php');
        }
        render_chat($participant, $convs, 'compare');
        break;
    default:
        render_home($participant);
}
exit;

/* ---------------------------------------------------------------------- */

function start_conversation(array $participant, string $system, string $mode, ?string $group): int
{
    $now = now_utc();
    $id = Db::insert('conversations', [
        'participant_id' => $participant['id'], 'sys' => $system, 'mode' => $mode,
        'group_key' => $group, 'state' => json_encode(Systems::initialState($system) ?: new stdClass()), 'turns' => 0, 'started_at' => $now, 'ended_at' => null,
    ]);
    $greeting = Systems::greeting($system);
    if (trim($greeting) !== '') {
        Db::insert('messages', [
            'conversation_id' => $id, 'role' => 'assistant', 'text' => $greeting,
            'safety' => null, 'model' => null, 'latency_ms' => null, 'created_at' => $now,
        ]);
    }
    return $id;
}

function render_header(bool $home = false): void
{
    echo '<header class="topbar"><div class="wrap topbar-inner">'
        . '<a class="brand" href="' . e(base_path()) . 'index.php">' . e(Settings::get('title')) . '</a>'
        . lang_switch() . '</div></header>';
}

function render_help(): void
{
    $notice = trim(Settings::get('help_notice'));
    if ($notice !== '') {
        echo '<aside class="help-notice" role="note"><strong>' . e(t('help_label')) . '</strong> ' . e($notice) . '</aside>';
    }
}

function render_flash(): void
{
    $f = flash();
    if ($f) {
        echo '<div class="flash flash-' . e($f['type']) . '" role="alert">' . e($f['msg']) . '</div>';
    }
}

function render_code(): void
{
    page_head(Settings::get('title'));
    render_header();
    echo '<main class="wrap narrow">';
    render_flash();
    echo '<div class="card"><h1>' . e(t('code_title')) . '</h1><p>' . e(t('code_text')) . '</p>'
        . '<form method="post" action="?p=code" class="form">' . csrf_field()
        . '<label for="code">' . e(t('code_label')) . '</label>'
        . '<input type="password" id="code" name="code" autocomplete="off" required autofocus>'
        . '<p><button type="submit" class="btn btn-primary">' . e(t('code_button')) . '</button></p></form></div>';
    echo '</main>';
    page_foot();
}

function render_info(): void
{
    page_head(Settings::get('title'));
    render_header();
    echo '<main class="wrap narrow">';
    render_flash();
    echo '<div class="card"><h1>' . e(t('info_title')) . '</h1>'
        . '<div class="info-text">' . e_nl(Settings::get('info_text')) . '</div>'
        . '<form method="post" action="?p=consent" class="consent">' . csrf_field()
        . '<label class="check"><input type="checkbox" name="agree" value="1" required> ' . e(t('consent_label')) . '</label>'
        . '<button type="submit" class="btn btn-primary">' . e(t('consent_button')) . '</button></form></div>';
    render_help();
    echo '</main>';
    page_foot();
}

function render_home(array $participant): void
{
    page_head(Settings::get('title'));
    render_header(true);
    echo '<main class="wrap">';
    render_flash();
    echo '<h1>' . e(t('choose_title')) . '</h1><p class="lead">' . e(t(Systems::blinded() ? 'choose_lead_blind' : 'choose_lead')) . '</p>';
    $systems = Participant::orderedSystems($participant);
    if (!$systems) {
        echo '<div class="card"><p>' . e(t('no_systems')) . '</p></div>';
    }
    echo '<div class="system-grid">';
    foreach ($systems as $s) {
        $cls = Systems::blinded() ? 'blind' : $s;
        echo '<form method="post" action="?p=start" class="system-card sys-' . e($cls) . '">' . csrf_field()
            . '<input type="hidden" name="system" value="' . e($s) . '">'
            . '<h2>' . e(Systems::label($s, $participant)) . '</h2>'
            . '<p>' . e(Systems::description($s)) . '</p>'
            . '<button type="submit" class="btn btn-primary">' . e(t('start_chat')) . '</button></form>';
    }
    if (Settings::bool('compare_enabled') && count($systems) > 1) {
        echo '<form method="post" action="?p=start_compare" class="system-card sys-compare">' . csrf_field()
            . '<h2>' . e(t('compare_title')) . '</h2><p>' . e(t('compare_desc')) . '</p>'
            . '<button type="submit" class="btn">' . e(t('start_compare')) . '</button></form>';
    }
    echo '</div>';

    $convs = Db::all('SELECT * FROM {t:conversations} WHERE participant_id = ? ORDER BY id DESC', [$participant['id']]);
    if ($convs) {
        echo '<h2 class="section">' . e(t('my_conversations')) . '</h2><ul class="conv-list">';
        $seenGroups = [];
        foreach ($convs as $c) {
            if ($c['mode'] === 'compare') {
                if (isset($seenGroups[$c['group_key']])) {
                    continue;
                }
                $seenGroups[$c['group_key']] = true;
                $url = 'index.php?p=compare&g=' . $c['group_key'];
                $name = t('compare_title');
            } else {
                $url = 'index.php?p=chat&c=' . $c['id'];
                $name = Systems::label($c['sys'], $participant);
            }
            $status = $c['ended_at'] ? t('status_ended') : t('status_open');
            echo '<li><a href="' . e($url) . '">' . e($name) . '</a> <span class="muted">· '
                . e(t('turns_n', (int)$c['turns'])) . ' · ' . e($status) . '</span></li>';
        }
        echo '</ul>';
    }
    render_help();
    echo '</main>';
    page_foot();
}

/** Chat page for one conversation or a compare group (several columns). */
function render_chat(array $participant, array $convs, string $mode): void
{
    page_head(Settings::get('title'), 'page-chat');
    render_header();
    $ended = false;
    foreach ($convs as $c) {
        $ended = $ended || $c['ended_at'] !== null;
    }
    $title = $mode === 'compare' ? t('compare_title') : Systems::label($convs[0]['sys'], $participant);
    echo '<main class="wrap chat-wrap"><div class="chat-head"><a href="index.php" class="back">← ' . e(t('back_to_choice')) . '</a>'
        . '<h1>' . e($title) . '</h1></div>';
    render_help();
    echo '<div class="columns cols-' . count($convs) . '">';
    foreach ($convs as $c) {
        $msgs = Db::all('SELECT role, text, safety FROM {t:messages} WHERE conversation_id = ? ORDER BY id', [$c['id']]);
        $label = Systems::label($c['sys'], $participant);
        $cls = Systems::blinded() ? 'blind' : $c['sys'];
        echo '<section class="chat-col sys-' . e($cls) . '" data-conv="' . (int)$c['id'] . '" aria-label="' . e($label) . '">';
        if ($mode === 'compare') {
            echo '<h2 class="col-title">' . e($label) . '</h2>';
        }
        // Placeholder in every column (so it does not give the hybrid system away in blinded mode).
        $progress = $c['sys'] === 'hybrid' ? Interventions::progress(json_decode((string)$c['state'], true) ?: []) : null;
        echo '<p class="exercise-progress" aria-live="polite"' . ($progress === null ? ' hidden' : '') . '>' . e((string)$progress) . '</p>';
        echo '<div class="messages" role="log" aria-live="polite">';
        foreach ($msgs as $m) {
            $who = $m['role'] === 'user' ? t('you') : $label;
            echo '<div class="msg msg-' . e($m['role']) . '"><span class="who">' . e($who) . '</span><div class="bubble">' . e($m['text']) . '</div>';
            $notice = $m['role'] === 'assistant' ? Systems::notice($c['sys'], $m['safety']) : null;
            if ($notice) {
                echo '<div class="safety-notice">' . e($notice) . '</div>';
            }
            echo '</div>';
        }
        echo '</div></section>';
    }
    echo '</div>';

    $maxChars = max(50, Settings::int('max_input_chars'));
    echo '<form class="composer" id="composer"' . ($ended ? ' hidden' : '') . '>'
        . '<label for="msg" class="visually-hidden">' . e(t('your_message')) . '</label>'
        . '<textarea id="msg" name="msg" rows="2" maxlength="' . $maxChars . '" placeholder="' . e(t('your_message')) . '" required></textarea>'
        . '<div class="composer-actions"><button type="submit" class="btn btn-primary">' . e(t('send')) . '</button>'
        . '<button type="button" class="btn btn-quiet" id="end-btn">' . e(t('end_conversation')) . '</button></div></form>';
    echo '<p class="ended-note" id="ended-note"' . ($ended ? '' : ' hidden') . '>' . e(t('conversation_ended'))
        . ' <a href="index.php">' . e(t('back_to_choice')) . '</a></p>';

    $data = [
        'api' => base_path() . 'api.php',
        'csrf' => csrf_token(),
        'i18n' => [
            'you' => t('you'), 'typing' => t('typing'), 'retry' => t('retry'),
            'error' => t('error_llm'), 'confirm_end' => t('end_conversation'),
        ],
        'labels' => array_combine(array_map(fn($c) => (string)$c['id'], $convs), array_map(fn($c) => Systems::label($c['sys'], $participant), $convs)),
    ];
    echo '<script type="application/json" id="couch-data">' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>';
    echo '<script src="' . e(base_path()) . 'assets/js/chat.js?v=' . COUCH_VERSION . '"></script>';
    echo '</main>';
    page_foot();
}
