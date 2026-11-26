# Changelog

All notable changes to COUCH are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/).

## [1.3.1] – 2026-11-23
### Fixed
- Reasoning models such as OpenAI gpt-5-nano failed with "Unsupported parameter: 'max_tokens'". COUCH now adapts
  automatically per model (max_completion_tokens with room for reasoning, no temperature, reasoning_effort "minimal")
  and remembers it; changing the model resets this.
### Added
- Setting "Extra request parameters (JSON)" for provider-specific options.
- GitHub files: CONTRIBUTING, CODE_OF_CONDUCT, SECURITY, issue and pull request templates, lint workflow,
  `.gitignore`, `.gitattributes`, `.editorconfig`; publishing checklist in `docs/github-texts.md`.
### Fixed (metadata)
- `CITATION.cff`: correct `cff-version` (1.2.0) and software version.

## [1.3.0] – 2026-11-22
### Changed
- Structured exercises are now part of the **hybrid system only**: it knows the enabled exercises and may
  suggest one when it fits the conversation; if the participant agrees, it starts the exercise (`[[START:<id>]]`)
  and guides them step by step (`[[NEXT]]`); the participant can stop at any time (`[[STOP]]`).
- The plain LLM is a free conversation again; participants no longer choose an exercise on the start page.
- Each exercise has a "fits when" hint for the model; completed exercises are not suggested again.
- Overview: exercises started/completed in the hybrid system; export column `exercise` lists the exercises started.
### Removed
- Exercise selection for participants and the setting "Offer free conversation as well".

## [1.2.0] – 2026-11-22
### Added
- Access code for the participant site (setting "Access code for participants"); shown on the overview and projector page.
- Nine structured positive psychology exercises for the plain LLM and the hybrid system: Three Good Things,
  Gratitude Letter, Best Possible Self, Using a Strength in a New Way, Savoring, Acts of Kindness,
  Seeing It Differently (reappraisal), Self-Compassion Break, Three-Minute Breathing Space.
  Each runs as check-in → guided steps → check-out, like brief app-based well-being activities
  (cf. Flourish; Cachia et al., NEJM AI 2026). Both LLM systems receive the same step protocol.
- Step engine: current step in the system prompt, `[[NEXT]]` marker to advance, automatic advance after a
  configurable number of messages; progress line for participants; exercise statistics on the overview.
- Settings: offered exercises, free conversation on/off, max. messages per step. Export has an `exercise` column.

## [1.1.0] – 2026-11-22
### Added
- ELIZA speaks German, Finnish and French in addition to English (rule sets in `src/eliza/<lang>.php`).
- New setting "Language of ELIZA": automatic (recognises the language of each message) or a fixed language.
  In automatic mode the greeting uses the participant's interface language if ELIZA speaks it.
- ELIZA engine: prefix keywords (`word*`), per-language pre/post regex rules (e.g. French elisions,
  Finnish possessive suffixes) and capitalisation of German nouns.
### Fixed
- ELIZA now understands typographic apostrophes (don’t) typed on phones.

## [1.0.0] – 2026-11-22
### Added
- Three systems to talk to: ELIZA (local rule engine), plain LLM, and hybrid system with safety layer
  (input rules, optional LLM classifier, guardrail prompt, output filter, participant notice).
- OpenAI-compatible endpoint client (curl or stream fallback), encrypted API key, connection test.
- Open or blinded system choice with per-participant random mapping and one-click reveal.
- "Compare all" mode: one message to all systems, answers side by side.
- Information page with confirmation, always-visible help notice, entry with `?id=` from survey tools.
- Limits: messages per conversation, characters per message, minimum interval, total LLM-call budget.
- Admin area: overview, projector page, settings, conversation viewer, delete one/all, CSV export, password change, login throttling.
- Web installer for MySQL/MariaDB or SQLite with connection test, table prefix and lock file; schema version and migration runner.
- English and German interface; mock LLM endpoint for local tests.
