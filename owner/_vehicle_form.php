<?php
declare(strict_types=1);
/** Vehicle form shared by vehicle_create.php and vehicle_edit.php ($vehicleFormMode = 'create' | 'edit'). */
$isEdit = ($vehicleFormMode ?? 'create') === 'edit';
$existingImages = $existingImages ?? [];
?>
<form class="owner-panel owner-upload-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php $selectedFeatures = array_filter(explode(',', (string) $old['features'])); ?>
    <h3 class="owner-form-section">1. Vehicle identity</h3>
    <div class="owner-form-grid">
        <label>Brand
            <input type="text" name="brand" maxlength="60" value="<?= e($old['brand']) ?>" placeholder="e.g. Toyota" required>
        </label>
        <label>Model
            <input type="text" name="model" maxlength="80" value="<?= e($old['model']) ?>" placeholder="e.g. RAV4" required>
        </label>
        <label>Year
            <input type="number" name="year" min="1950" max="<?= (int) date('Y') + 1 ?>" value="<?= e($old['year']) ?>" required>
        </label>
        <label>Registration plate
            <input type="text" name="plate_no" maxlength="20" value="<?= e($old['plate_no']) ?>" placeholder="e.g. RAE 123A" required>
        </label>
        <label>Category
            <select name="category_id" required>
                <option value="">Choose category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) $old['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Exterior colour
            <input type="text" name="exterior_color" maxlength="30" value="<?= e($old['exterior_color']) ?>" placeholder="e.g. Pearl white" required>
        </label>
    </div>

    <h3 class="owner-form-section">2. Specifications</h3>
    <div class="owner-form-grid owner-form-grid-3">
        <label>Transmission
            <select name="transmission" required>
                <?php foreach (['Automatic', 'Manual'] as $transmission): ?>
                    <option value="<?= e($transmission) ?>" <?= $old['transmission'] === $transmission ? 'selected' : '' ?>><?= e($transmission) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Fuel type
            <select name="fuel" required>
                <?php foreach (['Petrol', 'Diesel', 'Hybrid', 'Electric'] as $fuel): ?>
                    <option value="<?= e($fuel) ?>" <?= $old['fuel'] === $fuel ? 'selected' : '' ?>><?= e($fuel) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Engine size
            <input type="text" name="engine" maxlength="30" value="<?= e($old['engine']) ?>" placeholder="e.g. 2.0L" required>
        </label>
        <label>Seats
            <input type="number" name="seats" min="1" max="60" value="<?= e($old['seats']) ?>" required>
        </label>
        <label>Doors
            <input type="number" name="doors" min="2" max="6" value="<?= e($old['doors']) ?>" required>
        </label>
        <label>Mileage (km)
            <input type="number" name="mileage_km" min="0" max="2000000" step="1" value="<?= e($old['mileage_km']) ?>" placeholder="e.g. 45000" required>
        </label>
    </div>

    <h3 class="owner-form-section">3. Features &amp; equipment <small>(tick everything the car has)</small></h3>
    <div class="owner-feature-grid">
        <?php foreach (car_feature_options() as $key => $label): ?>
            <label class="check owner-feature">
                <input type="checkbox" name="features[]" value="<?= e($key) ?>" <?= in_array($key, $selectedFeatures, true) ? 'checked' : '' ?>>
                <span><?= e($label) ?></span>
            </label>
        <?php endforeach; ?>
    </div>

    <h3 class="owner-form-section">4. Rental terms</h3>
    <div class="owner-form-grid">
        <label>Daily price (RWF)
            <input type="number" name="price_per_day" min="1" max="10000000" step="1000" value="<?= e($old['price_per_day']) ?>" required>
        </label>
        <label>Minimum rental (days)
            <input type="number" name="min_days" min="1" max="30" value="<?= e($old['min_days']) ?>" required>
        </label>
        <label>Insurance cover
            <select name="insurance" required>
                <option value="">Choose cover</option>
                <option value="comprehensive" <?= $old['insurance'] === 'comprehensive' ? 'selected' : '' ?>>Comprehensive</option>
                <option value="third_party" <?= $old['insurance'] === 'third_party' ? 'selected' : '' ?>>Third-party only</option>
            </select>
        </label>
        <label>City / town
            <input type="text" name="location" maxlength="80" value="<?= e($old['location']) ?>" placeholder="e.g. Kigali" required>
        </label>
        <label class="owner-upload-full">Pick-up address
            <input type="text" name="pickup_address" maxlength="190" value="<?= e($old['pickup_address']) ?>" placeholder="e.g. KG 7 Ave, Kacyiru – in front of the bank" required>
        </label>
    </div>

    <h3 class="owner-form-section">5. Photos &amp; description</h3>
    <div class="owner-form-grid">
        <?php if ($isEdit && $existingImages): ?>
            <fieldset class="owner-upload-full owner-photo-manage">
                <legend>Current photos (tick to remove)</legend>
                <div class="owner-photo-grid">
                    <?php foreach ($existingImages as $image): ?>
                        <label class="owner-photo-item">
                            <img src="<?= e(url($image['file_path'])) ?>" alt="">
                            <span><input type="checkbox" name="remove_images[]" value="<?= (int) $image['id'] ?>"> Remove<?= (int) $image['is_primary'] === 1 ? ' (main photo)' : '' ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endif; ?>
        <label class="owner-upload-full"><?= $isEdit ? 'Add photos (optional, up to 5 in total)' : 'Photos (1-5, JPG/PNG/WebP, max 5 MB each) – front, back, side and interior work best' ?>
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple <?= $isEdit ? '' : 'required' ?>>
        </label>
        <label class="owner-upload-full">Description
            <textarea name="description" rows="5" minlength="30" maxlength="3000" required placeholder="Condition, service history, rules (smoking, pets), fuel policy and anything renters should know."><?= e($old['description']) ?></textarea>
        </label>
    </div>
    <div class="owner-form-footer">
        <p><?= $isEdit
            ? 'Changing the make, model, year, plate, category or photos sends an approved listing back for review.'
            : 'Listings start as pending and are hidden from renters until approved.' ?></p>
        <button class="btn btn-dark" type="submit"><?= $isEdit ? 'Save changes' : 'Submit vehicle' ?></button>
    </div>
</form>
