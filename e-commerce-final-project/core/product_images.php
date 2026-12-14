<?php
// AI use: approach discussed with AI; implemented and modified by me.

function hm_slug($text)
{
    $slug = strtolower(trim((string) $text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

function hm_product_gallery($product)
{
    $dir = __DIR__ . '/../images/products/';
    $photos = [];
    $seen = [];

    $add = function ($file, $label) use (&$photos, &$seen, $dir) {
        $file = basename($file);
        if ($file === '' || isset($seen[$file]) || !is_file($dir . $file)) {
            return;
        }
        $seen[$file] = true;
        $photos[] = [
            'src' => BASE_URL . 'images/products/' . rawurlencode($file),
            'label' => $label,
        ];
    };

    $title = $product['product_title'] ?? '';
    $add($product['product_image'] ?? '', $title);

    if (!empty($product['product_id'])) {
        require_once __DIR__ . '/../controllers/ProductController.php';
        foreach ((new ProductController())->getProductImages((int) $product['product_id']) as $image) {
            $add($image['image_file'], $title);
        }
    }

    return $photos;
}

function hm_category_banner($categoryName, $parentName = null)
{
    $dir = __DIR__ . '/../images/categories/';

    foreach ([$categoryName, $parentName] as $name) {
        if ($name === null || $name === '') {
            continue;
        }
        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $ext) {
            $file = hm_slug($name) . '.' . $ext;
            if (is_file($dir . $file)) {
                return BASE_URL . 'images/categories/' . $file;
            }
        }
    }

    return null;
}

function hm_size_label($sizeName)
{
    $label = trim((string) $sizeName);
    return preg_replace('/^(\d+(?:\.\d+)?)\s*(ml|g|kg|l)$/i', '$1 $2', $label);
}

function hm_size_key($sizeName)
{
    return strtolower(preg_replace('/\s+/', '', (string) $sizeName));
}

function hm_product_media($product, array $options = [])
{
    $all = hm_product_gallery($product);
    $extras = array_slice($all, 1);
    $byOption = [];

    foreach ($options as $option) {
        $file = basename((string) ($option['option_image'] ?? ''));
        if ($file === '' || !is_file(__DIR__ . '/../images/products/' . $file)) {
            continue;
        }
        $src = BASE_URL . 'images/products/' . rawurlencode($file);
        $label = ($product['product_title'] ?? '') . ' in ' . $option['size_name'];
        $rest = array_values(array_filter($extras, function ($photo) use ($src) { return $photo['src'] !== $src; }));
        $byOption[(int) $option['size_id']] = array_merge([['src' => $src, 'label' => $label]], $rest);
    }

    return ['all' => $all, 'options' => $byOption];
}

function hm_cart_image($item, $sizeName = '')
{
    $dir = __DIR__ . '/../images/products/';
    $productId = (int) ($item['p_id'] ?? $item['product_id'] ?? 0);
    $sizeId = (int) ($item['size_id'] ?? 0);

    if ($productId > 0 && $sizeId > 0) {
        require_once __DIR__ . '/../controllers/ProductController.php';
        $option = (new ProductController())->getProductSize($productId, $sizeId);
        $file = $option ? basename((string) ($option['option_image'] ?? '')) : '';
        if ($file !== '' && is_file($dir . $file)) {
            return BASE_URL . 'images/products/' . rawurlencode($file);
        }
    }

    $main = basename(trim($item['product_image'] ?? ''));
    if ($main !== '' && is_file($dir . $main)) {
        return BASE_URL . 'images/products/' . rawurlencode($main);
    }

    return null;
}

function hm_money($amount)
{
    return 'GH₵' . number_format((float) $amount, 2);
}

function hm_e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
