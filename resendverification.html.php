<?php
?>
<section class="panel">
    <h2>Resend confirmation email</h2>
    <p>Enter the email address you registered with. If the account has not been confirmed yet,
        we will send a new confirmation link. Older links stop working.</p>

    <?php if ($error !== null): ?>
        <p class="errors" role="alert" id="email-error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= h(url('author', 'resendSubmit')) ?>">
        <?= csrfField() ?>
        <label for="email">Your email address</label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= h($email) ?>" required<?= $error !== null ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
        <button type="submit">Send confirmation link</button>
    </form>

    <p><a href="<?= h(url('login', 'loginForm')) ?>">Back to log in</a></p>
</section>
