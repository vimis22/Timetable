<?php
// Shared navigation for all lecturer pages.
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$navItems = [
    ['file' => 'my-courses.php', 'label' => 'My Courses', 'icon' => '▣'],
    ['file' => 'my-requests.php', 'label' => 'My Requests', 'icon' => '▤'],
    ['file' => 'lecturer-classrooms.php', 'label' => 'Classrooms', 'icon' => '▦'],
    ['file' => 'timetable.php', 'label' => 'Timetable', 'icon' => '▤'],
    ['file' => 'lecturer-profile.php', 'label' => 'My Profile', 'icon' => '◎'],
];
?>
<button class="lecturer-menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false">
    <span aria-hidden="true">☰</span><span>Menu</span>
</button>
<div class="lecturer-sidebar-backdrop" hidden></div>
<aside class="lecturer-sidebar" aria-label="Lecturer navigation">
    <a class="lecturer-brand" href="teacher_dashboard.php">
        <span class="lecturer-brand-mark">◆</span>
        <span><strong>SDU</strong><small>Syddansk Universitet</small></span>
    </a>
    <div class="lecturer-nav-label">LECTURER PORTAL</div>
    <nav class="lecturer-nav">
        <?php foreach ($navItems as $item): ?>
            <a class="lecturer-nav-link<?= $currentPage === $item['file'] ? ' active' : '' ?>"
               href="<?= htmlspecialchars($item['file'], ENT_QUOTES, 'UTF-8') ?>"
               <?= $currentPage === $item['file'] ? 'aria-current="page"' : '' ?>>
                <span class="lecturer-nav-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <a class="lecturer-nav-link lecturer-logout" href="logout.php">
        <span class="lecturer-nav-icon" aria-hidden="true">⇥</span><span>Logout</span>
    </a>
</aside>
<script>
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
</script>
