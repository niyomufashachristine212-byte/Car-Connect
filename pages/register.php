<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$next = safe_next((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
$loggedInUser = current_user();
if ($loggedInUser) {
    redirect(post_auth_url($loggedInUser, $next));
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => (($_GET['role'] ?? '') === 'owner') ? 'owner' : 'renter'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['email']     = trim((string) ($_POST['email'] ?? ''));
    $old['phone']     = trim((string) ($_POST['phone'] ?? ''));
    $old['role']      = ($_POST['role'] ?? '') === 'owner' ? 'owner' : 'renter'; // admins are never self-registered
    $pass  = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');

    if (!csrf_check()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 120) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
        $errors[] = 'Please enter a valid e-mail address.';
    }
    if (!preg_match('/^\+?[0-9 ]{9,15}$/', $old['phone'])) {
        $errors[] = 'Please enter a valid phone number, e.g. +250 788 123 456.';
    }
    if (strlen($pass) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'Passwords do not match.';
    }
    if (($_POST['agree'] ?? '') !== '1') {
        $errors[] = 'Please accept the terms and conditions and the privacy policy.';
    }
    if (!$errors && db_one('SELECT id FROM users WHERE email = ?', 's', [$old['email']])) {
        $errors[] = 'An account with this e-mail already exists.';
    }

    if (!$errors) {
        // Owners must be approved by an admin before they can list cars.
        $status = $old['role'] === 'owner' ? 'pending' : 'active';
        $uid = db_exec(
            'INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?,?,?,?,?,?)',
            'ssssss',
            [$old['full_name'], $old['email'], $old['phone'], password_hash($pass, PASSWORD_DEFAULT), $old['role'], $status]
        );
        if ($old['role'] === 'owner') {
            db_exec('INSERT INTO owner_profiles (user_id) VALUES (?)', 'i', [$uid]);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $uid;
        flash_set('success', $old['role'] === 'owner'
            ? 'Account created! An admin will review your owner profile before you can list cars.'
            : 'Account created. Welcome to Car Connect!');
        redirect(post_auth_url(['role' => $old['role']], $next));
    }
}

$page_title = 'Create account';
require __DIR__ . '/../include/header.php';
?>
<div class="container auth">
    <div class="auth-card">
        <h1>Create your account</h1>
        <p>Rent a car or list yours — it only takes a minute.</p>

        <?php foreach ($errors as $er): ?><div class="flash flash-error" style="margin-top:12px"><?= e($er) ?></div><?php endforeach; ?>

        <form class="form" method="post" action="<?= e(url('pages/register.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="seg">
                <label><input type="radio" name="role" value="renter" <?= $old['role'] === 'renter' ? 'checked' : '' ?>><span>I want to rent</span></label>
                <label><input type="radio" name="role" value="owner" <?= $old['role'] === 'owner' ? 'checked' : '' ?>><span>I own a car</span></label>
            </div>
            <label>Full name
                <input type="text" name="full_name" value="<?= e($old['full_name']) ?>" required autocomplete="name">
            </label>
            <div class="row-2">
                <label>E-mail
                    <input type="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email">
                </label>
                <label>Phone
                    <input type="tel" name="phone" value="<?= e($old['phone']) ?>" placeholder="+250 788 123 456" required autocomplete="tel">
                </label>
            </div>
            <div class="row-2">
                <label>Password
                    <input type="password" name="password" minlength="8" required autocomplete="new-password">
                </label>
                <label>Confirm password
                    <input type="password" name="password2" minlength="8" required autocomplete="new-password">
                </label>
            </div>
            <label class="check">
                <input type="checkbox" name="agree" value="1" required>
                <span>I am 18 or older and I agree to the <a href="<?= e(url('pages/terms.php')) ?>" target="_blank">terms and conditions</a> and the <a href="<?= e(url('pages/privacy.php')) ?>" target="_blank">privacy policy</a>.</span>
            </label>
            <button class="btn btn-dark btn-lg btn-block" type="submit">Create account</button>
        </form>
        <p class="auth-foot">Already registered? <a href="<?= e(url('pages/login.php' . ($next !== '' ? '?next=' . urlencode($next) : '')) ) ?>">Log in</a></p>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
