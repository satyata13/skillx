<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];
$toId = (int)($_GET['to'] ?? $_POST['to'] ?? 0);

$st = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role='student' AND status='active'");
$st->execute([$toId]);
$to = $st->fetch();
if (!$to || $toId === $uid) { flash('error', 'That student could not be found.'); redirect('browse.php'); }

$st = $pdo->prepare("SELECT s.id, s.name, us.level FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = ? AND us.type = 'offer' ORDER BY s.name");
$st->execute([$uid]);  $myOffers = $st->fetchAll();
$st->execute([$toId]); $theirOffers = $st->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $kind  = ($_POST['kind'] ?? '') === 'credit' ? 'credit' : 'swap';
    $offer = $kind === 'credit' ? null : (int)($_POST['offer_skill_id'] ?? 0);
    $want  = (int)($_POST['want_skill_id'] ?? 0);
    $msg   = trim($_POST['message'] ?? '');
    $okOffer = $kind === 'credit' || in_array($offer, array_map('intval', array_column($myOffers, 'id')), true);
    $okWant  = in_array($want, array_map('intval', array_column($theirOffers, 'id')), true);

    $dup = $pdo->prepare("SELECT 1 FROM exchange_requests WHERE sender_id=? AND receiver_id=? AND offer_skill_id <=> ? AND want_skill_id=? AND status IN ('pending','accepted')");
    $dup->execute([$uid, $toId, $offer, $want]);

    if (!$okWant || !$okOffer) {
        flash('error', $kind === 'credit' ? 'Choose a skill they teach.' : 'Choose one skill you teach and one skill they teach.');
    } elseif ($kind === 'credit' && credit_balance($uid) < CREDIT_MIN_TO_REQUEST) {
        flash('error', 'You need at least ' . CREDIT_MIN_TO_REQUEST . ' credits to ask for a lesson. You have ' . credit_balance($uid) . '. Teach a lesson to earn more.');
    } elseif ($dup->fetch()) {
        flash('error', 'You already have an open request for this.');
    } else {
        $pdo->prepare('INSERT INTO exchange_requests (sender_id, receiver_id, offer_skill_id, want_skill_id, kind, message) VALUES (?,?,?,?,?,?)')
            ->execute([$uid, $toId, $offer, $want, $kind, mb_substr($msg, 0, 1000)]);
        $names = array_column(array_merge($myOffers, $theirOffers), 'name', 'id');
        notify($toId, 'request', $kind === 'credit'
            ? $me['name'] . ' wants to learn ' . $names[$want] . ' from you for credits (' . CREDIT_RATE_PER_HOUR . ' per hour)'
            : $me['name'] . ' sent you a swap request: ' . $names[$offer] . ' for ' . $names[$want], 'requests.php');
        flash('success', 'Request sent to ' . first_name($to['name']) . '.');
        redirect('requests.php?tab=sent');
    }
    redirect('request.php?to=' . $toId . '&kind=' . $kind);
}

$preOffer = (int)($_GET['offer'] ?? 0);
$preWant  = (int)($_GET['want'] ?? 0);
// Default to a credit lesson when I have nothing to teach, or when asked for
$preKind  = (($_GET['kind'] ?? '') === 'credit' || !$myOffers) ? 'credit' : 'swap';
$balance  = credit_balance($uid);
$pageTitle = 'Request a swap';
include __DIR__ . '/includes/header.php';
?>
<div class="narrow">
    <a class="back" href="<?= base_url('profile.php?id=' . $toId) ?>"><?= icon('chevron-left', 18) ?>Back to <?= e(first_name($to['name'])) ?>'s profile</a>
    <section class="panel">
        <div class="person-head">
            <?= avatar($to['name'], 'lg', $to['avatar']) ?>
            <div><h1>Learn from <?= e(first_name($to['name'])) ?></h1><p class="muted small"><?= e($to['department']) ?><?= $to['availability_days'] ? ', free ' . e(str_replace(',', ', ', $to['availability_days'])) : '' ?></p></div>
        </div>

        <?php if (!$theirOffers): ?>
            <div class="alert alert-info"><?= icon('message-circle', 18) ?><span><?= e(first_name($to['name'])) ?> has not listed anything to teach yet. <a href="<?= base_url('messages.php?with=' . $toId) ?>">Send a message</a> instead.</span></div>
        <?php else: ?>
        <form method="post" data-validate data-kind-form>
            <?= csrf_field() ?><input type="hidden" name="to" value="<?= $toId ?>">
            <fieldset class="kind-switch">
                <legend class="sr-only">How do you want to learn?</legend>
                <label><input type="radio" name="kind" value="swap" <?= $preKind === 'swap' ? 'checked' : '' ?> <?= $myOffers ? '' : 'disabled' ?>>
                    <span><?= icon('arrow-left-right', 18) ?><strong>Swap skills</strong><small><?= $myOffers ? 'You teach each other. Free.' : 'Add a skill you teach to swap.' ?></small></span></label>
                <label><input type="radio" name="kind" value="credit" <?= $preKind === 'credit' ? 'checked' : '' ?>>
                    <span><?= icon('coins', 18) ?><strong>Learn with credits</strong><small><?= CREDIT_RATE_PER_HOUR ?> credits per hour. You have <?= $balance ?>.</small></span></label>
            </fieldset>

            <div class="ticket ticket-form" data-kind-show="swap">
                <label class="ticket-half teach"><small>You teach</small>
                    <select name="offer_skill_id" <?= $preKind === 'swap' ? 'required' : '' ?>>
                        <option value="">Choose a skill</option>
                        <?php foreach ($myOffers as $s): ?><option value="<?= $s['id'] ?>" <?= $preOffer == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e(strtolower($s['level'])) ?>)</option><?php endforeach; ?>
                    </select>
                </label>
                <div class="ticket-cut" aria-hidden="true"><?= icon('arrow-left-right', 16) ?></div>
                <label class="ticket-half learn"><small>You learn</small>
                    <select name="want_skill_id" required data-want>
                        <option value="">Choose a skill</option>
                        <?php foreach ($theirOffers as $s): ?><option value="<?= $s['id'] ?>" <?= $preWant == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e(strtolower($s['level'])) ?>)</option><?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="credit-note" data-kind-show="credit">
                <?php if ($balance < CREDIT_MIN_TO_REQUEST): ?>
                    <div class="alert alert-error"><?= icon('triangle-alert', 18) ?><span>You need at least <?= CREDIT_MIN_TO_REQUEST ?> credits to ask for a lesson, and you have <?= $balance ?>. Teach someone to earn credits, or <a href="<?= base_url('credits.php') ?>">see how credits work</a>.</span></div>
                <?php else: ?>
                    <p class="small muted"><?= icon('coins', 15) ?> No swap needed. Credits are only taken when a lesson is booked (<?= CREDIT_RATE_PER_HOUR ?> per hour, so a 60-minute lesson costs <?= lesson_cost(60) ?>), and given back if it is cancelled. <?= e(first_name($to['name'])) ?> gets them once you check in.</p>
                <?php endif; ?>
            </div>

            <label>Message <span class="muted small">optional</span>
                <textarea name="message" rows="4" maxlength="1000" placeholder="Say when you are free and what you would like to cover."></textarea></label>
            <button class="btn btn-primary btn-block"><?= icon('send', 17) ?>Send request</button>
        </form>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
