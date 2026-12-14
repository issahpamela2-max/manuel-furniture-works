<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/DeliveryClass.php';

class DeliveryController
{
    private $delivery;

    public function __construct()
    {
        $this->delivery = new DeliveryClass();
    }

    public function getAreasByRegion()
    {
        $groups = [];
        foreach ($this->delivery->getActiveAreas() as $area) {
            $groups[$area['region'] !== '' ? $area['region'] : 'Other areas'][] = $area;
        }
        return $groups;
    }

    public function resolveChoice($fulfilment, $areaId)
    {
        if ($fulfilment === 'pickup') {
            return ['fulfilment' => 'pickup', 'area' => null, 'fee' => 0.0];
        }

        if ($fulfilment !== 'delivery') {
            return 'Choose delivery or in-store pickup.';
        }

        $area = (int) $areaId > 0 ? $this->delivery->getArea($areaId, true) : false;
        if (!$area) {
            return 'Choose the area we should deliver to.';
        }

        return ['fulfilment' => 'delivery', 'area' => $area, 'fee' => (float) $area['delivery_fee']];
    }

    public function getAllAreas()
    {
        return $this->delivery->getAllAreas();
    }

    public function getArea($areaId)
    {
        return $this->delivery->getArea($areaId);
    }

    public function saveArea($areaId, array $data)
    {
        $region = trim(strip_tags($data['region'] ?? ''));
        $name = trim(strip_tags($data['name'] ?? ''));
        $days = trim(strip_tags($data['days'] ?? ''));
        $feeText = trim((string) ($data['fee'] ?? ''));
        $active = !empty($data['active']) ? 1 : 0;
        $sort = max(0, min(9999, (int) ($data['sort'] ?? 0)));

        if ($name === '' || mb_strlen($name) > 80) {
            return 'Area names must be between 1 and 80 characters.';
        }
        if ($region === '' || mb_strlen($region) > 60) {
            return 'Enter a region of up to 60 characters, for example "Obuasi" or "Rest of Ghana".';
        }
        if (mb_strlen($days) > 40) {
            return 'The delivery time must be 40 characters or fewer.';
        }
        if (!is_numeric($feeText) || (float) $feeText < 0 || (float) $feeText > 99999) {
            return 'Enter a delivery fee between GH₵0 and GH₵99,999.';
        }
        if ($this->delivery->nameExists($name, $areaId)) {
            return 'There is already an area called "' . $name . '".';
        }

        $fee = round((float) $feeText, 2);
        $days = $days !== '' ? $days : null;

        $saved = $areaId > 0
            ? $this->delivery->updateArea((int) $areaId, $region, $name, $fee, $days, $active, $sort)
            : $this->delivery->addArea($region, $name, $fee, $days, $active, $sort);

        return $saved ? true : 'The area could not be saved.';
    }

    public function deleteArea($areaId)
    {
        return $this->delivery->deleteArea($areaId);
    }
}
