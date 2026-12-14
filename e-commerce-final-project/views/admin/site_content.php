<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/SettingController.php';

require_admin();

$tabs = hm_content_schema();
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'store';
$schema = $tabs[$tab];

$old = $_SESSION['hm_content_old'] ?? null;
unset($_SESSION['hm_content_old']);
$oldValues = ($old && $old['tab'] === $tab) ? $old['values'] : null;
$fieldErrors = ($old && $old['tab'] === $tab) ? $old['errors'] : [];

$saved = hm_saved_settings();
$linkChoices = hm_link_choices();
$icons = hm_content_icons();

$previews = [
    'store' => ['Contact page', 'views/pages/contact.php'],
    'header' => ['Sign-in page', 'views/login.php'],
    'home' => ['Homepage', 'index.php'],
    'about' => ['About page', 'views/pages/about.php'],
    'contact' => ['Contact page', 'views/pages/contact.php'],
    'custom' => ['Custom furniture page', 'views/custom_request.php'],
    'shop' => ['Shop', 'views/shop.php'],
    'help' => ['FAQs', 'views/pages/faq.php'],
];

$valueOf = function ($key) use ($oldValues) {
    if (is_array($oldValues) && array_key_exists($key, $oldValues)) {
        return $oldValues[$key];
    }
    return hm_setting($key);
};

$fieldId = function ($name) {
    return 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
};

$renderInput = function ($field, $name, $value, $id) use ($linkChoices, $icons) {
    $max = isset($field['max']) ? ' maxlength="' . (int) $field['max'] . '"' : '';
    $required = !empty($field['required']) ? ' required' : '';
    switch ($field['type']) {
        case 'textarea':
            return '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . (int) ($field['rows'] ?? 3) . '"' . $max . $required . '>' . e($value) . '</textarea>';
        case 'rich':
            return '<textarea class="sc-rich" id="' . $id . '" name="' . e($name) . '" rows="' . (int) ($field['rows'] ?? 6) . '"' . $max . $required . '>' . e($value) . '</textarea>';
        case 'number':
            return '<input type="number" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '" min="' . e($field['min'] ?? 0) . '" max="' . e($field['max'] ?? '') . '" step="' . e($field['step'] ?? 1) . '" class="sc-short" required>';
        case 'toggle':
            return '<input type="hidden" name="' . e($name) . '" value="0"><label class="sc-toggle"><input type="checkbox" id="' . $id . '" name="' . e($name) . '" value="1"' . ((string) $value === '1' ? ' checked' : '') . '><span>' . e($field['label']) . '</span></label>';
        case 'link':
            $html = '<select id="' . $id . '" name="' . e($name) . '">';
            foreach ($linkChoices as $choice => $label) {
                $html .= '<option value="' . e($choice) . '"' . ((string) $value === $choice ? ' selected' : '') . '>' . e($label) . '</option>';
            }
            return $html . '</select>';
        case 'icon':
            $html = '<select id="' . $id . '" name="' . e($name) . '">';
            foreach ($icons as $choice => $icon) {
                $html .= '<option value="' . e($choice) . '"' . ((string) $value === $choice ? ' selected' : '') . '>' . e($icon[0]) . '</option>';
            }
            return $html . '</select>';
        case 'email':
        case 'tel':
        case 'url':
            return '<input type="' . $field['type'] . '" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '"' . $max . $required . '>';
        default:
            return '<input type="text" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '"' . $max . $required . '>';
    }
};

$renderRow = function ($key, $field, $index, $row) use ($renderInput, $fieldId) {
    $html = '<div class="sc-row" data-sc-row><div class="sc-row-head"><b data-sc-num></b><span>' . e(ucfirst($field['item'] ?? 'item')) . '</span>'
        . '<span class="sc-row-tools">'
        . '<button type="button" class="admin-btn admin-btn-secondary" data-sc-up aria-label="Move up">↑</button>'
        . '<button type="button" class="admin-btn admin-btn-secondary" data-sc-down aria-label="Move down">↓</button>'
        . '<button type="button" class="admin-btn admin-btn-danger" data-sc-remove>Remove</button>'
        . '</span></div><div class="sc-row-fields">';
    foreach ($field['fields'] as $subKey => $sub) {
        $name = 's[' . $key . '][' . $index . '][' . $subKey . ']';
        $id = $fieldId($key . '-' . $index . '-' . $subKey);
        $value = $row[$subKey] ?? '';
        $wide = in_array($sub['type'], ['rich', 'textarea'], true) ? ' sc-wide' : '';
        $html .= '<div class="form-group' . $wide . '">';
        if ($sub['type'] === 'image') {
            $url = hm_image_path_url($value);
            $html .= '<label for="' . $id . '">' . e($sub['label']) . '</label>'
                . '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
            if ($url !== '') {
                $html .= '<div class="sc-photo"><img src="' . e($url) . '" alt=""><label><input type="checkbox" name="s[' . e($key) . '][' . e($index) . '][' . e($subKey) . '_clear]" value="1"> Remove photo</label></div>';
            }
            $html .= '<input type="file" id="' . $id . '" name="limg[' . e($key) . '][' . e($index) . ']" accept="image/jpeg,image/png,image/webp,image/gif">';
        } else {
            $html .= '<label for="' . $id . '">' . e($sub['label']) . '</label>' . $renderInput($sub, $name, $value, $id);
            if ($sub['type'] === 'rich') {
                $html .= '<small>## heading · - bullet · **bold** · [words](link) · blank line = new paragraph</small>';
            }
        }
        $html .= '</div>';
    }
    return $html . '</div></div>';
};

$pageTitle = 'Site content';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Site content</h1>
        <p>Change your store details and the words and photos on every page. Changes are live as soon as you save.</p>
    </div>
    <a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL . $previews[$tab][1]; ?>" target="_blank" rel="noopener">View <?php echo e($previews[$tab][0]); ?> ↗</a>
</div>

<nav class="admin-tabs" aria-label="Site content sections">
    <?php foreach ($tabs as $tabKey => $tabInfo): ?>
        <a href="?tab=<?php echo e($tabKey); ?>" class="<?php echo $tabKey === $tab ? 'is-active' : ''; ?>" <?php echo $tabKey === $tab ? 'aria-current="page"' : ''; ?>><?php echo e($tabInfo['title']); ?></a>
    <?php endforeach; ?>
</nav>

<p class="sc-intro"><?php echo e($schema['intro']); ?></p>
<p class="sc-tokens">
    Words in braces are filled in for you wherever they appear:
    <?php foreach (hm_tokens() as $token => $tokenValue): ?>
        <code title="<?php echo e($tokenValue); ?>"><?php echo e($token); ?></code>
    <?php endforeach; ?>
    <span class="admin-muted">(hover to see the current value)</span>
</p>

<form class="admin-form sc-form" method="POST" action="<?php echo BASE_URL; ?>actions/site_content_action.php" enctype="multipart/form-data">
    <?php echo hm_csrf_field(); ?>
    <input type="hidden" name="tab" value="<?php echo e($tab); ?>">

    <?php foreach ($schema['groups'] as $group): ?>
        <section class="admin-card sc-group">
            <h2><?php echo e($group['title']); ?></h2>
            <div class="sc-fields">
                <?php foreach ($group['fields'] as $key => $field): ?>
                    <?php
                    $id = $fieldId($key);
                    $value = $valueOf($key);
                    $isWide = in_array($field['type'], ['textarea', 'rich', 'list', 'lines', 'toggle'], true);
                    $changed = array_key_exists($key, $saved);
                    ?>
                    <div class="form-group<?php echo $isWide ? ' sc-wide' : ''; ?><?php echo isset($fieldErrors[$key]) ? ' has-error' : ''; ?>">
                        <?php if ($field['type'] === 'toggle'): ?>
                            <?php echo $renderInput($field, 's[' . $key . ']', $value, $id); ?>

                        <?php elseif ($field['type'] === 'image'): ?>
                            <?php $imageUrl = hm_image_path_url(is_string($value) ? $value : ''); ?>
                            <label for="<?php echo $id; ?>"><?php echo e($field['label']); ?></label>
                            <div class="sc-photo">
                                <?php if ($imageUrl !== ''): ?>
                                    <img src="<?php echo e($imageUrl); ?>" alt="">
                                    <label><input type="checkbox" name="clear[<?php echo e($key); ?>]" value="1"> <?php echo !empty($field['optional']) ? 'Remove' : 'Use the starting photo'; ?></label>
                                <?php else: ?>
                                    <span class="admin-muted">No photo</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" id="<?php echo $id; ?>" name="img[<?php echo e($key); ?>]" accept="image/jpeg,image/png,image/webp,image/gif">
                            <small>JPEG, PNG, WebP or GIF, up to 5 MB.<?php echo isset($field['help']) ? ' ' . e($field['help']) : ''; ?></small>
                            <?php if (empty($field['optional'])): ?>
                                <label class="sc-sub" for="<?php echo $fieldId($key . '_alt'); ?>">Describe the photo (for people using screen readers)</label>
                                <?php echo $renderInput(['type' => 'text', 'max' => 160], 's[' . $key . '_alt]', $valueOf($key . '_alt'), $fieldId($key . '_alt')); ?>
                            <?php endif; ?>

                        <?php elseif ($field['type'] === 'lines'): ?>
                            <label for="<?php echo $id; ?>"><?php echo e($field['label']); ?></label>
                            <textarea id="<?php echo $id; ?>" name="s[<?php echo e($key); ?>]" rows="<?php echo min(12, max(4, count((array) $value) + 1)); ?>"><?php echo e(is_array($value) ? implode("\n", $value) : $value); ?></textarea>

                        <?php elseif ($field['type'] === 'list'): ?>
                            <?php $rows = is_array($value) ? array_values($value) : []; ?>
                            <div class="sc-list" data-sc-list data-max="<?php echo (int) ($field['maxItems'] ?? 50); ?>">
                                <div data-sc-rows>
                                    <?php foreach ($rows as $index => $row) { echo $renderRow($key, $field, $index, is_array($row) ? $row : []); } ?>
                                </div>
                                <template data-sc-template><?php echo $renderRow($key, $field, '__i__', []); ?></template>
                                <button type="button" class="admin-btn admin-btn-secondary" data-sc-add>+ Add <?php echo e($field['item'] ?? 'item'); ?></button>
                            </div>

                        <?php else: ?>
                            <label for="<?php echo $id; ?>"><?php echo e($field['label']); ?></label>
                            <?php echo $renderInput($field, 's[' . $key . ']', is_array($value) ? '' : $value, $id); ?>
                            <?php if ($field['type'] === 'rich'): ?>
                                <small>Formatting: start a line with ## for a heading or - for a bullet · **bold** · [words](link) · a blank line starts a new paragraph.</small>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (isset($field['help']) && $field['type'] !== 'image'): ?><small><?php echo e($field['help']); ?></small><?php endif; ?>
                        <?php if (isset($fieldErrors[$key])): ?><span class="sc-error"><?php echo e($fieldErrors[$key]); ?></span><?php endif; ?>
                        <?php if ($changed && $field['type'] !== 'toggle'): ?><span class="sc-changed">Edited</span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <div class="sc-savebar">
        <button type="submit" class="admin-btn admin-btn-primary">Save <?php echo e(mb_strtolower($schema['title'])); ?></button>
        <a class="admin-btn admin-btn-secondary" href="?tab=<?php echo e($tab); ?>">Discard changes</a>
    </div>
</form>

<form class="sc-reset" method="POST" action="<?php echo BASE_URL; ?>actions/site_content_action.php"
      data-confirm="Put every field in &quot;<?php echo e($schema['title']); ?>&quot; back to the starting text? Your edits on this tab will be lost." data-confirm-button="Reset">
    <?php echo hm_csrf_field(); ?>
    <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
    <input type="hidden" name="mode" value="reset">
    <button type="submit" class="admin-btn admin-btn-danger">Reset this tab to the starting text</button>
</form>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var counter = 0;
    document.querySelectorAll('[data-sc-list]').forEach(function (list) {
        var rows = list.querySelector('[data-sc-rows]');
        var template = list.querySelector('[data-sc-template]');
        var addBtn = list.querySelector('[data-sc-add]');
        var max = parseInt(list.getAttribute('data-max'), 10) || 50;

        function refresh() {
            var all = rows.querySelectorAll('[data-sc-row]');
            all.forEach(function (row, i) {
                row.querySelector('[data-sc-num]').textContent = i + 1;
                row.querySelector('[data-sc-up]').disabled = i === 0;
                row.querySelector('[data-sc-down]').disabled = i === all.length - 1;
            });
            addBtn.hidden = all.length >= max;
        }

        addBtn.addEventListener('click', function () {
            counter += 1;
            var html = template.innerHTML.replace(/__i__/g, 'new' + counter);
            rows.insertAdjacentHTML('beforeend', html);
            refresh();
            var first = rows.lastElementChild.querySelector('input:not([type=hidden]), textarea, select');
            if (first) { first.focus(); }
        });

        rows.addEventListener('click', function (event) {
            var row = event.target.closest('[data-sc-row]');
            if (!row) { return; }
            if (event.target.closest('[data-sc-remove]')) {
                row.remove();
            } else if (event.target.closest('[data-sc-up]') && row.previousElementSibling) {
                rows.insertBefore(row, row.previousElementSibling);
            } else if (event.target.closest('[data-sc-down]') && row.nextElementSibling) {
                rows.insertBefore(row.nextElementSibling, row);
            } else {
                return;
            }
            refresh();
        });
        refresh();
    });

    var form = document.querySelector('.sc-form');
    var dirty = false;
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('change', function () { dirty = true; });
    form.addEventListener('click', function (event) { if (event.target.closest('[data-sc-add],[data-sc-remove],[data-sc-up],[data-sc-down]')) { dirty = true; } });
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (event) {
        if (dirty) { event.preventDefault(); event.returnValue = ''; }
    });
})();
</script>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
