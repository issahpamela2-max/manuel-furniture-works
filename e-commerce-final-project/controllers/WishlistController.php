<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/WishlistClass.php';

class WishlistController
{
    private $wishlist;

    public function __construct()
    {
        $this->wishlist = new WishlistClass();
    }

    public function toggle($customerId, $productId)
    {
        if ($this->wishlist->has($customerId, $productId)) {
            $this->wishlist->remove($customerId, $productId);
            return false;
        }
        return $this->wishlist->add($customerId, $productId);
    }

    public function remove($customerId, $productId)
    {
        return $this->wishlist->remove((int) $customerId, (int) $productId);
    }

    public function has($customerId, $productId)
    {
        return $customerId > 0 && $this->wishlist->has((int) $customerId, (int) $productId);
    }

    public function getProductIds($customerId)
    {
        return $customerId > 0 ? $this->wishlist->getProductIds((int) $customerId) : [];
    }

    public function getItems($customerId)
    {
        return $this->wishlist->getItems((int) $customerId);
    }

    public function count($customerId)
    {
        return $customerId > 0 ? $this->wishlist->count((int) $customerId) : 0;
    }
}
