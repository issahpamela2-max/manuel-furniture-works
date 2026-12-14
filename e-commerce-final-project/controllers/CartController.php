<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/../classes/StockClass.php';

class CartController
{
    private $cartModel;
    private $productModel;
    private $stock;

    public $lastMessage = '';

    public function __construct()
    {
        $this->cartModel = new CartClass();
        $this->productModel = new ProductClass();
        $this->stock = new StockClass();
    }

    public function qtyInCart($product_id, $customer_id = 0, $size_id = 0)
    {
        foreach ($this->rawCartItems($customer_id) as $item) {
            if ((int) $item['p_id'] === (int) $product_id && (int) $item['size_id'] === (int) $size_id) {
                return (int) $item['qty'];
            }
        }
        return 0;
    }

    public function stockProblems($customer_id = 0)
    {
        $problems = [];
        foreach ($this->getCartItems($customer_id) as $item) {
            if ((int) $item['qty'] > (int) $item['stock']) {
                $problems[] = $item;
            }
        }
        return $problems;
    }

    private function ensureGuestCart()
    {
        if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
            $_SESSION['guest_cart'] = [];
            foreach ((array) hm_get_signed_cookie(HM_COOKIE_CART) as $key => $qty) {
                if (preg_match('/^\d{1,9}:\d{1,9}$/', (string) $key) && (int) $qty > 0 && (int) $qty <= 1000) {
                    $_SESSION['guest_cart'][$key] = (int) $qty;
                }
            }
        }

        foreach ($_SESSION['guest_cart'] as $key => $qty) {
            if (strpos((string) $key, ':') === false) {
                unset($_SESSION['guest_cart'][$key]);
                $_SESSION['guest_cart'][(int) $key . ':0'] = (int) $qty;
            }
        }
    }

    private function isGuest()
    {
        return !is_logged_in();
    }

    private function saveGuestCart()
    {
        $cart = array_slice($_SESSION['guest_cart'] ?? [], 0, 50, true);
        if ($cart) {
            hm_set_signed_cookie(HM_COOKIE_CART, $cart, HM_COOKIE_DAYS);
        } elseif (isset($_COOKIE[HM_COOKIE_CART])) {
            hm_set_cookie(HM_COOKIE_CART, '', 0);
        }
    }

    private function guestKey($product_id, $size_id)
    {
        return (int) $product_id . ':' . (int) $size_id;
    }

    public function productHasSizes($product_id)
    {
        return count($this->productModel->getProductSizes((int) $product_id)) > 0;
    }

    public function isValidSize($product_id, $size_id)
    {
        $size_id = (int) $size_id;

        if (!$this->productHasSizes($product_id)) {
            return $size_id === 0;
        }

        return $size_id > 0 && $this->productModel->getProductSize($product_id, $size_id) !== false;
    }

    public function isInCart($product_id, $customer_id = 0, $size_id = 0)
    {
        if ($this->isGuest()) {
            $this->ensureGuestCart();
            return isset($_SESSION['guest_cart'][$this->guestKey($product_id, $size_id)]);
        }

        return $this->cartModel->isInCart((int) $product_id, (int) $customer_id, (int) $size_id);
    }

    public function addToCart($product_id, $qty, $customer_id = 0, $size_id = 0)
    {
        $product_id = (int) $product_id;
        $qty = (int) $qty;
        $size_id = (int) $size_id;

        if ($product_id < 1 || $qty < 1) {
            return false;
        }

        if ($this->productModel->getProductById($product_id) === false) {
            return false;
        }

        if (!$this->isValidSize($product_id, $size_id)) {
            return false;
        }

        $available = $this->stock->getAvailable($product_id, $size_id);
        $inCart = $this->qtyInCart($product_id, $customer_id, $size_id);

        if ($available <= 0) {
            $this->lastMessage = 'Sorry, this item is out of stock.';
            return false;
        }

        if ($inCart + $qty > $available) {
            $qty = $available - $inCart;
            if ($qty <= 0) {
                $this->lastMessage = 'You already have all ' . $available . ' in stock in your cart.';
                return false;
            }
            $this->lastMessage = 'Only ' . $available . ' in stock, so your cart now has ' . $available . '.';
        }

        if ($this->isGuest()) {
            $this->ensureGuestCart();
            $key = $this->guestKey($product_id, $size_id);
            $_SESSION['guest_cart'][$key] = ($_SESSION['guest_cart'][$key] ?? 0) + $qty;
            $this->saveGuestCart();
            return true;
        }

        return $this->cartModel->addToCart($product_id, $qty, (int) $customer_id, $size_id);
    }

    public function getCartItems($customer_id = 0)
    {
        $items = $this->rawCartItems($customer_id);

        foreach ($items as &$item) {
            $item['stock'] = $this->stock->getAvailable((int) $item['p_id'], (int) ($item['size_id'] ?? 0));
        }
        unset($item);

        return $items;
    }

    private function rawCartItems($customer_id = 0)
    {
        if (!$this->isGuest()) {
            return $this->cartModel->getCartItems((int) $customer_id);
        }

        $this->ensureGuestCart();
        $items = [];

        foreach ($_SESSION['guest_cart'] as $key => $qty) {
            [$productId, $sizeId] = array_map('intval', explode(':', $key));
            $product = $this->productModel->getProductById($productId);
            $size = $sizeId > 0 ? $this->productModel->getProductSize($productId, $sizeId) : null;

            if ($product === false || $size === false) {
                unset($_SESSION['guest_cart'][$key]);
                continue;
            }

            $items[] = [
                'c_id' => 0,
                'p_id' => $productId,
                'size_id' => $sizeId,
                'qty' => (int) $qty,
                'product_title' => $product['product_title'],
                'product_price' => $size ? $size['price'] : $product['product_price'],
                'product_image' => $product['product_image'] ?? '',
                'origin' => $product['origin'] ?? 'manufactured',
                'size_name' => $size ? $size['size_name'] : null,
                'option_type' => $size ? $size['option_type'] : null,
            ];
        }

        return $items;
    }

    public function getCartCount($customer_id = 0)
    {
        if ($this->isGuest()) {
            $this->ensureGuestCart();
            return (int) array_sum(array_map('intval', $_SESSION['guest_cart']));
        }

        return $this->cartModel->getCartCount((int) $customer_id);
    }

    public function getCartTotal($customer_id = 0)
    {
        $total = 0.0;

        foreach ($this->rawCartItems($customer_id) as $item) {
            $total += (int) $item['qty'] * (float) $item['product_price'];
        }

        return $total;
    }

    public function updateQty($product_id, $new_qty, $customer_id = 0, $size_id = 0)
    {
        $product_id = (int) $product_id;
        $new_qty = (int) $new_qty;

        if ($product_id < 1 || $new_qty < 1) {
            return false;
        }

        $available = $this->stock->getAvailable($product_id, $size_id);
        if ($new_qty > $available) {
            $new_qty = max(1, $available);
            $this->lastMessage = $available > 0
                ? 'Only ' . $available . ' in stock, so the quantity is now ' . $available . '.'
                : 'This item is out of stock. Remove it to continue to checkout.';
        }

        if ($this->isGuest()) {
            $this->ensureGuestCart();
            $key = $this->guestKey($product_id, $size_id);

            if (!isset($_SESSION['guest_cart'][$key])) {
                return false;
            }

            $_SESSION['guest_cart'][$key] = $new_qty;
            $this->saveGuestCart();
            return true;
        }

        return $this->cartModel->updateQty($product_id, $new_qty, (int) $customer_id, (int) $size_id);
    }

    public function removeFromCart($product_id, $customer_id = 0, $size_id = 0)
    {
        if ($this->isGuest()) {
            $this->ensureGuestCart();
            unset($_SESSION['guest_cart'][$this->guestKey($product_id, $size_id)]);
            $this->saveGuestCart();
            return true;
        }

        return $this->cartModel->removeFromCart((int) $product_id, (int) $customer_id, (int) $size_id);
    }

    public function clearCart($customer_id = 0)
    {
        if ($this->isGuest()) {
            $_SESSION['guest_cart'] = [];
            $this->saveGuestCart();
            return true;
        }

        return $this->cartModel->clearCart((int) $customer_id);
    }

    public function mergeGuestCartIntoCustomer($customer_id)
    {
        $customer_id = (int) $customer_id;

        if ($customer_id < 1) {
            return false;
        }

        $this->ensureGuestCart();

        foreach ($_SESSION['guest_cart'] as $key => $qty) {
            [$productId, $sizeId] = array_map('intval', explode(':', $key));
            $qty = (int) $qty;

            if ($productId > 0 && $qty > 0) {
                $this->cartModel->addToCart($productId, $qty, $customer_id, $sizeId);
            }
        }

        $_SESSION['guest_cart'] = [];
        hm_set_cookie(HM_COOKIE_CART, '', 0);

        return true;
    }
}
