<?php
/**
 * Shared document end.
 *
 * @var string[] $scripts Script URLs loaded at the end of <body>.
 */
$scripts = $scripts ?? [];
?>
<?php foreach ($scripts as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
