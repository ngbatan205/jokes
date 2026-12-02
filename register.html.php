<?php
?>
<section class="panel">
    <h2>Register an account</h2>
    <p class="hint">After registering, we will email you a link to confirm your address before you can log in.</p>

    <?= loadTemplate('partials/errors.html.php', ['errors' => $errors]) ?>

    <form method="post" action="<?= h(url('author', 'registrationFormSubmit')) ?>" novalidate>
        <?= csrfField() ?>

        <label for="name">Your name</label>
        <input id="name" name="author[name]" type="text" autocomplete="name" maxlength="100"
               value="<?= h($author['name']) ?>" required<?= fieldAttributes($errors, 'name') ?>>
        <?= fieldError($errors, 'name') ?>

        <label for="email">Your email address</label>
        <input id="email" name="author[email]" type="email" autocomplete="email" maxlength="255"
               value="<?= h($author['email']) ?>" required<?= fieldAttributes($errors, 'email') ?>>
        <?= fieldError($errors, 'email') ?>

        <label for="password">Password</label>
        <input id="password" name="author[password]" type="password" autocomplete="new-password"
               minlength="8" maxlength="72" required<?= fieldAttributes($errors, 'password', 'password-help') ?>>
        <p id="password-help" class="hint">At least 8 characters, including a letter and a number.</p>
        <?= fieldError($errors, 'password') ?>

        <button type="submit">Register account</button>
    </form>

    <p>Already registered? <a href="<?= h(url('login', 'loginForm')) ?>">Log in</a>.</p>
</section>
