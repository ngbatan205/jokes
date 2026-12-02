<?php
$items = [
    'dashboard' => ['Dashboard', url('admin', 'dashboard')],
    'authors' => ['Authors', url('author', 'list')],
    'categories' => ['Categories', url('category', 'list')],
    'jokes' => ['Moderate jokes', url('joke', 'list')],
];
?>
<nav class="admin-tabs" aria-label="Admin sections">
    <?php foreach ($items as $key => [$label, $url]): ?>
        <a href="<?= h($url) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
</nav>
