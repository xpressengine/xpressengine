<script>
    jQuery(function ($) {
        $('.__xe_opt-btn')
            .off('click.xeOptions')
            .on('click.xeOptions', function () {
                const expanded = this.getAttribute('aria-expanded') !== 'true';

                this.setAttribute('aria-expanded', String(expanded));
                $(this.form).find('.__xe_opt-box').toggle(expanded);
                $(this).find('i').toggleClass('xi-angle-right-min xi-angle-down-min');
            });
    });
</script>
