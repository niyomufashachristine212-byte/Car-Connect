<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$messages = db_all('SELECT id, user_id, name, email, subject, message, is_read, created_at FROM contact_messages ORDER BY is_read, created_at DESC LIMIT 300');

$adminTitle = 'Messages';
$adminActivePage = 'messages';
$here = 'admin/messages.php';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">SUPPORT</p>
        <h2>Contact messages</h2>
        <p>Questions and complaints sent from the contact page. Reply by e-mail.</p>
    </div>
</section>

<?php if ($messages): ?>
    <div class="admin-messages">
        <?php foreach ($messages as $m): ?>
            <article class="owner-panel admin-message <?= (int) $m['is_read'] === 0 ? 'is-unread' : '' ?>">
                <div class="owner-panel-heading">
                    <div>
                        <h2><?= e($m['subject']) ?></h2>
                        <p><?= e($m['name']) ?> · <a class="owner-table-link" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['subject']) ?>"><?= e($m['email']) ?></a> · <?= e(date('j M Y H:i', strtotime($m['created_at']))) ?><?= $m['user_id'] ? ' · registered user' : '' ?></p>
                    </div>
                    <?= admin_button('message_toggle', (int) $m['id'], $here, (int) $m['is_read'] === 0 ? 'Mark as read' : 'Mark as unread') ?>
                </div>
                <p class="admin-message-body"><?= nl2br(e($m['message'])) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="owner-panel owner-empty-table"><span><?= icon('envelope') ?></span><b>No messages yet</b></section>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
