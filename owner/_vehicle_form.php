<?php
declare(strict_types=1);
/** Vehicle form shared by vehicle_create.php and vehicle_edit.php ($vehicleFormMode = 'create' | 'edit'). */
$isEdit = ($vehicleFormMode ?? 'create') === 'edit';
$existingImages = $existingImages ?? [];
?>
<form class="owner-panel owner-upload-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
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
        <label>Daily price (RWF)
            <input type="number" name="price_per_day" min="1" max="10000000" step="1000" value="<?= e($old['price_per_day']) ?>" required>
        </label>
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
        <label>Seats
            <input type="number" name="seats" min="1" max="60" value="<?= e($old['seats']) ?>" required>
        </label>
        <label>Location
            <input type="text" name="location" maxlength="80" value="<?= e($old['location']) ?>" placeholder="e.g. Kigali" required>
        </label>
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
        <label class="owner-upload-full"><?= $isEdit ? 'Add photos (optional, up to 5 in total)' : 'Photos (1-5, JPG/PNG/WebP, max 5 MB each)' ?>
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple <?= $isEdit ? '' : 'required' ?>>
        </label>
        <label class="owner-upload-full">Description
            <textarea name="description" rows="5" maxlength="3000" placeholder="Describe the condition and features of your vehicle."><?= e($old['description']) ?></textarea>
        </label>
    </div>
    <div class="owner-form-footer">
        <p><?= $isEdit
            ? 'Changing the make, model, year, plate, category or photos sends an approved listing back for review.'
            : 'Listings start as pending and are hidden from renters until approved.' ?></p>
        <button class="btn btn-dark" type="submit"><?= $isEdit ? 'Save changes' : 'Submit vehicle' ?></button>
    </div>
</form>
