<?php
?>
<section class="panel">
    <h2>Choose a new password</h2>

    <?= loadTemplate('partials/errors.html.php', ['errors' => $errors]) ?>

    <form method="post" action="<?= h(url('password', 'resetSubmit')) ?>" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="token" value="<?= h($token) ?>">

        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password"
               minlength="8" maxlength="72" required<?= fieldAttributes($errors, 'password', 'password-help') ?>>
        <p id="password-help" class="hint">At least 8 characters, including a letter and a number.</p>
        <?= fieldError($errors, 'password') ?>

        <label for="password_confirm">Confirm new password</label>
        <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password"
               maxlength="72" required<?= fieldAttributes($errors, 'password_confirm') ?>>
        <?= fieldError($errors, 'password_confirm') ?>

        <button type="submit">Change password</button>
    </form>
</section>
