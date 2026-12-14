<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../classes/ProductClass.php';

class ProductController
{
    private $product;

    public function __construct()
    {
        $this->product = new ProductClass();
    }

    public function addCategory($name, $parentId = null) { return $this->product->addCategory($name, $parentId); }
    public function getAllCategories() { return $this->product->getAllCategories(); }
    public function getMainCategories() { return $this->product->getMainCategories(); }
    public function getCategoryById($id) { return $this->product->getCategoryById($id); }
    public function updateCategory($id, $name, $parentId = null) { return $this->product->updateCategory($id, $name, $parentId); }
    public function deleteCategory($id)
    {
        $use = $this->product->countCategoryUse($id);
        if ($use['products'] > 0) {
            return 'This category still has ' . $use['products'] . ' product' . ($use['products'] === 1 ? '' : 's')
                . '. Move ' . ($use['products'] === 1 ? 'it' : 'them') . ' to another category first.';
        }
        if ($use['children'] > 0) {
            return 'This category has ' . $use['children'] . ' subcategor' . ($use['children'] === 1 ? 'y' : 'ies')
                . '. Delete or move ' . ($use['children'] === 1 ? 'it' : 'them') . ' first.';
        }
        return $this->product->deleteCategory($id) ? true : 'The category could not be deleted.';
    }
    public function categoryExists($name) { return $this->product->categoryExists($name); }
    public function lastInsertId() { return $this->product->lastInsertId(); }
    public function getHomeCategories() { return $this->product->getHomeCategories(); }
    public function saveCategoryDisplay($id, $description, $image, $showOnHome) { return $this->product->saveCategoryDisplay($id, $description, $image, $showOnHome); }

    public function saveCategoryDisplayFromPost($id, array $post, array $files)
    {
        $category = $this->getCategoryById($id);
        if (!$category) {
            return 'Category not found.';
        }
        $description = mb_substr(trim(strip_tags((string) ($post['cat_description'] ?? ''))), 0, 200);
        $image = (string) ($category['cat_image'] ?? '');
        if (!empty($post['remove_image'])) {
            $image = '';
        }
        if (isset($files['cat_image']) && ($files['cat_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $error = '';
            $name = self::storeUploadedImage($files['cat_image'], $error, 'categories');
            if ($name === '') {
                return $error;
            }
            $image = 'categories/' . $name;
        }
        $this->saveCategoryDisplay($id, $description !== '' ? $description : null, $image !== '' ? $image : null, !empty($post['show_on_home']));
        return '';
    }

    public function getAllSizes() { return $this->product->getAllSizes(); }
    public function getProductSizeIds($id) { return $this->product->getProductSizeIds($id); }
    public function getOptionById($id) { return $this->product->getOptionById($id); }
    public function optionExists($type, $name, $exceptId = 0) { return $this->product->optionExists($type, $name, $exceptId); }
    public function addOption($type, $name, $swatch = null, $sort = 0) { return $this->product->addOption($type, $name, $swatch, $sort); }
    public function updateOption($id, $type, $name, $swatch = null, $sort = 0) { return $this->product->updateOption($id, $type, $name, $swatch, $sort); }
    public function deleteOption($id) { return $this->product->deleteOption($id); }

    public function saveProductDetails($id, array $details) { return $this->product->saveProductDetails($id, $details); }
    public function getProductImages($id) { return $this->product->getProductImages($id); }
    public function addProductImage($id, $file) { return $this->product->addProductImage($id, $file); }
    public function deleteProductImages($id, array $imageIds) { return $this->product->deleteProductImages($id, $imageIds); }

    public static function detailsFromPost(array $post)
    {
        $text = function ($key, $max) use ($post) {
            $value = trim(strip_tags((string) ($post[$key] ?? '')));
            return $value === '' ? null : mb_substr($value, 0, $max);
        };

        $origin = $post['origin'] ?? 'manufactured';
        if (!in_array($origin, ['manufactured', 'sourced'], true)) {
            return [null, 'Please choose where the product comes from.'];
        }

        $availability = $post['availability'] ?? 'in_stock';
        if (!array_key_exists($availability, HM_AVAILABILITY)) {
            return [null, 'Please choose a valid availability.'];
        }

        $dimensions = [];
        foreach (['width_cm' => 'Width', 'depth_cm' => 'Depth', 'height_cm' => 'Height'] as $key => $label) {
            $raw = trim((string) ($post[$key] ?? ''));
            if ($raw === '') {
                $dimensions[$key] = null;
                continue;
            }
            $value = filter_var($raw, FILTER_VALIDATE_FLOAT);
            if ($value === false || $value <= 0 || $value > 10000) {
                return [null, $label . ' must be a number of centimetres between 0 and 10,000.'];
            }
            $dimensions[$key] = round($value, 1);
        }

        $supplier = null;
        $supplierId = null;
        if ($origin === 'sourced' && (int) ($post['supplier_id'] ?? 0) > 0) {
            require_once __DIR__ . '/SupplierController.php';
            $supplierRow = (new SupplierController())->get((int) $post['supplier_id']);
            if (!$supplierRow) {
                return [null, 'Please choose a supplier from the list.'];
            }
            $supplierId = (int) $supplierRow['supplier_id'];
            $supplier = $supplierRow['supplier_name'];
        }

        return [[
            'origin' => $origin,
            'supplier_name' => $supplier,
            'supplier_id' => $supplierId,
            'material' => $text('material', 120),
            'finish' => $text('finish', 120),
            'width_cm' => $dimensions['width_cm'],
            'depth_cm' => $dimensions['depth_cm'],
            'height_cm' => $dimensions['height_cm'],
            'availability' => $availability,
            'lead_time' => $text('lead_time', 60),
            'is_customisable' => !empty($post['is_customisable']),
            'is_featured' => !empty($post['is_featured']),
        ], ''];
    }

    public static function storeUploadedImage(array $file, &$error, $folder = 'products')
    {
        $folder = in_array($folder, ['products', 'categories', 'site'], true) ? $folder : 'products';
        $error = '';

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'One of the photos could not be uploaded.';
            return '';
        }

        if ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {
            $error = 'Each photo must be smaller than 5 MB.';
            return '';
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        if (!isset($allowed[$mime])) {
            $error = 'Only JPEG, PNG, GIF and WebP photos are allowed.';
            return '';
        }

        $dir = __DIR__ . '/../images/' . $folder . '/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            $error = 'Could not create the image folder.';
            return '';
        }

        $prefix = ['products' => 'product_', 'categories' => 'category_', 'site' => 'site_'][$folder];
        $name = uniqid($prefix, true) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
            $error = 'Could not save an uploaded photo.';
            return '';
        }

        return $name;
    }

    public function saveGalleryFromForm($productId, array $post, array $files)
    {
        $remove = array_filter(array_map('intval', (array) ($post['remove_images'] ?? [])));
        foreach ($this->deleteProductImages($productId, $remove) as $file) {
            $path = __DIR__ . '/../images/products/' . basename($file);
            if (is_file($path)) {
                unlink($path);
            }
        }

        if (empty($files['gallery_images']['name']) || !is_array($files['gallery_images']['name'])) {
            return '';
        }

        $count = count($files['gallery_images']['name']);
        $existing = count($this->getProductImages($productId));
        $message = '';

        for ($i = 0; $i < $count; $i++) {
            if ($files['gallery_images']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($existing >= HM_MAX_GALLERY_PHOTOS) {
                $message = 'Only ' . HM_MAX_GALLERY_PHOTOS . ' extra photos are kept per product.';
                break;
            }

            $one = [
                'name' => $files['gallery_images']['name'][$i],
                'tmp_name' => $files['gallery_images']['tmp_name'][$i],
                'error' => $files['gallery_images']['error'][$i],
                'size' => $files['gallery_images']['size'][$i],
            ];
            $name = self::storeUploadedImage($one, $error);

            if ($name === '') {
                $message = $error;
                continue;
            }

            $this->addProductImage($productId, $name);
            $existing++;
        }

        return $message;
    }

    public function addProduct($cat, $title, $price, $desc, $image, $keywords, $sizes = [])
    {
        return $this->product->addProduct(
            $cat, $title, $price, $desc, $image, $keywords, $sizes
        );
    }

    public function updateProduct($id, $cat, $title, $price, $desc, $image, $keywords, $sizes = [])
    {
        return $this->product->updateProduct(
            $id, $cat, $title, $price, $desc, $image, $keywords, $sizes
        );
    }

    public function getProductById($id) { return $this->product->getProductById($id); }
    public function getAllProducts() { return $this->product->getAllProducts(); }
    public function getFeaturedProducts($limit = 6) { return $this->product->getFeaturedProducts($limit); }
    public function getProductsByCategory($id) { return $this->product->getProductsByCategory($id); }
    public function searchProducts($query) { return $this->product->searchProducts($query); }
    public function getShopProducts($filters) { return $this->product->getShopProducts($filters); }
    public function getAvailableShopSizes() { return $this->product->getAvailableShopSizes(); }
    public function getPriceBounds() { return $this->product->getPriceBounds(); }
    public function getProductSizes($id) { return $this->product->getProductSizes($id); }
    public function getProductSize($id, $sizeId) { return $this->product->getProductSize($id, $sizeId); }
    public function deleteProduct($id)
    {
        $product = $this->product->getProductById($id);
        $files = $product ? array_merge(
            [(string) $product['product_image']],
            array_column($this->product->getProductImages($id), 'image_file'),
            $this->optionImageFiles($id)
        ) : [];

        if (!$this->product->deleteProduct($id)) {
            return false;
        }

        $this->removeUnusedUploads($files);
        return true;
    }

    public function removeUnusedUploads(array $files)
    {
        $dir = __DIR__ . '/../images/products/';
        foreach (array_unique(array_filter(array_map('basename', array_map('strval', $files)))) as $file) {
            if (strpos($file, 'product_') === 0 && is_file($dir . $file) && !$this->product->imageInUse($file)) {
                @unlink($dir . $file);
            }
        }
    }

    public function optionImageFiles($productId)
    {
        return array_values(array_filter(array_column($this->getSizeDetails($productId), 'image')));
    }

    public function saveSizeDetails($productId, array $details)
    {
        $this->product->saveSizeDetails((int) $productId, $details);
    }

    public function getSizeDetails($productId)
    {
        return $this->product->getSizeDetails((int) $productId);
    }

    public function saveStockFromForm($productId, array $sizeIds, array $post, array $files = [])
    {
        require_once __DIR__ . '/../classes/StockClass.php';

        $message = '';
        $details = [];
        foreach ($sizeIds as $sizeId) {
            $sizeId = (int) $sizeId;
            $price = $post['size_price'][$sizeId] ?? '';
            $price = $price === '' ? null : filter_var($price, FILTER_VALIDATE_FLOAT);
            $details[$sizeId] = [
                'price' => ($price === false || $price === null || $price < 0) ? null : round($price, 2),
                'stock' => max(0, (int) ($post['size_stock'][$sizeId] ?? 0)),
            ];
            foreach (['width_cm' => 'size_width', 'depth_cm' => 'size_depth', 'height_cm' => 'size_height'] as $column => $field) {
                $raw = trim((string) ($post[$field][$sizeId] ?? ''));
                $value = $raw === '' ? null : filter_var($raw, FILTER_VALIDATE_FLOAT);
                if ($value === false || ($value !== null && ($value <= 0 || $value > 10000))) {
                    $message = 'Option sizes must be between 0 and 10,000 cm; the ones that were not have been left empty.';
                    $value = null;
                }
                $details[$sizeId][$column] = $value === null ? null : round($value, 1);
            }
        }

        if (!$details) {
            (new StockClass())->setStock($productId, 0, max(0, (int) ($post['product_stock'] ?? 0)));
            return $message;
        }

        $this->saveSizeDetails($productId, $details);

        $before = $this->getSizeDetails($productId);
        $replaced = [];
        foreach (array_keys($details) as $sizeId) {
            $old = $before[$sizeId]['image'] ?? null;
            $upload = isset($files['option_image']['error'][$sizeId]) ? [
                'name' => $files['option_image']['name'][$sizeId],
                'tmp_name' => $files['option_image']['tmp_name'][$sizeId],
                'error' => $files['option_image']['error'][$sizeId],
                'size' => $files['option_image']['size'][$sizeId],
            ] : null;

            if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
                $name = self::storeUploadedImage($upload, $error);
                if ($name === '') {
                    $message = $error;
                    continue;
                }
                $this->product->setOptionImage($productId, $sizeId, $name);
                $replaced[] = $old;
            } elseif (!empty($post['remove_option_image'][$sizeId]) && $old !== null) {
                $this->product->setOptionImage($productId, $sizeId, null);
                $replaced[] = $old;
            }
        }
        $this->removeUnusedUploads($replaced);

        return $message;
    }
}
