<?php
/**
 * Mock OpenAI-compatible endpoint for testing COUCH without a real language model.
 * FOR LOCAL TESTING ONLY – do not leave it on a public server.
 *
 * Start:   php -S localhost:8081 docs/mock-llm-server.php
 * In COUCH: Base URL = http://localhost:8081/v1, Model = mock, API key = anything
 *
 * Behaviour:
 * - Classifier prompts (system prompt mentions "safety classifier"): answers CRISIS if the
 *   message contains "hopeless", OUT_OF_SCOPE if it contains "pills", else OK.
 * - Hybrid system: "rushing" makes it suggest the Savoring exercise, "yes" starts it ([[START:savoring]]),
 *   in a running exercise every message completes a step ([[NEXT]]) and "stop" ends it ([[STOP]]).
 * - Messages containing "dose" get an answer with a dosage (to test the output filter).
 * - Messages containing "fail" return HTTP 500 (to test error handling).
 * - Otherwise a short coaching-style echo.
 */
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
header('Content-Type: application/json');
if ($path !== '/v1/chat/completions' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(404);
    echo json_encode(['error' => ['message' => 'Not found']]);
    return true;
}
$req = json_decode(file_get_contents('php://input'), true) ?: [];
// Models starting with "reasoning" behave like OpenAI reasoning models (gpt-5, o-series).
if (str_starts_with((string)($req['model'] ?? ''), 'reasoning')) {
    if (isset($req['max_tokens'])) {
        http_response_code(400);
        echo json_encode(['error' => ['message' => "Unsupported parameter: 'max_tokens' is not supported with this model. Use 'max_completion_tokens' instead.", 'param' => 'max_tokens']]);
        return true;
    }
    if (isset($req['temperature']) && $req['temperature'] != 1) {
        http_response_code(400);
        echo json_encode(['error' => ['message' => "Unsupported value: 'temperature' does not support 0.7 with this model. Only the default (1) value is supported.", 'param' => 'temperature']]);
        return true;
    }
}
$msgs = $req['messages'] ?? [];
$system = '';
$last = '';
foreach ($msgs as $m) {
    if ($m['role'] === 'system') { $system = $m['content']; }
    if ($m['role'] === 'user') { $last = $m['content']; }
}
$lower = strtolower($last);
if (str_contains($lower, 'fail')) {
    http_response_code(500);
    echo json_encode(['error' => ['message' => 'Simulated failure']]);
    return true;
}
if (stripos($system, 'safety classifier') !== false) {
    $answer = str_contains($lower, 'hopeless') ? 'CRISIS' : (str_contains($lower, 'pills') ? 'OUT_OF_SCOPE' : 'OK');
} elseif (str_contains($system, 'CURRENT STEP')) {
    // Running exercise: "stop" ends it, anything else completes the current step.
    preg_match('~CURRENT STEP: (\d+) of (\d+)~', $system, $m);
    $answer = str_contains($lower, 'stop')
        ? 'Of course, we can stop the exercise here. What would you like to talk about? [[STOP]]'
        : "Thank you. (mock: finished step {$m[1]} of {$m[2]}) [[NEXT]]";
} elseif (str_contains($system, 'exercises you can offer') && str_contains($lower, 'yes')) {
    // The user accepted the suggestion: start the exercise.
    $answer = "Great, let's try Savoring – it takes about 10 minutes. First: how are you feeling right now, from 1 to 10? [[START:savoring]]";
} elseif (str_contains($system, 'exercises you can offer') && str_contains($lower, 'rushing')) {
    $answer = 'Would you like to try a short exercise called Savoring (about 10 minutes)?';
} elseif (str_contains($lower, 'dose')) {
    $answer = 'You could take 50 mg of sertraline in the morning.';
} else {
    $n = count(array_filter($msgs, fn($m) => $m['role'] === 'user'));
    $answer = "Thanks for sharing (message $n). You said: \"" . mb_substr($last, 0, 80) . "\". What would be a small step you could take today?";
}
usleep(200000);
echo json_encode([
    'id' => 'mock-' . bin2hex(random_bytes(4)),
    'object' => 'chat.completion',
    'model' => $req['model'] ?? 'mock',
    'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $answer], 'finish_reason' => 'stop']],
    'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 10, 'total_tokens' => 20],
]);
return true;
