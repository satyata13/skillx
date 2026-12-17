<?php
/**
 * SkillX Assistant endpoint
 *   POST message=...  ->  JSON {reply, links:[[label,url]], chips:[], intent, source}
 */
// Warnings printed into the reply would break the JSON the chat panel reads
ini_set('display_errors', '0');
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ai.php';
$me = require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Use POST'], 405);
verify_csrf();

$text = trim((string)($_POST['message'] ?? ''));
if (mb_strlen($text) > 500) json_out(['error' => 'Keep questions under 500 characters.'], 400);

// Simple rate limit: 30 questions per 5 minutes per login session
$now = time();
$_SESSION['ai_hits'] = array_values(array_filter($_SESSION['ai_hits'] ?? [], fn($t) => $t > $now - 300));
if (count($_SESSION['ai_hits']) >= 30) json_out(['error' => 'You are asking very fast. Wait a minute and try again.'], 429);
$_SESSION['ai_hits'][] = $now;

try {
    $res = assistant_reply($pdo, $me, $text);
} catch (Throwable $e) {
    // Something failed (most often the Gemini call): answer offline instead
    error_log('SkillX assistant: ' . $e->getMessage());
    ai_note_error('Assistant error: ' . $e->getMessage());
    $_SESSION['ai_down_until'] = time() + GEMINI_COOLDOWN;
    try {
        $res = assistant_reply($pdo, $me, $text);
    } catch (Throwable $e2) {
        $res = ['reply' => 'Sorry, something went wrong on my side. Try asking again.', 'links' => [], 'chips' => AI_DEFAULT_CHIPS, 'intent' => 'error', 'source' => 'builtin'];
    }
}
if ($text !== '') {
    try {
        $pdo->prepare('INSERT INTO assistant_logs (user_id, question, intent, source) VALUES (?,?,?,?)')
            ->execute([$me['id'], mb_substr($text, 0, 500), $res['intent'], $res['source']]);
    } catch (Throwable $e) { error_log('SkillX assistant log: ' . $e->getMessage()); }
}
$res['links'] = array_map(fn($l) => ['label' => $l[0], 'url' => base_url($l[1])], $res['links']);
json_out($res);
