<?php
?>
<?= loadTemplate('partials/admin_nav.html.php', ['active' => 'dashboard']) ?>

<h2>Admin dashboard</h2>

<ul class="stats">
    <?php foreach ($counts as $label => $value): ?>
        <li><strong><?= h($value) ?></strong> <?= h($label) ?></li>
    <?php endforeach; ?>
</ul>

<h3>Latest jokes</h3>
<?php foreach ($latestJokes as $joke): ?>
    <blockquote class="joke">
        <p><?= nl2br(h($joke['joketext'])) ?></p>
        <footer>(by <?= h($joke['name']) ?> on <?= h(date('jS F Y', strtotime((string) $joke['jokedate']))) ?>)</footer>
    </blockquote>
<?php endforeach; ?>
<p><a href="<?= h(url('joke', 'list')) ?>">Go to the joke list to remove a joke</a></p>
