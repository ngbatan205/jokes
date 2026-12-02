<?php
?>
<?= loadTemplate('partials/admin_nav.html.php', ['active' => 'categories']) ?>

<section class="panel">
    <h2>Rename category</h2>

    <?= loadTemplate('partials/errors.html.php', ['errors' => $errors]) ?>

    <form method="post" action="<?= h(url('category', 'edit')) ?>" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= h($category['id']) ?>">
        <label for="name">Name</label>
        <input id="name" name="name" type="text" maxlength="50" value="<?= h($category['name']) ?>" required<?= fieldAttributes($errors, 'name') ?>>
        <?= fieldError($errors, 'name') ?>
        <div class="actions">
            <button type="submit">Save</button>
            <a href="<?= h(url('category', 'list')) ?>">Cancel</a>
        </div>
    </form>
</section>
