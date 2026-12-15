<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$categories = db_all('SELECT c.id, c.name, c.slug, (SELECT COUNT(*) FROM cars x WHERE x.category_id = c.id) AS cars FROM categories c ORDER BY c.id');

$adminTitle = 'Categories';
$adminActivePage = 'categories';
$here = 'admin/categories.php';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">CATALOGUE</p>
        <h2>Vehicle categories</h2>
        <p>Categories appear in the site navigation, filters and the owner listing form.</p>
    </div>
</section>

<section class="owner-panel owner-table-panel">
    <form class="admin-inline-form" method="post" action="<?= e(url('admin/action.php')) ?>">
        <?= admin_action_fields('category_save', 0, $here) ?>
        <label>New category <input type="text" name="name" maxlength="60" minlength="2" required placeholder="e.g. Minibus"></label>
        <button class="btn btn-dark btn-sm" type="submit">Add category</button>
    </form>
    <div class="owner-table-scroll">
        <table class="owner-table">
            <thead><tr><th>Name</th><th>Link</th><th>Vehicles</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td>
                        <form class="admin-inline-form" method="post" action="<?= e(url('admin/action.php')) ?>">
                            <?= admin_action_fields('category_save', (int) $c['id'], $here) ?>
                            <label class="sr-only" for="cat<?= (int) $c['id'] ?>">Name</label>
                            <input id="cat<?= (int) $c['id'] ?>" type="text" name="name" value="<?= e($c['name']) ?>" maxlength="60" minlength="2" required>
                            <button class="btn btn-ghost btn-sm" type="submit">Rename</button>
                        </form>
                    </td>
                    <td><a class="owner-table-link" href="<?= e(url('pages/cars.php?category=' . urlencode($c['slug']))) ?>"><?= e($c['slug']) ?></a></td>
                    <td><?= (int) $c['cars'] ?></td>
                    <td><?= (int) $c['cars'] === 0
                            ? admin_button('category_delete', (int) $c['id'], $here, 'Delete', 'btn-ghost', 'Delete this category?')
                            : '<span class="owner-table-note">In use</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
