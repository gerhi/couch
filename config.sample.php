<?php
// COUCH configuration. The installer (install.php) writes config.php for you.
// Copy this file to config.php only if you want to configure COUCH by hand.
return [
    'db' => [
        'driver' => 'mysql',          // 'mysql' or 'sqlite'
        'host'   => 'localhost',
        'port'   => 3306,
        'name'   => 'couch',
        'user'   => 'couch_user',
        'pass'   => 'secret',
        'path'   => 'data/couch.sqlite', // SQLite only, relative to the COUCH folder
    ],
    'prefix' => 'couch_',
    // 64 random hex characters; used to encrypt the API key and to salt hashes.
    // Changing it makes a stored API key unreadable (enter it again in the settings).
    'secret' => 'CHANGE_ME_TO_64_RANDOM_HEX_CHARACTERS',
];
