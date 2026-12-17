<?php
// ---------------------------------------------------------------
// SkillX shared helpers: session, auth guards, CSRF, flash,
// escaping, icons, notifications, points, profile completeness
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

const APP_NAME = 'SkillX';
const DAYS     = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const LEVELS   = ['Beginner', 'Intermediate', 'Advanced'];

/** URL path inside the app, works whatever folder the app sits in. */
function base_url(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        $root   = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $script = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']));
        $rel    = substr($script, strlen($root));
        $base   = rtrim(substr($_SERVER['SCRIPT_NAME'], 0, -strlen($rel)), '/');
    }
    return $base . '/' . ltrim($path, '/');
}

function e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header('Location: ' . base_url($path));
    exit;
}

function is_ajax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']);
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/* ---------- Icons (inline SVG, Lucide set) ---------- */
function icon(string $name, int $size = 18, string $class = ''): string {
    static $icons = null;
    if ($icons === null) $icons = require __DIR__ . '/icons.php';
    $paths = $icons[$name] ?? $icons['circle-check'];
    return '<svg class="icon ' . $class . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
}

/** The SkillX mark: a cobalt stroke (teach) crossing a marigold stroke (learn). */
function logo_mark(int $size = 28): string {
    return '<svg class="logo-mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 32 32" aria-hidden="true">'
         . '<rect width="32" height="32" rx="9" fill="var(--ink)"/>'
         . '<path d="M9 9 L23 23" stroke="var(--teach-bright)" stroke-width="4.2" stroke-linecap="round"/>'
         . '<path d="M23 9 L9 23" stroke="var(--learn)" stroke-width="4.2" stroke-linecap="round"/>'
         . '</svg>';
}

/* ---------- Flash messages (rendered as toasts) ---------- */
function flash(string $type, string $msg): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}
function get_flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? ''))) {
        if (is_ajax()) json_out(['error' => 'Invalid form token'], 403);
        http_response_code(403);
        die('This form has expired. Go back, refresh the page and try again.');
    }
}

/* ---------- Auth ---------- */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}
function current_user(bool $refresh = false): ?array {
    global $pdo;
    static $user = null;
    if (($user === null || $refresh) && is_logged_in()) {
        $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$_SESSION['user_id']]);
        $user = $st->fetch() ?: null;
    }
    return $user;
}
function require_login(): array {
    $u = current_user();
    if (!$u) {
        if (is_ajax()) json_out(['error' => 'Not logged in'], 401);
        flash('error', 'Log in to continue.');
        redirect('login.php');
    }
    if ($u['status'] === 'blocked') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Your account has been blocked by the admin.');
        redirect('login.php');
    }
    return $u;
}
function require_student(): array {
    $u = require_login();
    if ($u['role'] === 'admin') redirect('admin/index.php');
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') {
        flash('error', 'That page is for admins only.');
        redirect('dashboard.php');
    }
    return $u;
}

/* ---------- Avatars ---------- */
function avatar(string $name, string $size = '', ?string $photo = null): string {
    if ($photo && is_file(__DIR__ . '/../uploads/avatars/' . basename($photo))) {
        return '<img class="avatar ' . $size . '" src="' . base_url('uploads/avatars/' . e(basename($photo))) . '" alt="">';
    }
    $parts = preg_split('/\s+/', trim($name));
    $ini = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1)) ?: '?';
    $hue = crc32($name) % 360;
    return '<span class="avatar ' . $size . '" style="--h:' . $hue . '" aria-hidden="true">' . e($ini) . '</span>';
}

/* ---------- Notifications ---------- */
function notify(int $userId, string $type, string $message, string $link = ''): void {
    global $pdo;
    $pdo->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?,?,?,?)')
        ->execute([$userId, $type, mb_substr($message, 0, 255), $link]);
}
function unread_notifications(int $userId): int {
    global $pdo;
    $st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}
function notif_icon(string $type): string {
    return [
        'request' => 'arrow-left-right', 'accepted' => 'circle-check', 'declined' => 'x',
        'session' => 'calendar', 'completed' => 'award', 'review' => 'star', 'system' => 'bell', 'credits' => 'coins',
    ][$type] ?? 'bell';
}

/* ---------- Counters used in the shell ---------- */
function unread_count(int $userId): int {
    global $pdo;
    $st = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}
function pending_requests_count(int $userId): int {
    global $pdo;
    $st = $pdo->prepare("SELECT COUNT(*) FROM exchange_requests WHERE receiver_id = ? AND status = 'pending'");
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

/* ---------- Ratings ---------- */
function user_rating(int $userId): array {
    global $pdo;
    $st = $pdo->prepare('SELECT ROUND(AVG(rating),1) avg, COUNT(*) cnt FROM reviews WHERE reviewee_id = ?');
    $st->execute([$userId]);
    $r = $st->fetch();
    return ['avg' => (float)($r['avg'] ?? 0), 'cnt' => (int)$r['cnt']];
}
function stars(float $avg, int $size = 14): string {
    $out = '<span class="stars" title="' . $avg . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= icon('star', $size, $i <= round($avg) ? 'on' : 'off');
    }
    return $out . '</span>';
}

/* ---------- Points & levels (gamification) ----------
 * 50 per completed exchange, 20 per completed session attended,
 * 10 x every star received in reviews.                          */
function points_sql(): string {
    return "(
        50 * (SELECT COUNT(*) FROM exchange_requests x WHERE (x.sender_id = u.id OR x.receiver_id = u.id) AND x.status = 'completed')
      + 20 * (SELECT COUNT(*) FROM sessions se JOIN exchange_requests x ON x.id = se.request_id
              WHERE (x.sender_id = u.id OR x.receiver_id = u.id) AND se.status = 'completed')
      + 10 * (SELECT COALESCE(SUM(rating),0) FROM reviews rv WHERE rv.reviewee_id = u.id)
    )";
}
function user_points(int $userId): int {
    global $pdo;
    $st = $pdo->prepare('SELECT ' . points_sql() . ' FROM users u WHERE u.id = ?');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}
const LEVELS_BY_POINTS = [0 => 'Newcomer', 100 => 'Learner', 250 => 'Mentor', 500 => 'Expert', 900 => 'Legend'];

function level_info(int $points): array {
    $points = max(0, $points);
    $floors = array_keys(LEVELS_BY_POINTS);
    $i = 0;
    while ($i + 1 < count($floors) && $points >= $floors[$i + 1]) $i++;
    $from = $floors[$i];
    $to   = $floors[$i + 1] ?? null;
    $span = $to === null ? 0 : $to - $from;          // points needed to cross this level
    return [
        'name'     => LEVELS_BY_POINTS[$from],
        'next'     => $to === null ? null : LEVELS_BY_POINTS[$to],
        'need'     => $to === null ? 0 : $to - $points,
        'progress' => $span > 0 ? (int)round(($points - $from) / $span * 100) : 100,
    ];
}

/* ---------- Reliability ----------
 * Share of a student's past sessions that were completed (checked in),
 * out of completed + cancelled + missed (scheduled but never checked in).
 * Returns null when there is no history yet.                     */
function reliability(int $userId): ?int {
    global $pdo;
    $st = $pdo->prepare("SELECT SUM(se.status = 'completed') done,
                                SUM(se.status = 'cancelled' OR (se.status = 'scheduled' AND se.scheduled_at < NOW() - INTERVAL 1 DAY)) missed
                         FROM sessions se JOIN exchange_requests r ON r.id = se.request_id
                         WHERE r.sender_id = ? OR r.receiver_id = ?");
    $st->execute([$userId, $userId]);
    $r = $st->fetch();
    $total = (int)$r['done'] + (int)$r['missed'];
    return $total ? (int)round($r['done'] / $total * 100) : null;
}

/** skill_id => number of peer endorsements for one student */
function endorsement_counts(int $userId): array {
    global $pdo;
    $st = $pdo->prepare('SELECT skill_id, COUNT(*) c FROM endorsements WHERE user_id = ? GROUP BY skill_id');
    $st->execute([$userId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_KEY_PAIR));
}

function new_checkin_code(): string {
    return str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
}

/* ---------- Profile completeness ---------- */
function profile_completeness(array $u): array {
    global $pdo;
    $st = $pdo->prepare("SELECT SUM(type='offer') o, SUM(type='want') w FROM user_skills WHERE user_id = ?");
    $st->execute([$u['id']]);
    $s = $st->fetch();
    $checks = [
        ['Add a profile photo',            !empty($u['avatar']),            'profile.php#edit'],
        ['Write a short bio',              trim((string)$u['bio']) !== '',  'profile.php#edit'],
        ['Add a skill you can teach',      (int)$s['o'] > 0,                'skills.php'],
        ['Add a skill you want to learn',  (int)$s['w'] > 0,                'skills.php'],
        ['Set the days you are free',      !empty($u['availability_days']), 'profile.php#edit'],
        ['Link LinkedIn or GitHub',        !empty($u['linkedin']) || !empty($u['github']), 'profile.php#edit'],
    ];
    $done = count(array_filter($checks, fn($c) => $c[1]));
    return ['pct' => (int)round($done / count($checks) * 100), 'missing' => array_values(array_filter($checks, fn($c) => !$c[1]))];
}

/* ---------- Availability ---------- */
function days_of(?string $csv): array {
    return array_values(array_intersect(DAYS, array_filter(explode(',', (string)$csv))));
}
function day_chips(?string $csv, array $highlight = []): string {
    $have = days_of($csv);
    $label = $have ? 'Free on ' . implode(', ', $have) . ($highlight ? '. Shared: ' . (implode(', ', array_intersect($have, $highlight)) ?: 'none') : '') : 'No free days set';
    $out = '<span class="days" role="img" aria-label="' . e($label) . '">';
    foreach (DAYS as $d) {
        $cls = in_array($d, $have) ? (in_array($d, $highlight) ? 'on both' : 'on') : '';
        $out .= '<span class="day ' . $cls . '">' . substr($d, 0, 2) . '</span>';
    }
    return $out . '</span>';
}

/* ---------- Misc ---------- */
function status_badge(string $status): string {
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function all_skills(): array {
    global $pdo;
    return $pdo->query('SELECT s.id, s.name, c.name AS category
                        FROM skills s JOIN categories c ON c.id = s.category_id
                        ORDER BY c.name, s.name')->fetchAll();
}

function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' h ago';
    if ($diff < 172800) return 'yesterday';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('j M Y', strtotime($datetime));
}

function first_name(string $name): string {
    return explode(' ', trim($name))[0];
}

/** "Add to Google Calendar" link for a session. */
function gcal_link(string $title, string $start, int $minutes, string $where, string $details = ''): string {
    $s = new DateTime($start);
    $e = (clone $s)->modify("+$minutes minutes");
    $s->setTimezone(new DateTimeZone('UTC'));
    $e->setTimezone(new DateTimeZone('UTC'));
    return 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $title,
        'dates' => $s->format('Ymd\THis\Z') . '/' . $e->format('Ymd\THis\Z'),
        'location' => $where, 'details' => $details,
    ]);
}

/** Simple pager. Returns [offset, html]. */
function paginate(int $total, int $perPage, int $page, array $query): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = max(1, min($page, $pages));
    $html  = '';
    if ($pages > 1) {
        $html .= '<nav class="pager" aria-label="Pages">';
        for ($p = 1; $p <= $pages; $p++) {
            $q = http_build_query(array_merge($query, ['page' => $p]));
            $html .= $p === $page ? '<span aria-current="page">' . $p . '</span>' : '<a href="?' . e($q) . '">' . $p . '</a>';
        }
        $html .= '</nav>';
    }
    return [($page - 1) * $perPage, $html];
}

/** A swap "ticket": the visual motif of SkillX. */
function ticket(string $teach, string $learn, string $teachLabel = 'You teach', string $learnLabel = 'You learn', string $extra = ''): string {
    return '<div class="ticket ' . $extra . '">'
         . '<div class="ticket-half teach"><small>' . e($teachLabel) . '</small><strong>' . e($teach) . '</strong></div>'
         . '<div class="ticket-cut" aria-hidden="true">' . icon('arrow-left-right', 16) . '</div>'
         . '<div class="ticket-half learn"><small>' . e($learnLabel) . '</small><strong>' . e($learn) . '</strong></div>'
         . '</div>';
}

require_once __DIR__ . '/credits.php';
