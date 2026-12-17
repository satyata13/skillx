<?php $shell = $shell ?? 'public'; ?>
<?php if ($shell === 'app' && !empty($me)): ?>
        </main>
    </div>
</div>
<?php if ($me['role'] !== 'admin'): ?>
<!-- SkillX Assistant -->
<button class="ai-fab" data-ai-open aria-label="Open SkillX Assistant" aria-expanded="false"><?= icon('bot', 24) ?></button>
<section class="ai-panel" data-ai-panel role="dialog" aria-label="SkillX Assistant" hidden>
    <header class="ai-head">
        <span class="ai-avatar"><?= icon('bot', 20) ?></span>
        <div class="grow"><strong>SkillX Assistant</strong><small><?php require_once __DIR__ . '/ai.php'; echo ai_online() ? 'Built-in answers plus Gemini AI' : 'Answers from live SkillX data'; ?></small></div>
        <button class="icon-btn" data-ai-close aria-label="Close assistant"><?= icon('x', 18) ?></button>
    </header>
    <div class="ai-body" data-ai-body aria-live="polite"></div>
    <form class="ai-form" data-ai-form>
        <input type="text" name="message" maxlength="500" autocomplete="off" placeholder="Ask about skills, swaps or sessions" aria-label="Message the assistant">
        <button class="btn btn-primary" aria-label="Send"><?= icon('send', 17) ?></button>
    </form>
</section>
<?php endif; ?>
<?php elseif ($shell === 'auth'): ?>
</main>
<?php else: ?>
</main>
<footer class="public-foot">
    <div class="wrap public-inner">
        <span class="brand small"><?= logo_mark(22) ?><span>SkillX</span></span>
        <span>Student skill exchange for Manipal University Jaipur. Software Engineering lab project, <?= date('Y') ?>.</span>
    </div>
</footer>
<?php endif; ?>
<script>window.SKILLX = { base: <?= json_encode(rtrim(base_url(''), '/')) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
<script src="<?= base_url('assets/js/main.js') ?>"></script>
</body>
</html>
