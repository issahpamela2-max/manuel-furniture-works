<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/SupplierClass.php';
require_once __DIR__ . '/../core/validation.php';

class SupplierController
{
    private $suppliers;

    public function __construct()
    {
        $this->suppliers = new SupplierClass();
    }

    public function getAll()
    {
        return $this->suppliers->getAll();
    }

    public function get($supplierId)
    {
        return $this->suppliers->get((int) $supplierId);
    }

    public function delete($supplierId)
    {
        return $this->suppliers->delete((int) $supplierId);
    }

    public function save($supplierId, array $in)
    {
        $clean = function ($key, $max) use ($in) {
            $value = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($in[$key] ?? ''))));
            return mb_substr($value, 0, $max);
        };
        $name = $clean('name', 120);
        $email = strtolower($clean('email', 100));
        $phone = $clean('phone', 20);

        if ($name === '') {
            return 'Enter the supplier\'s name.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Enter a valid email address, or leave it empty.';
        }
        if ($phone !== '' && hm_check_phone($phone) !== '') {
            return hm_check_phone($phone);
        }
        if ($this->suppliers->nameExists($name, (int) $supplierId)) {
            return 'There is already a supplier called "' . $name . '".';
        }

        $orNull = function ($v) { return $v !== '' ? $v : null; };
        $ok = $this->suppliers->save((int) $supplierId, [
            'name' => $name,
            'contact' => $orNull($clean('contact', 100)),
            'phone' => $orNull($phone !== '' ? hm_normalise_phone($phone) : ''),
            'email' => $orNull($email),
            'location' => $orNull($clean('location', 120)),
            'notes' => $orNull(mb_substr(trim(strip_tags((string) ($in['notes'] ?? ''))), 0, 500)),
        ]);

        return $ok ? true : 'The supplier could not be saved.';
    }
}
