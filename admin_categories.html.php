<?php
?>
<?= loadTemplate('partials/admin_nav.html.php', ['active' => 'categories']) ?>

<h2>Categories</h2>

<section class="panel">
    <?= loadTemplate('partials/errors.html.php', ['errors' => $errors]) ?>
    <form method="post" action="<?= h(url('category', 'edit')) ?>" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="">
        <label for="name">New category</label>
        <input id="name" name="name" type="text" maxlength="50" value="<?= h($newName) ?>" required<?= fieldAttributes($errors, 'name') ?>>
        <?= fieldError($errors, 'name') ?>
        <button type="submit">Add category</button>
    </form>
</section>

<div class="table-wrap">
    <table>
        <caption class="visually-hidden">Joke categories</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Jokes</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td><a href="<?= h(url('joke', 'list', ['category' => $category['id']])) ?>"><?= h($category['name']) ?></a></td>
                <td><?= h($category['jokes']) ?></td>
                <td class="row-actions">
                    <a href="<?= h(url('category', 'edit', ['id' => $category['id']])) ?>">Rename</a>
                    <form method="post" action="<?= h(url('category', 'delete')) ?>" class="inline"
                          data-confirm="Delete this category? Its jokes will be kept as uncategorised.">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= h($category['id']) ?>">
                        <button type="submit" class="danger small">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
