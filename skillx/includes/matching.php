<?php
/**
 * MATCHING ENGINE
 * For the current user U:
 *   A = students who OFFER a skill U WANTS      (they can teach U)
 *   B = students who WANT a skill U OFFERS      (they want to learn from U)
 *   In A and B  -> two-way match, in one only -> one-way match
 * Score = 10 x two-way + number of overlapping skills + 2 x shared free days
 */
function find_matches(int $uid, ?string $myDays = null): array {
    global $pdo;
    $sql = "SELECT them.user_id, s.id skill_id, s.name
            FROM user_skills mine
            JOIN user_skills them ON them.skill_id = mine.skill_id AND them.type = :themType
            JOIN skills s ON s.id = mine.skill_id
            JOIN users u ON u.id = them.user_id
            WHERE mine.user_id = :uid AND mine.type = :mineType
              AND them.user_id <> :uid2 AND u.status = 'active' AND u.role = 'student'";
    $st = $pdo->prepare($sql);

    $st->execute([':themType' => 'offer', ':uid' => $uid, ':mineType' => 'want', ':uid2' => $uid]);
    $canTeachMe = $st->fetchAll();
    $st->execute([':themType' => 'want', ':uid' => $uid, ':mineType' => 'offer', ':uid2' => $uid]);
    $wantFromMe = $st->fetchAll();

    $m = [];
    foreach ($canTeachMe as $r) $m[$r['user_id']]['teach'][$r['skill_id']] = $r['name'];
    foreach ($wantFromMe as $r) $m[$r['user_id']]['learn'][$r['skill_id']] = $r['name'];
    if (!$m) return [];

    $ids = array_keys($m);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $pdo->prepare("SELECT id, name, department, year, avatar, availability_days, availability_time FROM users WHERE id IN ($in)");
    $st->execute($ids);
    $mine = days_of($myDays);
    $result = [];
    foreach ($st->fetchAll() as $u) {
        $teach  = $m[$u['id']]['teach'] ?? [];
        $learn  = $m[$u['id']]['learn'] ?? [];
        $twoWay = $teach && $learn;
        $shared = array_values(array_intersect($mine, days_of($u['availability_days'])));
        $result[$u['id']] = [
            'user' => $u, 'teach' => $teach, 'learn' => $learn, 'two_way' => $twoWay, 'shared' => $shared,
            'score' => ($twoWay ? 10 : 0) + count($teach) + count($learn) + 2 * count($shared),
        ];
    }
    // Students missing from the second query (deleted in between) are simply left out
    uasort($result, fn($a, $b) => $b['score'] <=> $a['score']);
    return $result;
}
