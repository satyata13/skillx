<?php
/**
 * SkillX credits: learn a skill without a swap, pay the tutor in credits.
 *
 *   Sign up            +30 welcome credits
 *   Book a lesson      learner must already have the full cost; it is HELD (taken) at booking
 *   Check-in / done    held credits are PAID to the tutor
 *   Cancel             held credits are REFUNDED to the learner
 *   Redeem             tutors trade EARNED credits for rewards; the admin approves or rejects (refund)
 *
 * Every change goes through credit_move(), which writes one row to credit_transactions
 * and refuses to let a balance go below zero.
 */

const CREDIT_RATE_PER_HOUR  = 10;   // credits per hour of lesson
const CREDIT_WELCOME        = 30;   // given once at sign-up
const CREDIT_MIN_TO_REQUEST = 10;   // balance needed to ask for a credit lesson (one hour)

/** Rewards a tutor can redeem earned credits for. Edit freely: key => [name, cost, description] */
const CREDIT_REWARDS = [
    'certificate' => ['Tutor certificate', 40, 'A PDF certificate from SkillX listing the skills and hours you taught.'],
    'featured'    => ['Featured tutor for a week', 60, 'Your profile is shown first in Browse and Matches for 7 days.'],
    'canteen'     => ['Canteen voucher (₹100)', 100, 'Collect from the student council desk.'],
    'print'       => ['Library print credit (50 pages)', 80, 'Added to your library card by the admin.'],
];

/** Cost of a lesson of $minutes, rounded up to a whole credit. */
function lesson_cost(int $minutes): int {
    return (int)ceil(CREDIT_RATE_PER_HOUR * max(0, $minutes) / 60);
}

function credit_balance(int $uid): int {
    global $pdo;
    $st = $pdo->prepare('SELECT credits FROM users WHERE id = ?');
    $st->execute([$uid]);
    return (int)$st->fetchColumn();
}

/** Credits taken from this learner for lessons that have not happened yet. */
function credits_held(int $uid): int {
    global $pdo;
    $st = $pdo->prepare("SELECT COALESCE(SUM(se.credits),0) FROM sessions se JOIN exchange_requests r ON r.id = se.request_id
                         WHERE r.sender_id = ? AND se.credit_status = 'held'");
    $st->execute([$uid]);
    return (int)$st->fetchColumn();
}

/** @return array{balance:int, held:int, earned:int, redeemed:int, redeemable:int} */
function credit_summary(int $uid): array {
    global $pdo;
    $st = $pdo->prepare("SELECT
            COALESCE(SUM(CASE WHEN type = 'earn' THEN amount END), 0) earned,
            COALESCE(-SUM(CASE WHEN type IN ('redeem','redeem_refund') THEN amount END), 0) redeemed
        FROM credit_transactions WHERE user_id = ?");
    $st->execute([$uid]);
    $t = $st->fetch();
    $balance = credit_balance($uid);
    $earned = (int)$t['earned'];
    $redeemed = (int)$t['redeemed'];
    return ['balance' => $balance, 'held' => credits_held($uid), 'earned' => $earned, 'redeemed' => $redeemed,
            'redeemable' => redeemable_credits($balance, $earned, $redeemed)];
}

/** Only credits earned by teaching can be redeemed (not welcome or admin credits), and never more than the balance. */
function redeemable_credits(int $balance, int $earned, int $redeemed): int {
    return max(0, min($balance, $earned - $redeemed));
}

/**
 * Add (positive) or take (negative) credits and log it. Returns false, changing nothing,
 * if the balance would go below zero. Call inside a transaction when it is part of a bigger change.
 */
function credit_move(int $uid, int $amount, string $type, string $note, ?int $sessionId = null): bool {
    global $pdo;
    $st = $pdo->prepare('UPDATE users SET credits = credits + ? WHERE id = ? AND credits + ? >= 0');
    $st->execute([$amount, $uid, $amount]);
    if ($st->rowCount() !== 1) return false;
    $pdo->prepare('INSERT INTO credit_transactions (user_id, amount, type, session_id, note, balance_after) VALUES (?,?,?,?,?,?)')
        ->execute([$uid, $amount, $type, $sessionId, mb_substr($note, 0, 255), credit_balance($uid)]);
    return true;
}

/** Run $fn in a transaction (or inside the current one). */
function credit_tx(callable $fn) {
    global $pdo;
    if ($pdo->inTransaction()) return $fn();
    $pdo->beginTransaction();
    try { $out = $fn(); $pdo->commit(); return $out; }
    catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

/** Load a credit session with its learner (sender), tutor (receiver) and skill, locking the row. */
function credit_session(int $sid): ?array {
    global $pdo;
    $st = $pdo->prepare("SELECT se.*, r.sender_id learner_id, r.receiver_id tutor_id, sk.name skill, lu.name learner, tu.name tutor
                         FROM sessions se JOIN exchange_requests r ON r.id = se.request_id
                         JOIN skills sk ON sk.id = r.want_skill_id
                         JOIN users lu ON lu.id = r.sender_id JOIN users tu ON tu.id = r.receiver_id
                         WHERE se.id = ? AND r.kind = 'credit' FOR UPDATE");
    $st->execute([$sid]);
    return $st->fetch() ?: null;
}

/** Take the lesson cost from the learner when a lesson is booked. False if they do not have enough. */
function hold_lesson_credits(int $sid): bool {
    return credit_tx(function () use ($sid) {
        global $pdo;
        $s = credit_session($sid);
        if (!$s || $s['credit_status'] !== 'none') return false;
        $cost = lesson_cost((int)$s['duration_min']);
        if (!credit_move((int)$s['learner_id'], -$cost, 'hold', 'Held for ' . $s['skill'] . ' lesson with ' . $s['tutor'], $sid)) return false;
        $pdo->prepare("UPDATE sessions SET credits = ?, credit_status = 'held' WHERE id = ?")->execute([$cost, $sid]);
        return true;
    });
}

/** Pay the held credits to the tutor (after check-in). Safe to call twice: pays once. */
function release_lesson_credits(int $sid): bool {
    return credit_tx(function () use ($sid) {
        global $pdo;
        $s = credit_session($sid);
        if (!$s || $s['credit_status'] !== 'held') return false;
        $pdo->prepare("UPDATE sessions SET credit_status = 'paid' WHERE id = ?")->execute([$sid]);
        credit_move((int)$s['tutor_id'], (int)$s['credits'], 'earn', 'Taught ' . $s['skill'] . ' to ' . $s['learner'] . ' (' . $s['duration_min'] . ' min)', $sid);
        notify((int)$s['tutor_id'], 'credits', 'You earned ' . $s['credits'] . ' credits for teaching ' . $s['skill'] . ' to ' . $s['learner'], 'credits.php');
        return true;
    });
}

/** Give the held credits back to the learner (lesson cancelled). Safe to call twice. */
function refund_lesson_credits(int $sid): bool {
    return credit_tx(function () use ($sid) {
        global $pdo;
        $s = credit_session($sid);
        if (!$s || $s['credit_status'] !== 'held') return false;
        $pdo->prepare("UPDATE sessions SET credit_status = 'refunded' WHERE id = ?")->execute([$sid]);
        credit_move((int)$s['learner_id'], (int)$s['credits'], 'refund', 'Refund: ' . $s['skill'] . ' lesson with ' . $s['tutor'] . ' was cancelled', $sid);
        notify((int)$s['learner_id'], 'credits', $s['credits'] . ' credits were returned to you for a cancelled ' . $s['skill'] . ' lesson', 'credits.php');
        return true;
    });
}

/** Ask for a reward. Credits are taken now and returned if the admin rejects. */
function redeem_reward(int $uid, string $reward): string {
    if (!isset(CREDIT_REWARDS[$reward])) return 'That reward does not exist.';
    [$name, $cost] = CREDIT_REWARDS[$reward];
    return credit_tx(function () use ($uid, $reward, $name, $cost) {
        global $pdo;
        $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$uid]);
        $sum = credit_summary($uid);
        if ($sum['redeemable'] < $cost) {
            return "You need $cost earned credits for this; you have {$sum['redeemable']}. Only credits earned by teaching can be redeemed.";
        }
        credit_move($uid, -$cost, 'redeem', 'Redeemed: ' . $name);
        $pdo->prepare('INSERT INTO redemptions (user_id, reward, cost) VALUES (?,?,?)')->execute([$uid, $reward, $cost]);
        return '';
    });
}

/** Admin decision on a pending redemption. */
function decide_redemption(int $id, bool $approve, string $note = ''): bool {
    return credit_tx(function () use ($id, $approve, $note) {
        global $pdo;
        $st = $pdo->prepare("SELECT * FROM redemptions WHERE id = ? AND status = 'pending' FOR UPDATE");
        $st->execute([$id]);
        if (!$r = $st->fetch()) return false;
        $pdo->prepare('UPDATE redemptions SET status = ?, admin_note = ?, decided_at = NOW() WHERE id = ?')
            ->execute([$approve ? 'approved' : 'rejected', mb_substr($note, 0, 255) ?: null, $id]);
        $name = CREDIT_REWARDS[$r['reward']][0] ?? $r['reward'];
        if ($approve) {
            notify((int)$r['user_id'], 'credits', 'Your reward is approved: ' . $name . ($note ? ". $note" : ''), 'credits.php');
        } else {
            credit_move((int)$r['user_id'], (int)$r['cost'], 'redeem_refund', 'Returned: ' . $name . ' was not approved');
            notify((int)$r['user_id'], 'credits', $name . ' was not approved, so ' . $r['cost'] . ' credits were returned' . ($note ? ". $note" : ''), 'credits.php');
        }
        return true;
    });
}
