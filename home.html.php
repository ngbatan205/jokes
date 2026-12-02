<?php
?>
<section class="hero">
    <p class="eyebrow">Welcome</p>
    <h2>Good stories. Better punchlines.</h2>
    <p>Read the jokes shared by our authors. Register and log in to add your own,
        and edit or delete the jokes you have written.</p>
    <p><strong><?= h($totalJokes) ?></strong> jokes have been submitted so far.</p>
    <a class="button" href="<?= h(url('joke', 'list')) ?>">Browse the jokes</a>

    <?php if ($categories !== []): ?>
        <p class="hint">Or browse by category:</p>
        <p>
            <?php foreach ($categories as $category): ?>
                <a class="tag" href="<?= h(url('joke', 'list', ['category' => $category['id']])) ?>"><?= h($category['name']) ?></a>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>
</section>
