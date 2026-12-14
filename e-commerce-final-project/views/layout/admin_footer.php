<?php // AI use: approach discussed with AI; implemented and modified by me. ?>
        </main>
    </div>
</div>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var button = document.querySelector('[data-admin-menu]');
    var side = document.getElementById('hm-admin-side');
    var scrim = document.querySelector('[data-admin-scrim]');
    if (!button || !side || !scrim) { return; }

    function setOpen(open) {
        document.body.classList.toggle('hm-admin-menu-open', open);
        scrim.hidden = !open;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
    button.addEventListener('click', function () {
        setOpen(!document.body.classList.contains('hm-admin-menu-open'));
    });
    scrim.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { setOpen(false); }
    });
})();
</script>

<?php require __DIR__ . '/foot_scripts.php'; ?>
</body>
</html>
