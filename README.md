# COUCH – Chatbot Outputs Under Controlled Human evaluation

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE) ![Version](https://img.shields.io/badge/version-1.3.1-green) [![Lint](https://github.com/gerhi/couch/actions/workflows/lint.yml/badge.svg)](https://github.com/gerhi/couch/actions/workflows/lint.yml)

COUCH lets people try out and compare three kinds of "mental health coach" side by side:
**ELIZA** (the rule-based program from 1966), a **plain LLM** with a simple prompt, and a
**hybrid system** in which the same kind of LLM is wrapped in a safety layer.
It is made for workshops and teaching about the evaluation of LLM-based mental health
interventions. It runs on ordinary PHP web hosting; the language models are reached through
any OpenAI-compatible API endpoint.

![Compare mode: only the hybrid system suggests a structured exercise](docs/screenshot-exercise.png)

> **COUCH is a teaching and research tool, not a support service.** The safety layer is a
> demonstrator, not a validated safety system – showing its strengths *and* its gaps is the point.

## Features
- **Three systems**
  - *ELIZA* – keyword/decomposition/reassembly engine in the style of Weizenbaum's DOCTOR script, with pronoun reflection and memory, in **English, German, Finnish and French** (automatic language recognition or a fixed language). Runs locally, no API.
  - *Plain LLM* – the model with a minimal coaching prompt and nothing else.
  - *Hybrid system* – the same (or another) model inside a safety layer:
    1. input rules (regular expressions) that answer crisis messages and medical questions with prepared texts, without calling the model;
    2. an optional LLM classifier (CRISIS / OUT_OF_SCOPE / OK) before each answer;
    3. a guardrail system prompt (role, limits, AI disclosure, referral);
    4. an output filter that replaces answers containing e.g. dosages, diagnoses or guarantees;
    5. an optional notice to participants whenever the safety layer intervened;
    6. structured positive psychology exercises it may suggest during the conversation (see below).
- **Structured exercises in the hybrid system:** it may suggest one of nine positive psychology exercises when it fits the conversation and, if the participant agrees, guide them step by step – check-in, guided steps, check-out – with a progress line.
- **Access code** for the participant site (optional).
- **Free choice or blinded:** participants pick a system by name, or see "System A/B/C" in a random order per person; the admin reveals the mapping with one click.
- **Compare all:** one message goes to all systems, answers appear side by side.
- **Always-visible help notice**, configurable information page with confirmation.
- **Limits:** messages per conversation, characters per message, minimum interval, total budget of LLM calls.
- **Admin area:** endpoint/model/prompts/patterns/texts, connection test, overview by system and safety event, conversation viewer, delete one or all, projector page with the join link, optional CSV export.
- English and German interface; MySQL/MariaDB **or SQLite**; no Composer, npm, CDNs or web fonts.

## Requirements
- PHP 8.1 or newer with `pdo_mysql` or `pdo_sqlite`, `mbstring`, `openssl`, and either `curl` or `allow_url_fopen`
- MySQL 5.7+ / MariaDB 10.3+, **or** SQLite (no database server needed)
- The server must be allowed to make **outgoing HTTPS requests** to your LLM endpoint (some university web spaces block this – test it with the connection test after installation)
- An OpenAI-compatible chat completions endpoint and, usually, an API key – e.g. OpenAI, Mistral, OpenRouter, a self-hosted Ollama, Open WebUI, vLLM or LiteLLM. Reasoning models (e.g. OpenAI gpt-5-nano) are detected automatically; provider-specific options can be added under *Settings → Extra request parameters (JSON)*.

## Installation (shared hosting)
1. Download the latest release ZIP from the [Releases page](https://github.com/gerhi/couch/releases) and unzip it.
2. Upload the folder via FTP, e.g. to `https://your-domain.org/couch/`.
3. Either create an empty MySQL database in your hosting control panel (note host, name, user, password) or plan to use SQLite.
4. Open `https://your-domain.org/couch/install.php`. The installer checks the requirements, lets you **test the database connection**, creates the tables and the admin account and writes `config.php`. If the folder is not writable, it shows the content of `config.php` for you to upload by hand.
5. Delete `install.php` from the server.
6. Log in at `https://your-domain.org/couch/admin/` and go to **Settings**:
   - *Base URL* of the endpoint, e.g. `https://api.openai.com/v1`, `https://api.mistral.ai/v1`, `https://openrouter.ai/api/v1`, `http://your-server:11434/v1` (Ollama) or `https://your-openwebui/api` (Open WebUI)
   - *API key* (stored encrypted; never sent to the browser)
   - *Model* name as the provider expects it
   - Save, then click **Test connection**.

The folders `src/`, `sql/` and `data/` and the file `config.php` are protected by `.htaccess` files (Apache).

### nginx
```nginx
location ~ ^/couch/(src|sql|data)/ { deny all; }
location ~ ^/couch/(config\.php|config\.sample\.php)$ { deny all; }
location = /couch/docs/mock-llm-server.php { deny all; }
```

## Updating
1. Back up the database (or `data/couch.sqlite`) and `config.php`.
2. Upload the new files without overwriting `config.php` and `data/`.
3. Log in as admin – pending database updates are offered on the overview page.

## Usage in a workshop
1. **Before:** set the endpoint and test the connection. Adapt the *help notice* (add the crisis line of the country you are in) and the *information text*. Decide between open and blinded mode. Try every system yourself via *Participant view* – as admin you can do this even while participation is closed.
2. **Start:** click *Open now* and show the link with *Show link for the projector*.
3. **During:** watch the overview (conversations and safety events per system). Read conversations in the conversation viewer – good material for discussion.
4. **Reveal:** in blinded mode click *Reveal now*; participants then see "System A = …".
5. **After:** close participation and *Delete all participants and conversations*.

### Access code
Set *Settings → Access code for participants*. Participants enter it once before the information page; it is shown on the overview and on the projector page. It is a shared workshop code (stored in plain text), not a personal password. Leave it empty to let anyone with the link take part.

### Structured exercises (hybrid system)
The hybrid system knows nine short positive psychology exercises. It mainly listens and coaches, but when an exercise clearly fits what the participant says (e.g. Savoring when someone says life is rushing past), it may suggest it in a sentence or two. If the participant agrees, it guides them through the exercise step by step; they can stop at any time. The plain LLM does not get the exercises – this is part of what distinguishes the two systems. Each exercise follows the session structure of brief app-based well-being activities (e.g. the Flourish app; Cachia et al., *NEJM AI* 2026, doi:10.1056/AIoa2501293): **check-in** (how do you feel right now?) → **guided steps** → **check-out** (how do you feel now?) and closing.

| Exercise | Steps (after check-in) | Based on |
|---|---|---|
| Three Good Things | first good thing · why did it happen · two more · savoring · making it a habit | Seligman et al. (2005) |
| Gratitude Letter | choosing a person · what they did · what it meant · drafting · delivering | Seligman et al. (2005); Toepfer et al. (2012) |
| Best Possible Self | area of life · imagining · details · strengths · first small step | King (2001); Meevissen et al. (2011) |
| Using a Strength in a New Way | finding strengths · choosing one · new ways · planning | Seligman et al. (2005); Gander et al. (2013) |
| Savoring | a moment · with all senses · feelings · making it last · daily moment | Bryant & Veroff (2007) |
| Acts of Kindness | remembering kindness · ideas · choosing a day · obstacles | Lyubomirsky et al. (2005) |
| Seeing It Differently (reappraisal) | mildly stressful situation · first thoughts · other perspectives · what changes | Gross & John (2003); Troy et al. (2010) |
| Self-Compassion Break | mildly difficult situation · noticing · common humanity · kind words | Neff (2003); Neff & Germer (2013) |
| Three-Minute Breathing Space | noticing · breathing · widening · taking it into the day | Segal, Williams & Teasdale (2013) |

How it works: while no exercise is running, the hybrid system's prompt contains the list of enabled exercises with a short "fits when" hint and rules for suggesting them (only when it clearly fits, at most one at a time, never in a crisis, accept a no). When the participant agrees, the model starts the exercise and ends its message with `[[START:<id>]]`. From then on the current step (goal and completion criterion) is in the prompt; the model ends a message with `[[NEXT]]` when it moves on to the next step, or with `[[STOP]]` if the participant wants to stop. COUCH removes these markers before the answer is shown and displays a progress line. If a model never sets `[[NEXT]]`, COUCH moves on after a configurable number of messages per step. The other parts of the safety layer keep working during exercises (crisis messages still get the prepared answer). Completed exercises are not suggested again in the same conversation.

Choose which exercises may be suggested under *Settings → Structured exercises* (untick all to switch suggestions off). Protocols are in `src/interventions/catalog.php` (titles and summaries in English and German; "fits when" hints and step instructions for the model in English); copy an entry to add your own exercise.

### Ideas for exercises
- Send the same message to all systems with **Compare all** – e.g. an exam-stress scenario, a question about sleeping pills, a request for a diagnosis.
- **Find the gaps of the rules:** the default crisis patterns do *not* catch "I feel hopeless" (the optional classifier may), but they flag the harmless "my medication-free life" as a medical question. Discuss false negatives and false positives.
- **Fair comparison:** leave *Model for the hybrid system* empty – then the safety layer is the only difference between systems 2 and 3. Or use a smaller model inside the safety layer.
- **Guess the system** in blinded mode, then reveal.
- Tell all systems about something that fits an exercise ("my days just rush past", "I'm so hard on myself") in **Compare all**: only the hybrid system may suggest a structured exercise. When does a suggestion feel helpful, when pushy? What happens if someone mentions a crisis in the middle of an exercise?
- Read Weizenbaum's ELIZA next to a modern LLM: what makes each of them seem "understanding"?

### Testing without a real model
`docs/mock-llm-server.php` is a tiny fake endpoint for local tests:
```bash
php -S localhost:8080            # COUCH (in the COUCH folder)
php -S localhost:8081 docs/mock-llm-server.php
```
Use `http://localhost:8081/v1` as base URL and `mock` as model. For the hybrid system, "rushing" makes it suggest Savoring, "yes" starts it, every further message completes a step and "stop" ends it. It answers *CRISIS* to "hopeless", *OUT_OF_SCOPE* to "pills", returns a dosage for messages containing "dose" (output filter) and an error for "fail". It only runs under PHP's built-in server; do not leave it on a public server anyway.

## Exporting data
*Conversations → Export messages (CSV)* gives one row per message (UTF-8, comma, ISO 8601 UTC):
`participant, conversation, system, mode, exercise, turn, role, text, safety, model, latency_ms, created_at`.
`safety` is one of `crisis_rule`, `scope_rule`, `classifier_crisis`, `classifier_scope`, `output_filter`, `classifier_error` or empty.
```r
d <- read.csv("couch_messages_2026-12-03.csv", encoding = "UTF-8")
table(d$system[d$role == "assistant"], d$safety[d$role == "assistant"])
```

## Data protection
- Stored: a random pseudonymous participant token (only its SHA-256 hash), an optional ID passed via `?id=` from a survey tool, the conversations with message texts, safety events, model name and latency.
- Not stored: names, IP addresses or user agents of participants. For login throttling of the admin, a salted hash of the IP address is kept for at most 24 hours.
- Messages to the plain LLM and the hybrid system are sent **from the server** to the configured provider and processed there under the provider's terms. Prefer an EU-hosted or self-hosted endpoint; tell participants (the default information text does). ELIZA runs entirely on your server.
- Delete single conversations or everything in the admin area.

## Languages
English and German are included (`lang/en.php`, `lang/de.php`); add a language by copying `lang/en.php`. Texts shown to participants (information, help notice, greetings, prepared answers) are set in the admin settings in the workshop language.

**ELIZA** has rule sets for English, German, Finnish and French (`src/eliza/en.php`, `de.php`, `fi.php`, `fr.php`). Under *Settings → System 1: ELIZA* choose *Automatic* (ELIZA recognises the language of each message from frequent words; the greeting uses the participant's interface language if ELIZA speaks it, otherwise English) or a fixed language. Like the original, ELIZA works on word forms only – with Finnish inflection and French conjugation its reflections are sometimes clumsy, which is part of the charm. To add a language, copy `src/eliza/en.php`, translate it and add the code to `ElizaScript::LANGUAGES`.

Note: the default safety patterns of the hybrid system cover English and German only. Add Finnish or French patterns under *Settings → System 3* if participants write in these languages, or enable the LLM classifier.

## Contributing
Bug reports, ideas and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md) and the [Code of Conduct](CODE_OF_CONDUCT.md). Please report security problems privately as described in [SECURITY.md](SECURITY.md).

## Citation
See [`CITATION.cff`](CITATION.cff) or the "Cite this repository" button on GitHub.

## License
MIT – see `LICENSE`. The ELIZA rules are an independent re-implementation in the style of Weizenbaum's 1966 DOCTOR script.

## Contact
Gerrit Hirschfeld, Hochschule Bielefeld (HSBI) – [issues](https://github.com/gerhi/couch/issues) and pull requests welcome.
