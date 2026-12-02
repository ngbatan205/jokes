<?php
?>
<section class="panel">
    <h2>Sorry, something went wrong (<?= h($status) ?>)</h2>
    <p class="errors" role="alert"><?= h($message) ?></p>
    <p>
        <a href="<?= h(basePath()) ?>">Home</a> ·
        <a href="<?= h(url('joke', 'list')) ?>">Jokes List</a>
        <?php if ($status === 401): ?>
            · <a href="<?= h(url('login', 'loginForm')) ?>">Log in</a>
        <?php endif; ?>
    </p>
</section>
