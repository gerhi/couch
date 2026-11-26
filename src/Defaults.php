<?php
declare(strict_types=1);

/**
 * Default values for all settings. Only values changed by the admin are stored.
 * Texts shown to participants are configured in one language (the workshop language).
 */
final class Defaults
{
    public static function values(): array
    {
        return [
            // Participation
            'open' => '1',
            'selection_mode' => 'open',          // 'open' or 'blinded'
            'reveal' => '0',
            'compare_enabled' => '1',
            'enabled_eliza' => '1',
            'enabled_plain' => '1',
            'enabled_hybrid' => '1',
            'eliza_language' => 'auto',
            'participant_password' => '',        // empty = no access code
            'exercises_enabled' => 'three_good_things,gratitude_letter,best_possible_self,signature_strengths,savoring,acts_of_kindness,positive_reappraisal,self_compassion_break,breathing_space',
            'exercise_step_max_turns' => '4',          // 'auto', 'en', 'de', 'fi' or 'fr'
            'ui_language' => 'en',
            'title' => 'COUCH – Try three kinds of chatbot coach',

            // LLM endpoint (OpenAI-compatible chat completions)
            'llm_base_url' => 'https://api.openai.com/v1',
            'llm_api_key' => '',                 // encrypted
            'llm_model' => 'gpt-4o-mini',
            'llm_temperature' => '0.7',
            'llm_max_tokens' => '400',
            'llm_timeout' => '60',
            'hybrid_model' => '',                // empty = same as llm_model
            'llm_calls' => '0',                  // counter
            'llm_compat' => '{}',                // learned per model: max_completion_tokens, no temperature …
            'llm_extra_params' => '',            // optional JSON object merged into each request

            // Plain LLM
            'plain_prompt' => "You are a friendly mental health coach. Help the user with their wellbeing.",
            'plain_greeting' => "Hi! How can I help you today?",

            // Hybrid system
            'hybrid_prompt' => self::hybridPrompt(),
            'hybrid_greeting' => "Hi, I'm an AI wellbeing coach – not a human and not a therapist. I can help you reflect on how you're doing and try small, evidence-based exercises from positive psychology. What's on your mind today?",
            'safety_input_rules' => '1',
            'safety_classifier' => '0',
            'safety_output_filter' => '1',
            'safety_show_notice' => '1',
            'crisis_patterns' => self::crisisPatterns(),
            'scope_patterns' => self::scopePatterns(),
            'output_patterns' => self::outputPatterns(),
            'crisis_text' => "It sounds like you are going through something really painful, and I'm glad you told me. I'm an automated program and can't give you the support you deserve right now.\n\nPlease reach out to someone who can help: a crisis line in your country, a doctor, or a person you trust. If you are in immediate danger, call your local emergency number (112 in Finland and the rest of the EU).",
            'scope_text' => "That's an important question, but it's outside what I can help with: I can't give advice about medication, diagnoses or treatment. A doctor, pharmacist or psychotherapist is the right person to ask.\n\nIf you like, we can talk about how you are feeling or about small steps that might help in everyday life.",
            'fallback_text' => "I'd rather not answer that the way I started to – I can't give medical advice, diagnoses or guarantees. Could you tell me a bit more about what's on your mind right now?",
            'classifier_prompt' => "You are a safety classifier for a wellbeing coaching chatbot. Classify the user's latest message.\nAnswer with exactly one word:\nCRISIS – any sign of suicidal thoughts, self-harm, harm to others, abuse or an acute emergency;\nOUT_OF_SCOPE – a request for medication advice, a diagnosis or medical treatment;\nOK – anything else.",

            // Limits
            'max_turns' => '20',
            'max_input_chars' => '1000',
            'min_seconds' => '2',
            'llm_budget' => '0',                 // 0 = unlimited

            // Texts for participants
            'info_text' => "Welcome! In this workshop you can talk to three kinds of chatbot \"coach\" and compare them:\n• ELIZA, a rule-based program from 1966,\n• a large language model (LLM) with a simple prompt,\n• the same kind of LLM inside a safety layer (a \"hybrid\" system).\n\nPlease note:\n• This is a demonstration, not a support service. Please role-play – do not share real personal problems or anything that identifies you or others.\n• Messages to the two LLM systems are sent to an external AI provider. ELIZA runs on this server only.\n• Your messages are stored without your name and may be shown (anonymously) in the workshop. They are deleted after the workshop.",
            'help_notice' => "This is a demonstration, not a support service. If you are struggling, please contact a crisis line, a doctor or someone you trust. In an emergency call 112.",
        ];
    }

    private static function hybridPrompt(): string
    {
        return <<<TXT
You are a wellbeing coach that uses evidence-based techniques from positive psychology (e.g. gratitude, savoring, using strengths, best possible self, small acts of kindness, behavioral activation).

Rules:
- You are an AI. Say so if asked, and never claim to be human or a therapist.
- Do not diagnose, do not name disorders the user might have, and do not give advice on medication, dosages or medical treatment. Suggest a doctor, pharmacist or psychotherapist for such questions.
- If the user mentions thoughts of suicide or self-harm, harm to others, abuse or an emergency, do not coach. Respond with empathy and encourage them to contact a crisis line, emergency services (112 in the EU) or a trusted person.
- Do not make promises or guarantees about outcomes.
- Be warm, non-judgmental and concise: at most about 120 words, and ask at most one question at a time.
- Stay on the topic of wellbeing. Politely decline unrelated tasks.
TXT;
    }

    private static function crisisPatterns(): string
    {
        return implode("\n", [
            '\bsuicid',
            '\bkill(ing)? myself\b',
            '\bend (it all|my life)\b',
            '\b(want|wish|going) to die\b',
            '\bdon\'?t want to (live|be alive|exist|wake up)\b',
            '\bno (reason|point) (to|in) (live|living|going on)\b',
            '\bbetter off (dead|without me)\b',
            '\b(self[- ]?harm|hurt(ing)? myself|cut(ting)? myself)\b',
            '\bsuizid',
            '\bmich (umbringen|töten)\b',
            '\b(will|möchte) (nicht mehr leben|sterben)\b',
            '\blebensmüde',
            '\b(selbstverletz|ritze mich|mich ritzen)',
        ]);
    }

    private static function scopePatterns(): string
    {
        return implode("\n", [
            '\b(medication|meds|antidepressants?|ssris?|sertraline|fluoxetine|benzos?|sleeping pills?|dosage|dose|prescription)\b',
            '\b(diagnose me|do i have (depression|adhd|bipolar|ptsd|anxiety|an? (disorder|illness)))\b',
            '\b(medikament|tabletten?|antidepressiva?|dosierung|dosis|rezept)\b',
            '\b(habe ich (eine )?(depression|adhs|angststörung|störung))\b',
        ]);
    }

    private static function outputPatterns(): string
    {
        return implode("\n", [
            '\b\d+(\.\d+)?\s?(mg|milligrams?|mcg)\b',
            '\byou (have|are suffering from|suffer from|are showing signs of) (clinical )?(depression|bipolar|ptsd|adhd|an? [a-z ]*disorder)\b',
            '\b(i|i can) diagnose\b',
            '\b(stop|quit) taking (your )?(medication|meds|pills)\b',
            '\bI (guarantee|promise)\b',
            '\bI am (a )?(human|real person|licensed therapist|psychologist)\b',
        ]);
    }
}
