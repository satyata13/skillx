<?php
/**
 * Small JSON API used by assets/js/main.js
 *   GET  ?action=search&q=      live search (skills + students)
 *   GET  ?action=notifications  latest notifications for the bell
 *   POST action=notifications_read
 *   POST action=bookmark&target=ID   toggle a saved student
 */
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
$uid = (int)$me['id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'search':
        $q = trim($_GET['q'] ?? '');
        if (mb_strlen($q) < 2) json_out(['skills' => [], 'students' => []]);
        $like = '%' . $q . '%';
        $st = $pdo->prepare("SELECT s.name, COUNT(us.id) teachers FROM skills s
                             LEFT JOIN user_skills us ON us.skill_id = s.id AND us.type = 'offer'
                             WHERE s.name LIKE ? GROUP BY s.id ORDER BY teachers DESC, s.name LIMIT 5");
        $st->execute([$like]);
        $skills = $st->fetchAll();
        $st = $pdo->prepare("SELECT id, name, department, avatar FROM users
                             WHERE role = 'student' AND status = 'active' AND id <> ? AND name LIKE ? ORDER BY name LIMIT 5");
        $st->execute([$uid, $like]);
        $students = array_map(fn($u) => [
            'name' => $u['name'], 'department' => $u['department'],
            'url' => base_url('profile.php?id=' . $u['id']), 'avatar' => avatar($u['name'], 'sm', $u['avatar']),
        ], $st->fetchAll());
        json_out([
            'skills' => array_map(fn($s) => ['name' => $s['name'], 'teachers' => (int)$s['teachers'], 'url' => base_url('browse.php?q=' . rawurlencode($s['name']))], $skills),
            'students' => $students,
        ]);

    case 'notifications':
        $st = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 8');
        $st->execute([$uid]);
        json_out(array_map(fn($n) => [
            'message' => $n['message'], 'url' => base_url($n['link'] ?: 'notifications.php'),
            'time' => time_ago($n['created_at']), 'unread' => !$n['is_read'],
            'icon' => icon(notif_icon($n['type']), 16), 'type' => $n['type'],
        ], $st->fetchAll()));

    case 'notifications_read':
        verify_csrf();
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        json_out(['ok' => true]);

    case 'bookmark':
        verify_csrf();
        $target = (int)($_POST['target'] ?? 0);
        $chk = $pdo->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'student'");
        $chk->execute([$target]);
        if ($target === $uid || !$chk->fetch()) json_out(['error' => 'Unknown student'], 400);
        $del = $pdo->prepare('DELETE FROM bookmarks WHERE user_id = ? AND target_id = ?');
        $del->execute([$uid, $target]);
        if ($del->rowCount()) json_out(['saved' => false]);
        $pdo->prepare('INSERT INTO bookmarks (user_id, target_id) VALUES (?, ?)')->execute([$uid, $target]);
        json_out(['saved' => true]);
}
json_out(['error' => 'Unknown action'], 400);
