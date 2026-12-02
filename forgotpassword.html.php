<?php
?>
<section class="panel">
    <h2>Forgotten password</h2>
    <p>Enter the email address of your account. If it is registered, we will email you a link to
        choose a new password. The link works once and expires after 30 minutes.</p>

    <?php if ($error !== null): ?>
        <p class="errors" role="alert" id="email-error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= h(url('password', 'forgotSubmit')) ?>">
        <?= csrfField() ?>
        <label for="email">Your email address</label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= h($email) ?>" required<?= $error !== null ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
        <button type="submit">Send reset link</button>
    </form>

    <p><a href="<?= h(url('login', 'loginForm')) ?>">Back to log in</a></p>
</section>
