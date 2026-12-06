<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$filters = filters_from_get();
$cars    = cars_search($filters);

$page_title = 'Browse cars';

// Human readable list of active filters, each with a link that removes it.
$chips = [];
$remove = function (array $keys) use ($filters): string {
    $q = $_GET;
    foreach ($keys as $k) { unset($q[$k]); }
    return url('pages/cars.php' . ($q ? '?' . http_build_query($q) : ''));
};
if ($filters['q'] !== '')            $chips[] = ['“' . $filters['q'] . '”', $remove(['q'])];
if ($filters['category'] !== '') {
    foreach (get_categories() as $c) {
        if ($c['slug'] === $filters['category']) { $chips[] = [$c['name'], $remove(['category'])]; }
    }
}
if ($filters['brand'] !== '')        $chips[] = [$filters['brand'], $remove(['brand'])];
if ($filters['location'] !== '')     $chips[] = [$filters['location'], $remove(['location'])];
if ($filters['transmission'] !== '') $chips[] = [$filters['transmission'], $remove(['transmission'])];
if ($filters['fuel'] !== '')         $chips[] = [$filters['fuel'], $remove(['fuel'])];
if ($filters['seats'] > 0)           $chips[] = [$filters['seats'] . '+ seats', $remove(['seats'])];
if ($filters['min'] > 0 || $filters['max'] > 0) {
    $label = $filters['min'] > 0 && $filters['max'] > 0
        ? money($filters['min']) . ' – ' . money($filters['max'])
        : ($filters['min'] > 0 ? 'From ' . money($filters['min']) : 'Up to ' . money($filters['max']));
    $chips[] = [$label, $remove(['min', 'max'])];
}
if ($filters['pickup'] !== '' && $filters['return'] !== '') {
    $chips[] = [date('j M', strtotime($filters['pickup'])) . ' → ' . date('j M', strtotime($filters['return'])), $remove(['pickup', 'return'])];
}

require __DIR__ . '/../include/header.php';
?>
<div class="container">
    <div class="page-head">
        <div>
            <h1><?= count($cars) ?> <?= count($cars) === 1 ? 'vehicle' : 'vehicles' ?> to rent</h1>
            <p>Prices are per day in Rwandan francs (RWF). Open <b>Filter</b> in the top bar to refine your search.</p>
        </div>
    </div>

    <?php if ($chips): ?>
        <div class="active-filters">
            <?php foreach ($chips as [$label, $href]): ?>
                <a class="chip" href="<?= e($href) ?>"><?= e($label) ?> <?= icon('x-mark', 'icon-xs') ?></a>
            <?php endforeach; ?>
            <a class="chip" href="<?= e(url('pages/cars.php')) ?>">Clear all</a>
        </div>
    <?php else: ?>
        <div style="height:20px"></div>
    <?php endif; ?>

    <div class="results">
        <?php if ($cars): ?>
            <div class="car-grid">
                <?php foreach ($cars as $c) { echo car_card($c); } ?>
            </div>
        <?php else: ?>
            <div class="empty">
                <div class="empty-ico"><?= icon('magnifying-glass') ?></div>
                <h2>No cars match your search</h2>
                <p>Try removing a filter or choosing different dates.</p>
                <a class="btn btn-dark" href="<?= e(url('pages/cars.php')) ?>">Show all cars</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
