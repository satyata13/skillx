<?php
/**
 * INTEGRATION TESTS: functions working together with the MySQL test database
 * (skillx_test, rebuilt from database/skillx.sql by bootstrap.php).
 */

suite('Integration: matching, points, reliability (PHP + MySQL)');

$garv   = user_by_email('garv@muj.edu');
$ananya = user_by_email('ananya@muj.edu');
$arnav  = user_by_email('arnav@muj.edu');

test('IT01', 'find_matches(Garv) ranks two-way matches first (Priya, Rohan)', function () use ($garv) {
    $m = array_values(find_matches((int)$garv['id'], $garv['availability_days']));
    assert_true($m[0]['two_way'] && $m[1]['two_way'], 'first two should be two-way');
    $names = [$m[0]['user']['name'], $m[1]['user']['name']];
    sort($names);
    assert_eq(['Priya Sharma', 'Rohan Mehta'], $names);
});
test('IT02', 'find_matches() reports shared free days (Garv and Priya: Wed, Sat)', function () use ($garv) {
    $m = find_matches((int)$garv['id'], $garv['availability_days']);
    assert_eq(['Wed', 'Sat'], $m[user_by_email('priya@muj.edu')['id']]['shared']);
});
test('IT03', 'find_matches() never returns blocked students', function () use ($garv, $pdo) {
    $pid = user_by_email('priya@muj.edu')['id'];
    $pdo->prepare("UPDATE users SET status='blocked' WHERE id=?")->execute([$pid]);
    $m = find_matches((int)$garv['id'], $garv['availability_days']);
    $pdo->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$pid]);
    assert_false(isset($m[$pid]));
});
test('IT04', 'find_matches() for a student with no skills is empty', function () use ($pdo) {
    $pdo->exec("INSERT INTO users (name,email,password) VALUES ('Empty User','empty@test','x')");
    assert_eq([], find_matches((int)$pdo->lastInsertId(), null));
});
test('IT05', 'user_points(Ananya) = 2 swaps x50 + 4 sessions x20 + 9 stars x10 = 270', fn() => assert_eq(270, user_points((int)$ananya['id'])));
test('IT06', 'user_points(Garv) = 0 with no completed activity', fn() => assert_eq(0, user_points((int)$garv['id'])));
test('IT07', 'user_rating(Ananya) = 4.5 from 2 reviews', fn() => assert_eq(['avg' => 4.5, 'cnt' => 2], user_rating((int)$ananya['id'])));
test('IT08', 'reliability(Arnav) = 2 done / (2 done + 1 missed) = 67%', fn() => assert_eq(67, reliability((int)$arnav['id'])));
test('IT09', 'reliability() is null for a student with no past sessions', fn() => assert_eq(null, reliability((int)$garv['id'])));
test('IT10', 'profile_completeness(Garv) = 83% and the first missing item is the photo', function () use ($garv) {
    $p = profile_completeness($garv);
    assert_eq(83, $p['pct']); assert_eq('Add a profile photo', $p['missing'][0][0]);
});
test('IT11', 'endorsement_counts(Ananya) = 1 endorsement for Web Development', fn() => assert_eq([3 => 1], endorsement_counts((int)$ananya['id'])));
test('IT12', 'notify() adds an unread notification', function () use ($garv) {
    $before = unread_notifications((int)$garv['id']);
    notify((int)$garv['id'], 'system', 'Test message');
    assert_eq($before + 1, unread_notifications((int)$garv['id']));
});
test('IT13', 'pending_requests_count(Garv) = 2 (Priya swap, Kabir credit lesson)', fn() => assert_eq(2, pending_requests_count((int)$garv['id'])));
test('IT14', 'foreign keys cascade: deleting a student removes their skills and requests', function () use ($pdo) {
    $id = (int)user_by_email('kabir@muj.edu')['id'];
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    $c = $pdo->prepare('SELECT (SELECT COUNT(*) FROM user_skills WHERE user_id=?) + (SELECT COUNT(*) FROM exchange_requests WHERE sender_id=? OR receiver_id=?)');
    $c->execute([$id, $id, $id]);
    assert_eq(0, (int)$c->fetchColumn());
});
test('IT15', 'unique constraint stops the same review being saved twice', function () use ($pdo) {
    $st = $pdo->prepare('INSERT IGNORE INTO reviews (request_id, reviewer_id, reviewee_id, rating) VALUES (3, 3, 6, 1)');
    $st->execute();
    assert_eq(0, $st->rowCount());
});

suite('Integration: AI assistant answers from live data');

test('IT16', 'assistant: "who can teach me python" names Arnav and links a swap request', function () use ($garv, $arnav) {
    $r = assistant_reply($GLOBALS['pdo'], $garv, 'who can teach me python');
    assert_eq('find_teacher', $r['intent']); assert_contains('Arnav Bhatt', $r['reply']);
    assert_eq('request.php?to=' . $arnav['id'], $r['links'][0][1]);
});
test('IT17', 'assistant: answers include shared free days', fn() => assert_contains('both free Sat', assistant_reply($GLOBALS['pdo'], $garv, 'who can teach me python')['reply']));
test('IT18', 'assistant: skill nobody teaches points to the Help board', function () use ($garv) {
    $r = assistant_reply($GLOBALS['pdo'], $garv, 'who can teach me german');
    assert_contains('Nobody is teaching German', $r['reply']); assert_eq('board.php', $r['links'][0][1]);
});
test('IT19', 'assistant: "teach me origami" (unknown skill) asks which skill', fn() => assert_contains('Which skill', assistant_reply($GLOBALS['pdo'], $garv, 'teach me origami')['reply']));
test('IT20', 'assistant: next session lists Rohan', fn() => assert_contains('Rohan Mehta', assistant_reply($GLOBALS['pdo'], $garv, 'when is my next session')['reply']));
test('IT21', 'assistant: pending requests lists Priya', fn() => assert_contains('Priya Sharma', assistant_reply($GLOBALS['pdo'], $garv, 'pending requests')['reply']));
test('IT22', 'assistant: suggest a swap returns two-way partners', fn() => assert_contains('(two-way)', assistant_reply($GLOBALS['pdo'], $garv, 'suggest a swap')['reply']));
test('IT23', 'assistant: trending lists French as most wanted', fn() => assert_contains('French: 3 want it', assistant_reply($GLOBALS['pdo'], $garv, 'what is trending')['reply']));
test('IT24', 'assistant: my points reports Newcomer for Garv', fn() => assert_contains('Newcomer', assistant_reply($GLOBALS['pdo'], $garv, 'my points')['reply']));
test('IT25', 'assistant: unknown question with no API key falls back politely', function () use ($garv) {
    $r = assistant_reply($GLOBALS['pdo'], $garv, 'what is the capital of france');
    assert_eq('builtin', $r['source']); assert_contains("not sure", $r['reply']); assert_true(count($r['chips']) > 0);
});
test('IT26', 'assistant: SQL injection text is treated as plain text', function () use ($garv) {
    $r = assistant_reply($GLOBALS['pdo'], $garv, "python'; DROP TABLE users; --");
    assert_contains('Arnav', $r['reply']);
    assert_true((int)$GLOBALS['pdo']->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0);
});

suite('Integration: credits (hold, pay, refund, redeem)');

$rohan  = user_by_email('rohan@muj.edu');
$ishaan = user_by_email('ishaan@muj.edu');
/** New credit lesson session on Ishaan's guitar lessons with Rohan (request 8), no credits yet */
$newLesson = function (int $minutes) use ($pdo, $ishaan): int {
    $pdo->prepare("INSERT INTO sessions (request_id, scheduled_at, duration_min, mode, checkin_code, created_by) VALUES (8, NOW() + INTERVAL 20 DAY, ?, 'Online', '1111', ?)")
        ->execute([$minutes, $ishaan['id']]);
    return (int)$pdo->lastInsertId();
};

test('IT27', 'seed data: Rohan has 40 (earned 10), Ishaan 5 with 15 held', function () use ($rohan, $ishaan) {
    $r = credit_summary((int)$rohan['id']); $i = credit_summary((int)$ishaan['id']);
    assert_eq([40, 10, 10], [$r['balance'], $r['earned'], $r['redeemable']]);
    assert_eq([5, 15, 0], [$i['balance'], $i['held'], $i['earned']]);
});
test('IT28', 'ledger integrity: every student\'s balance equals the sum of their transactions', function () use ($pdo) {
    $bad = $pdo->query("SELECT u.id FROM users u LEFT JOIN credit_transactions t ON t.user_id = u.id WHERE u.role = 'student'
                        GROUP BY u.id HAVING MAX(u.credits) <> COALESCE(SUM(t.amount), 0)")->fetchAll();
    assert_eq([], $bad);
});
test('IT29', 'booking a lesson the learner cannot afford holds nothing (minimum before a session)', function () use ($newLesson, $ishaan, $pdo) {
    $sid = $newLesson(60);                                  // costs 10, Ishaan has 5
    assert_false(hold_lesson_credits($sid));
    assert_eq(5, credit_balance((int)$ishaan['id']));
    assert_eq('none', $pdo->query("SELECT credit_status FROM sessions WHERE id = $sid")->fetchColumn());
    $pdo->exec("DELETE FROM sessions WHERE id = $sid");
});
test('IT30', 'with enough credits the cost is held at booking', function () use ($newLesson, $ishaan, $pdo, &$ctxIT) {
    credit_tx(fn() => credit_move((int)$ishaan['id'], 20, 'admin', 'Test top-up'));
    $ctxIT['sid'] = $newLesson(90);                         // costs 15
    assert_true(hold_lesson_credits($ctxIT['sid']));
    assert_eq(10, credit_balance((int)$ishaan['id']));
    assert_eq([15, 'held'], array_values($pdo->query("SELECT credits, credit_status FROM sessions WHERE id = {$ctxIT['sid']}")->fetch(PDO::FETCH_NUM)));
});
test('IT31', 'holding the same lesson twice is refused', fn() => assert_false(hold_lesson_credits($GLOBALS['ctxIT']['sid'])));
test('IT32', 'check-in pays the tutor exactly once', function () use ($rohan) {
    $before = credit_balance((int)$rohan['id']);
    assert_true(release_lesson_credits($GLOBALS['ctxIT']['sid']));
    assert_false(release_lesson_credits($GLOBALS['ctxIT']['sid']));   // a second call pays nothing
    assert_eq($before + 15, credit_balance((int)$rohan['id']));
});
test('IT33', 'a paid lesson cannot then be refunded', function () use ($ishaan) {
    $before = credit_balance((int)$ishaan['id']);
    assert_false(refund_lesson_credits($GLOBALS['ctxIT']['sid']));
    assert_eq($before, credit_balance((int)$ishaan['id']));
});
test('IT34', 'cancelling a held lesson refunds the learner exactly once', function () use ($newLesson, $ishaan) {
    $sid = $newLesson(60);
    hold_lesson_credits($sid);
    $before = credit_balance((int)$ishaan['id']);
    assert_true(refund_lesson_credits($sid));
    assert_false(refund_lesson_credits($sid));
    assert_eq($before + 10, credit_balance((int)$ishaan['id']));
});
test('IT35', 'credit_move() never lets a balance go below zero', function () use ($ishaan) {
    $bal = credit_balance((int)$ishaan['id']);
    assert_false(credit_tx(fn() => credit_move((int)$ishaan['id'], -($bal + 1), 'admin', 'Too much')));
    assert_eq($bal, credit_balance((int)$ishaan['id']));
});
test('IT36', 'swap sessions are never charged or paid', function () use ($pdo) {
    $swapSession = (int)$pdo->query("SELECT id FROM sessions WHERE request_id = 2 LIMIT 1")->fetchColumn();
    assert_false(hold_lesson_credits($swapSession)); assert_false(release_lesson_credits($swapSession));
});
test('IT37', 'only earned credits can be redeemed: Ishaan (no teaching) is refused', fn() => assert_contains('Only credits earned by teaching', redeem_reward((int)$ishaan['id'], 'certificate')));
test('IT38', 'Rohan redeems a certificate (40): credits taken, request pending', function () use ($rohan, $pdo) {
    credit_tx(fn() => credit_move((int)$rohan['id'], 20, 'earn', 'Test lesson'));   // earned 10 + 15 + 20 = 45
    $before = credit_balance((int)$rohan['id']);
    assert_eq('', redeem_reward((int)$rohan['id'], 'certificate'));
    assert_eq($before - 40, credit_balance((int)$rohan['id']));
    assert_eq('pending', $pdo->query("SELECT status FROM redemptions ORDER BY id DESC LIMIT 1")->fetchColumn());
    assert_eq(5, credit_summary((int)$rohan['id'])['redeemable']);
});
test('IT39', 'admin rejects the reward: credits come back, and it cannot be decided twice', function () use ($rohan, $pdo) {
    $id = (int)$pdo->query("SELECT id FROM redemptions ORDER BY id DESC LIMIT 1")->fetchColumn();
    $before = credit_balance((int)$rohan['id']);
    assert_true(decide_redemption($id, false, 'Out of stock'));
    assert_false(decide_redemption($id, true));
    assert_eq($before + 40, credit_balance((int)$rohan['id']));
    assert_eq(45, credit_summary((int)$rohan['id'])['redeemable']);
});
test('IT40', 'an unknown reward is refused', fn() => assert_contains('does not exist', redeem_reward((int)$rohan['id'], 'yacht')));
test('IT41', 'ledger integrity still holds after every test above', function () use ($pdo) {
    $bad = $pdo->query("SELECT u.id FROM users u LEFT JOIN credit_transactions t ON t.user_id = u.id WHERE u.role = 'student'
                        GROUP BY u.id HAVING MAX(u.credits) <> COALESCE(SUM(t.amount), 0)")->fetchAll();
    assert_eq([], $bad);
});
test('IT42', 'assistant: "my credits" reports the balance and links to Credits', function () use ($rohan) {
    $r = assistant_reply($GLOBALS['pdo'], $rohan, 'my credits');
    assert_contains('Credits: ' . credit_balance((int)$rohan['id']) . ' available', $r['reply']); assert_eq('credits.php', $r['links'][0][1]);
});
