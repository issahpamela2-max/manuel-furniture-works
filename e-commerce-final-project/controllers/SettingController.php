<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../classes/SettingClass.php';

class SettingController
{
    private $model;

    public function __construct()
    {
        $this->model = new SettingClass();
    }

    public function savedValues()
    {
        return $this->model->getAll();
    }

    public static function tabFields($tab)
    {
        return array_filter(hm_content_fields(), function ($field) use ($tab) {
            return $field['tab'] === $tab;
        });
    }

    public function saveTab($tab, array $post, array $files)
    {
        require_once __DIR__ . '/ProductController.php';
        $fields = self::tabFields($tab);
        $input = is_array($post['s'] ?? null) ? $post['s'] : [];
        $clear = is_array($post['clear'] ?? null) ? $post['clear'] : [];
        $errors = [];
        $values = [];

        foreach ($fields as $key => $field) {
            $label = $field['label'];
            switch ($field['type']) {
                case 'image':
                    $current = (string) hm_setting($key);
                    if (!empty($clear[$key])) {
                        $current = '';
                    }
                    $upload = self::uploadAt($files['img'] ?? null, [$key]);
                    if ($upload) {
                        $error = '';
                        $name = ProductController::storeUploadedImage($upload, $error, 'site');
                        if ($name === '') {
                            $errors[$key] = $label . ': ' . $error;
                            break;
                        }
                        $current = 'site/' . $name;
                    }
                    $values[$key] = $current === '' && empty($field['optional']) ? (string) $field['default'] : $current;
                    break;

                case 'list':
                    $rows = is_array($input[$key] ?? null) ? $input[$key] : [];
                    $clean = [];
                    foreach ($rows as $index => $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $item = [];
                        $filled = false;
                        foreach ($field['fields'] as $subKey => $sub) {
                            if ($sub['type'] === 'image') {
                                $path = !empty($row[$subKey . '_clear']) ? '' : (string) ($row[$subKey] ?? '');
                                if (hm_image_path_url($path) === '') {
                                    $path = '';
                                }
                                $upload = self::uploadAt($files['limg'] ?? null, [$key, $index]);
                                if ($upload) {
                                    $error = '';
                                    $name = ProductController::storeUploadedImage($upload, $error, 'site');
                                    if ($name === '') {
                                        $errors[$key] = $label . ': ' . $error;
                                        continue;
                                    }
                                    $path = 'site/' . $name;
                                }
                                $item[$subKey] = $path;
                                continue;
                            }
                            [$value, $problem] = self::cleanValue($sub, $row[$subKey] ?? '');
                            if ($problem !== '') {
                                $errors[$key] = $label . ' (' . $sub['label'] . '): ' . $problem;
                            }
                            $item[$subKey] = $value;
                            if ($value !== '' && !in_array($sub['type'], ['link', 'icon'], true)) {
                                $filled = true;
                            }
                        }
                        if ($filled) {
                            $clean[] = $item;
                        }
                    }
                    if (count($clean) > ($field['maxItems'] ?? 50)) {
                        $errors[$key] = $label . ': no more than ' . $field['maxItems'] . ' are allowed.';
                    }
                    $values[$key] = $clean;
                    break;

                case 'lines':
                    $text = str_replace("\r", '', (string) ($input[$key] ?? ''));
                    $lines = [];
                    foreach (explode("\n", $text) as $line) {
                        $line = trim(strip_tags($line));
                        if ($line === '') {
                            continue;
                        }
                        if (mb_strlen($line) > ($field['max'] ?? 120)) {
                            $errors[$key] = $label . ': each line must be ' . $field['max'] . ' characters or fewer.';
                        }
                        $lines[] = $line;
                    }
                    $lines = array_values(array_unique($lines));
                    if (!$lines && !empty($field['required'])) {
                        $errors[$key] = $label . ': add at least one line.';
                    }
                    if (count($lines) > ($field['maxItems'] ?? 50)) {
                        $errors[$key] = $label . ': no more than ' . $field['maxItems'] . ' lines.';
                    }
                    $values[$key] = $lines;
                    break;

                default:
                    [$value, $problem] = self::cleanValue($field, $input[$key] ?? ($field['type'] === 'toggle' ? '0' : ''));
                    if ($problem !== '') {
                        $errors[$key] = $label . ': ' . $problem;
                    }
                    $values[$key] = $value;
            }
        }

        if ($errors) {
            return $errors;
        }

        $save = [];
        $remove = [];
        foreach ($values as $key => $value) {
            $default = $fields[$key]['default'] ?? '';
            if (is_array($value)) {
                if ($value === $default) {
                    $remove[] = $key;
                } else {
                    $save[$key] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            } elseif ((string) $value === (string) $default) {
                $remove[] = $key;
            } else {
                $save[$key] = $value;
            }
        }

        if (!$this->model->saveMany($save) || !$this->model->deleteKeys($remove)) {
            return ['' => 'The changes could not be saved. Please try again.'];
        }
        hm_saved_settings(true);
        return [];
    }

    public function resetTab($tab)
    {
        $ok = $this->model->deleteKeys(array_keys(self::tabFields($tab)));
        hm_saved_settings(true);
        return $ok;
    }

    public static function cleanValue(array $field, $raw)
    {
        $value = is_string($raw) ? str_replace("\0", '', $raw) : '';
        $value = $field['type'] === 'rich' || $field['type'] === 'textarea'
            ? trim(str_replace("\r", '', strip_tags($value)))
            : trim(preg_replace('/\s+/u', ' ', strip_tags($value)));
        $max = $field['max'] ?? 255;

        switch ($field['type']) {
            case 'toggle':
                return [$value === '1' ? '1' : '0', ''];
            case 'number':
                if ($value === '' || !is_numeric($value)) {
                    return [$value, 'enter a number.'];
                }
                if ((float) $value < ($field['min'] ?? 0) || (float) $value > ($field['max'] ?? 1000000)) {
                    return [$value, 'enter a number from ' . ($field['min'] ?? 0) . ' to ' . ($field['max'] ?? 1000000) . '.'];
                }
                return [(string) (0 + $value), ''];
            case 'link':
                return [array_key_exists($value, hm_link_choices()) ? $value : 'page:shop', ''];
            case 'icon':
                return [array_key_exists($value, hm_content_icons()) ? $value : 'workshop', ''];
        }

        if ($value === '') {
            return ['', !empty($field['required']) ? 'this cannot be empty.' : ''];
        }
        if (mb_strlen($value) > $max) {
            return [$value, 'use ' . $max . ' characters or fewer (now ' . mb_strlen($value) . ').'];
        }
        if ($field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return [$value, 'enter a valid email address.'];
        }
        if ($field['type'] === 'url' && !preg_match('#^https?://[^\s<>"]+$#i', $value)) {
            return [$value, 'enter a full web address starting with https://'];
        }
        if ($field['type'] === 'tel') {
            if (!preg_match('/^[0-9+()\s-]+$/', $value)) {
                return [$value, 'use digits, spaces and + ( ) - only.'];
            }
            $digits = strlen(preg_replace('/\D+/', '', $value));
            if ($digits < 8 || $digits > 15) {
                return [$value, 'enter 8 to 15 digits.'];
            }
        }
        return [$value, ''];
    }

    private static function uploadAt($bag, array $path)
    {
        if (!is_array($bag) || !isset($bag['error'])) {
            return null;
        }
        $file = [];
        foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $part) {
            $value = $bag[$part] ?? null;
            foreach ($path as $step) {
                if (!is_array($value) || !array_key_exists($step, $value)) {
                    return null;
                }
                $value = $value[$step];
            }
            $file[$part] = $value;
        }
        return (int) $file['error'] === UPLOAD_ERR_NO_FILE ? null : $file;
    }
}
