<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$next = safe_next((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
$loggedInUser = current_user();
if ($loggedInUser) {
    redirect($next !== '' ? $next : dashboard_url($loggedInUser));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $pass  = (string) ($_POST['password'] ?? '');

    if (!csrf_check()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $u = db_one('SELECT id, password_hash, role, status FROM users WHERE email = ?', 's', [$email]);
        // Same message for unknown e-mail and wrong password (no account enumeration).
        if ($u === null || !password_verify($pass, $u['password_hash'])) {
            $error = 'Incorrect e-mail or password.';
        } elseif ($u['status'] === 'suspended') {
            $error = 'This account has been suspended. Please contact support.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $u['id'];
            if ($u['role'] === 'owner' && $u['status'] === 'pending') {
                flash_set('info', 'Welcome! Your owner account is awaiting admin approval — you can list cars once approved.');
            } else {
                flash_set('success', 'Welcome back!');
            }
            redirect($next !== '' ? $next : dashboard_url($u));
        }
    }
}

$page_title = 'Log in';
require __DIR__ . '/../include/header.php';
?>
<div class="container auth">
    <div class="auth-card">
        <h1>Welcome back</h1>
        <p>Log in to book cars or manage your listings.</p>

        <?php if ($error): ?><div class="flash flash-error" style="margin-top:18px"><?= e($error) ?></div><?php endif; ?>

        <form class="form" method="post" action="<?= e(url('pages/login.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <label>E-mail
                <input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="email">
            </label>
            <label>Password
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn btn-dark btn-lg btn-block" type="submit">Log in</button>
        </form>
        <p class="auth-foot">New to Car Connect? <a href="<?= e(url('pages/register.php' . ($next !== '' ? '?next=' . urlencode($next) : ''))) ?>">Create an account</a></p>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
