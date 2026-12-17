<?php
/**
 * Admin: check the optional Gemini connection used by the assistant and the planner.
 * Shows each requirement and lets the admin send one test question to Google.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ai.php';
$me = require_admin();

$test = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $test = gemini_call('Reply with exactly these words: SkillX is connected.');
    if ($test['ok']) { unset($_SESSION['ai_down_until']); @unlink(sys_get_temp_dir() . '/skillx_ai_last_error.txt'); }
    else ai_note_error($test['error']);
}

$key = GEMINI_API_KEY;
$masked = $key === '' ? '' : substr($key, 0, 4) . str_repeat('•', 8) . substr($key, -4);
$looksRight = (bool)preg_match('/^AIza[0-9A-Za-z_\-]{35}$/', $key);
$checks = [
    ['config/ai.php loads', $AI_CONFIG_ERROR === null, $AI_CONFIG_ERROR ?? 'No errors.',
        'Open config/ai.php and check the key line looks like:  $geminiKey = \'AIza...\';  with both quotes and the semicolon.'],
    ['API key set', $key !== '' ? true : ($AI_CONFIG_ERROR ? false : 'off'), $key !== '' ? $masked : ($AI_CONFIG_ERROR ? 'Could not be read because of the error above.' : 'Empty, so the assistant runs offline with built-in answers.'),
        'Optional. To add one, paste it into config/ai.php (instructions at the top of that file).'],
    ['Key format', $key === '' || $looksRight ? true : 'warn', $key === '' ? 'Not checked (no key).' : ($looksRight ? 'Looks like a Google AI Studio key (AIza…, 39 characters).' : 'Unusual: AI Studio keys are usually 39 characters starting with "AIza"; this one has ' . strlen($key) . '. Run the test to be sure.'),
        'If the test fails, copy the key again from aistudio.google.com/app/apikey. Paste only the key, with no spaces.'],
    ['PHP curl extension', function_exists('curl_init'), function_exists('curl_init') ? 'On.' : 'Off.',
        'In XAMPP: Config → php.ini, remove the ; before extension=curl, save, restart Apache.'],
    ['Certificate bundle', is_file(__DIR__ . '/../config/cacert.pem'), is_file(__DIR__ . '/../config/cacert.pem') ? 'config/cacert.pem found.' : 'config/cacert.pem is missing.',
        'Copy cacert.pem from the SkillX zip back into the config folder.'],
    ['Model', true, GEMINI_MODEL . ' (backup when busy: ' . GEMINI_FALLBACK_MODEL . ')', ''],
];
$last = ai_last_error();

$pageTitle = 'AI status';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>AI status</h1><p class="muted">The assistant always works offline. A Gemini key only adds answers to open questions and richer session plans.</p></div>
    <form method="post"><?= csrf_field() ?><button class="btn btn-primary" <?= $key === '' ? 'disabled' : '' ?>><?= icon('refresh-cw', 17) ?>Test Gemini connection</button></form>
</div>

<?php if ($test): ?>
<section class="panel ai-test <?= $test['ok'] ? 'ok' : 'bad' ?>" role="status">
    <?php if ($test['ok']): ?>
        <h2><?= icon('check', 19) ?>Connected to Gemini</h2>
        <p>Google replied in <?= $test['ms'] ?> ms: “<?= e($test['text']) ?>”. Students will now see “Answered with Gemini AI” on open questions.</p>
    <?php else: ?>
        <h2><?= icon('x', 19) ?>Gemini did not answer</h2>
        <p><?= e($test['error']) ?></p>
        <p class="muted">Until this is fixed, the assistant keeps answering with its built-in engine.</p>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel table-wrap">
    <table class="table">
        <thead><tr><th>Check</th><th>Status</th><th>Details</th></tr></thead>
        <tbody>
        <?php foreach ($checks as [$name, $ok, $detail, $fix]): ?>
            <tr>
                <td><strong><?= e($name) ?></strong></td>
                <td><?= $ok === 'off' ? '<span class="badge badge-dismissed">Offline</span>' : ($ok === 'warn' ? '<span class="badge badge-pending">Check</span>' : ($ok ? '<span class="badge badge-completed">OK</span>' : '<span class="badge badge-rejected">Problem</span>')) ?></td>
                <td><?= e($detail) ?><?php if ($ok !== true): ?><br><span class="muted"><?= e($fix) ?></span><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php if ($last !== null && ($test === null || !$test['ok'])): ?>
<section class="panel">
    <h2>Last Gemini problem</h2>
    <p><?= e($last) ?></p>
</section>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
