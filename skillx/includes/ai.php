<?php
/**
 * SkillX AI layer
 *  - Session Planner  : generate_plan()       (built-in, optional Gemini)
 *  - Assistant engine : detect_intent(), find_skills_in_text(), assistant_reply()
 *  - Gemini client    : gemini_ask()          (only used when an API key is set)
 *
 * The functions that do not touch the database are pure so they can be unit tested.
 */
require_once __DIR__ . '/knowledge.php';
// A typo in config/ai.php (a missing quote, say) must not break the site:
// keep the error for the admin "AI status" page and carry on offline.
$GLOBALS['AI_CONFIG_ERROR'] = null;
try {
    require_once __DIR__ . '/../config/ai.php';
} catch (Throwable $e) {
    $GLOBALS['AI_CONFIG_ERROR'] = 'config/ai.php line ' . $e->getLine() . ': ' . $e->getMessage();
}
defined('GEMINI_API_KEY') || define('GEMINI_API_KEY', '');
defined('GEMINI_MODEL')   || define('GEMINI_MODEL', 'gemini-flash-latest');
defined('GEMINI_TIMEOUT') || define('GEMINI_TIMEOUT', 20);
defined('GEMINI_FALLBACK_MODEL') || define('GEMINI_FALLBACK_MODEL', 'gemini-flash-lite-latest');
const GEMINI_COOLDOWN = 300;   // after a failure, skip Gemini for 5 minutes so replies stay instant

/* =================================================================
 *  Gemini client (optional)
 * ================================================================= */
function ai_online(): bool {
    if (GEMINI_API_KEY === '' || !function_exists('curl_init')) return false;
    return ($_SESSION['ai_down_until'] ?? 0) <= time();
}

/** Turn Google's error reply into a sentence a student can act on. */
function gemini_explain(int $http, string $googleMsg, string $curlErr): string {
    if ($curlErr !== '') {
        if (stripos($curlErr, 'timed out') !== false && stripos($curlErr, '0 bytes') !== false) {
            return 'Google took too long to answer (over ' . GEMINI_TIMEOUT . ' s). Your internet and key are fine; Google is busy. SkillX also tried the lighter model. Try again in a few minutes.';
        }
        return stripos($curlErr, 'SSL') !== false || stripos($curlErr, 'certificate') !== false
            ? "SSL certificate problem ($curlErr). SkillX ships config/cacert.pem for this; check that the file exists."
            : "Could not reach Google ($curlErr). Check the internet connection of the computer running XAMPP.";
    }
    $hint = match (true) {
        $http === 400 && stripos($googleMsg, 'API key') !== false => 'The API key is not valid. Copy it again from aistudio.google.com, with no spaces.',
        $http === 403 => 'The key is not allowed to use the Gemini API. Create the key in Google AI Studio, or enable the "Generative Language API" for its project.',
        $http === 404 => 'The model "' . GEMINI_MODEL . '" is not available for this key. Change GEMINI_MODEL in config/ai.php.',
        $http === 429 => 'Free quota used up for now. Wait a minute (or until tomorrow) and try again.',
        $http >= 500  => 'Google\'s servers are busy (this is on Google\'s side, your key is fine). SkillX already retried and tried the lighter model; try again in a few minutes.',
        default       => 'Unexpected reply from Google.',
    };
    return "HTTP $http: $hint" . ($googleMsg !== '' ? " (Google says: $googleMsg)" : '');
}

/**
 * Call Gemini once. Never throws.
 * @return array{ok:bool, text:?string, http:int, error:string, ms:int}
 */
function gemini_call(string $prompt, string $system = '', bool $json = false): array {
    // Busy (503) or overloaded (500/429): retry once, then try Google's lighter model
    $r = gemini_call_model(GEMINI_MODEL, $prompt, $system, $json);
    if ($r['ok']) return $r;
    $timedOut = $r['http'] === 0 && stripos($r['error'], 'took too long') !== false;
    if (!$timedOut && !in_array($r['http'], [429, 500, 503], true)) return $r;
    if ($timedOut) { $r2 = gemini_call_model(GEMINI_FALLBACK_MODEL, $prompt, $system, $json); return $r2['ok'] ? $r2 : $r; }
    usleep(800000);
    $r = gemini_call_model(GEMINI_MODEL, $prompt, $system, $json);
    if ($r['ok'] || GEMINI_FALLBACK_MODEL === GEMINI_MODEL) return $r;
    $r2 = gemini_call_model(GEMINI_FALLBACK_MODEL, $prompt, $system, $json);
    return $r2['ok'] ? $r2 : $r;
}

/** @return array{ok:bool, text:?string, http:int, error:string, ms:int} */
function gemini_call_model(string $model, string $prompt, string $system, bool $json): array {
    $t0 = microtime(true);
    $fail = fn(string $err, int $http = 0) => ['ok' => false, 'text' => null, 'http' => $http, 'error' => $err, 'ms' => (int)((microtime(true) - $t0) * 1000)];
    if (GEMINI_API_KEY === '') return $fail('No API key set in config/ai.php.');
    if (!function_exists('curl_init')) return $fail('PHP curl extension is off. In XAMPP, enable extension=curl in php.ini and restart Apache.');
    $body = [
        'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
        'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 900] + ($json ? ['responseMimeType' => 'application/json'] : []),
    ];
    if ($system !== '') $body['systemInstruction'] = ['parts' => [['text' => $system]]];
    try {
        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent');
        $opts = [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY],
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => GEMINI_TIMEOUT,
        ];
        // XAMPP on Windows often has no CA list, which makes every HTTPS call fail
        if (is_file($ca = __DIR__ . '/../config/cacert.pem')) $opts[CURLOPT_CAINFO] = $ca;
        curl_setopt_array($ch, $opts);
        $res  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = $res === false ? curl_error($ch) : '';
    } catch (Throwable $e) {
        return $fail('PHP error while calling Gemini: ' . $e->getMessage());
    }
    if ($res === false) return $fail(gemini_explain(0, '', $cerr ?: 'unknown network error'));
    $data = json_decode((string)$res, true);
    if ($code !== 200) return $fail(gemini_explain($code, (string)($data['error']['message'] ?? ''), ''), $code);
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($text) || trim($text) === '') {
        return $fail('Gemini answered but sent no text (reason: ' . ($data['candidates'][0]['finishReason'] ?? $data['promptFeedback']['blockReason'] ?? 'unknown') . ').', $code);
    }
    return ['ok' => true, 'text' => trim($text), 'http' => $code, 'error' => '', 'ms' => (int)((microtime(true) - $t0) * 1000)];
}

/** Returns the model's text, or null on any failure (caller falls back to built-in answers). */
function gemini_ask(string $prompt, string $system = '', bool $json = false): ?string {
    if (!ai_online()) return null;
    $r = gemini_call($prompt, $system, $json);
    if ($r['ok']) return $r['text'];
    // Remember the problem for the admin page and stop trying for a while
    if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['ai_down_until'] = time() + GEMINI_COOLDOWN;
    ai_note_error($r['error']);
    return null;
}

/** Last Gemini problem, kept in a small file so the admin can see it. */
function ai_note_error(string $msg): void {
    @file_put_contents(sys_get_temp_dir() . '/skillx_ai_last_error.txt', date('Y-m-d H:i:s') . ' | ' . $msg);
}
function ai_last_error(): ?string {
    $f = sys_get_temp_dir() . '/skillx_ai_last_error.txt';
    return is_file($f) ? (string)file_get_contents($f) : null;
}

/* =================================================================
 *  Session Planner
 * ================================================================= */

/**
 * Build a teaching plan for $sessions sessions.
 * Picks a window of the skill's learning path that suits the learner's level,
 * then spreads the topics across sessions with goals, an activity and homework.
 */
function generate_plan(string $skill, string $level = 'Beginner', int $sessions = 4): array {
    $sessions = max(2, min(8, $sessions));
    $topics = SKILL_TOPICS[$skill] ?? [
        "What $skill is and why it is useful", "Core vocabulary and tools", "The fundamentals, step by step",
        'Guided practice on a simple task', 'Common mistakes and how to avoid them', 'A slightly harder task',
        'Putting it together in a mini project', 'Review, feedback and next steps',
    ];
    $n = count($topics);
    // Beginners start at the start; intermediate skip the first quarter; advanced focus on the second half
    $start = ['Beginner' => 0, 'Intermediate' => (int)floor($n / 4), 'Advanced' => (int)floor($n / 2)][$level] ?? 0;
    $window = array_slice($topics, $start);
    if (count($window) < $sessions) $window = array_slice($topics, max(0, $n - $sessions));

    // Spread the topics evenly over exactly $sessions sessions. If there are fewer
    // topics than sessions, the extra sessions become practice and review.
    $chunks = [];
    $w = count($window);
    for ($i = 0; $i < $sessions; $i++) {
        $part = array_slice($window, intdiv($i * $w, $sessions), intdiv(($i + 1) * $w, $sessions) - intdiv($i * $w, $sessions));
        $chunks[] = $part ?: ['Practice and review: ' . lcfirst(end($chunks)[0] ?? $window[0])];
    }
    $activities = [
        'Live demo, then the learner repeats it while you watch',
        'Pair practice: the learner drives, you guide',
        'Short challenge with a 15-minute timer, then review together',
        'Learner explains the idea back to you in their own words',
        'Build something small together from scratch',
    ];
    $plan = [];
    foreach (array_slice($chunks, 0, $sessions) as $i => $chunk) {
        $isLast = $i === min($sessions, count($chunks)) - 1;
        $plan[] = [
            'session'  => $i + 1,
            'title'    => $chunk[0],
            'topics'   => $chunk,
            'goals'    => array_map(fn($t) => 'Can explain and use: ' . lcfirst($t), array_slice($chunk, 0, 2)),
            'activity' => $isLast ? 'Mini project or mock task that uses everything covered so far' : $activities[$i % count($activities)],
            'homework' => $isLast ? 'Share the finished mini project and note what to learn next' : 'Practise ' . lcfirst($chunk[count($chunk) - 1]) . ' for 30 minutes before the next session',
            'minutes'  => 60,
        ];
    }
    return $plan;
}

/** Ask Gemini for a plan in the same shape; null if offline or the reply is unusable. */
function generate_plan_ai(string $skill, string $level, int $sessions = 4): ?array {
    $txt = gemini_ask(
        "Create a $sessions-session peer teaching plan for teaching \"$skill\" to a $level college student. "
        . 'Return JSON: an array of objects with keys session (number), title, topics (array of strings), goals (array of 2 strings), activity, homework, minutes (60).',
        'You plan short, practical peer-to-peer teaching sessions for university students. Keep each field under 20 words.',
        true
    );
    if ($txt === null) return null;
    $plan = json_decode($txt, true);
    if (!is_array($plan) || !isset($plan[0]['title'], $plan[0]['topics'])) return null;
    return array_slice($plan, 0, $sessions);
}

/* =================================================================
 *  Assistant: language understanding
 * ================================================================= */

function normalise_text(string $t): string {
    $t = mb_strtolower($t);
    $t = preg_replace('/[^\p{L}\p{N}\s\+\/#&\-]/u', ' ', $t);
    return trim(preg_replace('/\s+/', ' ', $t));
}

/**
 * Find catalog skills mentioned in free text. Matches full names, aliases,
 * and close misspellings (Levenshtein distance <= 2 on words of 5+ letters).
 * @param string[] $catalog skill names
 * @return string[] matched skill names, best first
 */
function find_skills_in_text(string $text, array $catalog): array {
    $t = ' ' . normalise_text($text) . ' ';
    $found = [];
    foreach ($catalog as $name) {
        $n = normalise_text($name);
        if ($n !== '' && preg_match('/(?<![\p{L}\p{N}])' . preg_quote($n, '/') . '(?![\p{L}\p{N}])/u', $t)) $found[$name] = 3;
    }
    foreach (SKILL_ALIASES as $alias => $name) {
        if (in_array($name, $catalog, true) && preg_match('/(?<![\p{L}\p{N}])' . preg_quote($alias, '/') . '(?![\p{L}\p{N}])/u', $t)) {
            $found[$name] = max($found[$name] ?? 0, 2);
        }
    }
    if (!$found) {
        foreach (explode(' ', trim($t)) as $word) {
            if (strlen($word) < 5) continue;
            foreach ($catalog as $name) {
                foreach (explode(' ', normalise_text($name)) as $part) {
                    if (strlen($part) >= 5 && levenshtein($word, $part) <= (strlen($part) >= 8 ? 2 : 1)) $found[$name] = 1;
                }
            }
        }
    }
    arsort($found);
    return array_keys($found);
}

/** Rule-based intent classifier. Order matters: the first rule that fires wins. */
function detect_intent(string $text): string {
    $t = normalise_text($text);
    $has = fn(array $words) => (bool)array_filter($words, fn($w) => preg_match('/(?<![\p{L}])' . preg_quote($w, '/') . '/u', $t));

    if ($t === '' ) return 'empty';
    if (preg_match('/^(hi|hello|hey|hii+|namaste|good (morning|afternoon|evening)|yo)\b/u', $t)) return 'greeting';
    if ($has(['thank', 'thanks', 'thx', 'great', 'awesome'] ) && str_word_count($t) <= 4) return 'thanks';
    if ($has(['what should i learn', 'trending', 'popular', 'in demand', 'most wanted', 'demand'])) return 'trending';
    if ($has(['what should i teach', 'what can i teach'])) return 'teach_advice';
    if ($has(['who can teach', 'teach me', 'want to learn', 'learn ', 'find a teacher', 'tutor', 'mentor for', 'someone who knows', 'help me with', 'who knows', 'who teaches'])) return 'find_teacher';
    if ($has(['next session', 'upcoming', 'my sessions', 'when is my', 'schedule today', 'today'])) return 'next_session';
    if ($has(['pending', 'my requests', 'incoming', 'waiting for me', 'unanswered'])) return 'pending';
    if ($has(['match', 'suggest', 'recommend', 'who should i swap', 'swap with', 'partner'])) return 'matches';
    if ($has(['my points', 'my level', 'my rank', 'how many points', 'my score', 'my credits', 'my balance', 'how many credits', 'credit balance'])) return 'my_stats';
    foreach (FAQ as $key => [$words]) {
        if ($has($words)) return 'faq_' . $key;
    }
    if ($has(['help', 'what can you do', 'commands', 'features'])) return 'help';
    return 'unknown';
}

/* =================================================================
 *  Assistant: answering (uses the database)
 *  assistant_reply() detects the intent, then hands off to one small
 *  handler per intent (a dispatch table), so each handler stays simple.
 * ================================================================= */

const AI_DEFAULT_CHIPS = ['Who can teach me Python?', 'Suggest a swap for me', 'When is my next session?', 'How do points work?'];

/**
 * @return array{reply:string, links:array, chips:array, intent:string, source:string}
 * reply is plain text; the widget escapes it and turns line breaks into <br>.
 */
function assistant_reply(PDO $pdo, array $me, string $text): array {
    $intent  = detect_intent($text);
    $catalog = $pdo->query('SELECT name FROM skills ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    $skills  = find_skills_in_text($text, $catalog);
    // "python?" or "anyone for guitar" with no verb still means find a teacher
    if (in_array($intent, ['unknown', 'help'], true) && $skills) $intent = 'find_teacher';

    $handlers = [
        'empty' => 'ai_greeting', 'greeting' => 'ai_greeting', 'thanks' => 'ai_thanks', 'help' => 'ai_help',
        'find_teacher' => 'ai_find_teacher', 'matches' => 'ai_matches', 'next_session' => 'ai_next_session',
        'pending' => 'ai_pending', 'trending' => 'ai_trending', 'teach_advice' => 'ai_teach_advice', 'my_stats' => 'ai_my_stats',
    ];
    $ctx = ['pdo' => $pdo, 'me' => $me, 'uid' => (int)$me['id'], 'text' => $text, 'skills' => $skills, 'first' => first_name($me['name'])];
    $handler = $handlers[$intent] ?? (str_starts_with($intent, 'faq_') ? 'ai_faq' : 'ai_fallback');
    $out = $handler($ctx, $intent);
    return $out + ['links' => [], 'chips' => [], 'source' => 'builtin', 'intent' => $intent];
}

function ai_greeting(array $c): array {
    return ['reply' => "Hi {$c['first']}! I'm the SkillX Assistant. I can find people to learn from, suggest swaps, check your sessions and explain how anything on SkillX works. What would you like to do?", 'chips' => AI_DEFAULT_CHIPS];
}

function ai_thanks(array $c): array {
    return ['reply' => "Happy to help, {$c['first']}. Anything else?", 'chips' => ['Suggest a swap for me', 'What should I learn?']];
}

function ai_help(array $c): array {
    return ['reply' => "Here is what I can do:\n- Find students who teach a skill (\"who can teach me guitar?\")\n- Suggest your best swap partners\n- Tell you your next session or pending requests\n- Show trending skills and what to teach\n- Explain points, check-in codes, endorsements, the Help board and more", 'chips' => AI_DEFAULT_CHIPS];
}

function ai_find_teacher(array $c): array {
    if (!$c['skills']) {
        return ['reply' => 'Which skill do you want to learn? Try something like "who can teach me SQL?".', 'chips' => ['Who can teach me Java?', 'Who can teach me guitar?', 'What should I learn?']];
    }
    $skill = $c['skills'][0];
    $st = $c['pdo']->prepare("SELECT u.id, u.name, us.level, u.availability_days,
                                     (SELECT ROUND(AVG(rating),1) FROM reviews WHERE reviewee_id = u.id) rating,
                                     (SELECT COUNT(*) FROM endorsements en WHERE en.user_id = u.id AND en.skill_id = s.id) endorsed,
                                     EXISTS(SELECT 1 FROM user_skills w JOIN user_skills o ON o.skill_id = w.skill_id
                                            WHERE w.user_id = u.id AND w.type = 'want' AND o.user_id = ? AND o.type = 'offer') two_way
                              FROM user_skills us JOIN users u ON u.id = us.user_id JOIN skills s ON s.id = us.skill_id
                              WHERE s.name = ? AND us.type = 'offer' AND u.id <> ? AND u.status = 'active' AND u.role = 'student'
                              ORDER BY two_way DESC, endorsed DESC, FIELD(us.level,'Advanced','Intermediate','Beginner'), rating DESC LIMIT 3");
    $st->execute([$c['uid'], $skill, $c['uid']]);
    $rows = $st->fetchAll();
    if (!$rows) {
        return ['reply' => "Nobody is teaching $skill on SkillX yet. You can post it on the Help board, and everyone who adds $skill later will see it.", 'links' => [['Post on the Help board', 'board.php']]];
    }
    $mine  = days_of($c['me']['availability_days']);
    $lines = array_map(fn($r) => '- ' . ai_teacher_line($r, $mine), $rows);
    return [
        'reply' => count($rows) . ' ' . (count($rows) > 1 ? 'students teach' : 'student teaches') . " $skill:\n" . implode("\n", $lines),
        'links' => array_map(fn($r) => ['Request swap with ' . first_name($r['name']), 'request.php?to=' . $r['id']], $rows),
        'chips' => ['Suggest a swap for me', 'How do I book a session?'],
    ];
}

/** One line describing a teacher: level, rating, endorsements, two-way, shared days */
function ai_teacher_line(array $r, array $myDays): string {
    $parts = [$r['name'] . ' (' . strtolower($r['level']) . ')'];
    if ($r['rating'])   $parts[] = 'rated ' . $r['rating'];
    if ($r['endorsed']) $parts[] = 'verified by ' . $r['endorsed'] . ' peer' . ($r['endorsed'] > 1 ? 's' : '');
    if ($r['two_way'])  $parts[] = 'also wants something you teach';
    $shared = array_intersect($myDays, days_of($r['availability_days']));
    if ($shared)        $parts[] = 'both free ' . implode('/', $shared);
    return implode(', ', $parts);
}

function ai_matches(array $c): array {
    require_once __DIR__ . '/matching.php';
    $m = array_slice(find_matches($c['uid'], $c['me']['availability_days']), 0, 3, true);
    if (!$m) {
        return ['reply' => 'You have no matches yet. Add a skill you can teach and one you want to learn, and I can suggest partners.', 'links' => [['Add skills', 'skills.php']]];
    }
    $lines = array_map(fn($x) => '- ' . $x['user']['name'] . ': you teach ' . (reset($x['learn']) ?: 'something of yours') . ', you learn ' . (reset($x['teach']) ?: 'something of theirs')
        . ($x['two_way'] ? ' (two-way)' : '') . ($x['shared'] ? ', free ' . implode('/', $x['shared']) : ''), $m);
    return [
        'reply' => "Your best swaps right now:\n" . implode("\n", $lines),
        'links' => array_values(array_map(fn($x) => ['Request swap with ' . first_name($x['user']['name']), 'request.php?to=' . $x['user']['id']], $m)),
    ];
}

function ai_next_session(array $c): array {
    $st = $c['pdo']->prepare("SELECT se.scheduled_at, se.mode, se.location, IF(r.sender_id = ?, ru.name, su.name) partner
                              FROM sessions se JOIN exchange_requests r ON r.id = se.request_id
                              JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                              WHERE (r.sender_id = ? OR r.receiver_id = ?) AND se.status = 'scheduled' AND se.scheduled_at >= NOW()
                              ORDER BY se.scheduled_at LIMIT 3");
    $st->execute([$c['uid'], $c['uid'], $c['uid']]);
    $rows = $st->fetchAll();
    $reply = $rows
        ? 'Your next session' . (count($rows) > 1 ? 's' : '') . ":\n" . implode("\n", array_map(fn($r) =>
            '- ' . date('D j M, g:i A', strtotime($r['scheduled_at'])) . ' with ' . $r['partner'] . ', ' . ($r['mode'] === 'Online' ? 'online' : $r['location']), $rows))
        : 'You have no sessions booked. Once a swap is accepted you can book one from the Sessions page.';
    return ['reply' => $reply, 'links' => [['Open Sessions', 'sessions.php']]];
}

function ai_pending(array $c): array {
    $st = $c['pdo']->prepare("SELECT u.name, COALESCE(so.name, 'Credits') offer, sw.name want FROM exchange_requests r JOIN users u ON u.id = r.sender_id
                              LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                              WHERE r.receiver_id = ? AND r.status = 'pending' ORDER BY r.created_at DESC LIMIT 5");
    $st->execute([$c['uid']]);
    $rows = $st->fetchAll();
    $reply = $rows
        ? count($rows) . ' request' . (count($rows) > 1 ? 's are' : ' is') . " waiting for you:\n" . implode("\n", array_map(fn($r) => '- ' . $r['name'] . ' offers ' . $r['offer'] . ' for your ' . $r['want'], $rows))
        : 'No requests are waiting for you.';
    return ['reply' => $reply, 'links' => [['Open Swaps', 'requests.php']]];
}

function ai_trending(array $c): array {
    $rows = $c['pdo']->query("SELECT s.name, SUM(us.type='want') learners, SUM(us.type='offer') teachers FROM skills s
                              JOIN user_skills us ON us.skill_id = s.id GROUP BY s.id
                              ORDER BY SUM(us.type='want') DESC, SUM(us.type='offer') DESC LIMIT 5")->fetchAll();
    return [
        'reply' => "Most wanted skills on SkillX:\n" . implode("\n", array_map(fn($r) => '- ' . $r['name'] . ': ' . $r['learners'] . ' want it, ' . $r['teachers'] . ' teach it', $rows)),
        'links' => [['See the leaderboard', 'leaderboard.php']],
    ];
}

function ai_teach_advice(array $c): array {
    $rows = $c['pdo']->query("SELECT s.name, SUM(us.type='want') - SUM(us.type='offer') gap FROM skills s
                              JOIN user_skills us ON us.skill_id = s.id GROUP BY s.id HAVING SUM(us.type='want') > 0
                              ORDER BY gap DESC LIMIT 4")->fetchAll();
    return [
        'reply' => "These skills have more learners than teachers, so teaching one gets you requests fast:\n" . implode("\n", array_map(fn($r) => '- ' . $r['name'], $rows)),
        'links' => [['Add a skill you teach', 'skills.php']],
    ];
}

function ai_my_stats(array $c): array {
    $pts = user_points($c['uid']);
    $lv  = level_info($pts);
    $r   = user_rating($c['uid']);
    $rel = reliability($c['uid']);
    $reply = "You have $pts points, which makes you a " . $lv['name'] . '.';
    if ($lv['next'])   $reply .= ' ' . $lv['need'] . ' more to reach ' . $lv['next'] . '.';
    if ($r['cnt'])     $reply .= " Your rating is {$r['avg']} from {$r['cnt']} review" . ($r['cnt'] > 1 ? 's' : '') . '.';
    if ($rel !== null) $reply .= " Reliability: $rel%.";
    $cr = credit_summary($c['uid']);
    $reply .= " Credits: {$cr['balance']} available" . ($cr['held'] ? ", {$cr['held']} held for booked lessons" : '') . ($cr['earned'] ? ", {$cr['earned']} earned by teaching" : '') . '.';
    return ['reply' => $reply, 'links' => [['Open Credits', 'credits.php'], ['See the leaderboard', 'leaderboard.php']]];
}

function ai_faq(array $c, string $intent): array {
    [, $answer, $label, $link] = FAQ[substr($intent, 4)];
    return ['reply' => $answer, 'links' => $link ? [[$label, $link]] : []];
}

/** Unknown question: try Gemini with SkillX context, otherwise suggest what the assistant can do */
function ai_fallback(array $c): array {
    $ai = gemini_ask(
        "Student question: \"{$c['text']}\"\nTheir skills to teach and learn are on SkillX. Answer in under 90 words.",
        'You are the SkillX Assistant, a helper inside a university peer skill-exchange website (students swap teaching sessions; '
        . 'features: matches, swap requests, sessions with check-in codes, chat, reviews, points, endorsements, help board). '
        . 'Be friendly, practical and brief. Never invent data about specific users.'
    );
    if ($ai !== null) return ['reply' => $ai, 'source' => 'gemini'];
    return ['reply' => "I'm not sure about that one. I can find teachers for a skill, suggest swaps, check your sessions and requests, or explain how SkillX works.", 'chips' => AI_DEFAULT_CHIPS];
}
