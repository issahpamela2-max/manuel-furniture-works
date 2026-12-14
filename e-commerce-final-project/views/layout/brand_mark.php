<?php
// AI use: approach discussed with AI; implemented and modified by me.
$GLOBALS['hm_brand_mark_count'] = ($GLOBALS['hm_brand_mark_count'] ?? 0) + 1;
$brandMaskId = 'hm-brand-mask-' . $GLOBALS['hm_brand_mark_count'];
?>
<?php if (hm_setting('store_logo') !== '' && hm_image_path_url(hm_setting('store_logo')) !== ''): ?>
<img class="lx-brand-mark lx-brand-logo" src="<?php echo e(hm_image_path_url(hm_setting('store_logo'))); ?>" alt="">
<?php else: ?>
<svg class="lx-brand-mark" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
    <mask id="<?php echo $brandMaskId; ?>" maskUnits="userSpaceOnUse" x="0" y="0" width="64" height="64">
        <path fill="#fff" d="M28.54 5.01Q32 3 35.46 5.01L53.54 15.49Q57 17.5 57 21.5V42.5Q57 46.5 53.54 48.51L35.46 58.99Q32 61 28.54 58.99L10.46 48.51Q7 46.5 7 42.5V21.5Q7 17.5 10.46 15.49Z"/>
        <g fill="#000">
            <rect x="22.6" y="23.5" width="6" height="12" rx="2.6"/><rect x="24.6" y="19" width="2" height="6" rx=".8"/>
            <rect x="30.2" y="28" width="5" height="7.5" rx="2.2"/><rect x="31.7" y="25.8" width="2" height="3.5" rx=".8"/>
            <rect x="41" y="21.5" width="1.9" height="14"/>
            <path d="M42 22.6c0-3.6-2.2-4.8-4.4-4.5" fill="none" stroke="#000" stroke-width="1.7" stroke-linecap="round"/>
            <path d="M34.2 23.4h6.2l-1.5-4.6h-3.2z"/>
            <rect x="16" y="35.5" width="32" height="13" rx="1.2"/>
            <rect x="19" y="48" width="3" height="4.5" rx=".6"/><rect x="42" y="48" width="3" height="4.5" rx=".6"/>
        </g>
        <g fill="#fff">
            <rect x="16" y="38.4" width="32" height="1.6"/><rect x="19.5" y="42.6" width="25" height="1.6"/><rect x="16" y="35.5" width="2.2" height="13"/>
        </g>
    </mask>
    <rect width="64" height="64" mask="url(#<?php echo $brandMaskId; ?>)"/>
</svg>
<?php endif; ?>
