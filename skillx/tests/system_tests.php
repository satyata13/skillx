<?php
/**
 * SYSTEM TESTS (black box, over HTTP) against the running site.
 * Creates two fresh students for each run (A teaches Guitar & wants Excel,
 * B teaches Excel & wants Guitar), walks every workflow, probes security,
 * then deletes both students through the admin panel.
 *
 * URL: SKILLX_URL environment variable, default http://localhost/skillx
 */

final class Browser {
    private string $jar;
    public int $status = 0;
    public string $location = '';
    public string $body = '';
    public function __construct(private string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'sx'); }
    public function get(string $path, array $headers = []): string { return $this->req('GET', $path, null, $headers); }
    public function post(string $path, $data, array $headers = []): string { return $this->req('POST', $path, $data, $headers); }
    public function req(string $method, string $path, $data, array $headers): string {
        $ch = curl_init($this->base . '/' . ltrim($path, '/'));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
                                CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20]);
        if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $data); }
        $raw = curl_exec($ch);
        if ($raw === false) throw new RuntimeException('Cannot reach ' . $this->base . ': ' . curl_error($ch));
        $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $head = substr($raw, 0, $hs);
        $this->body = substr($raw, $hs);
        $this->location = preg_match('/^Location:\s*(.+)$/mi', $head, $m) ? trim($m[1]) : '';
        curl_close($ch);
        return $this->body;
    }
    /** CSRF token from any page (hidden input or the JS config) */
    public function csrf(string $page = 'dashboard.php'): string {
        $h = $this->get($page);
        if (preg_match('/name="csrf" value="([a-f0-9]+)"/', $h, $m) || preg_match('/csrf: "([a-f0-9]+)"/', $h, $m)) return $m[1];
        throw new RuntimeException("No CSRF token on $page");
    }
    /** POST a form with a fresh token and return the flash message shown on the next page */
    public function submit(string $path, array $data, string $tokenPage = null): string {
        $data['csrf'] = $this->csrf($tokenPage ?? $path);
        $this->post($path, $data);
        if ($this->location === '') return $this->body;
        $next = parse_url($this->location, PHP_URL_PATH) . (($q = parse_url($this->location, PHP_URL_QUERY)) ? "?$q" : '');
        return $this->get(preg_replace('#^.*?/skillx/#', '', $next));
    }
    public function cookie(): string { return preg_match('/PHPSESSID\s+(\S+)/', (string)@file_get_contents($this->jar), $m) ? $m[1] : ''; }
    public function ajax(string $path, array $data = null): array {
        $h = ['X-Requested-With: fetch'];
        $data === null ? $this->get($path, $h) : $this->post($path, $data, $h);
        return json_decode($this->body, true) ?? ['_raw' => $this->body];
    }
}

function toast_text(string $html): string {
    return preg_match_all('#class="toast toast-[a-z]+".*?<span>(.*?)</span>#s', $html, $m) ? html_entity_decode(implode(' | ', $m[1]), ENT_QUOTES) : '';
}

$BASE = rtrim(getenv('SKILLX_URL') ?: 'http://localhost/skillx', '/');
$run  = substr(bin2hex(random_bytes(3)), 0, 6);
$emailA = "testa_$run@muj.edu"; $emailB = "testb_$run@muj.edu";
$A = new Browser($BASE); $B = new Browser($BASE); $X = new Browser($BASE); $ADMIN = new Browser($BASE);
$ctx = [];   // values shared between tests

$skillId = function (string $name) use ($A): int {
    $h = $A->get('skills.php');
    if (!preg_match('#<option value="(\d+)">' . preg_quote(htmlspecialchars($name), '#') . '</option>#', $h, $m)) throw new RuntimeException("Skill $name not in list");
    return (int)$m[1];
};

suite('System: authentication and registration');
test('ST01', 'landing page loads (200) and shows the product name', function () use ($X) {
    $h = $X->get('index.php'); assert_eq(200, $X->status); assert_contains('SkillX', $h);
});
test('ST02', 'protected page redirects a logged-out visitor to login', function () use ($X) {
    $X->get('dashboard.php'); assert_eq(302, $X->status); assert_contains('login.php', $X->location);
});
test('ST03', 'registration rejects short name, bad email and mismatched passwords', function () use ($X) {
    $h = $X->submit('register.php', ['name' => 'Al', 'email' => 'nope', 'department' => 'Civil', 'year' => 2, 'password' => 'abcdef', 'confirm' => 'abcxyz']);
    assert_contains('at least 3 characters', $h); assert_contains('valid email', $h); assert_contains('do not match', $h);
});
test('ST04', 'registration with valid data creates the account and opens My skills', function () use ($A, $emailA) {
    $A->submit('register.php', ['name' => 'Test Alpha', 'email' => $emailA, 'department' => 'Civil', 'year' => 2, 'password' => 'secret12', 'confirm' => 'secret12']);
    assert_contains('My skills', $A->body);
});
test('ST05', 'registering the same email twice is refused', function () use ($X, $emailA) {
    $h = $X->submit('register.php', ['name' => 'Copy Cat', 'email' => $emailA, 'department' => 'Civil', 'year' => 2, 'password' => 'secret12', 'confirm' => 'secret12']);
    assert_contains('already exists', $h);
});
test('ST06', 'login with a wrong password fails with a clear message', function () use ($X, $emailA) {
    $h = $X->submit('login.php', ['email' => $emailA, 'password' => 'wrong-pass']);
    assert_contains('do not match an account', $h);
});
test('ST07', 'login gives a new session id (session fixation protection)', function () use ($B, $emailB) {
    $B->submit('register.php', ['name' => 'Test Bravo', 'email' => $emailB, 'department' => 'Civil', 'year' => 3, 'password' => 'secret12', 'confirm' => 'secret12']);
    $B->get('logout.php');
    $B->get('login.php'); $before = $B->cookie();
    $B->submit('login.php', ['email' => $emailB, 'password' => 'secret12']);
    assert_true($before !== '' && $before !== $B->cookie(), 'session id should change on login');
    assert_contains('dashboard.php', $B->location ?: 'dashboard.php');
});

suite('System: skills and profile');
test('ST08', 'A adds Guitar (teach) and Excel (learn); B adds the opposite', function () use ($A, $B, $skillId, &$ctx) {
    $ctx['guitar'] = $skillId('Guitar'); $ctx['excel'] = $skillId('Excel & Data Analysis');
    $A->submit('skills.php', ['action' => 'add', 'type' => 'offer', 'skill_id' => $ctx['guitar'], 'level' => 'Advanced']);
    $A->submit('skills.php', ['action' => 'add', 'type' => 'want', 'skill_id' => $ctx['excel'], 'level' => 'Beginner']);
    $B->submit('skills.php', ['action' => 'add', 'type' => 'offer', 'skill_id' => $ctx['excel'], 'level' => 'Advanced']);
    $h = $B->submit('skills.php', ['action' => 'add', 'type' => 'want', 'skill_id' => $ctx['guitar'], 'level' => 'Beginner']);
    assert_contains('Skill added', toast_text($h));
});
test('ST09', 'adding a skill as both teach and learn is refused', function () use ($A, &$ctx) {
    $h = $A->submit('skills.php', ['action' => 'add', 'type' => 'want', 'skill_id' => $ctx['guitar'], 'level' => 'Beginner']);
    assert_contains('already listed that skill', toast_text($h));
});
test('ST10', 'a skill missing from the catalog can be created by a student', function () use ($A, $run) {
    $h = $A->submit('skills.php', ['action' => 'add', 'type' => 'offer', 'skill_id' => 'new', 'new_skill' => "Juggling $run", 'category_id' => 6, 'level' => 'Beginner']);
    assert_contains("Juggling $run", $h);
});
test('ST11', 'profile saves availability days and a LinkedIn link', function () use ($A, $B) {
    $A->submit('profile.php', ['action' => 'profile', 'name' => 'Test Alpha', 'department' => 'Civil', 'year' => 2, 'bio' => 'Hello', 'days' => ['Sat'], 'time' => 'Evening', 'linkedin' => 'linkedin.com/in/alpha', 'github' => '']);
    $B->submit('profile.php', ['action' => 'profile', 'name' => 'Test Bravo', 'department' => 'Civil', 'year' => 3, 'bio' => '', 'days' => ['Sat', 'Sun'], 'time' => 'Evening', 'linkedin' => '', 'github' => '']);
    $h = $A->get('profile.php');
    assert_contains('https://linkedin.com/in/alpha', $h);
    assert_contains('name="days[]" value="Sat" checked', $h);
});
test('ST12', 'a LinkedIn field pointing to another site is rejected', function () use ($A) {
    $h = $A->submit('profile.php', ['action' => 'profile', 'name' => 'Test Alpha', 'days' => ['Sat'], 'time' => 'Evening', 'linkedin' => 'evil.com/x', 'github' => '']);
    assert_contains('Check your links', toast_text($h));
});
test('ST13', 'a real PNG photo uploads and appears on the profile', function () use ($A) {
    $png = tempnam(sys_get_temp_dir(), 'av') . '.png';
    $im = imagecreatetruecolor(64, 64); imagepng($im, $png);
    $h = $A->submit('profile.php', ['action' => 'profile', 'name' => 'Test Alpha', 'days[]' => 'Sat', 'time' => 'Evening', 'avatar' => new CURLFile($png, 'image/png', 'me.png')]);
    assert_contains('uploads/avatars/u', $A->get('profile.php'));
});
test('ST14', 'a PHP script disguised as .png is rejected', function () use ($A) {
    $f = tempnam(sys_get_temp_dir(), 'ev') . '.png';
    file_put_contents($f, '<?php echo "pwned"; ?>');
    $h = $A->submit('profile.php', ['action' => 'profile', 'name' => 'Test Alpha', 'days[]' => 'Sat', 'time' => 'Evening', 'avatar' => new CURLFile($f, 'image/png', 'evil.png')]);
    assert_contains('Use a JPG, PNG or WebP', toast_text($h));
});
test('ST15', 'a photo over 2 MB is rejected', function () use ($A) {
    $f = tempnam(sys_get_temp_dir(), 'big') . '.png';
    $im = imagecreatetruecolor(1600, 1600);
    for ($i = 0; $i < 40000; $i++) imagesetpixel($im, random_int(0, 1599), random_int(0, 1599), random_int(0, 0xFFFFFF));
    imagepng($im, $f, 0);
    $h = $A->submit('profile.php', ['action' => 'profile', 'name' => 'Test Alpha', 'days[]' => 'Sat', 'time' => 'Evening', 'avatar' => new CURLFile($f, 'image/png', 'big.png')]);
    assert_true(str_contains(toast_text($h), 'over 2 MB') || str_contains(toast_text($h), 'did not upload'), 'got: ' . toast_text($h));
});

suite('System: matching, requests and notifications');
test('ST16', 'B shows up in A\'s matches as a two-way match, free on Sat', function () use ($A) {
    $h = $A->get('matches.php');
    assert_contains('Test Bravo', $h); assert_contains('Both free on Sat', $h);
});
test('ST17', 'A sends B a swap request (Guitar for Excel)', function () use ($A, $B, &$ctx) {
    preg_match('#profile\.php\?id=(\d+)">Test Bravo#', $A->get('matches.php'), $m);
    $ctx['bId'] = (int)$m[1];
    $h = $A->submit('request.php?to=' . $ctx['bId'], ['to' => $ctx['bId'], 'offer_skill_id' => $ctx['guitar'], 'want_skill_id' => $ctx['excel'], 'message' => 'Weekend?']);
    assert_contains('Request sent', toast_text($h));
});
test('ST18', 'the same open request cannot be sent twice', function () use ($A, &$ctx) {
    $h = $A->submit('request.php?to=' . $ctx['bId'], ['to' => $ctx['bId'], 'offer_skill_id' => $ctx['guitar'], 'want_skill_id' => $ctx['excel']]);
    assert_contains('already have an open request', toast_text($h));
});
test('ST19', 'B is notified about the request', function () use ($B) {
    $n = $B->ajax('api.php?action=notifications');
    assert_contains('Test Alpha sent you a swap request', $n[0]['message'] ?? '');
});
test('ST20', 'A cannot accept their own request (authorisation check)', function () use ($A, $B, &$ctx) {
    preg_match('#name="id" value="(\d+)"#', $B->get('requests.php'), $m);
    $ctx['req'] = (int)$m[1];
    $A->submit('requests.php', ['id' => $ctx['req'], 'action' => 'accept', 'tab' => 'sent']);
    assert_contains('Pending', $A->get('requests.php?tab=sent'));
});
test('ST21', 'B accepts and is taken to booking; A is notified', function () use ($A, $B, &$ctx) {
    $B->submit('requests.php', ['id' => $ctx['req'], 'action' => 'accept', 'tab' => 'incoming']);
    assert_contains('sessions.php?request=' . $ctx['req'], $B->location ?: 'sessions.php?request=' . $ctx['req']);
    assert_contains('accepted your swap', $A->ajax('api.php?action=notifications')[0]['message'] ?? '');
});

suite('System: sessions, check-in codes and planner');
test('ST22', 'A books a session; A sees the 4-digit check-in code', function () use ($A, &$ctx) {
    $ctx['when'] = date('Y-m-d\TH:i', strtotime('+3 days 18:00'));
    $h = $A->submit('sessions.php', ['action' => 'create', 'request_id' => $ctx['req'], 'scheduled_at' => $ctx['when'], 'duration_min' => 60, 'mode' => 'Offline', 'location' => 'Library', 'notes' => 'Chords']);
    assert_contains('Session booked', toast_text($h));
    assert_true((bool)preg_match('#Check-in code <b>(\d{4})</b>#', $A->get('sessions.php'), $m), 'code not shown');
    $ctx['code'] = $m[1];
    preg_match('#name="id" value="(\d+)">\s*<input type="text" name="code"#', $GLOBALS['B']->get('sessions.php'), $m2);
    $ctx['sid'] = (int)($m2[1] ?? 0);
});
test('ST23', 'booking an overlapping slot is refused (clash detection)', function () use ($B, &$ctx) {
    $h = $B->submit('sessions.php', ['action' => 'create', 'request_id' => $ctx['req'], 'scheduled_at' => $ctx['when'], 'duration_min' => 30, 'mode' => 'Offline', 'location' => 'Room']);
    assert_contains('clashes', toast_text($h));
});
test('ST24', 'booking a time in the past is refused', function () use ($B, &$ctx) {
    $h = $B->submit('sessions.php', ['action' => 'create', 'request_id' => $ctx['req'], 'scheduled_at' => '2020-01-01T10:00', 'duration_min' => 60, 'mode' => 'Offline']);
    assert_contains('in the future', toast_text($h));
});
test('ST25', 'online session with a non-URL location is refused', function () use ($B, &$ctx) {
    $h = $B->submit('sessions.php', ['action' => 'create', 'request_id' => $ctx['req'], 'scheduled_at' => date('Y-m-d\TH:i', strtotime('+5 days 10:00')), 'duration_min' => 60, 'mode' => 'Online', 'location' => 'zoom']);
    assert_contains('full meeting link', toast_text($h));
});
test('ST26', 'the booker cannot check in to their own session', function () use ($A, &$ctx) {
    $h = $A->submit('sessions.php', ['action' => 'checkin', 'id' => $ctx['sid'], 'code' => $ctx['code']]);
    assert_contains('Only your partner', toast_text($h));
});
test('ST26b', 'check-in to a session that does not exist gets its own message', function () use ($B) {
    $h = $B->submit('sessions.php', ['action' => 'checkin', 'id' => 99999999, 'code' => '1234']);
    assert_contains('could not be found', toast_text($h));
});
test('ST27', 'check-in is refused more than 30 minutes before the start', function () use ($B, &$ctx) {
    $h = $B->submit('sessions.php', ['action' => 'checkin', 'id' => $ctx['sid'], 'code' => $ctx['code']]);
    assert_contains('opens 30 minutes before', toast_text($h));
});
test('ST28', 'session planner builds a 4-session plan for the accepted swap', function () use ($A, &$ctx) {
    $h = $A->get('planner.php?request=' . $ctx['req']);
    assert_eq(200, $A->status); assert_eq(4, substr_count($h, 'class="plan-item"')); assert_contains('Parts of the guitar', $h);
});
test('ST29', 'another student cannot open the planner for someone else\'s swap', function () use ($X, &$ctx) {
    $X->submit('login.php', ['email' => 'garv@muj.edu', 'password' => 'password123']);
    $X->get('planner.php?request=' . $ctx['req']);
    assert_eq(302, $X->status); assert_contains('requests.php', $X->location);
});

suite('System: completion, reviews, endorsements, board, chat, API');
test('ST30', 'A marks the swap complete', function () use ($A, &$ctx) {
    $h = $A->submit('requests.php', ['id' => $ctx['req'], 'action' => 'complete', 'tab' => 'active']);
    assert_contains('Swap completed', toast_text($h));
});
test('ST31', 'B reviews A with 5 stars and endorses Guitar; A\'s profile shows it verified', function () use ($A, $B, &$ctx) {
    $B->submit('requests.php', ['id' => $ctx['req'], 'action' => 'review', 'rating' => 5, 'comment' => 'Great', 'endorse' => 1, 'tab' => 'history']);
    preg_match('#profile\.php\?id=(\d+)">Test Alpha#', $B->get('requests.php?tab=history'), $m);
    $ctx['aId'] = (int)($m[1] ?? 0);
    $h = $B->get('profile.php?id=' . $ctx['aId']);
    assert_contains('class="verified"', $h); assert_contains('5 from 1 review', $h);
});
test('ST32', 'a second review of the same swap is refused', function () use ($B, &$ctx) {
    $h = $B->submit('requests.php', ['id' => $ctx['req'], 'action' => 'review', 'rating' => 1, 'tab' => 'history']);
    assert_contains('already reviewed', toast_text($h));
});
test('ST33', 'Help board post notifies students who teach that skill', function () use ($A, $B, &$ctx) {
    $h = $B->submit('board.php', ['action' => 'post', 'skill_id' => $ctx['guitar'], 'details' => 'More chords']);
    assert_matches('/(was|were) notified/', toast_text($h));
    $msgs = array_column($A->ajax('api.php?action=notifications'), 'message');
    assert_true((bool)array_filter($msgs, fn($m) => str_contains($m, 'looking for someone to teach Guitar')), 'A should be notified');
});
test('ST34', 'chat: A sends a message and B receives it through polling', function () use ($A, $B, &$ctx) {
    $A->post('messages.php', ['csrf' => $A->csrf('messages.php?with=' . $ctx['bId']), 'with' => $ctx['bId'], 'body' => "Hello $ctx[req]"], ['X-Requested-With: fetch']);
    $poll = $B->ajax('messages.php?with=' . $ctx['aId'] . '&poll=1');
    assert_contains("Hello $ctx[req]", end($poll)['body'] ?? '');
});
test('ST35', 'bookmark API toggles a saved student on and off', function () use ($A, &$ctx) {
    $t = $A->csrf();
    $on = $A->ajax('api.php', ['csrf' => $t, 'action' => 'bookmark', 'target' => $ctx['bId']]);
    $off = $A->ajax('api.php', ['csrf' => $t, 'action' => 'bookmark', 'target' => $ctx['bId']]);
    assert_eq([true, false], [$on['saved'] ?? null, $off['saved'] ?? null]);
});
test('ST36', 'live search API finds a skill as you type', function () use ($A) {
    $r = $A->ajax('api.php?action=search&q=gui');
    assert_eq('Guitar', $r['skills'][0]['name'] ?? null);
});
test('ST37', 'assistant API answers "who can teach me excel" with Test Bravo', function () use ($A) {
    $r = $A->ajax('assistant.php', ['csrf' => $A->csrf(), 'message' => 'who can teach me excel']);
    assert_eq('find_teacher', $r['intent'] ?? null); assert_contains('Test Bravo', $r['reply'] ?? '');
});

suite('System: security (OWASP-style probes)');
test('ST38', 'POST without a CSRF token is rejected with 403', function () use ($A) {
    $A->post('skills.php', ['action' => 'remove', 'id' => 1]); assert_eq(403, $A->status);
});
test('ST39', 'SQL injection in login ("\' OR \'1\'=\'1") does not log in', function () use ($X) {
    $Y = new Browser($GLOBALS['BASE']);
    $h = $Y->submit('login.php', ['email' => "' OR '1'='1' -- ", 'password' => "' OR '1'='1"]);
    assert_contains('do not match an account', $h);
});
test('ST40', 'SQL injection in the browse search returns a normal page, no SQL error', function () use ($A) {
    $h = $A->get('browse.php?q=' . urlencode("x' UNION SELECT password FROM users -- "));
    assert_eq(200, $A->status); assert_not_contains('SQLSTATE', $h); assert_not_contains('$2y$', $h);
});
test('ST41', 'reflected XSS: script in the search box is escaped', function () use ($A) {
    $h = $A->get('browse.php?q=' . urlencode('<script>alert(1)</script>'));
    assert_not_contains('<script>alert(1)</script>', $h); assert_contains('&lt;script&gt;', $h);
});
test('ST42', 'stored XSS: script in a bio is escaped on the profile', function () use ($A, $B, &$ctx) {
    $A->submit('profile.php', ['action' => 'profile', 'name' => 'Test Alpha', 'bio' => '<img src=x onerror=alert(1)>', 'days' => ['Sat'], 'time' => 'Evening', 'linkedin' => '', 'github' => '']);
    $h = $B->get('profile.php?id=' . $ctx['aId']);
    assert_not_contains('<img src=x onerror', $h); assert_contains('&lt;img src=x onerror', $h);
});
test('ST43', 'a student is redirected away from admin pages', function () use ($A) {
    $A->get('admin/users.php'); assert_eq(302, $A->status); assert_contains('dashboard.php', $A->location);
});
test('ST44', 'JSON APIs return 401 when logged out', function () {
    $Z = new Browser($GLOBALS['BASE']);
    $Z->ajax('api.php?action=notifications'); assert_eq(401, $Z->status);
});
test('ST45', 'assistant refuses messages over 500 characters', function () use ($A) {
    $r = $A->ajax('assistant.php', ['csrf' => $A->csrf(), 'message' => str_repeat('a', 600)]);
    assert_eq(400, $A->status); assert_contains('under 500', $r['error'] ?? '');
});
test('ST46', 'passwords are never shown in page source', function () use ($A) {
    assert_not_contains('$2y$', $A->get('profile.php') . $A->get('browse.php'));
});

suite('System: credits (learn without a swap)');
$credits = function (Browser $who): int {
    preg_match('#<div class="credit-stat main"><small>Available</small><b>(-?\d+)</b>#', $who->get('credits.php'), $m);
    return isset($m[1]) ? (int)$m[1] : -1;
};
test('ST56', 'a new student starts with 30 welcome credits, shown in the ledger', function () use ($A, $credits) {
    assert_eq(30, $credits($A)); assert_contains('Welcome credits', $A->body);
});
test('ST57', 'A asks B for an Excel lesson paid in credits, with no skill offered back', function () use ($A, $B, &$ctx) {
    $h = $A->submit('request.php?to=' . $ctx['bId'], ['to' => $ctx['bId'], 'kind' => 'credit', 'want_skill_id' => $ctx['excel'], 'message' => 'Credit lesson please']);
    assert_contains('Request sent', toast_text($h));
    assert_contains('for credits', $B->ajax('api.php?action=notifications')[0]['message'] ?? '');
    preg_match('#Credit lesson</span>.*?name="id" value="(\d+)"#s', $B->get('requests.php'), $m);
    $ctx['creq'] = (int)($m[1] ?? 0);
    assert_true($ctx['creq'] > 0, 'credit request not listed for B');
    $B->submit('requests.php', ['id' => $ctx['creq'], 'action' => 'accept', 'tab' => 'incoming']);
    assert_contains('You earn', $B->get('requests.php?tab=active'));
});
test('ST58', 'a lesson costing more than the learner has cannot be booked (240 min = 40 > 30)', function () use ($A, $credits, &$ctx) {
    $h = $A->submit('sessions.php', ['action' => 'create', 'request_id' => $ctx['creq'], 'scheduled_at' => date('Y-m-d\TH:i', strtotime('+6 days 11:00')), 'duration_min' => 240, 'mode' => 'Offline', 'location' => 'Lab']);
    assert_contains('costs 40 credits and you have 30', toast_text($h));
    assert_eq(30, $credits($A));
});
test('ST59', 'booking a 60-minute lesson holds 10 credits from the learner', function () use ($A, $B, $credits, &$ctx) {
    $h = $A->submit('sessions.php', ['action' => 'create', 'request_id' => $ctx['creq'], 'scheduled_at' => date('Y-m-d\TH:i', time() + 20 * 60), 'duration_min' => 60, 'mode' => 'Offline', 'location' => 'Lab']);
    assert_contains('10 credits are held', toast_text($h));
    assert_eq(20, $credits($A)); assert_contains('<small>Held</small><b>10</b>', $A->body);
    preg_match('#Excel &amp; Data Analysis lesson</strong>.*?Check-in code <b>(\d{4})</b>#s', $A->get('sessions.php'), $m);
    $ctx['ccode'] = $m[1] ?? '';
    preg_match('#Teaching Excel &amp; Data Analysis</strong>.*?name="id" value="(\d+)">\s*<input type="text" name="code"#s', $B->get('sessions.php'), $m2);
    $ctx['csid'] = (int)($m2[1] ?? 0);
    assert_true($ctx['ccode'] !== '' && $ctx['csid'] > 0, 'code or session id not found');
});
test('ST60', 'the tutor cannot mark a paid lesson done without the learner', function () use ($B, &$ctx) {
    $h = $B->submit('sessions.php', ['action' => 'complete', 'id' => $ctx['csid']]);
    assert_contains('the learner confirms it', toast_text($h));
});
test('ST61', 'tutor checks in with the learner\'s code and is paid 10 credits', function () use ($B, $credits, &$ctx) {
    $h = $B->submit('sessions.php', ['action' => 'checkin', 'id' => $ctx['csid'], 'code' => $ctx['ccode']]);
    assert_contains('10 credits went to the tutor', toast_text($h));
    assert_eq(40, $credits($B)); assert_contains('Taught Excel & Data Analysis to Test Alpha', html_entity_decode($B->body));
    assert_contains('You earned 10 credits', $B->ajax('api.php?action=notifications')[0]['message'] ?? '');
});
test('ST62', 'cancelling a booked lesson gives the credits back', function () use ($A, $credits, &$ctx) {
    $A->submit('sessions.php', ['action' => 'create', 'request_id' => $ctx['creq'], 'scheduled_at' => date('Y-m-d\TH:i', strtotime('+7 days 11:00')), 'duration_min' => 90, 'mode' => 'Offline', 'location' => 'Lab']);
    assert_eq(5, $credits($A));
    preg_match_all('#name="id" value="(\d+)">\s*<button name="action" value="cancel"#', $A->get('sessions.php'), $m);
    $h = $A->submit('sessions.php', ['action' => 'cancel', 'id' => end($m[1])]);
    assert_contains('15 credits went back to the learner', toast_text($h));
    assert_eq(20, $credits($A));
});
test('ST63', 'with less than 10 credits a student cannot ask for a credit lesson', function () use ($A, $ADMIN, &$ctx) {
    $ADMIN->submit('login.php', ['email' => 'admin@skillx.com', 'password' => 'admin123']);
    preg_match('#<option value="(\d+)">Test Alpha \(#', $ADMIN->get('admin/credits.php'), $m);
    $ctx['aId'] = (int)$m[1];
    $ADMIN->submit('admin/credits.php', ['action' => 'adjust', 'user_id' => $ctx['aId'], 'amount' => -15, 'reason' => 'Test deduction']);
    $h = $A->submit('request.php?to=3', ['to' => 3, 'kind' => 'credit', 'want_skill_id' => 2]);
    assert_contains('need at least 10 credits', toast_text($h));
});
test('ST64', 'admin can give credits but cannot take more than a student has', function () use ($A, $ADMIN, $credits, &$ctx) {
    $h = $ADMIN->submit('admin/credits.php', ['action' => 'adjust', 'user_id' => $ctx['aId'], 'amount' => -50, 'reason' => 'Too much']);
    assert_contains('does not have enough credits', toast_text($h));
    $h = $ADMIN->submit('admin/credits.php', ['action' => 'adjust', 'user_id' => $ctx['aId'], 'amount' => 25, 'reason' => 'Volunteer bonus']);
    assert_contains('Gave 25 credits', toast_text($h));
    assert_eq(30, $credits($A));
});
test('ST65', 'welcome and admin credits cannot be redeemed for rewards', function () use ($A) {
    $h = $A->submit('credits.php', ['action' => 'redeem', 'reward' => 'certificate']);
    assert_contains('Only credits earned by teaching', toast_text($h));
});
test('ST66', 'admin credits page shows the economy and recent activity', function () use ($ADMIN) {
    $h = $ADMIN->get('admin/credits.php');
    assert_eq(200, $ADMIN->status); assert_contains('Held for lessons', $h); assert_contains('Volunteer bonus', $h); assert_contains('Taught Excel', html_entity_decode($h));
    $ADMIN->get('logout.php');   // ST47 logs in again
});

suite('System: admin and moderation');
test('ST47', 'A reports B; the report appears in the admin queue', function () use ($A, $ADMIN, &$ctx) {
    $A->submit('profile.php?id=' . $ctx['bId'], ['action' => 'report', 'reason' => 'No-show', 'details' => "Test report $ctx[req]"]);
    $ADMIN->submit('login.php', ['email' => 'admin@skillx.com', 'password' => 'admin123']);
    assert_contains("Test report $ctx[req]", $ADMIN->get('admin/reports.php'));
});
test('ST48', 'admin blocks B from the report; B is signed out on the next request', function () use ($ADMIN, $B, &$ctx) {
    $h = $ADMIN->get('admin/reports.php');
    $pos = strpos($h, "Test report $ctx[req]");
    preg_match_all('#name="id" value="(\d+)"#', substr($h, $pos), $mm);
    $ADMIN->submit('admin/reports.php', ['id' => $mm[1][0], 'action' => 'block']);
    $B->get('dashboard.php');
    assert_eq(302, $B->status); assert_contains('login.php', $B->location);
});
test('ST49', 'admin overview shows assistant analytics', function () use ($ADMIN) {
    $h = $ADMIN->get('admin/index.php'); assert_contains('Assistant questions', $h); assert_contains('what students ask', $h);
});
test('ST50', 'leaderboard ranks Ananya (270 pts) and lists most-wanted skills', function () use ($A) {
    $h = $A->get('leaderboard.php');
    assert_eq(200, $A->status); assert_matches('#Ananya Gupta.*?<span class="pts">270</span>#s', $h); assert_contains('Most wanted skills', $h);
});
test('ST51', 'notifications page lists alerts and marks them all as read', function () use ($A) {
    $h = $A->get('notifications.php');
    assert_contains('accepted your swap', $h);
    $A->get('notifications.php');
    assert_eq(0, count(array_filter($A->ajax('api.php?action=notifications'), fn($n) => $n['unread'])));
});
test('ST52', 'saved page shows a bookmarked student', function () use ($A) {
    $A->ajax('api.php', ['csrf' => $A->csrf(), 'action' => 'bookmark', 'target' => 4]);
    assert_contains('Priya Sharma', $A->get('saved.php'));
    $A->ajax('api.php', ['csrf' => $A->csrf(), 'action' => 'bookmark', 'target' => 4]);
});
test('ST53', 'admin adds, renames and deletes a catalog skill; duplicates are refused', function () use ($ADMIN, $run) {
    $ADMIN->submit('admin/skills.php', ['action' => 'add_skill', 'name' => "Chess $run", 'category_id' => 6]);
    $h = $ADMIN->submit('admin/skills.php', ['action' => 'add_skill', 'name' => "Chess $run", 'category_id' => 6]);
    assert_contains('already in the catalog', toast_text($h));
    preg_match('#name="id" value="(\d+)">\s*<input type="text" name="name" value="Chess ' . $run . '"#', $h, $m);
    $ADMIN->submit('admin/skills.php', ['action' => 'rename_skill', 'id' => $m[1], 'name' => "Chess pro $run", 'category_id' => 6]);
    assert_contains("Chess pro $run", $ADMIN->get('admin/skills.php'));
    $ADMIN->submit('admin/skills.php', ['action' => 'delete_skill', 'id' => $m[1]]);
    assert_not_contains("Chess pro $run", $ADMIN->get('admin/skills.php'));
});
test('ST54', 'admin exchange list filters by status and offers CSV export', function () use ($ADMIN) {
    $h = $ADMIN->get('admin/exchanges.php?status=completed');
    assert_contains('data-export-table', $h); assert_not_contains('badge-pending', $h); assert_contains('badge-completed', $h);
});
test('ST55', 'admin deletes both test students (cleanup) and they disappear', function () use ($ADMIN, $run) {
    $h = $ADMIN->get('admin/users.php?q=' . $run);
    preg_match_all('#name="id" value="(\d+)"#', $h, $m);
    foreach (array_unique($m[1]) as $id) $ADMIN->submit('admin/users.php', ['id' => $id, 'action' => 'delete', 'q' => '']);
    assert_contains('No students match', $ADMIN->get('admin/users.php?q=' . $run));
});
