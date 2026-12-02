<?php
$selected = $joke['categoryid'] ?? null;
?>
<section class="panel">
    <h2><?= empty($joke['id']) ? 'Add a new joke' : 'Edit your joke' ?></h2>

    <?= loadTemplate('partials/errors.html.php', ['errors' => $errors]) ?>

    <form method="post" action="<?= h(url('joke', 'edit')) ?>" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="joke[id]" value="<?= h($joke['id'] ?? '') ?>">

        <label for="joketext">Type your joke here:</label>
        <textarea id="joketext" name="joke[joketext]" rows="5" maxlength="2000" required<?= fieldAttributes($errors, 'joketext') ?>><?= h($joke['joketext'] ?? '') ?></textarea>
        <?= fieldError($errors, 'joketext') ?>

        <label for="categoryid">Category (optional)</label>
        <select id="categoryid" name="joke[categoryid]"<?= fieldAttributes($errors, 'categoryid') ?>>
            <option value="">No category</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= h($category['id']) ?>"<?= $selected !== null && (int) $selected === (int) $category['id'] ? ' selected' : '' ?>><?= h($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= fieldError($errors, 'categoryid') ?>

        <div class="actions">
            <button type="submit">Save</button>
            <a href="<?= h(url('joke', 'list')) ?>">Cancel</a>
        </div>
    </form>
</section>
