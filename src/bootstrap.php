<?php
declare(strict_types=1);

const COUCH_VERSION = '1.3.1';
const COUCH_SCHEMA_VERSION = 1;
define('COUCH_ROOT', dirname(__DIR__));

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Db.php';
require_once __DIR__ . '/Defaults.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Crypto.php';
require_once __DIR__ . '/LlmClient.php';
require_once __DIR__ . '/ElizaScript.php';
require_once __DIR__ . '/Eliza.php';
require_once __DIR__ . '/Safety.php';
require_once __DIR__ . '/Interventions.php';
require_once __DIR__ . '/Systems.php';
require_once __DIR__ . '/Participant.php';
require_once __DIR__ . '/Auth.php';

/**
 * Load config.php or send the visitor to the installer.
 */
function couch_boot(bool $requireInstalled = true): void
{
    $cfgFile = COUCH_ROOT . '/config.php';
    if (!is_file($cfgFile)) {
        if ($requireInstalled) {
            header('Location: ' . base_path() . 'install.php');
            exit;
        }
        return;
    }
    $cfg = require $cfgFile;
    if (!is_array($cfg)) {
        http_response_code(500);
        exit('config.php is invalid.');
    }
    $GLOBALS['couch_config'] = $cfg;
    start_session();
    set_lang();
}

function config(string $key, mixed $default = null): mixed
{
    return $GLOBALS['couch_config'][$key] ?? $default;
}
