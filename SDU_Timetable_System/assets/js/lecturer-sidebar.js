/* Shared lecturer sidebar: mobile menu toggle. */
(function () {
    const sidebar = document.querySelector('.lecturer-sidebar');
    const toggle = document.querySelector('.lecturer-menu-toggle');
    const backdrop = document.querySelector('.lecturer-sidebar-backdrop');
    if (!sidebar || !toggle || !backdrop) return;

    function closeMenu() {
        sidebar.classList.remove('is-open');
        backdrop.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('lecturer-menu-open');
    }
    toggle.addEventListener('click', function () {
        const opening = !sidebar.classList.contains('is-open');
        sidebar.classList.toggle('is-open', opening);
        backdrop.hidden = !opening;
        toggle.setAttribute('aria-expanded', String(opening));
        document.body.classList.toggle('lecturer-menu-open', opening);
    });
    backdrop.addEventListener('click', closeMenu);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMenu();
    });
    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMenu);
    });
})();
