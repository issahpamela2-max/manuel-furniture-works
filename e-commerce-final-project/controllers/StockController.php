<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../classes/StockClass.php';

class StockController
{
    private $stock;

    public function __construct()
    {
        $this->stock = new StockClass();
    }

    public function getAvailable($productId, $sizeId)
    {
        return $this->stock->getAvailable((int) $productId, (int) $sizeId);
    }

    public function getSizeStock($productId)
    {
        return $this->stock->getSizeStock((int) $productId);
    }

    public function isInStock($productId, $hasOptions)
    {
        return $hasOptions
            ? array_sum($this->getSizeStock($productId)) > 0
            : $this->getAvailable($productId, 0) > 0;
    }

    public function getInventory()
    {
        return $this->stock->getInventory();
    }

    public function getLowStock()
    {
        return $this->stock->getLowStock(HM_LOW_STOCK);
    }

    public function saveCounts(array $counts)
    {
        $saved = 0;
        $invalid = 0;

        foreach ($counts as $productId => $sizes) {
            if (!is_array($sizes)) {
                continue;
            }
            foreach ($sizes as $sizeId => $qty) {
                $qty = trim((string) $qty);
                if (!preg_match('/^\d{1,6}$/', $qty) || (int) $qty > 100000 || !$this->stock->stockLineExists((int) $productId, (int) $sizeId)) {
                    $invalid++;
                    continue;
                }
                if ($this->getAvailable($productId, $sizeId) !== (int) $qty) {
                    $this->stock->setStock((int) $productId, (int) $sizeId, (int) $qty);
                    $saved++;
                }
            }
        }

        return ['saved' => $saved, 'invalid' => $invalid];
    }
}
