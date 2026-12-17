<?php
/**
 * UNIT TESTS: pure functions, no database state involved.
 * Techniques: equivalence partitioning and boundary value analysis.
 */

suite('Unit: helpers (includes/functions.php)');

test('UT01', 'e() escapes HTML special characters', function () {
    assert_eq('&lt;a href=&quot;x&quot;&gt;Tom&#039;s&lt;/a&gt;', e('<a href="x">Tom\'s</a>'));
});
test('UT02', 'first_name() returns the first word', fn() => assert_eq('Garv', first_name('  Garv Diga ')));
test('UT03', 'level_info(0): Newcomer, needs 100 for Learner', function () {
    $l = level_info(0);
    assert_eq('Newcomer', $l['name']); assert_eq('Learner', $l['next']); assert_eq(100, $l['need']); assert_eq(0, $l['progress']);
});
test('UT04', 'level_info(99): boundary just below Learner', fn() => assert_eq(['Newcomer', 1], [level_info(99)['name'], level_info(99)['need']]));
test('UT05', 'level_info(100): boundary exactly at Learner', fn() => assert_eq('Learner', level_info(100)['name']));
test('UT06', 'level_info(249) and (250): Learner/Mentor boundary', fn() => assert_eq(['Learner', 'Mentor'], [level_info(249)['name'], level_info(250)['name']]));
test('UT07', 'level_info(900): Legend has no next level and 100% progress', function () {
    $l = level_info(900);
    assert_eq('Legend', $l['name']); assert_eq(null, $l['next']); assert_eq(100, $l['progress']);
});
test('UT08', 'level_info(5000): far above top level stays Legend', fn() => assert_eq('Legend', level_info(5000)['name']));
test('UT09', 'level_info(175): progress is halfway between 100 and 250', fn() => assert_eq(50, level_info(175)['progress']));
test('UT09b', 'level_info(-20): negative input is treated as 0 points', fn() => assert_eq([0, 'Newcomer'], [level_info(-20)['progress'], level_info(-20)['name']]));
test('UT10', 'days_of() keeps valid days in week order and drops junk', fn() => assert_eq(['Mon', 'Wed', 'Sun'], days_of('Sun,Mon,Foo,Wed')));
test('UT11', 'days_of(null) returns an empty list', fn() => assert_eq([], days_of(null)));
test('UT12', 'day_chips() marks shared days with "on both"', function () {
    $h = day_chips('Mon,Tue', ['Mon']);
    assert_contains('day on both', $h); assert_contains('day on', $h);
});
test('UT13', 'time_ago(): just now / minutes / hours', function () {
    assert_eq('just now', time_ago(date('Y-m-d H:i:s', time() - 30)));
    assert_eq('2 min ago', time_ago(date('Y-m-d H:i:s', time() - 125)));
    assert_eq('2 h ago', time_ago(date('Y-m-d H:i:s', time() - 7300)));
});
test('UT14', 'time_ago(): yesterday / days / full date', function () {
    assert_eq('yesterday', time_ago(date('Y-m-d H:i:s', time() - 100000)));
    assert_eq('3 days ago', time_ago(date('Y-m-d H:i:s', time() - 3 * 86400 - 60)));
    assert_eq('5 Jan 2025', time_ago('2025-01-05 10:00:00'));
});
test('UT15', 'paginate(): 25 items, 9 per page, page 2 -> offset 9, 3 page links', function () {
    [$off, $html] = paginate(25, 9, 2, ['q' => 'x']);
    assert_eq(9, $off); assert_contains('aria-current="page">2<', $html); assert_eq(2, substr_count($html, '<a '));
});
test('UT16', 'paginate(): single page renders no pager', fn() => assert_eq([0, ''], paginate(5, 9, 1, [])));
test('UT17', 'paginate(): out-of-range page is clamped to the last page', fn() => assert_eq(18, paginate(25, 9, 99, [])[0]));
test('UT18', 'paginate(): page 0 or negative is clamped to page 1', fn() => assert_eq(0, paginate(25, 9, -4, [])[0]));
test('UT19', 'gcal_link() converts IST to UTC and adds the duration', function () {
    $u = gcal_link('Swap', '2026-11-01 17:00:00', 60, 'Library');
    assert_contains('dates=20261101T113000Z%2F20261101T123000Z', $u);
    assert_contains('action=TEMPLATE', $u);
});
test('UT20', 'new_checkin_code() always returns exactly 4 digits', function () {
    for ($i = 0; $i < 300; $i++) assert_matches('/^\d{4}$/', new_checkin_code());
});
test('UT21', 'status_badge() escapes its input', fn() => assert_not_contains('<x>', status_badge('<x>')));
test('UT22', 'avatar() builds initials from first and last name', function () {
    assert_contains('>GD<', avatar('Garv Diga'));
    assert_contains('>M<', avatar('madonna'));
});
test('UT23', 'avatar() ignores a photo file that does not exist', fn() => assert_contains('<span class="avatar', avatar('A B', '', 'missing.png')));
test('UT24', 'ticket() escapes skill names', function () {
    $h = ticket('<b>x</b>', 'Guitar');
    assert_contains('&lt;b&gt;', $h); assert_contains('Guitar', $h);
});
test('UT25', 'stars(3.6) renders 4 filled and 1 empty star', function () {
    $h = stars(3.6);
    assert_eq(4, substr_count($h, 'class="icon on"')); assert_eq(1, substr_count($h, 'class="icon off"'));
});
test('UT26', 'icon() falls back to a default icon for unknown names', fn() => assert_contains('<svg', icon('does-not-exist')));

suite('Unit: AI assistant language understanding (includes/ai.php)');

test('UT27', 'normalise_text() lowercases, trims and strips punctuation', fn() => assert_eq('who can teach me python', normalise_text('  Who CAN teach me Python?!  ')));
$catalog = array_keys(SKILL_TOPICS);
test('UT28', 'find_skills_in_text(): exact skill name', fn() => assert_eq('Python', find_skills_in_text('who can teach me python', $catalog)[0] ?? null));
test('UT29', 'find_skills_in_text(): alias "dsa"', fn() => assert_eq('Data Structures & Algorithms', find_skills_in_text('need dsa help', $catalog)[0] ?? null));
test('UT30', 'find_skills_in_text(): alias "py"', fn() => assert_eq('Python', find_skills_in_text('py tutor', $catalog)[0] ?? null));
test('UT31', 'find_skills_in_text(): "javascript" maps to Web Development, not Java', function () use ($catalog) {
    $r = find_skills_in_text('javascript tutor', $catalog);
    assert_eq('Web Development', $r[0] ?? null); assert_false(in_array('Java', $r, true), 'Java must not match inside javascript');
});
test('UT32', 'find_skills_in_text(): one-letter typo "guitr" -> Guitar', fn() => assert_eq('Guitar', find_skills_in_text('anyone for guitr', $catalog)[0] ?? null));
test('UT33', 'find_skills_in_text(): "France" is not mistaken for French', fn() => assert_eq([], find_skills_in_text('capital of france', $catalog)));
test('UT34', 'find_skills_in_text(): symbols in names, "C++"', fn() => assert_eq('C++', find_skills_in_text('learn c++ please', $catalog)[0] ?? null));
test('UT35', 'find_skills_in_text(): no skill in text returns empty', fn() => assert_eq([], find_skills_in_text('hello there', $catalog)));

$intentCases = [
    ['UT36', 'hello', 'greeting'], ['UT37', '', 'empty'], ['UT38', 'thanks!', 'thanks'],
    ['UT39', 'who can teach me guitar', 'find_teacher'], ['UT40', 'I want to learn SQL', 'find_teacher'],
    ['UT41', 'suggest a swap', 'matches'], ['UT42', 'when is my next session', 'next_session'],
    ['UT43', 'any pending requests?', 'pending'], ['UT44', 'what should I learn next', 'trending'],
    ['UT45', 'what should i teach', 'teach_advice'], ['UT46', 'my points', 'my_stats'],
    ['UT47', 'how do points work', 'faq_points'], ['UT48', 'how to book a session', 'faq_book'],
    ['UT49', 'how does the check-in code work', 'faq_checkin'], ['UT50', 'how do I report a user', 'faq_report'],
    ['UT51', 'switch to dark mode', 'faq_theme'], ['UT52', 'what can you do', 'help'], ['UT53', 'asdfgh qwerty', 'unknown'],
];
foreach ($intentCases as [$id, $text, $want]) {
    test($id, 'detect_intent("' . $text . '") = ' . $want, fn() => assert_eq($want, detect_intent($text)));
}

suite('Unit: AI session planner (includes/ai.php)');

test('UT54', 'generate_plan(Java, Beginner) returns 4 sessions starting at the basics', function () {
    $p = generate_plan('Java', 'Beginner');
    assert_eq(4, count($p)); assert_eq('Setting up the JDK and writing your first program', $p[0]['title']);
});
test('UT55', 'generate_plan(Java, Intermediate) skips the first quarter', fn() => assert_eq('Conditionals and loops', generate_plan('Java', 'Intermediate')[0]['title']));
test('UT56', 'generate_plan(Java, Advanced) starts at the second half', fn() => assert_eq('Inheritance, polymorphism and interfaces', generate_plan('Java', 'Advanced')[0]['title']));
test('UT57', 'generate_plan() clamps session count to 2..8', function () {
    assert_eq(2, count(generate_plan('Python', 'Beginner', 1)));
    assert_eq(8, count(generate_plan('Python', 'Beginner', 20)));
});
test('UT58', 'generate_plan() works for a skill with no built-in syllabus', function () {
    $p = generate_plan('Origami', 'Beginner');
    assert_eq(4, count($p)); assert_contains('Origami', $p[0]['title']);
});
test('UT59', 'every planned session has all required fields', function () {
    foreach (generate_plan('Guitar', 'Beginner', 5) as $s) {
        foreach (['session', 'title', 'topics', 'goals', 'activity', 'homework', 'minutes'] as $k) assert_true(isset($s[$k]), "missing $k");
    }
});
test('UT60', 'the last session is always a mini project', function () {
    $p = generate_plan('Photography', 'Intermediate', 3);
    assert_contains('Mini project', end($p)['activity']);
});
test('UT61', 'with no API key the AI planner returns null (falls back safely)', fn() => assert_eq(null, generate_plan_ai('Java', 'Beginner')));
test('UT62', 'ai_online() is false when no key is configured', fn() => assert_false(ai_online()));

suite('Unit: credits (includes/credits.php)');

test('UT63', 'lesson_cost(): 60 min = 10, 90 min = 15, 30 min = 5', fn() => assert_eq([10, 15, 5], [lesson_cost(60), lesson_cost(90), lesson_cost(30)]));
test('UT64', 'lesson_cost(): part credits round up (45 min = 8), 0 or negative = 0', fn() => assert_eq([8, 0, 0], [lesson_cost(45), lesson_cost(0), lesson_cost(-30)]));
test('UT65', 'redeemable_credits(): only earned credits, never above the balance', function () {
    assert_eq(0,  redeemable_credits(30, 0, 0));     // welcome credits only
    assert_eq(25, redeemable_credits(40, 25, 0));    // earned 25 of 40
    assert_eq(15, redeemable_credits(15, 50, 0));    // spent some: capped by balance
    assert_eq(10, redeemable_credits(60, 50, 40));   // 40 already redeemed
    assert_eq(0,  redeemable_credits(0, 50, 60));    // never negative
});
test('UT66', 'every reward has a name, a positive cost and a description', function () {
    assert_true(count(CREDIT_REWARDS) >= 1);
    foreach (CREDIT_REWARDS as [$name, $cost, $desc]) { assert_true($name !== '' && $desc !== '' && $cost > 0); }
});
test('UT67', 'the minimum balance to ask for a lesson is the cost of one hour', fn() => assert_eq(lesson_cost(60), CREDIT_MIN_TO_REQUEST));
test('UT68', 'assistant intents: "how do credits work" = faq_credits, "my credits" = my_stats', fn() => assert_eq(['faq_credits', 'my_stats'], [detect_intent('how do credits work'), detect_intent('my credits')]));
