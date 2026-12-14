<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/db_class.php';

class ProductClass extends Database
{

public function addCategory($name, $parentId = null)
{
    if ($parentId === null) {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_categories (cat_name, parent_category_id)
             VALUES (?, NULL)"
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $name);

    } else {
        $parentId = (int) $parentId;

        $parent = $this->getCategoryById($parentId);

        if (
            $parent === false ||
            $parent['parent_category_id'] !== null
        ) {
            return false;
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO hm_categories (cat_name, parent_category_id)
             VALUES (?, ?)"
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("si", $name, $parentId);
    }

    return $stmt->execute();
}

public function getAllCategories()
{
    $result = $this->conn->query(
        "SELECT
            c.*,
            p.cat_name AS parent_category_name
         FROM hm_categories c
         LEFT JOIN hm_categories p
            ON c.parent_category_id = p.cat_id
         ORDER BY
            COALESCE(p.sort_order, c.sort_order),
            COALESCE(p.cat_name, c.cat_name),
            (c.parent_category_id IS NOT NULL),
            c.sort_order,
            c.cat_name"
    );

    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

    public function getMainCategories()
    {
        $result = $this->conn->query(
            "SELECT *
             FROM hm_categories
             WHERE parent_category_id IS NULL
             ORDER BY sort_order, cat_name"
        );

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function lastInsertId()
    {
        return (int) $this->conn->insert_id;
    }

    public function saveCategoryDisplay($id, $description, $image, $showOnHome)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_categories SET cat_description = ?, cat_image = ?, show_on_home = ? WHERE cat_id = ?"
        );
        $id = (int) $id;
        $show = $showOnHome ? 1 : 0;
        $stmt->bind_param("ssii", $description, $image, $show, $id);
        return $stmt->execute();
    }

    public function getHomeCategories()
    {
        $result = $this->conn->query(
            "SELECT c.* FROM hm_categories c
             LEFT JOIN hm_categories p ON p.cat_id = c.parent_category_id
             WHERE c.show_on_home = 1
             ORDER BY (c.parent_category_id IS NULL), COALESCE(p.sort_order, c.sort_order), c.sort_order, c.cat_id"
        );
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getCategoryById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM hm_categories WHERE cat_id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: false;
    }

public function updateCategory($id, $name, $parentId = null)
{
    $id = (int) $id;

    $existingCategory = $this->getCategoryById($id);

    if ($existingCategory === false) {
        return false;
    }

    if ($parentId === null) {

        $stmt = $this->conn->prepare(
            "UPDATE hm_categories
             SET cat_name = ?, parent_category_id = NULL
             WHERE cat_id = ?"
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("si", $name, $id);

    } else {
        $parentId = (int) $parentId;

        if ($parentId === $id) {
            return false;
        }

        $parent = $this->getCategoryById($parentId);

        if (
            $parent === false ||
            $parent['parent_category_id'] !== null
        ) {
            return false;
        }

        $children = $this->conn->prepare(
            "SELECT cat_id
             FROM hm_categories
             WHERE parent_category_id = ?
             LIMIT 1"
        );

        if (!$children) {
            return false;
        }

        $children->bind_param("i", $id);
        $children->execute();

        if ($children->get_result()->num_rows > 0) {
            return false;
        }

        $stmt = $this->conn->prepare(
            "UPDATE hm_categories
             SET cat_name = ?, parent_category_id = ?
             WHERE cat_id = ?"
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("sii", $name, $parentId, $id);
    }

    return $stmt->execute();
}

    public function deleteCategory($id)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM hm_categories WHERE cat_id = ?"
        );
        $stmt->bind_param("i", $id);

        return $stmt->execute();
    }

    public function countCategoryUse($id)
    {
        $id = (int) $id;
        $stmt = $this->conn->prepare(
            "SELECT (SELECT COUNT(*) FROM hm_products WHERE product_cat = ?) AS products,
                    (SELECT COUNT(*) FROM hm_categories WHERE parent_category_id = ?) AS children"
        );
        $stmt->bind_param("ii", $id, $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return ['products' => (int) $row['products'], 'children' => (int) $row['children']];
    }

    public function categoryExists($name)
    {
        $stmt = $this->conn->prepare(
            "SELECT cat_id FROM hm_categories WHERE cat_name = ?"
        );
        $stmt->bind_param("s", $name);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public function getAllSizes()
    {
        $result = $this->conn->query(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM hm_product_size_options o WHERE o.size_id = s.size_id) AS product_count
             FROM hm_product_sizes s
             ORDER BY FIELD(s.option_type, 'size', 'colour', 'material', 'finish'), s.sort_order, s.size_name"
        );

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getOptionById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_product_sizes WHERE size_id = ?");
        $id = (int) $id;
        $stmt->bind_param("i", $id);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function optionExists($type, $name, $exceptId = 0)
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM hm_product_sizes WHERE option_type = ? AND size_name = ? AND size_id <> ?"
        );
        $exceptId = (int) $exceptId;
        $stmt->bind_param("ssi", $type, $name, $exceptId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public function addOption($type, $name, $swatch = null, $sortOrder = 0)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_product_sizes (option_type, size_name, swatch_hex, sort_order) VALUES (?, ?, ?, ?)"
        );
        $sortOrder = (int) $sortOrder;
        $stmt->bind_param("sssi", $type, $name, $swatch, $sortOrder);

        return $stmt->execute();
    }

    public function updateOption($id, $type, $name, $swatch = null, $sortOrder = 0)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_product_sizes SET option_type = ?, size_name = ?, swatch_hex = ?, sort_order = ? WHERE size_id = ?"
        );
        $id = (int) $id;
        $sortOrder = (int) $sortOrder;
        $stmt->bind_param("sssii", $type, $name, $swatch, $sortOrder, $id);

        return $stmt->execute();
    }

    public function deleteOption($id)
    {
        $id = (int) $id;
        $stmt = $this->conn->prepare(
            "SELECT
                (SELECT COUNT(*) FROM hm_product_size_options WHERE size_id = ?) +
                (SELECT COUNT(*) FROM hm_orderdetails WHERE size_id = ?) +
                (SELECT COUNT(*) FROM hm_cart WHERE size_id = ?) AS uses"
        );
        $stmt->bind_param("iii", $id, $id, $id);
        $stmt->execute();

        if ((int) $stmt->get_result()->fetch_assoc()['uses'] > 0) {
            return false;
        }

        $delete = $this->conn->prepare("DELETE FROM hm_product_sizes WHERE size_id = ?");
        $delete->bind_param("i", $id);

        return $delete->execute() && $delete->affected_rows > 0;
    }

    public function getProductSizeIds($productId)
    {
        $stmt = $this->conn->prepare(
            "SELECT size_id
             FROM hm_product_size_options
             WHERE product_id = ?"
        );

        $stmt->bind_param("i", $productId);
        $stmt->execute();

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        return array_map('intval', array_column($rows, 'size_id'));
    }

    private function saveProductSizes($productId, $sizeIds)
    {
        if (!is_array($sizeIds)) {
            $sizeIds = [];
        }

        $cleanIds = array_values(
            array_unique(
                array_filter(
                    array_map('intval', $sizeIds),
                    function ($value) {
                        return $value > 0;
                    }
                )
            )
        );

        if (count($cleanIds) > 0) {
            $placeholders = implode(
                ',',
                array_fill(0, count($cleanIds), '?')
            );

            $check = $this->conn->prepare(
                "SELECT COUNT(*) AS total
                 FROM hm_product_sizes
                 WHERE size_id IN ($placeholders)"
            );

            $types = str_repeat('i', count($cleanIds));
            $bind = [$types];

            foreach ($cleanIds as $index => $value) {
                $bind[] = &$cleanIds[$index];
            }

            call_user_func_array([$check, 'bind_param'], $bind);
            $check->execute();

            $found = (int) $check->get_result()->fetch_assoc()['total'];

            if ($found !== count($cleanIds)) {
                return false;
            }
        }

        if ($cleanIds) {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $delete = $this->conn->prepare(
                "DELETE FROM hm_product_size_options WHERE product_id = ? AND size_id NOT IN ($placeholders)"
            );
            $delete->bind_param('i' . str_repeat('i', count($cleanIds)), $productId, ...$cleanIds);
        } else {
            $delete = $this->conn->prepare("DELETE FROM hm_product_size_options WHERE product_id = ?");
            $delete->bind_param("i", $productId);
        }

        if (!$delete->execute()) {
            return false;
        }

        if (!$cleanIds) {
            return true;
        }

        $insert = $this->conn->prepare(
            "INSERT IGNORE INTO hm_product_size_options
             (product_id, size_id)
             VALUES (?, ?)"
        );

        foreach ($cleanIds as $sizeId) {
            $insert->bind_param("ii", $productId, $sizeId);

            if (!$insert->execute()) {
                return false;
            }
        }

        return true;
    }

public function addProduct(
    $cat,
    $title,
    $price,
    $desc,
    $image,
    $keywords,
    $sizeIds = []
) {
    $this->conn->begin_transaction();

    try {
        $sql = "INSERT INTO hm_products
                (
                    product_cat,
                    product_title,
                    product_price,
                    product_desc,
                    product_image,
                    product_keywords
                )
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            throw new Exception('Could not prepare product insertion.');
        }

        $stmt->bind_param(
            "isdsss",
            $cat,
            $title,
            $price,
            $desc,
            $image,
            $keywords
        );

        if (!$stmt->execute()) {
            throw new Exception('Could not insert product.');
        }

        $id = $this->conn->insert_id;

        if (!$this->saveProductSizes($id, $sizeIds)) {
            throw new Exception('Could not save product sizes.');
        }

        $this->conn->commit();

        return (int) $id;

    } catch (Throwable $e) {
        $this->conn->rollback();

        return false;
    }
}

public function updateProduct(
    $id,
    $cat,
    $title,
    $price,
    $desc,
    $image,
    $keywords,
    $sizeIds = []
) {
    $this->conn->begin_transaction();

    try {
        $sql = "UPDATE hm_products
                SET product_cat = ?,
                    product_title = ?,
                    product_price = ?,
                    product_desc = ?,
                    product_image = ?,
                    product_keywords = ?
                WHERE product_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            throw new Exception('Could not prepare product update.');
        }

        $stmt->bind_param(
            "isdsssi",
            $cat,
            $title,
            $price,
            $desc,
            $image,
            $keywords,
            $id
        );

        if (!$stmt->execute()) {
            throw new Exception('Could not update product.');
        }

        if (!$this->saveProductSizes($id, $sizeIds)) {
            throw new Exception('Could not update product sizes.');
        }

        $this->conn->commit();

        return true;

    } catch (Throwable $e) {
        $this->conn->rollback();

        return false;
    }
}

    public function getAllProducts()
    {
        $result = $this->conn->query(
            "SELECT p.*, c.cat_name
             FROM hm_products p
             LEFT JOIN hm_categories c ON p.product_cat = c.cat_id
             ORDER BY p.product_id DESC"
        );

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getFeaturedProducts($limit = 6)
    {
        $limit = max(1, (int) $limit);

        $stmt = $this->conn->prepare(
            "SELECT p.*, c.cat_name
             FROM hm_products p
             LEFT JOIN hm_categories c ON c.cat_id = p.product_cat
             ORDER BY p.is_featured DESC, p.product_id DESC
             LIMIT ?"
        );

        $stmt->bind_param("i", $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getProductsByCategory($catId)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM hm_products
             WHERE product_cat = ?
             ORDER BY product_id DESC"
        );

        $stmt->bind_param("i", $catId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function searchProducts($query)
    {
        $term = '%' . trim($query) . '%';

        $stmt = $this->conn->prepare(
            "SELECT *
             FROM hm_products
             WHERE product_title LIKE ?
                OR product_keywords LIKE ?
             ORDER BY product_id DESC"
        );

        $stmt->bind_param("ss", $term, $term);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getShopProducts($filters)
    {
        $sql = "SELECT DISTINCT p.*, c.cat_name
                FROM hm_products p
                LEFT JOIN hm_categories c
                    ON p.product_cat = c.cat_id
                LEFT JOIN hm_product_size_options pso
                    ON p.product_id = pso.product_id
                WHERE 1=1";

        $types = '';
        $values = [];

        if (!empty($filters['query'])) {
            $sql .= " AND (
                p.product_title LIKE ?
                OR p.product_keywords LIKE ?
                OR p.product_desc LIKE ?
            )";

            $term = '%' . $filters['query'] . '%';

            array_push($values, $term, $term, $term);
            $types .= 'sss';
        }

        if (!empty($filters['category'])) {
            $sql .= " AND p.product_cat = ?";

            $values[] = (int) $filters['category'];
            $types .= 'i';
        }

        if (!empty($filters['main_category'])) {
            $sql .= " AND (
                p.product_cat = ?
                OR c.parent_category_id = ?
            )";

            $value = (int) $filters['main_category'];

            array_push($values, $value, $value);
            $types .= 'ii';
        }

        if (isset($filters['min_price'])) {
            $sql .= " AND p.product_price >= ?";

            $values[] = (float) $filters['min_price'];
            $types .= 'd';
        }

        if (isset($filters['max_price'])) {
            $sql .= " AND p.product_price <= ?";

            $values[] = (float) $filters['max_price'];
            $types .= 'd';
        }

        if (!empty($filters['size'])) {
            $sql .= " AND pso.size_id = ?";

            $values[] = (int) $filters['size'];
            $types .= 'i';
        }

        $categoryIds = array_values(array_filter(array_map('intval', (array) ($filters['categories'] ?? []))));
        if ($categoryIds) {
            $marks = implode(',', array_fill(0, count($categoryIds), '?'));
            $sql .= " AND (p.product_cat IN ($marks) OR c.parent_category_id IN ($marks))";
            foreach ([1, 2] as $pass) {
                foreach ($categoryIds as $id) {
                    $values[] = $id;
                    $types .= 'i';
                }
            }
        }

        $sizeIds = array_values(array_filter(array_map('intval', (array) ($filters['sizes'] ?? []))));
        if ($sizeIds) {
            $marks = implode(',', array_fill(0, count($sizeIds), '?'));
            $sql .= " AND pso.size_id IN ($marks)";
            foreach ($sizeIds as $id) {
                $values[] = $id;
                $types .= 'i';
            }
        }

        $availability = array_values(array_intersect(
            (array) ($filters['availability'] ?? []),
            ['in_stock', 'made_to_order', 'in_store_only']
        ));
        if ($availability) {
            $marks = implode(',', array_fill(0, count($availability), '?'));
            $sql .= " AND p.availability IN ($marks)";
            foreach ($availability as $value) {
                $values[] = $value;
                $types .= 's';
            }
        }

        if (in_array($filters['origin'] ?? '', ['manufactured', 'sourced'], true)) {
            $sql .= " AND p.origin = ?";
            $values[] = $filters['origin'];
            $types .= 's';
        }

        if (!empty($filters['customisable'])) {
            $sql .= " AND p.is_customisable = 1";
        }

        $sorts = [
            'newest' => 'p.created_at DESC, p.product_id DESC',
            'price_high' => 'p.product_price DESC',
            'price_low' => 'p.product_price ASC',
            'name_az' => 'p.product_title ASC',
            'name_za' => 'p.product_title DESC',
            'recommendation' => 'p.is_featured DESC, p.product_id DESC'
        ];

        $sort = $filters['sort'] ?? 'recommendation';

        $sql .= " ORDER BY " .
            ($sorts[$sort] ?? $sorts['recommendation']);

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        if ($types !== '') {
            $bind = [$types];

            foreach ($values as $key => $value) {
                $bind[] = &$values[$key];
            }

            call_user_func_array(
                [$stmt, 'bind_param'],
                $bind
            );
        }

        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAvailableShopSizes()
    {
        $result = $this->conn->query(
            "SELECT DISTINCT s.size_id, s.size_name, s.option_type, s.swatch_hex, s.sort_order
             FROM hm_product_sizes s
             INNER JOIN hm_product_size_options o
                ON s.size_id = o.size_id
             INNER JOIN hm_products p
                ON p.product_id = o.product_id
             ORDER BY FIELD(s.option_type, 'size', 'colour', 'material', 'finish'), s.sort_order, s.size_name"
        );

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getProductSizes($productId)
    {
        $stmt = $this->conn->prepare(
            "SELECT s.size_id, s.size_name, s.option_type, s.swatch_hex,
                    COALESCE(o.price, p.product_price) AS price,
                    o.option_image, o.width_cm, o.depth_cm, o.height_cm
             FROM hm_product_size_options o
             INNER JOIN hm_product_sizes s ON s.size_id = o.size_id
             INNER JOIN hm_products p ON p.product_id = o.product_id
             WHERE o.product_id = ?
             ORDER BY FIELD(s.option_type, 'size', 'colour', 'material', 'finish'), s.sort_order, price ASC, s.size_id ASC"
        );

        if (!$stmt) {
            return [];
        }

        $productId = (int) $productId;
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    public function getProductSize($productId, $sizeId)
    {
        foreach ($this->getProductSizes($productId) as $size) {
            if ((int) $size['size_id'] === (int) $sizeId) {
                return $size;
            }
        }

        return false;
    }

    public function getPriceBounds()
    {
        $result = $this->conn->query(
            "SELECT
                COALESCE(MIN(product_price), 0) AS min_price,
                COALESCE(MAX(product_price), 1000) AS max_price
             FROM hm_products"
        );

        return $result
            ? $result->fetch_assoc()
            : ['min_price' => 0, 'max_price' => 1000];
    }

    public function deleteProduct($id)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM hm_products WHERE product_id = ?"
        );

        $stmt->bind_param("i", $id);

        return $stmt->execute();
    }

    public function imageInUse($fileName)
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM hm_products WHERE product_image = ?
             UNION SELECT 1 FROM hm_product_images WHERE image_file = ?
             UNION SELECT 1 FROM hm_product_size_options WHERE option_image = ? LIMIT 1"
        );
        $stmt->bind_param("sss", $fileName, $fileName, $fileName);
        $stmt->execute();
        $used = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $used;
    }

public function getProductById($id)
{
    $sql = "SELECT
                p.*,
                c.cat_name
            FROM hm_products p
            LEFT JOIN hm_categories c
                ON p.product_cat = c.cat_id
            WHERE p.product_id = ?";

    $stmt = $this->conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }

    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    $stmt->close();

    return $product ?: false;
}

    public function saveProductDetails($productId, array $d)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_products
             SET origin = ?, supplier_name = ?, supplier_id = ?, material = ?, finish = ?,
                 width_cm = ?, depth_cm = ?, height_cm = ?,
                 availability = ?, lead_time = ?, is_customisable = ?, is_featured = ?
             WHERE product_id = ?"
        );

        $productId = (int) $productId;
        $customisable = !empty($d['is_customisable']) ? 1 : 0;
        $featured = !empty($d['is_featured']) ? 1 : 0;

        $stmt->bind_param(
            "ssissdddssiii",
            $d['origin'],
            $d['supplier_name'],
            $d['supplier_id'],
            $d['material'],
            $d['finish'],
            $d['width_cm'],
            $d['depth_cm'],
            $d['height_cm'],
            $d['availability'],
            $d['lead_time'],
            $customisable,
            $featured,
            $productId
        );

        return $stmt->execute();
    }

    public function getProductImages($productId)
    {
        $stmt = $this->conn->prepare(
            "SELECT image_id, image_file FROM hm_product_images WHERE product_id = ? ORDER BY sort_order, image_id"
        );
        $productId = (int) $productId;
        $stmt->bind_param("i", $productId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function addProductImage($productId, $file)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_product_images (product_id, image_file, sort_order)
             SELECT ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM hm_product_images WHERE product_id = ?"
        );
        $productId = (int) $productId;
        $stmt->bind_param("isi", $productId, $file, $productId);

        return $stmt->execute();
    }

    public function deleteProductImages($productId, array $imageIds)
    {
        $removed = [];
        $productId = (int) $productId;
        $select = $this->conn->prepare("SELECT image_file FROM hm_product_images WHERE image_id = ? AND product_id = ?");
        $delete = $this->conn->prepare("DELETE FROM hm_product_images WHERE image_id = ? AND product_id = ?");

        foreach ($imageIds as $imageId) {
            $imageId = (int) $imageId;
            $select->bind_param("ii", $imageId, $productId);
            $select->execute();
            $row = $select->get_result()->fetch_assoc();

            if ($row) {
                $delete->bind_param("ii", $imageId, $productId);
                $delete->execute();
                $removed[] = $row['image_file'];
            }
        }

        return $removed;
    }

    public function saveSizeDetails($productId, array $details)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_product_size_options
             SET price = ?, stock_qty = ?, width_cm = ?, depth_cm = ?, height_cm = ?
             WHERE product_id = ? AND size_id = ?"
        );
        foreach ($details as $sizeId => $detail) {
            $price = $detail['price'];
            $stock = max(0, (int) $detail['stock']);
            $width = $detail['width_cm'] ?? null;
            $depth = $detail['depth_cm'] ?? null;
            $height = $detail['height_cm'] ?? null;
            $sizeId = (int) $sizeId;
            $stmt->bind_param("didddii", $price, $stock, $width, $depth, $height, $productId, $sizeId);
            $stmt->execute();
        }
        $stmt->close();
    }

    public function setOptionImage($productId, $sizeId, $file)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_product_size_options SET option_image = ? WHERE product_id = ? AND size_id = ?"
        );
        $productId = (int) $productId;
        $sizeId = (int) $sizeId;
        $stmt->bind_param("sii", $file, $productId, $sizeId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getSizeDetails($productId)
    {
        $stmt = $this->conn->prepare(
            "SELECT size_id, price, stock_qty, option_image, width_cm, depth_cm, height_cm
             FROM hm_product_size_options WHERE product_id = ?"
        );
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $details = [];
        foreach ($rows as $row) {
            $details[(int) $row['size_id']] = [
                'price' => $row['price'],
                'stock' => (int) $row['stock_qty'],
                'image' => $row['option_image'],
                'width_cm' => $row['width_cm'],
                'depth_cm' => $row['depth_cm'],
                'height_cm' => $row['height_cm'],
            ];
        }
        return $details;
    }
}
