# Security Policy

## Supported versions
Security fixes are made for the latest release only. Please update to the newest version before reporting.

## Reporting a vulnerability
Please **do not open a public issue** for security problems. Instead, use GitHub's
[private vulnerability reporting](../../security/advisories/new) ("Report a vulnerability" on the *Security*
tab) or contact the maintainer directly (see the README, section *Contact*).

Please include the COUCH version, a description of the problem and steps to reproduce. You will get a first
answer within two weeks.

## Notes for operators
- Delete `install.php` after installation.
- Use HTTPS. On nginx, add the deny rules from the README (Apache uses the included `.htaccess` files).
- Keep `config.php` private; it contains the database password and the secret used to encrypt the API key.
- Do not leave `docs/mock-llm-server.php` running on a public server (it only works under PHP's built-in server).
- Set a budget for LLM calls and an access code for the participant site in workshops.
- COUCH is a teaching and research tool. Its safety layer is a demonstrator, not a validated safety system,
  and COUCH must not be used as a support service for people in crisis.
