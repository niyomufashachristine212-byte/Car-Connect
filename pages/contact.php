<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = current_user();
$bookingRef = max(0, (int) ($_GET['booking'] ?? 0));
$old = [
    'name' => (string) ($user['full_name'] ?? ''),
    'email' => (string) ($user['email'] ?? ''),
    'subject' => $bookingRef > 0 ? 'Help with booking #' . $bookingRef : '',
    'message' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_value) {
        $old[$key] = trim((string) (is_scalar($_POST[$key] ?? null) ? $_POST[$key] : ''));
    }
    if (!csrf_check()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (trim((string) ($_POST['website'] ?? '')) !== '') { // honeypot field for bots
        $errors[] = 'Your message could not be sent.';
    }
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 120) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
        $errors[] = 'Please enter a valid e-mail address.';
    }
    if (mb_strlen($old['subject']) < 3 || mb_strlen($old['subject']) > 150) {
        $errors[] = 'Please enter a subject (3 to 150 characters).';
    }
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 5000) {
        $errors[] = 'Please write a message of 10 to 5,000 characters.';
    }
    $recent = db_one(
        'SELECT COUNT(*) AS n FROM contact_messages WHERE email = ? AND created_at > NOW() - INTERVAL 10 MINUTE',
        's',
        [$old['email']]
    );
    if ((int) ($recent['n'] ?? 0) >= 3) {
        $errors[] = 'You have sent several messages in a short time. Please wait a few minutes.';
    }

    if (!$errors) {
        db_exec(
            'INSERT INTO contact_messages (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)',
            'issss',
            [$user ? (int) $user['id'] : null, $old['name'], $old['email'], $old['subject'], $old['message']]
        );
        notify_admins('message', 'New message: ' . $old['subject'], $old['name'] . ' (' . $old['email'] . ')', 'admin/messages.php');
        flash_set('success', 'Thank you! Your message was sent. We usually reply within one business day.');
        redirect('pages/contact.php');
    }
}

$page_title = 'Contact us';
require __DIR__ . '/../include/header.php';
?>
<div class="container legal">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / Contact</div>
    <div class="detail">
        <div class="panel legal-body">
            <h1>Contact us</h1>
            <p>Questions about a booking, a refund, a listing or your account? Send us a message.</p>
            <?php foreach ($errors as $er): ?><div class="flash flash-error" style="margin-top:12px"><?= e($er) ?></div><?php endforeach; ?>
            <form class="form" method="post" action="<?= e(url('pages/contact.php')) ?>">
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="row-2">
                    <label>Your name<input type="text" name="name" value="<?= e($old['name']) ?>" maxlength="120" required autocomplete="name"></label>
                    <label>E-mail<input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="190" required autocomplete="email"></label>
                </div>
                <label>Subject<input type="text" name="subject" value="<?= e($old['subject']) ?>" maxlength="150" required></label>
                <label>Message<textarea name="message" rows="6" maxlength="5000" required><?= e($old['message']) ?></textarea></label>
                <button class="btn btn-dark btn-lg" type="submit">Send message</button>
            </form>
        </div>
        <aside class="panel stack-sm">
            <h2>Other ways to reach us</h2>
            <p class="with-ico"><?= icon('phone') ?> <a href="tel:<?= e(str_replace(' ', '', SUPPORT_PHONE)) ?>"><?= e(SUPPORT_PHONE) ?></a></p>
            <p class="with-ico"><?= icon('envelope') ?> <a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a></p>
            <p class="with-ico"><?= icon('map-pin') ?> KG 7 Ave, Kigali, Rwanda</p>
            <p class="muted">Monday to Saturday, 8:00–18:00. For an accident or breakdown during a rental, call us.</p>
            <p><a href="<?= e(url('pages/faq.php')) ?>">Read the FAQ</a></p>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
