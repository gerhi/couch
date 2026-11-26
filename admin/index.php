<?php
declare(strict_types=1);

/** Admin area: overview, settings, conversations, export, password. */
require dirname(__DIR__) . '/src/bootstrap.php';
couch_boot();

$p = (string)($_GET['p'] ?? 'dashboard');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

/* ---------- Login / logout ---------- */
if ($p === 'login') {
    $error = null;
    $wait = Auth::waitSeconds();
    if ($isPost) {
        require_csrf();
        if ($wait > 0) {
            $error = t('login_wait', (int)ceil($wait / 60));
        } elseif (Auth::login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) {
            redirect('index.php');
        } else {
            $error = t('login_failed');
            $wait = Auth::waitSeconds();
            if ($wait > 0) {
                $error .= ' ' . t('login_wait', (int)ceil($wait / 60));
            }
        }
    }
    page_head(t('admin') . ' – COUCH', 'admin');
    echo '<main class="wrap narrow"><div class="card"><h1>COUCH · ' . e(t('login')) . '</h1>';
    if ($error) {
        echo '<div class="flash flash-error" role="alert">' . e($error) . '</div>';
    }
    echo '<form method="post" class="form">' . csrf_field()
        . '<label>' . e(t('email')) . '<input type="email" name="email" autocomplete="username" required></label>'
        . '<label>' . e(t('password')) . '<input type="password" name="password" autocomplete="current-password" required></label>'
        . '<button class="btn btn-primary" type="submit">' . e(t('login')) . '</button></form>'
        . '<p class="muted">' . lang_switch() . '</p></div></main>';
    page_foot();
    exit;
}

$admin = Auth::require();

if ($p === 'logout' && $isPost) {
    require_csrf();
    Auth::logout();
    redirect('index.php?p=login');
}

/* ---------- Actions ---------- */
if ($isPost) {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    switch ($action) {
        case 'toggle':
            $key = (string)($_POST['key'] ?? '');
            if (in_array($key, ['open', 'reveal'], true)) {
                Settings::set($key, Settings::bool($key) ? '0' : '1');
            }
            redirect('index.php');
        case 'migrate':
            $n = Db::migrate();
            flash(t('migrations_done', $n));
            redirect('index.php');
        case 'save_settings':
            save_settings();
            redirect('index.php?p=settings');
        case 'test_llm':
            try {
                $res = LlmClient::chat([['role' => 'user', 'content' => 'Reply with the single word OK.']], null, 0.0, 20);
                flash(t('test_ok', $res['model'], $res['latency_ms'], mb_substr($res['text'], 0, 60)));
            } catch (Throwable $e) {
                flash(t('test_failed', $e->getMessage()), 'error');
            }
            redirect('index.php?p=settings');
        case 'delete_conversation':
            $id = (int)($_POST['id'] ?? 0);
            Db::run('DELETE FROM {t:messages} WHERE conversation_id = ?', [$id]);
            Db::run('DELETE FROM {t:conversations} WHERE id = ?', [$id]);
            flash(t('deleted'));
            redirect('index.php?p=conversations');
        case 'delete_all':
            if (!empty($_POST['confirm'])) {
                Db::run('DELETE FROM {t:messages}');
                Db::run('DELETE FROM {t:conversations}');
                Db::run('DELETE FROM {t:participants}');
                flash(t('all_deleted'));
            } else {
                flash(t('confirm_required'), 'error');
            }
            redirect('index.php?p=conversations');
        case 'password':
            $cur = (string)($_POST['current'] ?? '');
            $new = (string)($_POST['new'] ?? '');
            $row = Db::one('SELECT password_hash FROM {t:admins} WHERE id = ?', [$admin['id']]);
            if (!$row || !password_verify($cur, $row['password_hash'])) {
                flash(t('password_wrong'), 'error');
            } elseif (mb_strlen($new) < 10 || $new !== (string)($_POST['new2'] ?? '')) {
                flash(t('password_rules'), 'error');
            } else {
                Db::run('UPDATE {t:admins} SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
                flash(t('password_changed'));
            }
            redirect('index.php?p=password');
    }
}

/* ---------- Export ---------- */
if ($p === 'export') {
    $rows = Db::all(
        'SELECT m.*, c.participant_id, c.sys, c.mode, c.state FROM {t:messages} m
         JOIN {t:conversations} c ON c.id = m.conversation_id ORDER BY m.conversation_id, m.id'
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="couch_messages_' . gmdate('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['participant', 'conversation', 'system', 'mode', 'exercise', 'turn', 'role', 'text', 'safety', 'model', 'latency_ms', 'created_at'], ',', '"', '');
    $turn = [];
    foreach ($rows as $r) {
        $cid = $r['conversation_id'];
        $turn[$cid] = ($turn[$cid] ?? 0) + ($r['role'] === 'user' ? 1 : 0);
        fputcsv($out, [
            $r['participant_id'], $cid, $r['sys'], $r['mode'], implode('+', (json_decode((string)$r['state'], true) ?: [])['started'] ?? []), $turn[$cid], $r['role'],
            csv_safe($r['text']), $r['safety'], $r['model'], $r['latency_ms'], iso($r['created_at']),
        ], ',', '"', '');
    }
    fclose($out);
    exit;
}

/* ---------- Projector page ---------- */
if ($p === 'projector') {
    page_head('COUCH', 'projector');
    echo '<main class="projector-main"><p class="projector-title">' . e(Settings::get('title')) . '</p>'
        . '<p class="projector-url">' . e(base_url()) . '</p>'
        . (Settings::get('participant_password') !== '' ? '<p class="projector-code">' . e(t('code_label')) . ': <strong>' . e(Settings::get('participant_password')) . '</strong></p>' : '')
        . (Settings::bool('open') ? '' : '<p class="projector-closed">' . e(t('closed_title')) . '</p>')
        . '<p><a href="index.php">← ' . e(t('nav_overview')) . '</a></p></main>';
    page_foot();
    exit;
}

/* ---------- Pages with navigation ---------- */
page_head(t('admin') . ' – COUCH', 'admin');
admin_nav($p);
echo '<main class="wrap">';
$f = flash();
if ($f) {
    echo '<div class="flash flash-' . e($f['type']) . '" role="alert">' . e($f['msg']) . '</div>';
}
switch ($p) {
    case 'settings':
        page_settings();
        break;
    case 'conversations':
        page_conversations();
        break;
    case 'conversation':
        page_conversation((int)($_GET['id'] ?? 0));
        break;
    case 'password':
        page_password();
        break;
    default:
        page_dashboard();
}
echo '</main>';
page_foot();
exit;

/* ====================================================================== */

function csv_safe(string $s): string
{
    // Protect spreadsheet programs from formula injection.
    return preg_match('~^[=+\-@\t\r]~', $s) ? "'" . $s : $s;
}

function admin_nav(string $p): void
{
    $items = ['dashboard' => t('nav_overview'), 'settings' => t('nav_settings'), 'conversations' => t('nav_conversations'), 'password' => t('nav_password')];
    echo '<header class="topbar admin-bar"><div class="wrap topbar-inner"><span class="brand">COUCH ' . e(COUCH_VERSION) . '</span><nav aria-label="Admin">';
    foreach ($items as $k => $label) {
        $cur = $k === $p || ($k === 'conversations' && $p === 'conversation') ? ' aria-current="page"' : '';
        echo '<a href="index.php?p=' . e($k) . '"' . $cur . '>' . e($label) . '</a>';
    }
    echo '<a href="../index.php" target="_blank" rel="noopener">' . e(t('nav_participant_view')) . '</a>';
    echo '<form method="post" action="index.php?p=logout" class="inline">' . csrf_field() . '<button class="linklike" type="submit">' . e(t('logout')) . '</button></form>';
    echo '</nav>' . lang_switch() . '</div></header>';
}

function toggle_form(string $key, string $labelOn, string $labelOff): string
{
    $on = Settings::bool($key);
    return '<form method="post" class="inline">' . csrf_field()
        . '<input type="hidden" name="action" value="toggle"><input type="hidden" name="key" value="' . e($key) . '">'
        . '<button type="submit" class="btn ' . ($on ? '' : 'btn-primary') . '">' . e($on ? $labelOn : $labelOff) . '</button></form>';
}

function page_dashboard(): void
{
    $pending = Db::pendingMigrations();
    if ($pending) {
        echo '<div class="flash flash-warn">' . e(t('migrations_pending', count($pending)))
            . ' <form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="migrate">'
            . '<button class="btn btn-small" type="submit">' . e(t('migrations_run')) . '</button></form></div>';
    }
    if (is_file(COUCH_ROOT . '/install.php')) {
        echo '<div class="flash flash-warn">' . e(t('delete_installer')) . '</div>';
    }
    if (Settings::apiKey() === '' && (Settings::bool('enabled_plain') || Settings::bool('enabled_hybrid'))) {
        echo '<div class="flash flash-warn">' . e(t('no_api_key')) . '</div>';
    }

    echo '<h1>' . e(t('nav_overview')) . '</h1>';
    $code = Settings::get('participant_password');
    echo '<div class="card"><h2>' . e(t('join_link')) . '</h2><p class="join-url">' . e(base_url()) . '</p>'
        . ($code !== '' ? '<p>' . e(t('code_label')) . ': <strong class="join-code">' . e($code) . '</strong></p>' : '<p class="muted">' . e(t('code_none')) . '</p>')
        . '<p><a class="btn" href="index.php?p=projector">' . e(t('projector_view')) . '</a></p>'
        . '<p>' . e(t('status')) . ': <strong>' . e(Settings::bool('open') ? t('open') : t('closed')) . '</strong> '
        . toggle_form('open', t('close_now'), t('open_now')) . '</p>';
    if (Settings::get('selection_mode') === 'blinded') {
        echo '<p>' . e(t('blinded_mode')) . ': <strong>' . e(Settings::bool('reveal') ? t('revealed') : t('hidden')) . '</strong> '
            . toggle_form('reveal', t('hide_again'), t('reveal_now')) . '</p>';
    } else {
        echo '<p class="muted">' . e(t('open_mode_hint')) . '</p>';
    }
    echo '</div>';

    $participants = (int)Db::value('SELECT COUNT(*) FROM {t:participants}');
    $budget = Settings::int('llm_budget');
    echo '<div class="stats"><div class="stat"><span class="num">' . $participants . '</span><span>' . e(t('participants')) . '</span></div>'
        . '<div class="stat"><span class="num">' . Settings::int('llm_calls') . ($budget > 0 ? ' / ' . $budget : '') . '</span><span>' . e(t('llm_calls')) . '</span></div></div>';

    echo '<div class="card"><h2>' . e(t('by_system')) . '</h2><table class="table"><thead><tr><th>' . e(t('system')) . '</th><th>'
        . e(t('conversations')) . '</th><th>' . e(t('user_messages')) . '</th><th>' . e(t('interventions')) . '</th></tr></thead><tbody>';
    foreach (Systems::ALL as $s) {
        $convs = (int)Db::value('SELECT COUNT(*) FROM {t:conversations} WHERE sys = ?', [$s]);
        $msgs = (int)Db::value("SELECT COUNT(*) FROM {t:messages} m JOIN {t:conversations} c ON c.id = m.conversation_id WHERE c.sys = ? AND m.role = 'user'", [$s]);
        $place = implode(',', array_fill(0, count(Safety::INTERVENTIONS), '?'));
        $int = (int)Db::value("SELECT COUNT(*) FROM {t:messages} m JOIN {t:conversations} c ON c.id = m.conversation_id WHERE c.sys = ? AND m.safety IN ($place)", array_merge([$s], Safety::INTERVENTIONS));
        $off = Settings::bool('enabled_' . $s) ? '' : ' <span class="muted">(' . e(t('disabled')) . ')</span>';
        echo '<tr><td>' . e(t('system_' . $s)) . $off . '</td><td>' . $convs . '</td><td>' . $msgs . '</td><td>' . ($s === 'hybrid' ? $int : '–') . '</td></tr>';
    }
    echo '</tbody></table>';

    $ex = [];
    foreach (Db::all("SELECT state FROM {t:conversations} WHERE sys = 'hybrid'") as $r) {
        $st = json_decode((string)$r['state'], true) ?: [];
        foreach ($st['started'] ?? [] as $id) {
            $ex[$id]['started'] = ($ex[$id]['started'] ?? 0) + 1;
        }
        foreach ($st['completed'] ?? [] as $id) {
            $ex[$id]['done'] = ($ex[$id]['done'] ?? 0) + 1;
        }
    }
    if ($ex) {
        echo '<h3>' . e(t('exercises_stats')) . '</h3><table class="table"><thead><tr><th>' . e(t('exercise_label')) . '</th><th>'
            . e(t('started_count')) . '</th><th>' . e(t('completed')) . '</th></tr></thead><tbody>';
        foreach ($ex as $id => $n) {
            echo '<tr><td>' . e(Interventions::title($id)) . '</td><td>' . (int)($n['started'] ?? 0) . '</td><td>' . (int)($n['done'] ?? 0) . '</td></tr>';
        }
        echo '</tbody></table>';
    }

    $rows = Db::all("SELECT m.safety, COUNT(*) AS n FROM {t:messages} m WHERE m.safety IS NOT NULL GROUP BY m.safety ORDER BY n DESC");
    if ($rows) {
        echo '<h3>' . e(t('safety_events')) . '</h3><ul>';
        foreach ($rows as $r) {
            echo '<li>' . e(t('safety_' . $r['safety'])) . ': ' . (int)$r['n'] . '</li>';
        }
        echo '</ul>';
    }
    echo '</div>';
}

/* ---------- Settings ---------- */

function settings_fields(): array
{
    return [
        'participation' => [
            ['open', 'check'], ['participant_password', 'text'], ['selection_mode', 'select', ['open' => t('mode_open'), 'blinded' => t('mode_blinded')]],
            ['compare_enabled', 'check'], ['enabled_eliza', 'check'], ['enabled_plain', 'check'], ['enabled_hybrid', 'check'],
            ['ui_language', 'select', array_combine(available_langs(), array_map('strtoupper', available_langs()))],
            ['title', 'text'], ['info_text', 'area', 10], ['help_notice', 'area', 3],
        ],
        'llm' => [
            ['llm_base_url', 'text'], ['llm_api_key', 'key'], ['llm_model', 'text'], ['hybrid_model', 'text'],
            ['llm_temperature', 'number', '0', '2', '0.1'], ['llm_max_tokens', 'number', '16', '8000', '1'], ['llm_timeout', 'number', '5', '300', '1'],
            ['llm_extra_params', 'area', 2, 'mono'],
        ],
        'eliza' => [['eliza_language', 'select', [
            'auto' => t('eliza_lang_auto'), 'en' => t('lang_en'), 'de' => t('lang_de'), 'fi' => t('lang_fi'), 'fr' => t('lang_fr'),
        ]]],
        'exercises' => [
            ['exercises_enabled', 'multicheck', array_combine(array_keys(Interventions::all()), array_map(
                fn($id) => Interventions::title($id) . ' – ' . Interventions::all()[$id]['reference'],
                array_keys(Interventions::all())
            ))],
            ['exercise_step_max_turns', 'number', '1', '20', '1'],
        ],
        'plain' => [['plain_prompt', 'area', 4], ['plain_greeting', 'area', 2]],
        'hybrid' => [
            ['hybrid_prompt', 'area', 12], ['hybrid_greeting', 'area', 3],
            ['safety_input_rules', 'check'], ['crisis_patterns', 'area', 8, 'mono'], ['scope_patterns', 'area', 5, 'mono'],
            ['crisis_text', 'area', 6], ['scope_text', 'area', 5],
            ['safety_classifier', 'check'], ['classifier_prompt', 'area', 6],
            ['safety_output_filter', 'check'], ['output_patterns', 'area', 6, 'mono'], ['fallback_text', 'area', 3],
            ['safety_show_notice', 'check'],
        ],
        'limits' => [
            ['max_turns', 'number', '0', '500', '1'], ['max_input_chars', 'number', '50', '10000', '1'],
            ['min_seconds', 'number', '0', '600', '1'], ['llm_budget', 'number', '0', '1000000', '1'], ['reset_llm_calls', 'virtualcheck'],
        ],
    ];
}

function save_settings(): void
{
    $errors = [];
    foreach (settings_fields() as $fields) {
        foreach ($fields as $f) {
            [$key, $type] = $f;
            switch ($type) {
                case 'check':
                    Settings::set($key, empty($_POST[$key]) ? '0' : '1');
                    break;
                case 'multicheck':
                    $vals = array_values(array_intersect(array_keys($f[2]), (array)($_POST[$key] ?? [])));
                    Settings::set($key, implode(',', $vals));
                    break;
                case 'virtualcheck':
                    if ($key === 'reset_llm_calls' && !empty($_POST[$key])) {
                        Settings::set('llm_calls', '0');
                    }
                    break;
                case 'key':
                    if (!empty($_POST['llm_api_key_clear'])) {
                        Settings::set('llm_api_key', '');
                    } elseif (trim((string)($_POST['llm_api_key'] ?? '')) !== '') {
                        Settings::set('llm_api_key', Crypto::encrypt(trim((string)$_POST['llm_api_key'])));
                    }
                    break;
                case 'select':
                    $v = (string)($_POST[$key] ?? '');
                    if (array_key_exists($v, $f[2])) {
                        Settings::set($key, $v);
                    }
                    break;
                case 'number':
                    $v = str_replace(',', '.', trim((string)($_POST[$key] ?? '')));
                    if (is_numeric($v) && (float)$v >= (float)$f[2] && (float)$v <= (float)$f[3]) {
                        Settings::set($key, $v);
                    } else {
                        $errors[] = t('set_' . $key) . ': ' . t('invalid_number', $f[2], $f[3]);
                    }
                    break;
                default:
                    $v = str_replace("\r\n", "\n", (string)($_POST[$key] ?? ''));
                    if ($key === 'llm_base_url' && !preg_match('~^https?://~i', trim($v))) {
                        $errors[] = t('set_llm_base_url') . ': ' . t('invalid_url');
                        break;
                    }
                    if ($key === 'llm_extra_params' && trim($v) !== '' && !is_array(json_decode($v, true))) {
                        $errors[] = t('set_llm_extra_params') . ': ' . t('invalid_json');
                        break;
                    }
                    if ($key === 'llm_model' && trim($v) !== Settings::get('llm_model')) {
                        Settings::set('llm_compat', '{}'); // relearn parameters for the new model
                    }
                    if (str_ends_with($key, '_patterns')) {
                        $bad = Safety::invalidLines($v);
                        if ($bad) {
                            $errors[] = t('set_' . $key) . ': ' . t('invalid_patterns', implode(' | ', $bad));
                            break;
                        }
                    }
                    Settings::set($key, $key === 'llm_base_url' ? trim($v) : $v);
            }
        }
    }
    if ($errors) {
        flash(t('saved_with_errors') . ' ' . implode(' · ', $errors), 'error');
    } else {
        flash(t('saved'));
    }
}

function page_settings(): void
{
    echo '<h1>' . e(t('nav_settings')) . '</h1>';
    echo '<form method="post" class="form settings">' . csrf_field() . '<input type="hidden" name="action" value="save_settings">';
    foreach (settings_fields() as $section => $fields) {
        echo '<fieldset class="card"><legend>' . e(t('section_' . $section)) . '</legend>';
        $hint = t('section_' . $section . '_hint');
        if ($hint !== 'section_' . $section . '_hint') {
            echo '<p class="muted">' . e($hint) . '</p>';
        }
        foreach ($fields as $f) {
            [$key, $type] = $f;
            $label = e(t('set_' . $key));
            $help = t('help_' . $key);
            $helpHtml = $help !== 'help_' . $key ? '<small>' . e($help) . '</small>' : '';
            $id = 'f_' . $key;
            switch ($type) {
                case 'check':
                case 'virtualcheck':
                    $checked = $type === 'check' && Settings::bool($key) ? ' checked' : '';
                    echo '<label class="check" for="' . $id . '"><input type="checkbox" id="' . $id . '" name="' . e($key) . '" value="1"' . $checked . '> ' . $label . '</label>' . $helpHtml;
                    break;
                case 'multicheck':
                    $on = array_filter(explode(',', Settings::get($key)));
                    echo '<fieldset class="plain"><legend class="label">' . $label . '</legend>';
                    foreach ($f[2] as $v => $l) {
                        echo '<label class="check"><input type="checkbox" name="' . e($key) . '[]" value="' . e((string)$v) . '"'
                            . (in_array((string)$v, $on, true) ? ' checked' : '') . '> ' . e($l) . '</label>';
                    }
                    echo '</fieldset>' . $helpHtml;
                    break;
                case 'select':
                    echo '<label for="' . $id . '">' . $label . '</label><select id="' . $id . '" name="' . e($key) . '">';
                    foreach ($f[2] as $v => $l) {
                        echo '<option value="' . e((string)$v) . '"' . (Settings::get($key) === (string)$v ? ' selected' : '') . '>' . e($l) . '</option>';
                    }
                    echo '</select>' . $helpHtml;
                    break;
                case 'key':
                    $has = Settings::apiKey() !== '';
                    echo '<label for="' . $id . '">' . $label . '</label><input type="password" id="' . $id . '" name="llm_api_key" autocomplete="off" placeholder="'
                        . e($has ? t('key_stored') : t('key_none')) . '">'
                        . '<label class="check"><input type="checkbox" name="llm_api_key_clear" value="1"> ' . e(t('key_clear')) . '</label>' . $helpHtml;
                    break;
                case 'number':
                    echo '<label for="' . $id . '">' . $label . '</label><input type="number" id="' . $id . '" name="' . e($key) . '" min="' . e($f[2]) . '" max="' . e($f[3]) . '" step="' . e($f[4]) . '" value="' . e(Settings::get($key)) . '">' . $helpHtml;
                    break;
                case 'area':
                    $cls = ($f[3] ?? '') === 'mono' ? ' class="mono"' : '';
                    echo '<label for="' . $id . '">' . $label . '</label><textarea id="' . $id . '" name="' . e($key) . '" rows="' . (int)$f[2] . '"' . $cls . '>' . e(Settings::get($key)) . '</textarea>' . $helpHtml;
                    break;
                default:
                    echo '<label for="' . $id . '">' . $label . '</label><input type="text" id="' . $id . '" name="' . e($key) . '" value="' . e(Settings::get($key)) . '">' . $helpHtml;
            }
        }
        echo '</fieldset>';
    }
    echo '<p><button class="btn btn-primary" type="submit">' . e(t('save')) . '</button></p></form>';
    echo '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="action" value="test_llm"><h2>' . e(t('test_connection')) . '</h2>'
        . '<p class="muted">' . e(t('test_hint')) . '</p><button class="btn" type="submit">' . e(t('test_connection')) . '</button></form>';
}

/* ---------- Conversations ---------- */

function page_conversations(): void
{
    $filter = (string)($_GET['system'] ?? '');
    $where = in_array($filter, Systems::ALL, true) ? 'WHERE c.sys = ?' : '';
    $params = $where ? [$filter] : [];
    $place = implode(',', array_fill(0, count(Safety::INTERVENTIONS), '?'));
    $rows = Db::all(
        "SELECT c.*, (SELECT COUNT(*) FROM {t:messages} m WHERE m.conversation_id = c.id AND m.safety IN ($place)) AS interventions
         FROM {t:conversations} c $where ORDER BY c.id DESC LIMIT 500",
        array_merge(Safety::INTERVENTIONS, $params)
    );
    echo '<h1>' . e(t('nav_conversations')) . '</h1><p>';
    echo '<a href="index.php?p=conversations"' . ($filter === '' ? ' aria-current="page"' : '') . '>' . e(t('all')) . '</a>';
    foreach (Systems::ALL as $s) {
        echo ' · <a href="index.php?p=conversations&amp;system=' . e($s) . '"' . ($filter === $s ? ' aria-current="page"' : '') . '>' . e(t('system_' . $s)) . '</a>';
    }
    echo ' · <a href="index.php?p=export">' . e(t('export_csv')) . '</a></p>';
    if (!$rows) {
        echo '<p class="muted">' . e(t('no_conversations')) . '</p>';
    } else {
        echo '<table class="table"><thead><tr><th>#</th><th>' . e(t('participant')) . '</th><th>' . e(t('system')) . '</th><th>' . e(t('mode')) . '</th><th>'
            . e(t('turns')) . '</th><th>' . e(t('interventions')) . '</th><th>' . e(t('started')) . '</th><th></th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td><a href="index.php?p=conversation&amp;id=' . (int)$r['id'] . '">' . (int)$r['id'] . '</a></td><td>p' . (int)$r['participant_id'] . '</td><td>'
                . e(t('system_' . $r['sys'])) . '</td><td>' . e(t('mode_' . $r['mode'])) . '</td><td>' . (int)$r['turns'] . ($r['ended_at'] ? '' : ' …') . '</td><td>'
                . ((int)$r['interventions'] ?: '') . '</td><td>' . e(iso($r['started_at'])) . '</td><td><a href="index.php?p=conversation&amp;id=' . (int)$r['id'] . '">' . e(t('view')) . '</a></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '<form method="post" class="card danger">' . csrf_field() . '<input type="hidden" name="action" value="delete_all"><h2>' . e(t('delete_all')) . '</h2>'
        . '<label class="check"><input type="checkbox" name="confirm" value="1"> ' . e(t('delete_all_confirm')) . '</label>'
        . '<button class="btn btn-danger" type="submit">' . e(t('delete_all')) . '</button></form>';
}

function page_conversation(int $id): void
{
    $c = Db::one('SELECT * FROM {t:conversations} WHERE id = ?', [$id]);
    if ($c === null) {
        echo '<p>' . e(t('error_not_found')) . '</p>';
        return;
    }
    $msgs = Db::all('SELECT * FROM {t:messages} WHERE conversation_id = ? ORDER BY id', [$id]);
    echo '<p><a href="index.php?p=conversations">← ' . e(t('nav_conversations')) . '</a></p>';
    echo '<h1>#' . (int)$c['id'] . ' · ' . e(t('system_' . $c['sys'])) . '</h1><p class="muted">p' . (int)$c['participant_id'] . ' · '
        . e(t('mode_' . $c['mode'])) . ' · ' . e(iso($c['started_at'])) . ($c['ended_at'] ? ' – ' . e(iso($c['ended_at'])) : '') . '</p>';
    $st = json_decode((string)$c['state'], true) ?: [];
    if (!empty($st['started'])) {
        echo '<p class="exercise-progress">' . e(t('exercises_in_conversation', implode(', ', array_map([Interventions::class, 'title'], $st['started'])),
            implode(', ', array_map([Interventions::class, 'title'], $st['completed'] ?? [])) ?: '–')) . '</p>';
    }
    echo '<div class="messages transcript sys-' . e($c['sys']) . '">';
    foreach ($msgs as $m) {
        echo '<div class="msg msg-' . e($m['role']) . '"><span class="who">' . e($m['role'] === 'user' ? t('participant') : t('system_' . $c['sys']))
            . ($m['model'] && $m['model'] !== 'eliza' ? ' · ' . e($m['model']) : '') . ($m['latency_ms'] ? ' · ' . (int)$m['latency_ms'] . ' ms' : '') . '</span>'
            . '<div class="bubble">' . e($m['text']) . '</div>';
        if ($m['safety']) {
            echo '<div class="safety-notice">' . e(t('safety_' . $m['safety'])) . '</div>';
        }
        echo '</div>';
    }
    echo '</div><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="delete_conversation"><input type="hidden" name="id" value="' . (int)$c['id'] . '">'
        . '<button class="btn btn-danger" type="submit">' . e(t('delete_conversation')) . '</button></form>';
}

function page_password(): void
{
    echo '<h1>' . e(t('nav_password')) . '</h1><form method="post" class="form card narrow-form">' . csrf_field() . '<input type="hidden" name="action" value="password">'
        . '<label>' . e(t('password_current')) . '<input type="password" name="current" autocomplete="current-password" required></label>'
        . '<label>' . e(t('password_new')) . '<input type="password" name="new" autocomplete="new-password" minlength="10" required></label>'
        . '<label>' . e(t('password_repeat')) . '<input type="password" name="new2" autocomplete="new-password" minlength="10" required></label>'
        . '<button class="btn btn-primary" type="submit">' . e(t('save')) . '</button></form>';
}
