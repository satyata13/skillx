<?php
// Left-hand panel shared by login and register
$swap = $pdo->query("SELECT su.name sender, ru.name receiver, COALESCE(so.name, 'Credits') offer, sw.name want, rv.comment
                     FROM exchange_requests r
                     JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     LEFT JOIN reviews rv ON rv.request_id = r.id
                     WHERE r.status = 'completed' AND rv.comment IS NOT NULL
                     ORDER BY rv.rating DESC, r.updated_at DESC LIMIT 1")->fetch();
?>
<aside class="auth-aside">
    <a class="brand on-dark" href="<?= base_url('index.php') ?>"><?= logo_mark(32) ?><span>SkillX</span></a>
    <?php if ($swap): ?>
    <figure class="auth-quote">
        <?= ticket($swap['offer'], $swap['want'], first_name($swap['sender']) . ' taught', first_name($swap['receiver']) . ' taught') ?>
        <blockquote>"<?= e($swap['comment']) ?>"</blockquote>
    </figure>
    <?php endif; ?>
    <p class="auth-aside-foot">Free for every student. No tutors, no fees.</p>
</aside>
