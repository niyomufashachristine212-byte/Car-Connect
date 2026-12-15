<?php
declare(strict_types=1);

require_once __DIR__ . '/../owner/_helpers.php';

$next = safe_next((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
$loggedInUser = current_user();
if ($loggedInUser) {
    redirect(post_auth_url($loggedInUser, $next));
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => (($_GET['role'] ?? '') === 'owner') ? 'owner' : 'renter'];
$kyc = owner_kyc_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['email']     = trim((string) ($_POST['email'] ?? ''));
    $old['phone']     = trim((string) ($_POST['phone'] ?? ''));
    $old['role']      = ($_POST['role'] ?? '') === 'owner' ? 'owner' : 'renter'; // admins are never self-registered
    $pass  = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');
    $isOwner = $old['role'] === 'owner';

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
    if ($isOwner) {
        $kyc = owner_kyc_from_post($kyc);
        $errors = array_merge($errors, owner_validate_kyc($kyc));
        if (($_POST['kyc_confirm'] ?? '') !== '1') {
            $errors[] = 'Confirm that your identity details are true and belong to you.';
        }
        foreach (owner_kyc_image_fields($kyc['id_type']) as $field => $label) {
            if ((int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                $errors[] = 'Upload a photo of the ' . $label . '.';
            }
        }
    }
    if (!$errors && db_one('SELECT id FROM users WHERE email = ?', 's', [$old['email']])) {
        $errors[] = 'An account with this e-mail already exists.';
    }
    if (!$errors && $isOwner && db_one('SELECT user_id FROM owner_profiles WHERE id_type = ? AND national_id = ?', 'ss', [$kyc['id_type'], $kyc['national_id']])) {
        $errors[] = 'An owner account with this ID number already exists. Please contact support.';
    }

    $uploads = [];
    if (!$errors && $isOwner) {
        try {
            foreach (owner_kyc_image_fields($kyc['id_type']) as $field => $_label) {
                $uploads[$field] = owner_profile_store_image($_FILES[$field] ?? [], owner_private_document_directory(), true);
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $errors[] = 'An identity photo could not be processed. Please try again.';
        }
        if ($errors) {
            owner_kyc_discard($uploads);
        }
    }

    if (!$errors) {
        // Owners must be approved by an admin before they can publish cars.
        $status = $isOwner ? 'pending' : 'active';
        mysqli_begin_transaction($conn);
        try {
            $uid = db_exec(
                'INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?,?,?,?,?,?)',
                'ssssss',
                [$old['full_name'], $old['email'], $old['phone'], password_hash($pass, PASSWORD_DEFAULT), $old['role'], $status]
            );
            if ($isOwner) {
                db_exec(
                    'INSERT INTO owner_profiles (user_id, id_type, national_id, date_of_birth, district, address,
                                                 id_document, id_document_back, selfie_document, kyc_submitted_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                    'issssssss',
                    [$uid, $kyc['id_type'], $kyc['national_id'], $kyc['date_of_birth'], $kyc['district'], $kyc['address'],
                     $uploads['id_front']['stored'] ?? null, $uploads['id_back']['stored'] ?? null, $uploads['selfie']['stored'] ?? null]
                );
                notify($uid, 'account', 'Identity check submitted',
                    'We are reviewing your ID, usually within one business day. You can already add your cars; they go live once you are verified.',
                    'owner/profile.php');
                notify_admins('account', 'New owner awaiting KYC review', $old['full_name'] . ' (' . $old['email'] . ') submitted identity documents.',
                    'admin/owner.php?id=' . $uid);
            } else {
                notify($uid, 'account', 'Welcome to ' . APP_NAME, 'Find a car, send a request and pay once the owner approves.', 'pages/cars.php');
            }
            mysqli_commit($conn);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            owner_kyc_discard($uploads);
            if ($ex instanceof mysqli_sql_exception && $ex->getCode() === 1062) {
                $errors[] = 'An account with this e-mail already exists.';
            } else {
                error_log($ex->getMessage());
                $errors[] = 'Your account could not be created. Please try again.';
            }
        }
    }

    if (!$errors) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $uid;
        flash_set('success', $isOwner
            ? 'Account created! We are checking your identity. You will get a notification when you are verified.'
            : 'Account created. Welcome to Car Connect!');
        redirect(post_auth_url(['role' => $old['role']], $next));
    }
}

$page_title = 'Create account';
require __DIR__ . '/../include/header.php';
$isOwnerForm = $old['role'] === 'owner';
?>
<div class="container auth">
    <div class="auth-card auth-card-wide">
        <h1>Create your account</h1>
        <p>Rent a car or list yours — it only takes a few minutes.</p>

        <?php if ($errors): ?>
            <div class="owner-form-errors" role="alert" style="margin-top:16px">
                <b>Please check the following:</b>
                <ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form class="form" method="post" action="<?= e(url('pages/register.php')) ?>" enctype="multipart/form-data" id="registerForm">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="seg">
                <label><input type="radio" name="role" value="renter" <?= !$isOwnerForm ? 'checked' : '' ?>><span>I want to rent</span></label>
                <label><input type="radio" name="role" value="owner" <?= $isOwnerForm ? 'checked' : '' ?>><span>I own a car</span></label>
            </div>
            <label>Full name (as on your ID)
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

            <fieldset class="kyc-fields" id="kycFields" <?= $isOwnerForm ? '' : 'disabled hidden' ?>>
                <legend><?= icon('shield-check') ?> Identity verification (KYC)</legend>
                <p class="kyc-intro">To protect renters, every car owner is verified. Your documents are stored privately and seen only by our verification team. See our <a href="<?= e(url('pages/privacy.php')) ?>" target="_blank">privacy policy</a>.</p>
                <div class="row-2">
                    <label>ID type
                        <select name="id_type" id="kycIdType" required>
                            <option value="">Choose</option>
                            <option value="national_id" <?= $kyc['id_type'] === 'national_id' ? 'selected' : '' ?>>Rwandan national ID</option>
                            <option value="passport" <?= $kyc['id_type'] === 'passport' ? 'selected' : '' ?>>Passport</option>
                        </select>
                    </label>
                    <label>ID / passport number
                        <input type="text" name="national_id" value="<?= e($kyc['national_id']) ?>" maxlength="40" placeholder="16-digit ID number" required autocomplete="off">
                    </label>
                </div>
                <div class="row-2">
                    <label>Date of birth
                        <input type="date" name="date_of_birth" value="<?= e($kyc['date_of_birth']) ?>" max="<?= e(date('Y-m-d', strtotime('-18 years'))) ?>" required>
                    </label>
                    <label>District
                        <select name="district" required>
                            <option value="">Choose district</option>
                            <?php foreach (rwanda_districts() as $district): ?>
                                <option <?= $kyc['district'] === $district ? 'selected' : '' ?>><?= e($district) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <label>Home address (sector, cell, street)
                    <input type="text" name="address" value="<?= e($kyc['address']) ?>" maxlength="190" placeholder="e.g. Kimihurura, Rugando, KG 11 Ave" required>
                </label>
                <div class="kyc-uploads">
                    <label>Front of ID / passport photo page
                        <input type="file" name="id_front" accept="image/jpeg,image/png,image/webp" required>
                    </label>
                    <label id="kycBack">Back of national ID
                        <input type="file" name="id_back" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <label>Selfie holding your ID
                        <input type="file" name="selfie" accept="image/jpeg,image/png,image/webp" required>
                    </label>
                </div>
                <p class="fine" style="text-align:left">Clear, uncropped JPG, PNG or WebP photos, up to 5 MB each.</p>
                <label class="check">
                    <input type="checkbox" name="kyc_confirm" value="1" required>
                    <span>I confirm these details are true, the documents are mine, and I own or am authorised to rent out the cars I list.</span>
                </label>
            </fieldset>

            <label class="check">
                <input type="checkbox" name="agree" value="1" required>
                <span>I am 18 or older and I agree to the <a href="<?= e(url('pages/terms.php')) ?>" target="_blank">terms and conditions</a> and the <a href="<?= e(url('pages/privacy.php')) ?>" target="_blank">privacy policy</a>.</span>
            </label>
            <button class="btn btn-dark btn-lg btn-block" type="submit">Create account</button>
        </form>
        <p class="auth-foot">Already registered? <a href="<?= e(url('pages/login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''))) ?>">Log in</a></p>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
