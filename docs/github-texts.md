# GitHub texts for COUCH

## 1. Repository description (About)
COUCH is a lightweight PHP web app for workshops and teaching on LLM-based mental health coaching: participants compare ELIZA, a plain LLM and a hybrid LLM with safety layer – openly, blinded or side by side. Runs on any PHP hosting with MySQL or SQLite.

## 2. Topics

Also set in the repository settings: Website = link to a demo or leave empty; tick *Releases*, untick *Packages* and *Deployments*; enable *Private vulnerability reporting* (Settings → Security) so that SECURITY.md works.

`psychology`, `research-tool`, `php`, `mysql`, `open-science`, `mental-health`, `llm`, `chatbot`, `eliza`, `ai-safety`, `teaching`

(`survey` and `limesurvey` are left out: COUCH is used on its own; entry with `?id=` from a survey tool is optional.)

## 3. Release notes

For the **first public release** use the combined notes below; the notes for the earlier internal versions follow as reference.

```markdown
## COUCH v1.3.1 – first public release

COUCH lets workshop participants talk to and compare three kinds of "mental health coach":
ELIZA (1966, rule-based), a plain LLM, and the same LLM inside a safety layer (hybrid system).

### Highlights
- **Three systems**: ELIZA in English, German, Finnish and French (runs locally); plain LLM; hybrid system with input rules for crises and medical topics, optional LLM classifier, guardrail prompt and output filter
- **Structured positive psychology exercises** that the hybrid system may suggest during the conversation (Three Good Things, Gratitude Letter, Best Possible Self, Strengths, Savoring, Acts of Kindness, Reappraisal, Self-Compassion Break, Breathing Space) – check-in, guided steps, check-out
- **Open, blinded (System A/B/C with reveal) or side-by-side** comparison
- **Workshop features**: access code, projector page, overview of safety events and exercises, limits and budget for LLM calls
- Any **OpenAI-compatible endpoint** (OpenAI incl. reasoning models, Mistral, OpenRouter, Ollama, Open WebUI, vLLM …); API key stored encrypted
- Runs on ordinary PHP hosting with **MySQL/MariaDB or SQLite**; web installer, English and German interface

### Installation
Download `couch-1.3.1.zip`, upload the folder to your web space, open `install.php`, then delete it. See the README for details.

### Note
COUCH is a teaching and research tool, not a support service. The safety layer is a demonstrator, not a validated safety system.
```

```markdown
## COUCH v1.3.1
### Fixes
- Reasoning models such as OpenAI gpt-5-nano work now (max_completion_tokens, no temperature, minimal reasoning effort – detected automatically)
### Added
- Setting "Extra request parameters (JSON)"
### Installation / Update notes
- Upload the new files (keep `config.php` and `data/`); no database changes
```
```markdown
## COUCH v1.3.0
### Highlights
- Structured exercises now belong to the hybrid system: it suggests a fitting exercise during the conversation and guides through it only if the participant agrees; the plain LLM is a free conversation again
### Installation / Update notes
- Upload the new files (keep `config.php` and `data/`); no database changes
### Changes
- See CHANGELOG.md
```

```markdown
## COUCH v1.2.0
### Highlights
- Nine structured positive psychology exercises (Three Good Things, Gratitude Letter, Best Possible Self, Strengths, Savoring, Acts of Kindness, Reappraisal, Self-Compassion Break, Breathing Space) – check-in, guided steps, check-out – delivered by both LLM systems with the same protocol
- Optional access code for the participant site
### Installation / Update notes
- Upload the new files (keep `config.php` and `data/`); no database changes
### Changes
- See CHANGELOG.md
```

```markdown
## COUCH v1.1.0
### Highlights
- ELIZA now speaks German, Finnish and French as well as English – automatically in the language of each message, or fixed
### Installation / Update notes
- Upload the new files (keep `config.php` and `data/`); no database changes
### Changes
- See CHANGELOG.md
```

```markdown
## COUCH v1.0.0
### Highlights
- Talk to three "coaches": ELIZA (1966, rule-based), a plain LLM, and the same LLM inside a safety layer
- Safety layer: crisis/medical input rules, optional LLM classifier, guardrail prompt, output filter, visible notices
- Open, blinded (System A/B/C with reveal) or "Compare all" side by side
- Any OpenAI-compatible endpoint (OpenAI, Mistral, OpenRouter, Ollama, Open WebUI …), API key stored encrypted
### Installation / Update notes
- Upload the folder, open install.php, choose MySQL/MariaDB or SQLite, then delete install.php
- The server must be able to make outgoing HTTPS requests to the LLM endpoint
### Changes
- First public release (see CHANGELOG.md)
```

## 4. CITATION.cff
Included in the repository. Add your ORCID under `authors` before the first release. With the Zenodo–GitHub integration every release gets a citable DOI.

## 5. Kurzankündigung (Deutsch)
Wie unterscheiden sich ELIZA, ein „nacktes“ Sprachmodell und ein Sprachmodell mit Sicherheitsschicht, wenn sie als Coach für psychische Gesundheit auftreten? COUCH lässt Studierende und Kolleg:innen das selbst ausprobieren – mit Namen, verblindet als System A/B/C oder alle drei nebeneinander. Die Sicherheitsschicht (Regeln, Klassifikator, Leitplanken-Prompt, Ausgabefilter) ist offen konfigurierbar, sodass auch ihre Lücken sichtbar werden. COUCH läuft auf normalem PHP-Webspace mit MySQL oder SQLite und nutzt jeden OpenAI-kompatiblen Endpunkt. https://github.com/gerhi/couch

## 6. Social media post
ELIZA vs. plain LLM vs. LLM + safety layer as "mental health coach": COUCH lets workshop participants compare them – openly, blinded or side by side. Open source PHP app, any OpenAI-compatible endpoint. https://github.com/gerhi/couch

## 7. Publishing checklist
1. Create the repository `gerhi/couch` (public, no README/licence – they are included).
2. Push the code:
   ```bash
   git init -b main
   git add .
   git commit -m "COUCH 1.3.1"
   git remote add origin https://github.com/gerhi/couch.git
   git push -u origin main
   ```
3. Add description and topics (sections 1 and 2); enable private vulnerability reporting.
4. Check that the *Lint* workflow under *Actions* is green.
5. Create a release: tag `v1.3.1`, title "COUCH v1.3.1", notes from section 3, attach `couch-1.3.1.zip`.
6. Optional: connect Zenodo before step 5 to get a DOI, then add the DOI to `CITATION.cff` and the README.
