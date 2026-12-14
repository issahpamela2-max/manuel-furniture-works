<?php
// AI use: approach discussed with AI; implemented and modified by me.

const HM_EMAIL_TYPOS = [
    'gmial.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gmai.com' => 'gmail.com', 'gmail.co' => 'gmail.com',
    'gmail.con' => 'gmail.com', 'gnail.com' => 'gmail.com', 'yahoo.con' => 'yahoo.com', 'yaho.com' => 'yahoo.com',
    'hotmial.com' => 'hotmail.com', 'outlook.con' => 'outlook.com', 'icloud.con' => 'icloud.com',
];

const HM_GHANA_REGIONS = [
    'Ahafo', 'Ashanti', 'Bono', 'Bono East', 'Central', 'Eastern', 'Greater Accra', 'North East',
    'Northern', 'Oti', 'Savannah', 'Upper East', 'Upper West', 'Volta', 'Western', 'Western North',
];

function hm_check_name($name)
{
    $name = trim((string) $name);

    if ($name === '') {
        return 'Enter your full name.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        return 'Your name must be between 2 and 100 characters.';
    }
    if (!preg_match("/^[\\p{L}][\\p{L} .'\\-]*$/u", $name)) {
        return 'Use letters, spaces, hyphens and apostrophes only.';
    }
    return '';
}

function hm_check_email($email)
{
    $email = trim((string) $email);

    if ($email === '') {
        return 'Enter your email address.';
    }
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Enter a valid email address.';
    }

    $domain = strtolower(substr(strrchr($email, '@'), 1));
    if (strpos($domain, '.') === false) {
        return 'Enter a valid email address.';
    }
    if (isset(HM_EMAIL_TYPOS[$domain])) {
        return 'Did you mean ' . substr($email, 0, strrpos($email, '@') + 1) . HM_EMAIL_TYPOS[$domain] . '? Please check your email address.';
    }
    return '';
}

function hm_check_region($region)
{
    return in_array((string) $region, HM_GHANA_REGIONS, true) ? '' : 'Choose your region.';
}

function hm_check_town($town)
{
    $town = trim((string) $town);
    if ($town === '') {
        return '';
    }
    if (mb_strlen($town) > 80) {
        return 'Use 80 characters or fewer for your town or area.';
    }
    return preg_match("/^[\p{L}\p{N}][\p{L}\p{N} ,.'\-\/]*$/u", $town) ? '' : 'Use letters, numbers, spaces and commas only.';
}

function hm_check_password($password)
{
    $password = (string) $password;

    if (strlen($password) < 8
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Use at least 8 characters with an uppercase letter, a lowercase letter, a number and a symbol.';
    }
    if (strlen($password) > 72) {
        return 'Use 72 characters or fewer.';
    }
    return '';
}

function hm_normalise_phone($phone)
{
    $digits = preg_replace('/[\s\-().]/', '', (string) $phone);

    if (preg_match('/^\+?233([2-5]\d{8})$/', $digits, $m)) {
        return '0' . $m[1];
    }
    if (preg_match('/^0[2-5]\d{8}$/', $digits)) {
        return $digits;
    }
    return false;
}

function hm_check_phone($phone)
{
    if (trim((string) $phone) === '') {
        return 'Enter your phone number.';
    }
    if (hm_normalise_phone($phone) === false) {
        return 'Enter a Ghana number: 10 digits starting with 0 (for example 024 123 4567), or +233 and 9 digits.';
    }
    return '';
}
