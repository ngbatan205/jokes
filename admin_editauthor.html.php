<?php
?>
<?= loadTemplate('partials/admin_nav.html.php', ['active' => 'authors']) ?>

<section class="panel">
    <h2>Edit author</h2>

    <?= loadTemplate('partials/errors.html.php', ['errors' => $errors]) ?>

    <form method="post" action="<?= h(url('author', 'edit')) ?>" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= h($author['id']) ?>">

        <label for="name">Name</label>
        <input id="name" name="name" type="text" maxlength="100" value="<?= h($author['name']) ?>" required<?= fieldAttributes($errors, 'name') ?>>
        <?= fieldError($errors, 'name') ?>

        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="255" value="<?= h($author['email']) ?>" required<?= fieldAttributes($errors, 'email') ?>>
        <?= fieldError($errors, 'email') ?>

        <label for="role">Role</label>
        <select id="role" name="role"<?= fieldAttributes($errors, 'role', $isSelf ? 'role-help' : '') ?>>
            <option value="author"<?= $author['role'] === 'author' ? ' selected' : '' ?>>Author</option>
            <option value="admin"<?= $author['role'] === 'admin' ? ' selected' : '' ?>>Administrator</option>
        </select>
        <?php if ($isSelf): ?>
            <p id="role-help" class="hint">You cannot remove your own administrator role.</p>
        <?php endif; ?>
        <?= fieldError($errors, 'role') ?>

        <p class="hint">Passwords cannot be viewed or changed here. Authors can use "Forgotten your password?" on the log in page.</p>

        <div class="actions">
            <button type="submit">Save</button>
            <a href="<?= h(url('author', 'list')) ?>">Cancel</a>
        </div>
    </form>
</section>
