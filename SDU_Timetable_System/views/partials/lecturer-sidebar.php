<?php
/**
 * Shared navigation for all lecturer pages (with mobile menu).
 * Styles: assets/css/lecturer-sidebar.css (include it in the page head).
 */
$currentPage = App\Core\Router::currentPage();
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
               href="<?= e($item['file']) ?>"
               <?= $currentPage === $item['file'] ? 'aria-current="page"' : '' ?>>
                <span class="lecturer-nav-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <a class="lecturer-nav-link lecturer-logout" href="logout.php">
        <span class="lecturer-nav-icon" aria-hidden="true">⇥</span><span>Logout</span>
    </a>
</aside>
<script src="assets/js/lecturer-sidebar.js"></script>
