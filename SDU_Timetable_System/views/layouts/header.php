<?php
/**
 * Shared document head.
 *
 * @var string   $title  Page title.
 * @var string[] $styles Stylesheet URLs, in cascade order.
 */
$styles = $styles ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?></title>
<?php foreach ($styles as $href): ?>
<link rel="stylesheet" href="<?= e($href) ?>">
<?php endforeach; ?>
</head>
<body>
