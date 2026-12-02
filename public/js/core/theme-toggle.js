$(function () {
    const $btn = $('#themeToggle');
    const $icon = $btn.find('i');
    const root = document.documentElement;
    let transitionTimer = null;

    function render(dark, animate) {
        $icon.toggleClass('fa-moon', !dark).toggleClass('fa-sun', dark);
        $btn.attr('aria-pressed', dark ? 'true' : 'false');
        $btn.attr('aria-label', dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
        if (animate) {
            $icon.removeClass('theme-icon-swap');
            void $icon[0].offsetWidth; // reinicia la animación
            $icon.addClass('theme-icon-swap');
        }
    }

    render($('body').hasClass('dark-mode'), false);

    $btn.on('click', function () {
        const dark = !$('body').hasClass('dark-mode');

        // La clase solo existe mientras dura el cambio, para no animar nada más
        root.classList.add('theme-transition');
        clearTimeout(transitionTimer);
        transitionTimer = setTimeout(function () {
            root.classList.remove('theme-transition');
        }, 450);

        $('body').toggleClass('dark-mode', dark);
        try { localStorage.setItem('app-theme', dark ? 'dark' : 'light'); } catch (e) {}
        render(dark, true);
    });
});
