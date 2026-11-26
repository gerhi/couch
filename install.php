<?php
declare(strict_types=1);

/**
 * COUCH web installer. Checks requirements, tests the database connection,
 * creates the tables and the admin account, writes config.php and locks itself.
 * Delete this file after a successful installation.
 */
require __DIR__ . '/src/bootstrap.php';

$lockFile = COUCH_ROOT . '/data/install.lock';
$cfgFile = COUCH_ROOT . '/config.php';
start_session();
set_lang(in_array($_GET['lang'] ?? '', ['de', 'en'], true) ? $_GET['lang'] : ($_SESSION['lang'] ?? 'en'));

function checks(): array
{
    $dataWritable = is_writable(COUCH_ROOT . '/data');
    return [
        ['PHP ≥ 8.1 (' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.1.0', '>='), true],
        ['pdo', extension_loaded('pdo'), true],
        ['pdo_mysql ' . t('inst_or') . ' pdo_sqlite', extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'), true],
        ['mbstring', extension_loaded('mbstring'), true],
        ['json', function_exists('json_encode'), true],
        ['openssl', extension_loaded('openssl'), true],
        ['curl ' . t('inst_or') . ' allow_url_fopen', function_exists('curl_init') || (bool)ini_get('allow_url_fopen'), true],
        [t('inst_data_writable'), $dataWritable, true],
        [t('inst_root_writable'), is_writable(COUCH_ROOT), false],
    ];
}

$installed = is_file($lockFile) || is_file($cfgFile);
$errors = [];
$notice = null;
$manualConfig = null;
$form = [
    'driver' => extension_loaded('pdo_mysql') ? 'mysql' : 'sqlite',
    'host' => 'localhost', 'port' => '3306', 'name' => '', 'user' => '', 'pass' => '',
    'prefix' => 'couch_', 'email' => '',
];

if (!$installed && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors[] = t('error_csrf');
    }
    foreach ($form as $k => $v) {
        if (isset($_POST[$k])) {
            $form[$k] = trim((string)$_POST[$k]);
        }
    }
    $form['pass'] = (string)($_POST['pass'] ?? ''); // do not trim passwords
    $db = [
        'driver' => $form['driver'] === 'sqlite' ? 'sqlite' : 'mysql',
        'host' => $form['host'], 'port' => (int)$form['port'], 'name' => $form['name'],
        'user' => $form['user'], 'pass' => $form['pass'], 'path' => 'data/couch.sqlite',
    ];
    if (!preg_match('~^[a-z][a-z0-9_]{0,20}$~', $form['prefix'])) {
        $errors[] = t('inst_bad_prefix');
    }
    $pdo = null;
    if (!$errors) {
        try {
            $pdo = Db::connect($db);
        } catch (Throwable $e) {
            $errors[] = t('inst_db_failed', $e->getMessage());
        }
    }
    $action = (string)($_POST['action'] ?? 'test');
    if ($pdo && $action === 'test') {
        $notice = t('inst_db_ok');
    }
    if ($pdo && $action === 'install') {
        $email = mb_strtolower($form['email']);
        $pw = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = t('inst_bad_email');
        }
        if (mb_strlen($pw) < 10 || $pw !== (string)($_POST['password2'] ?? '')) {
            $errors[] = t('password_rules');
        }
        foreach (checks() as [$label, $ok, $required]) {
            if ($required && !$ok) {
                $errors[] = t('inst_requirement_missing', $label);
            }
        }
        if (!$errors) {
            try {
                $exists = false;
                try {
                    $pdo->query('SELECT 1 FROM ' . $form['prefix'] . 'meta LIMIT 1');
                    $exists = true;
                } catch (Throwable $e) {
                    $exists = false;
                }
                if ($exists) {
                    throw new RuntimeException(t('inst_tables_exist', $form['prefix']));
                }
                Db::runFile($pdo, COUCH_ROOT . '/sql/schema.' . $db['driver'] . '.sql', $form['prefix']);
                $now = gmdate('Y-m-d H:i:s');
                $st = $pdo->prepare('INSERT INTO ' . $form['prefix'] . 'meta (k, v) VALUES (?, ?)');
                $st->execute(['schema_version', (string)COUCH_SCHEMA_VERSION]);
                $st->execute(['installed_at', $now]);
                $st->execute(['installed_version', COUCH_VERSION]);
                $pdo->prepare('INSERT INTO ' . $form['prefix'] . 'admins (email, password_hash, created_at) VALUES (?, ?, ?)')
                    ->execute([$email, password_hash($pw, PASSWORD_DEFAULT), $now]);
                $pdo->prepare('INSERT INTO ' . $form['prefix'] . 'settings (k, v) VALUES (?, ?)')
                    ->execute(['ui_language', current_lang()]);

                $config = ['db' => $db, 'prefix' => $form['prefix'], 'secret' => bin2hex(random_bytes(32))];
                $php = "<?php\n// Written by the COUCH installer on " . $now . " UTC. Keep this file private.\nreturn " . var_export($config, true) . ";\n";
                if (@file_put_contents($cfgFile, $php, LOCK_EX) === false) {
                    $manualConfig = $php;
                }
                @file_put_contents($lockFile, $now . "\n");
                $installed = true;
                $notice = t('inst_done');
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}

page_head('COUCH – ' . t('inst_title'));
echo '<header class="topbar"><div class="wrap topbar-inner"><span class="brand">COUCH ' . e(COUCH_VERSION) . ' · ' . e(t('inst_title')) . '</span>'
    . lang_switch() . '</div></header><main class="wrap narrow">';

foreach ($errors as $err) {
    echo '<div class="flash flash-error" role="alert">' . e($err) . '</div>';
}
if ($notice) {
    echo '<div class="flash flash-ok" role="status">' . e($notice) . '</div>';
}

if ($installed) {
    echo '<div class="card"><h1>' . e(t('inst_finished_title')) . '</h1>';
    if ($manualConfig !== null) {
        echo '<p>' . e(t('inst_manual_config')) . '</p><textarea class="mono" rows="18" readonly>' . e($manualConfig) . '</textarea>';
    }
    echo '<ol><li>' . e(t('inst_step_delete')) . '</li><li>' . e(t('inst_step_login')) . '</li><li>' . e(t('inst_step_settings')) . '</li></ol>'
        . '<p><a class="btn btn-primary" href="admin/index.php">' . e(t('inst_go_admin')) . '</a></p></div>';
    echo '</main>';
    page_foot();
    exit;
}

echo '<div class="card"><h1>' . e(t('inst_title')) . '</h1><h2>' . e(t('inst_requirements')) . '</h2><ul class="checks">';
foreach (checks() as [$label, $ok, $required]) {
    echo '<li class="' . ($ok ? 'ok' : ($required ? 'fail' : 'warn')) . '">' . ($ok ? '✓' : ($required ? '✗' : '!')) . ' ' . e($label)
        . (!$ok && !$required ? ' – ' . e(t('inst_root_hint')) : '') . '</li>';
}
echo '</ul></div>';

$sel = fn($v) => $form['driver'] === $v ? ' checked' : '';
echo '<form method="post" class="form card">' . csrf_field()
    . '<h2>' . e(t('inst_database')) . '</h2>'
    . '<fieldset class="plain"><legend>' . e(t('inst_driver')) . '</legend>'
    . '<label class="check"><input type="radio" name="driver" value="mysql"' . $sel('mysql') . '> MySQL / MariaDB</label>'
    . '<label class="check"><input type="radio" name="driver" value="sqlite"' . $sel('sqlite') . '> SQLite (' . e(t('inst_sqlite_hint')) . ')</label></fieldset>'
    . '<div class="grid2">'
    . '<label>' . e(t('inst_host')) . '<input name="host" value="' . e($form['host']) . '"></label>'
    . '<label>' . e(t('inst_port')) . '<input name="port" type="number" value="' . e($form['port']) . '"></label>'
    . '<label>' . e(t('inst_dbname')) . '<input name="name" value="' . e($form['name']) . '"></label>'
    . '<label>' . e(t('inst_dbuser')) . '<input name="user" value="' . e($form['user']) . '" autocomplete="off"></label>'
    . '<label>' . e(t('inst_dbpass')) . '<input name="pass" type="password" value="' . e($form['pass']) . '" autocomplete="off"></label>'
    . '<label>' . e(t('inst_prefix')) . '<input name="prefix" value="' . e($form['prefix']) . '"></label>'
    . '</div><p class="muted">' . e(t('inst_mysql_only')) . '</p>'
    . '<p><button class="btn" type="submit" name="action" value="test" formnovalidate>' . e(t('inst_test')) . '</button></p>'
    . '<h2>' . e(t('inst_admin')) . '</h2>'
    . '<label>' . e(t('email')) . '<input type="email" name="email" value="' . e($form['email']) . '" autocomplete="username"></label>'
    . '<label>' . e(t('password_new')) . '<input type="password" name="password" minlength="10" autocomplete="new-password"></label>'
    . '<label>' . e(t('password_repeat')) . '<input type="password" name="password2" minlength="10" autocomplete="new-password"></label>'
    . '<p><button class="btn btn-primary" type="submit" name="action" value="install">' . e(t('inst_install')) . '</button></p></form>';
echo '</main>';
page_foot();
