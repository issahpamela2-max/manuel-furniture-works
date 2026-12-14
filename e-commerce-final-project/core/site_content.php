<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../controllers/SettingController.php';

function hm_saved_settings($reload = false)
{
    static $saved = null;
    if ($saved === null || $reload) {
        try {
            $saved = (new SettingController())->savedValues();
        } catch (Throwable $e) {
            $saved = [];
        }
    }
    return $saved;
}

function hm_content_fields()
{
    static $fields = null;
    if ($fields === null) {
        $fields = [];
        foreach (hm_content_schema() as $tabKey => $tab) {
            foreach ($tab['groups'] as $group) {
                foreach ($group['fields'] as $key => $field) {
                    $field['tab'] = $tabKey;
                    $fields[$key] = $field;
                    if ($field['type'] === 'image') {
                        $fields[$key . '_alt'] = ['type' => 'text', 'label' => 'Photo description', 'default' => $field['alt'] ?? '', 'tab' => $tabKey, 'max' => 160];
                    }
                }
            }
        }
    }
    return $fields;
}

function hm_setting($key)
{
    $fields = hm_content_fields();
    $saved = hm_saved_settings();
    $type = $fields[$key]['type'] ?? 'text';

    if (array_key_exists($key, $saved)) {
        $value = $saved[$key];
        if ($type === 'list' || $type === 'lines') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }
        return $value;
    }

    return $fields[$key]['default'] ?? '';
}

function hm_tokens()
{
    static $tokens = null;
    if ($tokens === null) {
        $tokens = [
            '{store}' => hm_setting('store_name'),
            '{email}' => hm_setting('contact_email'),
            '{phone}' => hm_setting('contact_phone'),
            '{location}' => hm_setting('store_location'),
            '{town}' => hm_setting('store_town'),
            '{hours}' => hm_setting('contact_hours'),
            '{deposit}' => rtrim(rtrim(number_format((float) hm_setting('deposit_percent'), 2, '.', ''), '0'), '.') . '%',
            '{reply_time}' => hm_setting('reply_time'),
            '{quote_time}' => hm_setting('quote_time'),
            '{year}' => date('Y'),
        ];
    }
    return $tokens;
}

function hm_fill($text)
{
    return strtr((string) $text, hm_tokens());
}

function hm_t($key)
{
    return hm_fill(hm_setting($key));
}

function hm_list($key)
{
    $value = hm_setting($key);
    return is_array($value) ? $value : [];
}

function hm_on($key)
{
    return (string) hm_setting($key) === '1';
}

function hm_image($key)
{
    $fields = hm_content_fields();
    $url = hm_image_path_url(hm_setting($key));
    return $url !== '' ? $url : hm_image_path_url($fields[$key]['default'] ?? '');
}

function hm_image_path_url($path)
{
    $path = (string) $path;
    if (!preg_match('#^(home|site|categories|products)/[A-Za-z0-9._-]+\.(jpe?g|png|gif|webp)$#i', $path)) {
        return '';
    }
    return is_file(__DIR__ . '/../images/' . $path) ? BASE_URL . 'images/' . $path : '';
}

function hm_category_image($category, $parent = null)
{
    foreach ([$category, $parent] as $row) {
        $url = is_array($row) ? hm_image_path_url($row['cat_image'] ?? '') : '';
        if ($url !== '') {
            return $url;
        }
    }
    return hm_image('shop_image');
}

function hm_map_query()
{
    $query = trim((string) hm_setting('map_query'));
    return $query !== '' ? $query : HM_STUDIO_LOCATION;
}

function hm_map_enabled()
{
    return hm_on('map_show') && hm_map_query() !== '';
}

function hm_map_embed_url()
{
    return 'https://www.google.com/maps?' . http_build_query(['q' => hm_map_query(), 'z' => 15, 'output' => 'embed']);
}

function hm_directions_url()
{
    $link = trim((string) hm_setting('map_url'));
    return $link !== '' ? $link : 'https://www.google.com/maps/dir/?' . http_build_query(['api' => 1, 'destination' => hm_map_query()]);
}

function hm_map_block($class = '')
{
    if (!hm_map_enabled()) {
        return '';
    }
    return '<figure class="hm-map ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '">'
        . '<iframe src="' . htmlspecialchars(hm_map_embed_url(), ENT_QUOTES, 'UTF-8') . '" title="Map showing ' . htmlspecialchars(HM_SITE_NAME . ', ' . HM_STUDIO_LOCATION, ENT_QUOTES, 'UTF-8') . '"'
        . ' loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>'
        . '<figcaption><span>' . htmlspecialchars(HM_STUDIO_LOCATION, ENT_QUOTES, 'UTF-8') . '</span>'
        . '<a href="' . htmlspecialchars(hm_directions_url(), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">Get directions</a></figcaption>'
        . '</figure>';
}

function hm_link_choices()
{
    static $choices = null;
    if ($choices === null) {
        $choices = [
            'page:home' => 'Home page',
            'page:shop' => 'Shop (everything)',
            'page:custom' => 'Custom furniture request',
            'page:about' => 'About us',
            'page:contact' => 'Contact us',
            'page:faq' => 'FAQs',
            'page:delivery' => 'Delivery information',
            'page:returns' => 'Returns & refunds',
            'page:whatsapp' => 'WhatsApp chat',
        ];
        try {
            require_once __DIR__ . '/../controllers/ProductController.php';
            $cats = (new ProductController())->getAllCategories();
            $names = array_column($cats, 'cat_name', 'cat_id');
            foreach ($cats as $cat) {
                $parent = (int) ($cat['parent_category_id'] ?? 0);
                $choices['cat:' . (int) $cat['cat_id']] = 'Shop: ' . ($parent && isset($names[$parent]) ? $names[$parent] . ' › ' : '') . $cat['cat_name'];
            }
        } catch (Throwable $e) {
        }
    }
    return $choices;
}

function hm_link($value)
{
    $value = (string) $value;
    if (preg_match('/^cat:(\d+)$/', $value, $m)) {
        return BASE_URL . 'views/shop.php?cat=' . (int) $m[1];
    }
    $pages = [
        'page:home' => 'index.php',
        'page:shop' => 'views/shop.php',
        'page:custom' => 'views/custom_request.php',
        'page:about' => 'views/pages/about.php',
        'page:contact' => 'views/pages/contact.php',
        'page:faq' => 'views/pages/faq.php',
        'page:delivery' => 'views/pages/shipping.php#delivery',
        'page:returns' => 'views/pages/shipping.php#returns',
    ];
    if ($value === 'page:whatsapp') {
        return hm_whatsapp_url('Hello ' . HM_SITE_NAME . ', ');
    }
    return BASE_URL . ($pages[$value] ?? 'views/shop.php');
}

function hm_link_is_external($value)
{
    return (string) $value === 'page:whatsapp';
}

function hm_format($text, $headingLevel = 2)
{
    $lines = preg_split('/\r\n|\r|\n/', hm_fill($text));
    $html = '';
    $para = [];
    $items = [];
    $flushPara = function () use (&$html, &$para) {
        if ($para) {
            $html .= '<p>' . implode('<br>', $para) . "</p>\n";
            $para = [];
        }
    };
    $flushList = function () use (&$html, &$items) {
        if ($items) {
            $html .= "<ul>\n<li>" . implode("</li>\n<li>", $items) . "</li>\n</ul>\n";
            $items = [];
        }
    };

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            $flushPara();
            $flushList();
        } elseif (preg_match('/^(#{2,3})\s+(.+)$/', $line, $m)) {
            $flushPara();
            $flushList();
            $level = min(6, $headingLevel + strlen($m[1]) - 2);
            $id = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($m[2])), '-');
            $html .= '<h' . $level . ($id !== '' ? ' id="' . $id . '"' : '') . '>' . hm_format_inline($m[2]) . '</h' . $level . ">\n";
        } elseif (preg_match('/^[-*]\s+(.+)$/', $line, $m)) {
            $flushPara();
            $items[] = hm_format_inline($m[1]);
        } else {
            $flushList();
            $para[] = hm_format_inline($line);
        }
    }
    $flushPara();
    $flushList();

    return $html;
}

function hm_format_inline($text)
{
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $links = [];

    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) use (&$links) {
        $href = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (preg_match('#^(https?://|mailto:|tel:)#i', $href)) {
            $external = stripos($href, 'http') === 0;
        } elseif (preg_match('#^[A-Za-z0-9_./?=&\#-]+$#', $href) && strpos($href, '..') === false && strpos($href, '//') === false) {
            $href = BASE_URL . ltrim($href, '/');
            $external = false;
        } else {
            return $m[1];
        }
        $links[] = '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . ($external ? ' target="_blank" rel="noopener"' : '') . '>' . $m[1] . '</a>';
        return "\x01" . (count($links) - 1) . "\x02";
    }, $text);

    $text = preg_replace('/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/', '<a href="mailto:$0">$0</a>', $text);
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);

    return preg_replace_callback("/\x01(\d+)\x02/", function ($m) use ($links) {
        return $links[(int) $m[1]];
    }, $text);
}

function hm_rich($key, $headingLevel = 2)
{
    return hm_format(hm_setting($key), $headingLevel);
}

function hm_content_icons()
{
    return [
        'workshop' => ['Workshop', '<path d="M3 20h18"/><path d="M5 20V9l7-5 7 5v11"/><path d="M9.5 20v-6h5v6"/>'],
        'custom' => ['Pencil (custom)', '<path d="M14.5 4.5l5 5L9 20H4v-5z"/><path d="M12.5 6.5l5 5"/>'],
        'card' => ['Card (payment)', '<rect x="3.5" y="6" width="17" height="12" rx="2"/><path d="M3.5 10h17"/>'],
        'delivery' => ['Van (delivery)', '<path d="M3 6.5h11v9H3z"/><path d="M14 9.5h3.5l3 3v3H14"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>'],
        'star' => ['Star (quality)', '<path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.8z"/>'],
        'shield' => ['Shield (trust)', '<path d="M12 3.5 4.5 6.5v5c0 4.4 3.1 8 7.5 9 4.4-1 7.5-4.6 7.5-9v-5z"/><path d="m8.8 12 2.2 2.2 4.3-4.4"/>'],
        'chat' => ['Speech bubble (help)', '<path d="M4 5.5h16v10H9l-5 4z"/>'],
        'leaf' => ['Leaf (materials)', '<path d="M5 19c0-8 5-13 14-14-1 9-6 14-14 14z"/><path d="M5 19 13 11"/>'],
    ];
}

function hm_content_icon($name)
{
    $icons = hm_content_icons();
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($icons[$name][1] ?? $icons['workshop'][1]) . '</svg>';
}

function hm_content_schema()
{
    $show = function ($label, $default = '1') {
        return ['type' => 'toggle', 'label' => $label, 'default' => $default];
    };

    return [
        'store' => [
            'title' => 'Store details',
            'intro' => 'Your business details. They appear in the header, footer, Contact and About pages, emails and invoices.',
            'groups' => [
                ['title' => 'Business', 'fields' => [
                    'store_name' => ['type' => 'text', 'label' => 'Store name', 'default' => 'Manuel Furniture Works', 'max' => 60, 'required' => true],
                    'store_tagline' => ['type' => 'text', 'label' => 'Short description', 'default' => 'Furniture & Home Décor', 'max' => 60, 'help' => 'Under the name in the footer and on invoices, and in the browser tab on the homepage.'],
                    'store_summary' => ['type' => 'textarea', 'label' => 'About the store in one or two sentences', 'default' => 'We make furniture in {town} for bedrooms, kitchens, living rooms, dining areas and offices, take custom orders, and offer home décor to complete your space.', 'max' => 400, 'help' => 'Shown in the footer and used as the description search engines show.'],
                    'store_logo' => ['type' => 'image', 'label' => 'Logo (optional)', 'default' => '', 'alt' => '', 'optional' => true, 'help' => 'Leave empty to use the built-in Manuel Furniture Works logo. A square or wide PNG with a transparent background works best.'],
                ]],
                ['title' => 'Contact and location', 'fields' => [
                    'contact_email' => ['type' => 'email', 'label' => 'Email address', 'default' => 'manuelfurnitureworks@gmail.com', 'max' => 100, 'required' => true],
                    'contact_phone' => ['type' => 'tel', 'label' => 'Phone number', 'default' => '059 592 3704', 'max' => 30, 'required' => true],
                    'whatsapp_number' => ['type' => 'tel', 'label' => 'WhatsApp number', 'default' => '233595923704', 'max' => 20, 'help' => 'In international form, digits only (for example 233595923704 for 059 592 3704). Leave empty to hide the WhatsApp buttons.'],
                    'store_location' => ['type' => 'text', 'label' => 'Address', 'default' => 'Obuasi, Ashanti Region, Ghana', 'max' => 160, 'required' => true],
                    'store_town' => ['type' => 'text', 'label' => 'Town (short)', 'default' => 'Obuasi', 'max' => 60, 'required' => true, 'help' => 'Used in phrases such as "Made in our {town} workshop".'],
                    'contact_hours' => ['type' => 'text', 'label' => 'Opening hours', 'default' => 'Monday to Saturday, 9:00 am to 6:00 pm', 'max' => 120],
                    'map_show' => ['type' => 'toggle', 'label' => 'Show a Google Map on the Contact and About pages', 'default' => '1'],
                    'map_query' => ['type' => 'text', 'label' => 'Location on the map', 'default' => '', 'max' => 200, 'help' => 'An address Google Maps can find, or the exact pin as latitude,longitude (in Google Maps, right-click your workshop and click the numbers to copy them, e.g. 6.2050, -1.6640). Leave empty to use the address above.'],
                    'map_url' => ['type' => 'url', 'label' => 'Google Maps link for directions (optional)', 'default' => '', 'max' => 500, 'help' => 'Your business\'s Google Maps link (Share > Copy link). Leave empty and "Get directions" uses the location above.'],
                ]],
                ['title' => 'Social media (optional, shown in the footer when filled in)', 'fields' => [
                    'social_facebook' => ['type' => 'url', 'label' => 'Facebook page', 'default' => '', 'max' => 300],
                    'social_instagram' => ['type' => 'url', 'label' => 'Instagram', 'default' => '', 'max' => 300],
                    'social_tiktok' => ['type' => 'url', 'label' => 'TikTok', 'default' => '', 'max' => 300],
                ]],
                ['title' => 'How the shop works', 'fields' => [
                    'payment_methods' => ['type' => 'text', 'label' => 'Payment methods', 'default' => 'Visa, Mastercard and Mobile Money (MTN, Telecel, AirtelTigo) through Paystack', 'max' => 200, 'help' => 'Shown in the footer ("We accept ...").'],
                    'deposit_percent' => ['type' => 'number', 'label' => 'Custom order deposit (%)', 'default' => '50', 'min' => 10, 'max' => 100, 'step' => 1, 'help' => 'Share of a custom quote paid before work starts. Quotes already sent keep the rate they were sent with.'],
                    'low_stock' => ['type' => 'number', 'label' => 'Low stock warning at', 'default' => '5', 'min' => 0, 'max' => 1000, 'step' => 1, 'help' => 'Product options with this many or fewer left are flagged on the dashboard and inventory, and shoppers see "Only a few left".'],
                    'reply_time' => ['type' => 'text', 'label' => 'How quickly you answer messages', 'default' => 'within one working day', 'max' => 80, 'help' => 'Used as {reply_time}, for example "We reply by email, {reply_time}."'],
                    'quote_time' => ['type' => 'text', 'label' => 'How quickly you send custom quotes', 'default' => 'within two working days', 'max' => 80, 'help' => 'Used as {quote_time} on the custom furniture page and in emails.'],
                    'made_label' => ['type' => 'text', 'label' => 'Label for furniture you make', 'default' => 'Made in our {town} workshop', 'max' => 80],
                    'made_flag' => ['type' => 'text', 'label' => 'Badge on furniture photos', 'default' => 'Handmade in {town}', 'max' => 40],
                    'sourced_label' => ['type' => 'text', 'label' => 'Label for home décor you buy in', 'default' => 'Sourced from a trusted supplier', 'max' => 80],
                ]],
            ],
        ],

        'header' => [
            'title' => 'Footer & sign-in',
            'intro' => 'The newsletter box above the footer and the photo panel on the sign-in pages.',
            'groups' => [
                ['title' => 'Newsletter box (above the footer)', 'fields' => [
                    'news_show' => $show('Show the newsletter sign-up'),
                    'news_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Stay inspired.', 'max' => 80],
                    'news_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'Be the first to hear about new furniture collections, home décor additions and updates from our store.', 'max' => 300],
                ]],
                ['title' => 'Sign-in and register pages (photo panel)', 'fields' => [
                    'auth_image' => ['type' => 'image', 'label' => 'Photo', 'default' => 'home/living-warm.jpg', 'alt' => ''],
                    'auth_label' => ['type' => 'text', 'label' => 'Small label', 'default' => '{store} · {town}', 'max' => 60],
                    'auth_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Make yourself at home.', 'max' => 80],
                    'auth_points' => ['type' => 'lines', 'label' => 'Points (one per line)', 'default' => [
                        'Follow every order from our workshop to your door',
                        'Request custom furniture and pay a {deposit} deposit to start',
                        'Delivery anywhere in Ghana, or free pickup',
                    ], 'max' => 120, 'maxItems' => 5],
                ]],
            ],
        ],

        'home' => [
            'title' => 'Homepage',
            'intro' => 'Each section of the homepage, from top to bottom. The category cards come from Catalogue > Categories (tick "Show on the homepage"); featured products are the ones marked Featured on the product form.',
            'groups' => [
                ['title' => 'Search engines', 'fields' => [
                    'home_meta' => ['type' => 'textarea', 'label' => 'Description for search results', 'default' => '{store} makes furniture in {town} for bedrooms, kitchens, living rooms, dining areas and offices, takes custom orders and offers home décor to complete your space.', 'max' => 300],
                ]],
                ['title' => '1. Main banner', 'fields' => [
                    'hero_image' => ['type' => 'image', 'label' => 'Banner photo', 'default' => 'home/hero-living.jpg', 'alt' => 'A warm living room with a sofa, ottomans and a wooden coffee table'],
                    'hero_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Furniture & Home Décor', 'max' => 60],
                    'hero_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Make your space feel more like you.', 'max' => 120, 'required' => true],
                    'hero_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'Explore furniture made to suit your space, customise a design you have in mind, and discover the finishing touches that make a house feel like home.', 'max' => 400],
                    'hero_btn1_label' => ['type' => 'text', 'label' => 'First button', 'default' => 'Shop collection', 'max' => 40],
                    'hero_btn1_link' => ['type' => 'link', 'label' => 'First button goes to', 'default' => 'page:shop'],
                    'hero_btn2_label' => ['type' => 'text', 'label' => 'Second button (optional)', 'default' => 'Customise your furniture', 'max' => 40],
                    'hero_btn2_link' => ['type' => 'link', 'label' => 'Second button goes to', 'default' => 'page:custom'],
                ]],
                ['title' => '2. Three points under the banner', 'fields' => [
                    'offers_show' => $show('Show this strip'),
                    'home_offers' => ['type' => 'list', 'label' => 'Points', 'maxItems' => 4, 'item' => 'point', 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 120],
                        'link' => ['type' => 'link', 'label' => 'Goes to'],
                    ], 'default' => [
                        ['title' => 'Furniture we make', 'text' => 'Ready-made pieces from our {town} workshop', 'link' => 'cat:1'],
                        ['title' => 'Made to your design', 'text' => 'Tell us the size, colour and material', 'link' => 'page:custom'],
                        ['title' => 'Home décor', 'text' => 'Selected accessories to finish the room', 'link' => 'cat:2'],
                    ]],
                ]],
                ['title' => '3. Shop by category', 'fields' => [
                    'cats_show' => $show('Show the category cards'),
                    'cats_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Shop by category', 'max' => 60],
                    'cats_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Find what you need for every space.', 'max' => 120],
                ]],
                ['title' => '4. Featured products', 'fields' => [
                    'featured_show' => $show('Show featured products'),
                    'featured_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Featured products', 'max' => 60],
                    'featured_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'A few pieces worth taking a closer look at.', 'max' => 120],
                    'featured_count' => ['type' => 'number', 'label' => 'How many to show', 'default' => '8', 'min' => 2, 'max' => 16, 'step' => 1, 'help' => 'Furniture you make, with the ones marked Featured first.'],
                ]],
                ['title' => '5. Custom furniture', 'fields' => [
                    'custom_show' => $show('Show this section'),
                    'custom_image1' => ['type' => 'image', 'label' => 'Large photo', 'default' => 'home/owner-wardrobe.jpg', 'alt' => 'The owner of the workshop cleaning a fitted wardrobe he made, with open shelving and a sliding mirrored door'],
                    'custom_image2' => ['type' => 'image', 'label' => 'Small photo', 'default' => 'home/kitchen-wood.jpg', 'alt' => 'Fitted wooden kitchen cabinets'],
                    'custom_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Custom furniture', 'max' => 60],
                    'custom_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Have something specific in mind?', 'max' => 120],
                    'custom_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => "Not every space or design is the same. Whether you have a particular colour, size, material or design in mind, tell us what you are looking for. We'll review your request and help you explore the possibilities.", 'max' => 600],
                    'home_custom_steps' => ['type' => 'list', 'label' => 'Steps', 'maxItems' => 6, 'item' => 'step', 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Step', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Detail', 'max' => 160],
                    ], 'default' => [
                        ['title' => 'Tell us your idea', 'text' => 'Type of furniture, sizes, colour, material and any photos.'],
                        ['title' => 'We review it', 'text' => 'Our workshop checks what can be made and may call you.'],
                        ['title' => 'You get a quotation', 'text' => 'Accept it and pay a {deposit} deposit online or in person.'],
                        ['title' => 'We make it', 'text' => 'Collect it from the workshop or have it delivered.'],
                    ]],
                    'custom_btn' => ['type' => 'text', 'label' => 'Button', 'default' => 'Request custom furniture', 'max' => 40],
                ]],
                ['title' => '6. Home décor', 'fields' => [
                    'decor_show' => $show('Show this section'),
                    'decor_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Home décor', 'max' => 60],
                    'decor_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Complete your space with the right details.', 'max' => 120],
                    'decor_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'From rugs and curtains to mirrors, lighting and decorative accessories, explore complementary pieces that bring your furniture and living spaces together.', 'max' => 500],
                    'decor_note' => ['type' => 'text', 'label' => 'Small note', 'default' => 'Our home décor is selected from trusted suppliers to go with the furniture we make.', 'max' => 200],
                    'decor_btn' => ['type' => 'text', 'label' => 'Button', 'default' => 'Explore home décor', 'max' => 40],
                    'decor_link' => ['type' => 'link', 'label' => 'Button goes to', 'default' => 'cat:2'],
                    'decor_count' => ['type' => 'number', 'label' => 'How many décor products to show', 'default' => '4', 'min' => 0, 'max' => 12, 'step' => 1, 'help' => 'The newest home décor. 0 shows the text only.'],
                ]],
                ['title' => '7. About us', 'fields' => [
                    'about_show' => $show('Show this section'),
                    'home_about_image' => ['type' => 'image', 'label' => 'Photo', 'default' => 'home/owner-wardrobe.jpg', 'alt' => 'The owner of the workshop cleaning a fitted wardrobe he made, with open shelving and a sliding mirrored door'],
                    'home_about_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'About us', 'max' => 60],
                    'home_about_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Made with care. Designed around your needs.', 'max' => 120],
                    'home_about_text' => ['type' => 'rich', 'label' => 'Text', 'default' => "We believe furniture should do more than fill a space. It should make everyday living more comfortable and reflect the people who call that space home.\n\nBased in {town}, we make a range of furniture for bedrooms, kitchens, living rooms, dining areas and offices, and we offer customised designs to suit individual preferences. As we grow, we are also bringing together complementary home décor products to make furnishing your space easier.", 'max' => 2000],
                    'home_about_link' => ['type' => 'text', 'label' => 'Link to the About page', 'default' => 'Learn more about us', 'max' => 40],
                ]],
                ['title' => '8. Why shop with us', 'fields' => [
                    'why_show' => $show('Show this section'),
                    'home_why' => ['type' => 'list', 'label' => 'Points', 'maxItems' => 6, 'item' => 'point', 'fields' => [
                        'icon' => ['type' => 'icon', 'label' => 'Icon'],
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 160],
                    ], 'default' => [
                        ['icon' => 'workshop', 'title' => 'Furniture manufacturing', 'text' => 'Our furniture is made by our own team in {town}.'],
                        ['icon' => 'custom', 'title' => 'Custom designs', 'text' => 'Ask for the size, colour and material that suit you.'],
                        ['icon' => 'card', 'title' => 'Convenient shopping', 'text' => 'Order online and pay by card or mobile money.'],
                        ['icon' => 'delivery', 'title' => 'Furniture & décor', 'text' => 'Find complementary pieces in one place, delivered or collected.'],
                    ]],
                ]],
                ['title' => '9. Customer reviews (only shown once customers have left approved reviews)', 'fields' => [
                    'reviews_show' => $show('Show approved reviews'),
                    'reviews_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Customer reviews', 'max' => 60],
                    'reviews_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'What our customers say.', 'max' => 120],
                ]],
                ['title' => '10. Help box', 'fields' => [
                    'help_show' => $show('Show this section'),
                    'help_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => "We're here to help.", 'max' => 120],
                    'help_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => "Whether you're choosing a piece of furniture, considering a custom design or looking for something to complete your space, feel free to get in touch. We'll be happy to assist.", 'max' => 500],
                ]],
            ],
        ],

        'about' => [
            'title' => 'About page',
            'intro' => 'Your story. Write only what is true about the business; you can add, remove and reorder sections.',
            'groups' => [
                ['title' => 'Top of the page', 'fields' => [
                    'about_meta' => ['type' => 'textarea', 'label' => 'Description for search results', 'default' => '{store} makes furniture in {location}, offers custom furniture made to your design, and sells home décor from trusted suppliers.', 'max' => 300],
                    'about_image' => ['type' => 'image', 'label' => 'Photo', 'default' => 'home/living-neutral.jpg', 'alt' => 'A bright living room with a sofa and wooden furniture'],
                    'about_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'About our business', 'max' => 60],
                    'about_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Creating furniture that makes a house feel like home.', 'max' => 120, 'required' => true],
                    'about_intro' => ['type' => 'textarea', 'label' => 'Introduction', 'default' => 'Our business is built around the idea that furniture should reflect the needs, comfort and personal style of the people who use it.', 'max' => 500],
                ]],
                ['title' => 'Sections', 'fields' => [
                    'about_sections' => ['type' => 'list', 'label' => 'Sections', 'maxItems' => 10, 'item' => 'section', 'fields' => [
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 100],
                        'body' => ['type' => 'rich', 'label' => 'Text', 'max' => 3000],
                        'image' => ['type' => 'image', 'label' => 'Photo (optional)'],
                        'button' => ['type' => 'text', 'label' => 'Button (optional)', 'max' => 40],
                        'link' => ['type' => 'link', 'label' => 'Button goes to'],
                    ], 'default' => [
                        ['heading' => 'Our story', 'body' => "We are a furniture business based in {location}. Our furniture is made by our own team, and customers can visit us to buy ready-made pieces or talk to us about something made to order.\n\nThis website brings the same service online, so you can browse, order and follow your purchase from anywhere in Ghana.", 'image' => 'home/owner-wardrobe.jpg', 'button' => '', 'link' => 'page:shop'],
                        ['heading' => 'What we do', 'body' => "We manufacture furniture for different spaces:\n\n- **Bedrooms** beds and wardrobes\n- **Kitchens** kitchen cabinets\n- **Living rooms** sofas, chairs and tables\n- **Dining areas** dining tables and chairs\n- **Offices** desks and storage\n\nYou can buy ready-made pieces, or ask us to make one to your own design, dimensions, colour and materials.", 'image' => 'home/workshop-drilling.jpg', 'button' => '', 'link' => 'page:shop'],
                        ['heading' => 'Our approach to custom furniture', 'body' => "Every custom request starts with listening. You tell us what you have in mind and share measurements or reference photos. Our workshop then reviews the request to check what can be made, and we may call you with questions.\n\nIf we can make it, we send you a quotation with the price and how long it will take. Work begins once you accept it and pay a {deposit} deposit, online or in person. We will always tell you honestly if a design is not something we can make.", 'image' => '', 'button' => 'Request custom furniture', 'link' => 'page:custom'],
                        ['heading' => 'Growing into home décor', 'body' => "As we grow, we are adding carefully selected home décor products such as rugs, curtains, mirrors, lighting and decorative accessories. Our aim is to make it easier to find furniture and the pieces that go with it in one place.\n\nWe do not make these items ourselves. They come from trusted suppliers, and they are always marked as home décor in our shop, separate from the furniture we make.", 'image' => 'home/decor-mirror.jpg', 'button' => 'Explore the collection', 'link' => 'page:shop'],
                    ]],
                ]],
                ['title' => 'Where to find us (your contact details from Store details are listed under it)', 'fields' => [
                    'about_visit_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Where to find us', 'max' => 100],
                    'about_visit_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'Our workshop and store are in {location}. You are welcome to visit to see pieces in person, talk about a custom design or collect an order you placed online.', 'max' => 600],
                    'about_closing' => ['type' => 'text', 'label' => 'Closing line', 'default' => 'Designed around your space. Made with your needs in mind.', 'max' => 160],
                ]],
            ],
        ],

        'contact' => [
            'title' => 'Contact page',
            'intro' => 'The Contact page. Your phone, email, WhatsApp, address and hours come from Store details.',
            'groups' => [
                ['title' => 'Top of the page', 'fields' => [
                    'contact_meta' => ['type' => 'textarea', 'label' => 'Description for search results', 'default' => 'Contact {store} in {town} about a product, an order, delivery or a custom piece. Call, WhatsApp, email or send a message.', 'max' => 300],
                    'contact_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Contact us', 'max' => 60],
                    'contact_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => "Have a question? We'd be happy to hear from you.", 'max' => 120, 'required' => true],
                    'contact_intro' => ['type' => 'textarea', 'label' => 'Introduction', 'default' => "Whether you're choosing a piece of furniture, considering a custom design or looking for something to complete your space, feel free to get in touch.", 'max' => 500],
                ]],
                ['title' => 'Visiting', 'fields' => [
                    'contact_visit_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Visit the workshop and store', 'max' => 100],
                    'contact_visit_note' => ['type' => 'textarea', 'label' => 'Note', 'default' => 'You can see ready-made pieces in person, talk to us about a custom design, or collect an order you placed online.', 'max' => 400],
                ]],
                ['title' => 'Message form', 'fields' => [
                    'contact_form_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Send us a message', 'max' => 100],
                    'contact_form_lead' => ['type' => 'text', 'label' => 'Line under the heading', 'default' => 'We reply by email, usually {reply_time}.', 'max' => 200],
                    'contact_subjects' => ['type' => 'lines', 'label' => 'Choices for "About" (one per line)', 'default' => ['A product', 'My order', 'A custom order', 'Delivery', 'Something else'], 'max' => 60, 'maxItems' => 12, 'required' => true],
                    'contact_thanks' => ['type' => 'text', 'label' => 'Message after sending', 'default' => 'Thank you. Your message has reached us and we will reply by email {reply_time}.', 'max' => 200],
                ]],
            ],
        ],

        'custom' => [
            'title' => 'Custom furniture',
            'intro' => 'The custom furniture request page and the choices on its form.',
            'groups' => [
                ['title' => 'Top of the page', 'fields' => [
                    'cr_meta' => ['type' => 'textarea', 'label' => 'Description for search results', 'default' => 'Commission a custom piece from our {town} workshop: share your idea, get a quote, pay a {deposit} deposit and we build it for you.', 'max' => 300],
                    'cr_image' => ['type' => 'image', 'label' => 'Photo', 'default' => 'home/owner-wardrobe.jpg', 'alt' => 'The owner of the workshop cleaning a fitted wardrobe he made, with open shelving and a sliding mirrored door'],
                    'cr_eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Bespoke furniture', 'max' => 60],
                    'cr_heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Have a design in mind?', 'max' => 100, 'required' => true],
                    'cr_heading_em' => ['type' => 'text', 'label' => 'Heading, second part (in italics)', 'default' => "Let's bring it to life.", 'max' => 100],
                    'cr_intro' => ['type' => 'textarea', 'label' => 'Introduction', 'default' => 'Not every space or design is the same. Tell us the furniture you have in mind, with its size, colour, material and any reference photos. Our workshop will review your request and, if we can make it, send you a quotation. Work starts once you accept it and pay a {deposit} deposit.', 'max' => 800],
                    'cr_steps' => ['type' => 'list', 'label' => 'Steps', 'maxItems' => 6, 'item' => 'step', 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Step', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Detail', 'max' => 120],
                    ], 'default' => [
                        ['title' => 'Send your idea', 'text' => 'Sizes, materials and photos'],
                        ['title' => 'We review it', 'text' => 'Then send a quotation, usually {quote_time}'],
                        ['title' => 'Pay a {deposit} deposit', 'text' => 'Card, mobile money or in person'],
                        ['title' => 'We make it', 'text' => "Pay the balance when it's ready"],
                    ]],
                ]],
                ['title' => 'Choices on the request form (one per line)', 'fields' => [
                    'cr_types' => ['type' => 'lines', 'label' => 'Type of furniture', 'default' => ['Bed', 'Wardrobe', 'Sofa or seating', 'Dining table and chairs', 'Coffee or side table', 'TV stand or console', 'Kitchen cabinets', 'Office desk', 'Bookshelf or storage', 'Outdoor furniture', 'Other'], 'max' => 60, 'maxItems' => 30, 'required' => true],
                    'cr_rooms' => ['type' => 'lines', 'label' => 'Rooms', 'default' => ['Living room', 'Bedroom', 'Dining room', 'Kitchen', 'Office', 'Outdoor', 'Other'], 'max' => 60, 'maxItems' => 20],
                    'cr_budgets' => ['type' => 'lines', 'label' => 'Budget ranges', 'default' => ['Under GH₵2,000', 'GH₵2,000 to GH₵5,000', 'GH₵5,000 to GH₵10,000', 'GH₵10,000 to GH₵20,000', 'Over GH₵20,000', 'Not sure yet'], 'max' => 40, 'maxItems' => 12],
                ]],
            ],
        ],

        'shop' => [
            'title' => 'Shop',
            'intro' => 'The banner at the top of the shop. Each category\'s own photo and line are set in Catalogue > Categories.',
            'groups' => [
                ['title' => 'Shop banner (all products)', 'fields' => [
                    'shop_meta' => ['type' => 'textarea', 'label' => 'Description for search results', 'default' => 'Furniture made in {town} and home décor from trusted suppliers.', 'max' => 300],
                    'shop_image' => ['type' => 'image', 'label' => 'Photo', 'default' => 'home/hero-living.jpg', 'alt' => ''],
                    'shop_line' => ['type' => 'textarea', 'label' => 'Line under the heading', 'default' => 'Furniture made in our {town} workshop, and home décor chosen from trusted suppliers to go with it.', 'max' => 300],
                ]],
            ],
        ],

        'help' => [
            'title' => 'Help & policies',
            'intro' => 'FAQs, delivery and returns, terms and privacy. Formatted text: start a line with ## for a heading or - for a bullet; **bold**; [words](link); a blank line starts a new paragraph.',
            'groups' => [
                ['title' => 'FAQs', 'fields' => [
                    'faq_intro' => ['type' => 'text', 'label' => 'Line under the heading', 'default' => "Can't find your answer? [Contact us](views/pages/contact.php).", 'max' => 200, 'help' => 'Links work here: [words](link).'],
                    'faq_items' => ['type' => 'list', 'label' => 'Questions', 'maxItems' => 40, 'item' => 'question', 'fields' => [
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 200],
                        'answer' => ['type' => 'rich', 'label' => 'Answer', 'max' => 2000],
                    ], 'default' => [
                        ['question' => 'Do you make all the products you sell?', 'answer' => 'We make all our furniture in our own workshop in {town}. Our home décor (rugs, curtains, mirrors, lighting and accessories) comes from trusted suppliers; each product page shows which is which.'],
                        ['question' => 'Where do you deliver?', 'answer' => 'We deliver from {town} to anywhere in Ghana, or you can collect your order free from our workshop. The delivery areas and charges are shown at checkout.'],
                        ['question' => 'How can I pay?', 'answer' => 'You pay online with mobile money or a bank card through Paystack. We never see or store your card details.'],
                        ['question' => 'Can you make a piece to my own design?', 'answer' => 'Yes. Send us a [custom furniture request](views/custom_request.php) with the sizes, materials and any photos. We review it and, if we can make it, send you a quotation {quote_time}. Work starts once you pay a {deposit} deposit.'],
                        ['question' => 'How do I track my order?', 'answer' => 'Sign in and open My orders. Each order shows whether it has been received, is being prepared, is out for delivery or has been delivered.'],
                        ['question' => 'What if an item arrives damaged?', 'answer' => 'Send us a photo within 48 hours and we will arrange a repair or replacement. See [Delivery and returns](views/pages/shipping.php) for details.'],
                    ]],
                ]],
                ['title' => 'Delivery and returns page', 'fields' => [
                    'shipping_lead' => ['type' => 'text', 'label' => 'Line under the heading', 'default' => 'We deliver from our workshop in {town}.', 'max' => 200],
                    'shipping_body' => ['type' => 'rich', 'label' => 'Page text', 'rows' => 14, 'max' => 20000, 'default' => "## Delivery\n- Delivery areas and charges are shown at checkout. You can also collect your order free from our workshop.\n- We contact you to agree a delivery day for large items.\n- We email you when your order is out for delivery.\n\n## Returns\n- If an item arrives damaged, send us a photo within 48 hours and we will arrange a repair or replacement.\n- To start a return, email {email} with your order number.\n\n## Refunds\nRefunds are made to your original payment method (mobile money or card) within 5 working days of us receiving the return.", 'help' => 'Keep the headings "Delivery" and "Returns": the footer links jump to them.'],
                ]],
                ['title' => 'Terms of use', 'fields' => [
                    'terms_updated' => ['type' => 'text', 'label' => 'Last updated', 'default' => '22 November 2026', 'max' => 40],
                    'terms_body' => ['type' => 'rich', 'label' => 'Page text', 'rows' => 18, 'max' => 30000, 'default' => "These terms apply when you use the {store} website or buy our products. By creating an account or placing an order, you accept them.\n\n## Your account\nKeep your password private. You are responsible for orders placed from your account. Tell us straight away if you think someone else has used it.\n\n## Orders and prices\n- Prices are in Ghana cedis (GH₵) and include all taxes.\n- Your order is confirmed once Paystack confirms your payment. We email you a receipt.\n- If a product becomes unavailable after you pay, we will contact you and refund it in full.\n\n## Delivery\nWe deliver from {town}. Delivery areas and charges are shown at checkout. Details are on our [Delivery and returns](views/pages/shipping.php) page.\n\n## Returns and refunds\nUnopened products can be returned within 14 days of delivery. Damaged products are replaced. Full details are on the [Delivery and returns](views/pages/shipping.php) page.\n\n## Custom furniture\nA custom piece is made once you accept the quotation and pay the {deposit} deposit. The balance is paid when the piece is ready, before delivery or collection.\n\n## Using this website\nDo not misuse the website, for example by trying to get into other people's accounts or by interfering with how it works. The {store} name, photos and text belong to {store}.\n\n## Law\nThese terms are governed by the laws of Ghana.\n\n## Contact\nQuestions about these terms? Email {email}."],
                ]],
                ['title' => 'Privacy policy', 'fields' => [
                    'privacy_updated' => ['type' => 'text', 'label' => 'Last updated', 'default' => '22 November 2026', 'max' => 40],
                    'privacy_body' => ['type' => 'rich', 'label' => 'Page text', 'rows' => 18, 'max' => 30000, 'default' => "This policy explains what personal data {store} collects when you use this website, why we collect it and how we protect it. We follow the Data Protection Act, 2012 (Act 843) of Ghana.\n\n## What we collect\n- **Your account:** your name, email address and phone number.\n- **Your orders:** the products you buy, your delivery address and notes, and payment references. Card and mobile money details are handled by Paystack; we never see or store them.\n- **Custom requests:** the details and photos you send us about a piece you would like made.\n- **Security:** failed sign in attempts and the network address they came from, kept for one day to protect accounts.\n\n## How we use it\n- To deliver your orders and keep you informed by email about them.\n- To keep sales records, as the law requires.\n\nWe do not sell your data. We only send newsletters to people who sign up for them, and every newsletter has a link to unsubscribe.\n\n## Who we share it with\n- **Paystack**, to process your payment.\n- **Our delivery team or delivery partner**, who receives your name, phone number and delivery address for your order only.\n- **Our email provider**, to send you emails about your account and orders.\n\n## Cookies\nWe only use cookies the shop needs, never for advertising or tracking:\n- **Session:** keeps you signed in and protects our forms. It is deleted when you close your browser.\n- **Your cart:** if you shop without signing in, remembers your cart for 30 days. It moves into your account when you sign in.\n- **Recently viewed:** the last few products you looked at, for 30 days, so you can find them again.\n- **Cookie notice:** remembers that you closed the notice, for one year.\n\nYou can delete cookies at any time in your browser settings. The shop still works, but your cart is then forgotten when you close the browser.\n\n## How long we keep it\nWe keep your account details until you close your account. When you close it, we remove your name, email address, phone number and cart. We keep records of past orders and payments, without your personal details, for as long as the law requires for sales records.\n\n## Your rights\nYou can see and correct your details in Account settings, and close your account at any time. You can also ask us for a copy of the data we hold about you, or ask us to correct or delete it, by emailing {email}. If you are not satisfied with our answer, you can contact the Data Protection Commission of Ghana.\n\n## Contact\n{store}, {location}. Email {email} or call {phone}."],
                ]],
            ],
        ],
    ];
}
