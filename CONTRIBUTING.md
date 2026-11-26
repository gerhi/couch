# Contributing to COUCH

Thank you for your interest in COUCH! Bug reports, ideas and pull requests are welcome.

## Reporting bugs and suggesting features
Please open an issue and use one of the templates. For bugs, include:
- the COUCH version (shown at the top of the admin area),
- PHP version, database (MySQL/MariaDB or SQLite) and web server,
- the LLM provider and model, if the problem concerns the plain LLM or the hybrid system,
- steps to reproduce and what you expected.

Please **never post API keys, access codes or participants' messages** in issues.

## Development setup
COUCH has no build step and no dependencies. To run it locally:

```bash
php -S localhost:8080                          # in the COUCH folder
php -S localhost:8081 docs/mock-llm-server.php # fake LLM endpoint for testing
```

Open `http://localhost:8080/install.php`, choose SQLite, then in the admin settings use
`http://localhost:8081/v1` as base URL and `mock` as model. The mock server's behaviour is described in the
comment at the top of `docs/mock-llm-server.php`.

## Guidelines
- **Runs on shared hosting:** PHP ≥ 8.1 (no newer language features), MySQL/MariaDB or SQLite, no Composer, npm,
  build step, CDNs or external web fonts, no shell commands.
- **Security:** database access only via prepared statements (`Db::run`), escape all output (`e()`),
  CSRF tokens in all forms, no API keys in the browser.
- **Privacy:** do not store IP addresses or user agents of participants.
- **Languages:** interface texts go into `lang/en.php` and `lang/de.php`; code, comments and commit messages in English.
- **Database changes:** add a migration in `sql/migrations/` (see the README there) for MySQL and SQLite.
- **Content:** new exercises go into `src/interventions/catalog.php` (with a reference), new ELIZA languages into
  `src/eliza/<lang>.php` plus `ElizaScript::LANGUAGES`.
- Run `php -l` on changed files (the GitHub workflow does this for every push) and test the participant flow once
  with the mock server.
- Update `CHANGELOG.md`; versions follow [Semantic Versioning](https://semver.org/). The version number must be the
  same in `src/bootstrap.php`, `CHANGELOG.md` and `CITATION.cff`.

## Code of conduct
By participating you agree to follow the [Code of Conduct](CODE_OF_CONDUCT.md).
