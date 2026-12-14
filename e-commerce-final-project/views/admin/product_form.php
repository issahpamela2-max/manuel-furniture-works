<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/SupplierController.php';

require_admin();

$controller = new ProductController();
$categories = $controller->getAllCategories();
$options = $controller->getAllSizes();

$editId = filter_var($_GET['edit_id'] ?? '', FILTER_VALIDATE_INT);
$isEditing = $editId !== false && $editId !== null && $editId > 0;
$editingProduct = false;
$editingSizeIds = [];
$gallery = [];

if ($isEditing) {
    $editingProduct = $controller->getProductById($editId);

    if ($editingProduct === false) {
        $_SESSION['error'] = 'Product not found.';
        redirect(BASE_URL . 'views/admin/product.php');
    }

    $editingSizeIds = $controller->getProductSizeIds($editId);
    $gallery = $controller->getProductImages($editId);
}

$editingSizeIds = array_map('intval', $editingSizeIds);
$sizeDetails = $isEditing ? $controller->getSizeDetails($editId) : [];

$productStock = $isEditing ? (int) ($editingProduct['product_stock'] ?? 0) : 20;

$optionsByType = [];
foreach ($options as $option) {
    $optionsByType[$option['option_type']][] = $option;
}

$groups = [];
foreach ($categories as $category) {
    if (empty($category['parent_category_id'])) {
        $groups[(int) $category['cat_id']] = ['name' => $category['cat_name'], 'id' => (int) $category['cat_id'], 'children' => []];
    }
}
foreach ($categories as $category) {
    if (!empty($category['parent_category_id']) && isset($groups[(int) $category['parent_category_id']])) {
        $groups[(int) $category['parent_category_id']]['children'][] = $category;
    }
}

$value = function ($key, $default = '') use ($editingProduct) {
    return $editingProduct[$key] ?? $default;
};
$origin = $value('origin', 'manufactured');
$availability = $value('availability', 'in_stock');
$selectedCat = (int) $value('product_cat', 0);

$pageTitle = $isEditing ? 'Edit product' : 'Add product';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1><?php echo $isEditing ? 'Edit product' : 'Add product'; ?></h1>
        <p>Fill in the product details, where it comes from, its options and its photos.</p>
    </div>
    <a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>views/admin/product.php">
        All products
    </a>
</div>

<?php if (!empty($_SESSION['success'])): ?>
    <div class="admin-message admin-success">
        <?php
        echo htmlspecialchars($_SESSION['success']);
        unset($_SESSION['success']);
        ?>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['error'])): ?>
    <div class="admin-message admin-error">
        <?php
        echo htmlspecialchars($_SESSION['error']);
        unset($_SESSION['error']);
        ?>
    </div>
<?php endif; ?>

<form
    class="admin-form"
    id="productForm"
    action="<?php
        echo $isEditing
            ? BASE_URL . 'actions/update_product_action.php'
            : BASE_URL . 'actions/add_product_action.php';
    ?>"
    method="POST"
    enctype="multipart/form-data"
>
    <?php if ($isEditing): ?>
        <input type="hidden" name="product_id" value="<?php echo (int) $editingProduct['product_id']; ?>">
    <?php endif; ?>

    <section class="admin-card pf-section">
        <h2 class="pf-title">Product details</h2>

        <div class="form-group">
            <label for="product_title">Product name</label>
            <input type="text" id="product_title" name="product_title" maxlength="200" required
                   value="<?php echo e($value('product_title')); ?>">
        </div>

        <div class="pf-grid">
            <div class="form-group">
                <label for="product_cat">Category</label>
                <select id="product_cat" name="product_cat" required>
                    <option value="">Select a category</option>
                    <?php foreach ($groups as $group): ?>
                        <optgroup label="<?php echo e($group['name']); ?>">
                            <option value="<?php echo $group['id']; ?>" <?php echo $selectedCat === $group['id'] ? 'selected' : ''; ?>>
                                All <?php echo e($group['name']); ?>
                            </option>
                            <?php foreach ($group['children'] as $child): ?>
                                <option value="<?php echo (int) $child['cat_id']; ?>" <?php echo $selectedCat === (int) $child['cat_id'] ? 'selected' : ''; ?>>
                                    <?php echo e($child['cat_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="product_price">Base price (GH₵)</label>
                <input type="number" id="product_price" name="product_price" min="0" step="0.01" required
                       value="<?php echo e((string) $value('product_price')); ?>">
                <small>Options can have their own price below.</small>
            </div>
        </div>

        <div class="form-group">
            <label for="product_desc">Description</label>
            <textarea id="product_desc" name="product_desc" rows="5" required><?php echo e($value('product_desc')); ?></textarea>
        </div>

        <div class="form-group">
            <label for="product_keywords">Search keywords</label>
            <input type="text" id="product_keywords" name="product_keywords" maxlength="255" required
                   placeholder="e.g. sofa, three-seater, living room, leather"
                   value="<?php echo e($value('product_keywords')); ?>">
        </div>

        <div class="pf-checks">
            <label class="pf-check"><input type="checkbox" name="is_featured" value="1" <?php echo $value('is_featured') ? 'checked' : ''; ?>> Feature on the home page</label>
        </div>
    </section>

    <section class="admin-card pf-section">
        <h2 class="pf-title">Where it comes from</h2>
        <p class="pf-help">Home décor bought from other suppliers must be marked as sourced, so it is never shown as made by us.</p>

        <div class="pf-radios">
            <?php foreach (HM_ORIGINS as $key => $label): ?>
                <label class="pf-radio">
                    <input type="radio" name="origin" value="<?php echo $key; ?>" <?php echo $origin === $key ? 'checked' : ''; ?> data-origin>
                    <span><?php echo e($label); ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="form-group" data-supplier <?php echo $origin === 'sourced' ? '' : 'hidden'; ?>>
            <label for="supplier_id">Supplier <small>(only admins see this)</small></label>
            <?php $chosenSupplier = (int) $value('supplier_id', 0); ?>
            <select id="supplier_id" name="supplier_id">
                <option value="0">Not set</option>
                <?php foreach ((new SupplierController())->getAll() as $supplierRow): ?>
                    <option value="<?php echo (int) $supplierRow['supplier_id']; ?>" <?php echo $chosenSupplier === (int) $supplierRow['supplier_id'] ? 'selected' : ''; ?>><?php echo e($supplierRow['supplier_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="pf-help">Missing one? <a href="<?php echo BASE_URL; ?>views/admin/suppliers.php" target="_blank" rel="noopener">Add it on the Suppliers page</a>, then reload this page.</p>
        </div>
    </section>

    <section class="admin-card pf-section">
        <h2 class="pf-title">Dimensions, materials and availability</h2>

        <div class="pf-grid pf-grid--3">
            <?php foreach (['width_cm' => 'Width', 'depth_cm' => 'Depth', 'height_cm' => 'Height'] as $key => $label): ?>
                <div class="form-group">
                    <label for="<?php echo $key; ?>"><?php echo $label; ?> (cm)</label>
                    <input type="number" id="<?php echo $key; ?>" name="<?php echo $key; ?>" min="0" max="10000" step="0.1"
                           value="<?php echo $value($key) !== '' && $value($key) !== null ? e(rtrim(rtrim((string) $value($key), '0'), '.')) : ''; ?>">
                </div>
            <?php endforeach; ?>
        </div>

        <div class="pf-grid">
            <div class="form-group">
                <label for="material">Main material</label>
                <input type="text" id="material" name="material" maxlength="120" placeholder="e.g. Solid mahogany, fabric seat"
                       value="<?php echo e($value('material')); ?>">
            </div>
            <div class="form-group">
                <label for="finish">Finish</label>
                <input type="text" id="finish" name="finish" maxlength="120" placeholder="e.g. Hand-oiled walnut"
                       value="<?php echo e($value('finish')); ?>">
            </div>
        </div>

        <div class="pf-grid">
            <div class="form-group">
                <label for="availability">Availability</label>
                <select id="availability" name="availability">
                    <?php foreach (HM_AVAILABILITY as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo $availability === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="lead_time">Lead time</label>
                <input type="text" id="lead_time" name="lead_time" maxlength="60" placeholder="e.g. 3–4 weeks"
                       value="<?php echo e($value('lead_time')); ?>">
                <small>How long it takes to make or deliver, if not in stock.</small>
            </div>
        </div>

        <div class="pf-checks">
            <label class="pf-check"><input type="checkbox" name="is_customisable" value="1" <?php echo $value('is_customisable') ? 'checked' : ''; ?>> Can be made to custom sizes, colours or materials</label>
        </div>
    </section>

    <section class="admin-card pf-section">
        <div class="pf-title-row">
            <h2 class="pf-title">Options, prices and stock</h2>
            <a class="admin-link" href="<?php echo BASE_URL; ?>views/admin/options.php">Manage options</a>
        </div>
        <p class="pf-help">Tick each option the customer can choose, with its price and the number in stock. Leave the price empty to use the base price. Customers pick one option.
            Add a <strong>photo</strong> of the piece in that colour or finish and the product page switches to it when the option is chosen.
            Give a <strong>size</strong> (e.g. a 2-seater) its own width, depth and height and the figures on the product page change with it.</p>

        <?php if ($optionsByType): ?>
            <?php foreach ($optionsByType as $type => $typeOptions): ?>
                <h3 class="pf-subtitle"><?php echo e(hm_option_type_label($type)); ?></h3>
                <div class="product-size-options product-size-table">
                    <?php foreach ($typeOptions as $option): ?>
                        <?php
                        $sizeId = (int) $option['size_id'];
                        $isChecked = in_array($sizeId, $editingSizeIds, true);
                        $detail = ($sizeDetails[$sizeId] ?? []) + ['price' => null, 'stock' => 20, 'image' => null, 'width_cm' => null, 'depth_cm' => null, 'height_cm' => null];
                        $optionPhoto = !empty($detail['image']) && is_file(__DIR__ . '/../../images/products/' . basename($detail['image']))
                            ? BASE_URL . 'images/products/' . rawurlencode(basename($detail['image'])) : '';
                        ?>
                        <div class="product-size-row" data-size-row>
                            <label class="product-size-option">
                                <input type="checkbox" name="product_sizes[]" value="<?php echo $sizeId; ?>" <?php echo $isChecked ? 'checked' : ''; ?>>
                                <?php if (!empty($option['swatch_hex'])): ?>
                                    <span class="pf-swatch" style="background: <?php echo e($option['swatch_hex']); ?>"></span>
                                <?php endif; ?>
                                <span><?php echo e($option['size_name']); ?></span>
                            </label>
                            <label class="product-size-extra">
                                <span>Price (GH₵)</span>
                                <input type="number" name="size_price[<?php echo $sizeId; ?>]" min="0" step="0.01" value="<?php echo $detail['price'] !== null ? e(number_format((float) $detail['price'], 2, '.', '')) : ''; ?>">
                            </label>
                            <label class="product-size-extra">
                                <span>In stock</span>
                                <input type="number" name="size_stock[<?php echo $sizeId; ?>]" min="0" max="100000" step="1" value="<?php echo (int) $detail['stock']; ?>">
                            </label>
                            <div class="product-size-more">
                                <fieldset class="pf-option-dims">
                                    <legend>Size in this option (cm) <small>empty = the product's size</small></legend>
                                    <?php foreach (['width_cm' => ['size_width', 'W'], 'depth_cm' => ['size_depth', 'D'], 'height_cm' => ['size_height', 'H']] as $column => [$field, $letter]): ?>
                                        <label class="product-size-extra">
                                            <span><?php echo $letter; ?></span>
                                            <input type="number" name="<?php echo $field; ?>[<?php echo $sizeId; ?>]" min="0" max="10000" step="0.1"
                                                   placeholder="<?php echo $value($column) ? e(rtrim(rtrim((string) $value($column), '0'), '.')) : ''; ?>"
                                                   value="<?php echo $detail[$column] !== null ? e(rtrim(rtrim((string) $detail[$column], '0'), '.')) : ''; ?>">
                                        </label>
                                    <?php endforeach; ?>
                                </fieldset>
                                <div class="pf-option-photo">
                                    <span class="pf-option-photo-label">Photo in this option</span>
                                    <?php if ($optionPhoto !== ''): ?>
                                        <img src="<?php echo e($optionPhoto); ?>" alt="">
                                    <?php endif; ?>
                                    <label class="product-size-extra">
                                        <input type="file" name="option_image[<?php echo $sizeId; ?>]" accept="image/jpeg,image/png,image/gif,image/webp" aria-label="Photo of the product in <?php echo e($option['size_name']); ?>">
                                    </label>
                                    <?php if ($optionPhoto !== ''): ?>
                                        <label class="pf-check pf-option-remove"><input type="checkbox" name="remove_option_image[<?php echo $sizeId; ?>]" value="1"> Remove photo</label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="admin-error-text">No options yet. Add them on the <a href="<?php echo BASE_URL; ?>views/admin/options.php">Options</a> page.</p>
        <?php endif; ?>

        <div class="form-group" data-product-stock>
            <label for="product_stock">In stock</label>
            <input type="number" id="product_stock" name="product_stock" min="0" max="100000" step="1" value="<?php echo $productStock; ?>">
            <small>For a product without options. Products with options keep stock per option above.</small>
        </div>
    </section>

    <section class="admin-card pf-section">
        <h2 class="pf-title">Photos</h2>

        <div class="form-group">
            <label for="product_image">Main photo <?php echo $isEditing ? '(leave empty to keep the current one)' : ''; ?></label>

            <?php if ($isEditing && !empty($editingProduct['product_image'])): ?>
                <div class="product-image-preview">
                    <img src="<?php echo BASE_URL . 'images/products/' . rawurlencode(basename($editingProduct['product_image'])); ?>" alt="Current main photo" width="150">
                </div>
            <?php endif; ?>

            <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/gif,image/webp" <?php echo $isEditing ? '' : 'required'; ?>>
            <small>JPEG, PNG, GIF or WebP. Maximum size: 5 MB.</small>
            <p id="imageError" class="admin-error-text" hidden></p>
        </div>

        <div class="form-group">
            <label for="gallery_images">Extra photos (up to <?php echo HM_MAX_GALLERY_PHOTOS; ?>)</label>

            <?php if ($gallery): ?>
                <div class="pf-gallery">
                    <?php foreach ($gallery as $image): ?>
                        <label class="pf-gallery-item">
                            <img src="<?php echo BASE_URL . 'images/products/' . rawurlencode(basename($image['image_file'])); ?>" alt="">
                            <span><input type="checkbox" name="remove_images[]" value="<?php echo (int) $image['image_id']; ?>"> Remove</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <input type="file" id="gallery_images" name="gallery_images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
            <small>Select several photos at once: different angles, close-ups of the wood and finish, or the piece in a room.</small>
        </div>
    </section>

    <div class="form-actions">
        <button type="submit" class="admin-btn admin-btn-primary">
            <?php echo $isEditing ? 'Update product' : 'Add product'; ?>
        </button>
        <a href="<?php echo BASE_URL; ?>views/admin/product.php" class="admin-btn admin-btn-secondary">Cancel</a>
    </div>
</form>

<style>
.pf-section { margin-bottom: 20px; }
.pf-title { font-size: 18px; margin: 0 0 16px; }
.pf-title-row { display: flex; justify-content: space-between; align-items: baseline; gap: 16px; }
.pf-subtitle { font-size: 14px; text-transform: uppercase; letter-spacing: .08em; margin: 18px 0 8px; color: var(--muted, #666A67); }
.pf-help { margin: -6px 0 16px; color: var(--muted, #666A67); font-size: 14px; }
.pf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; }
.pf-grid--3 { grid-template-columns: repeat(3, 1fr); }
.pf-checks, .pf-radios { display: flex; flex-wrap: wrap; gap: 12px 24px; margin: 6px 0 14px; }
.pf-check, .pf-radio { display: inline-flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer; }
.pf-radio { border: 1px solid var(--line, #D6DCD7); border-radius: 10px; padding: 12px 16px; }
.pf-radio:has(input:checked) { border-color: var(--brand-primary); background: var(--brand-mist); }
.pf-swatch { width: 16px; height: 16px; border-radius: 50%; border: 1px solid rgba(0, 0, 0, .15); display: inline-block; }
.product-size-more { grid-column: 1 / -1; display: none; grid-template-columns: 1fr auto; gap: 16px; align-items: end; padding-top: 10px; border-top: 1px dashed var(--brand-stone); }
.product-size-row:has(input[type="checkbox"]:checked) .product-size-more { display: grid; }
.pf-option-dims { display: grid; grid-template-columns: repeat(3, minmax(60px, 90px)); gap: 8px; border: 0; padding: 0; margin: 0; }
.pf-option-dims legend { grid-column: 1 / -1; font-size: 12px; font-weight: 600; color: var(--brand-grey); margin-bottom: 4px; padding: 0; }
.pf-option-dims legend small { font-weight: 400; }
.pf-option-photo { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 4px 10px; align-items: center; font-size: 12px; }
.pf-option-photo-label { grid-column: 1 / -1; font-weight: 600; color: var(--brand-grey); }
.pf-option-photo img { width: 54px; height: 54px; object-fit: cover; border-radius: 8px; grid-row: span 2; }
.pf-option-photo input[type="file"] { font-size: 12px; width: 100%; max-width: 220px; min-width: 0; }
.pf-option-remove { font-size: 12px; font-weight: 500; }
@media (max-width: 700px) { .product-size-more { grid-template-columns: 1fr; } }
.pf-gallery { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 12px; }
.pf-gallery-item { display: flex; flex-direction: column; gap: 6px; width: 110px; font-size: 13px; }
.pf-gallery-item img { width: 110px; height: 110px; object-fit: cover; border-radius: 8px; }
@media (max-width: 700px) { .pf-grid, .pf-grid--3 { grid-template-columns: 1fr; } }
</style>

<script <?php echo hm_nonce_attr(); ?>>
const productForm = document.getElementById('productForm');
const imageInput = document.getElementById('product_image');
const imageError = document.getElementById('imageError');
const allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
const maxImageSize = 5 * 1024 * 1024;

function validateProductImage() {
    imageError.hidden = true;
    imageError.textContent = '';
    const file = imageInput.files[0];

    if (!file) {
        if (imageInput.required) {
            imageError.textContent = 'Please select a main photo.';
            imageError.hidden = false;
            return false;
        }
        return true;
    }

    if (!allowedImageTypes.includes(file.type)) {
        imageError.textContent = 'Choose a JPEG, PNG, GIF, or WebP image.';
        imageError.hidden = false;
        return false;
    }

    if (file.size <= 0 || file.size > maxImageSize) {
        imageError.textContent = 'The image must be smaller than 5 MB.';
        imageError.hidden = false;
        return false;
    }

    return true;
}

imageInput.addEventListener('change', validateProductImage);

productForm.addEventListener('submit', function (event) {
    if (!validateProductImage()) {
        event.preventDefault();
    }
});
</script>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var rows = document.querySelectorAll('[data-size-row]');
    var productStock = document.querySelector('[data-product-stock]');

    function update() {
        var anyChecked = false;
        rows.forEach(function (row) {
            var checked = row.querySelector('input[type="checkbox"]').checked;
            anyChecked = anyChecked || checked;
            row.classList.toggle('is-on', checked);
            row.querySelectorAll('.product-size-extra input, .pf-option-remove input').forEach(function (input) {
                input.disabled = !checked;
            });
        });
        if (productStock) productStock.hidden = anyChecked;
    }

    rows.forEach(function (row) {
        row.querySelector('input[type="checkbox"]').addEventListener('change', update);
    });
    update();

    var supplier = document.querySelector('[data-supplier]');
    document.querySelectorAll('[data-origin]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            supplier.hidden = !(radio.checked && radio.value === 'sourced');
        });
    });
})();
</script>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
