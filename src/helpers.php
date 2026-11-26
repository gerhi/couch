<?php
declare(strict_types=1);

/** Escape for HTML output. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape and keep line breaks. */
function e_nl(?string $s): string
{
    return nl2br(e($s), false);
}

/** Base path of the COUCH folder, e.g. "/tools/couch/". Works from admin/ too. */
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim($dir, '/');
    if (substr($dir, -6) === '/admin') {
        $dir = substr($dir, 0, -6);
    }
    return $dir . '/';
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Absolute URL of the COUCH folder. */
function base_url(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host . base_path();
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('COUCHSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path(),
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function require_csrf(): void
{
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(400);
        exit(t('error_csrf'));
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** UTC timestamp for the database. */
function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** Database timestamp (UTC) to ISO 8601. */
function iso(?string $dbTime): string
{
    if ($dbTime === null || $dbTime === '') {
        return '';
    }
    return str_replace(' ', 'T', $dbTime) . 'Z';
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Languages ---------- */

function available_langs(): array
{
    $out = [];
    foreach (glob(COUCH_ROOT . '/lang/*.php') ?: [] as $f) {
        $out[] = basename($f, '.php');
    }
    return $out;
}

function set_lang(?string $forced = null): void
{
    $langs = available_langs();
    if (isset($_GET['lang']) && in_array($_GET['lang'], $langs, true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    $lang = $forced ?? ($_SESSION['lang'] ?? null);
    if ($lang === null) {
        try {
            $lang = Settings::get('ui_language');
        } catch (Throwable $e) {
            $lang = 'en';
        }
    }
    if (!in_array($lang, $langs, true)) {
        $lang = 'en';
    }
    $GLOBALS['couch_lang'] = $lang;
    $strings = require COUCH_ROOT . '/lang/' . $lang . '.php';
    $fallback = $lang === 'en' ? [] : require COUCH_ROOT . '/lang/en.php';
    $GLOBALS['couch_strings'] = $strings + $fallback;
}

function current_lang(): string
{
    return $GLOBALS['couch_lang'] ?? 'en';
}

/** Translate a key; %s placeholders are filled with sprintf. */
function t(string $key, mixed ...$args): string
{
    if (!isset($GLOBALS['couch_strings'])) {
        $GLOBALS['couch_strings'] = require COUCH_ROOT . '/lang/en.php';
    }
    $s = $GLOBALS['couch_strings'][$key] ?? $key;
    return $args ? vsprintf($s, $args) : $s;
}

/** Language switch links for the page header. */
function lang_switch(): string
{
    $parts = [];
    $query = $_GET;
    foreach (available_langs() as $l) {
        $query['lang'] = $l;
        $label = strtoupper($l);
        if ($l === current_lang()) {
            $parts[] = '<strong aria-current="true">' . e($label) . '</strong>';
        } else {
            $parts[] = '<a href="?' . e(http_build_query($query)) . '" lang="' . e($l) . '">' . e($label) . '</a>';
        }
    }
    return '<span class="lang-switch">' . implode(' · ', $parts) . '</span>';
}

/** Common HTML head. */
function page_head(string $title, string $bodyClass = ''): void
{
    $css = base_path() . 'assets/css/style.css?v=' . COUCH_VERSION;
    echo '<!DOCTYPE html><html lang="' . e(current_lang()) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><link rel="icon" href="data:,">'
        . '<title>' . e($title) . '</title>'
        . '<link rel="stylesheet" href="' . e($css) . '"></head><body class="' . e($bodyClass) . '">';
}

function page_foot(): void
{
    echo '</body></html>';
}

/** Hash an IP address with the installation secret (only used for login throttling). */
function ip_hash(): string
{
    return hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', (string)config('secret', 'couch'));
}
