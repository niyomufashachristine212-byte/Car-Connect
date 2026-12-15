</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="<?= e(url('index.php')) ?>">
                <img class="brand-logo" src="<?= e(url('assets/images/logo-light.svg')) ?>" alt="" width="40" height="40">
                <span class="brand-name">Car<b>Connect</b></span>
            </a>
            <p>Rwanda's car-sharing marketplace. We connect people who need a car with owners who have one to rent — simple, transparent and priced in RWF.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <a href="<?= e(url('pages/cars.php')) ?>">All cars</a>
            <?php foreach (array_slice($__categories ?? [], 0, 5) as $__cat): ?>
                <a href="<?= e(url('pages/cars.php?category=' . urlencode($__cat['slug']))) ?>"><?= e($__cat['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <div>
            <h4>Company</h4>
            <a href="<?= e(url('pages/register.php?role=owner')) ?>">List your car</a>
            <?php if ($__user && $__user['role'] === 'owner'): ?><a href="<?= e(url('owner/profile.php')) ?>">My profile</a><?php endif; ?>
            <a href="<?= e(url($__registerUrl)) ?>">Create account</a>
            <a href="<?= e(url($__loginUrl)) ?>">Login</a>
            <a href="<?= e(url('index.php#how')) ?>">How it works</a>
            <a href="<?= e(url('pages/faq.php')) ?>">FAQ</a>
        </div>
        <div>
            <h4>Legal</h4>
            <a href="<?= e(url('pages/terms.php')) ?>">Terms &amp; conditions</a>
            <a href="<?= e(url('pages/privacy.php')) ?>">Privacy policy</a>
            <a href="<?= e(url('pages/returns.php')) ?>">Cancellation, refund &amp; return policy</a>
            <a href="<?= e(url('pages/contact.php')) ?>">Contact us</a>
        </div>
        <div>
            <h4>Contact</h4>
            <p class="with-ico"><?= icon('map-pin') ?> KG 7 Ave, Kigali, Rwanda</p>
            <a class="with-ico" href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= icon('envelope') ?> <?= e(SUPPORT_EMAIL) ?></a>
            <a class="with-ico" href="tel:<?= e(str_replace(' ', '', SUPPORT_PHONE)) ?>"><?= icon('phone') ?> <?= e(SUPPORT_PHONE) ?></a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> <?= e(APP_NAME) ?>. All prices in Rwandan francs (RWF).</span>
        <span>Drive safe. Rent smart.</span>
    </div>
</footer>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
