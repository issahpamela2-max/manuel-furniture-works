<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/PromoClass.php';

class PromoController
{
    private $promo;

    public function __construct()
    {
        $this->promo = new PromoClass();
    }

    public static function clean($code)
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $code));
    }

    public function evaluate($code, $subtotal)
    {
        $code = self::clean($code);
        if ($code === '') {
            return 'Enter a promo code.';
        }

        $promo = $this->promo->getByCode($code);
        $today = date('Y-m-d');

        if (!$promo || (int) $promo['is_active'] !== 1) {
            return 'That promo code is not valid.';
        }
        if (!empty($promo['starts_on']) && $today < $promo['starts_on']) {
            return 'That promo code starts on ' . date('j F Y', strtotime($promo['starts_on'])) . '.';
        }
        if (!empty($promo['ends_on']) && $today > $promo['ends_on']) {
            return 'That promo code has expired.';
        }
        if ($promo['usage_limit'] !== null && (int) $promo['times_used'] >= (int) $promo['usage_limit']) {
            return 'That promo code has been fully used.';
        }
        if ((float) $subtotal < (float) $promo['min_subtotal']) {
            return 'That code needs an order of at least ' . hm_money($promo['min_subtotal']) . ' before delivery.';
        }

        if ($promo['discount_type'] === 'percent') {
            $discount = (float) $subtotal * (float) $promo['discount_value'] / 100;
            if ($promo['max_discount'] !== null && (float) $promo['max_discount'] > 0) {
                $discount = min($discount, (float) $promo['max_discount']);
            }
        } else {
            $discount = (float) $promo['discount_value'];
        }
        $discount = round(max(0, min($discount, (float) $subtotal)), 2);

        return ['code' => $promo['code'], 'discount' => $discount, 'description' => $promo['description']];
    }

    public static function offerLabel(array $promo)
    {
        if ($promo['discount_type'] === 'percent') {
            $label = rtrim(rtrim(number_format((float) $promo['discount_value'], 2, '.', ''), '0'), '.') . '% off';
            if ($promo['max_discount'] !== null && (float) $promo['max_discount'] > 0) {
                $label .= ' (up to ' . hm_money($promo['max_discount']) . ')';
            }
            return $label;
        }
        return hm_money($promo['discount_value']) . ' off';
    }

    public function recordUse($code)
    {
        if ($code !== null && $code !== '') {
            $this->promo->recordUse($code);
        }
    }

    public function getAll()
    {
        return $this->promo->getAll();
    }

    public function get($promoId)
    {
        return $this->promo->get((int) $promoId);
    }

    public function delete($promoId)
    {
        return $this->promo->delete((int) $promoId);
    }

    public function save($promoId, array $in)
    {
        $code = self::clean($in['code'] ?? '');
        $description = trim(strip_tags((string) ($in['description'] ?? '')));
        $type = ($in['type'] ?? '') === 'fixed' ? 'fixed' : 'percent';
        $value = trim((string) ($in['value'] ?? ''));
        $min = trim((string) ($in['min'] ?? ''));
        $max = trim((string) ($in['max'] ?? ''));
        $limit = trim((string) ($in['limit'] ?? ''));
        $starts = trim((string) ($in['starts'] ?? ''));
        $ends = trim((string) ($in['ends'] ?? ''));

        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            return 'Codes are 3 to 30 letters or numbers (dashes and underscores allowed).';
        }
        if (mb_strlen($description) > 120) {
            return 'The description must be 120 characters or fewer.';
        }
        if (!is_numeric($value) || (float) $value <= 0) {
            return 'Enter the discount, more than 0.';
        }
        if ($type === 'percent' && (float) $value > 90) {
            return 'A percentage discount can be at most 90%.';
        }
        if ($min !== '' && (!is_numeric($min) || (float) $min < 0)) {
            return 'The minimum spend must be 0 or more.';
        }
        if ($max !== '' && (!is_numeric($max) || (float) $max <= 0)) {
            return 'The largest discount must be more than 0, or left empty.';
        }
        if ($limit !== '' && (!ctype_digit($limit) || (int) $limit < 1)) {
            return 'The use limit must be a whole number of 1 or more, or left empty.';
        }
        foreach ([$starts, $ends] as $date) {
            if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return 'Enter the dates as day, month and year.';
            }
        }
        if ($starts !== '' && $ends !== '' && $ends < $starts) {
            return 'The end date must be on or after the start date.';
        }
        if ($this->promo->codeExists($code, (int) $promoId)) {
            return 'There is already a code called ' . $code . '.';
        }

        $saved = $this->promo->save((int) $promoId, [
            'code' => $code,
            'description' => $description,
            'type' => $type,
            'value' => round((float) $value, 2),
            'min' => $min === '' ? 0.0 : round((float) $min, 2),
            'max' => $type === 'percent' && $max !== '' ? round((float) $max, 2) : null,
            'starts' => $starts !== '' ? $starts : null,
            'ends' => $ends !== '' ? $ends : null,
            'limit' => $limit !== '' ? (int) $limit : null,
            'active' => !empty($in['active']) ? 1 : 0,
        ]);

        return $saved ? true : 'The code could not be saved.';
    }
}
