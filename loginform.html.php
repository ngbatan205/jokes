<?php
?>
<section class="panel">
    <h2>Log in</h2>

    <?php if ($error !== null): ?>
        <p class="errors" role="alert">
            <?= h($error) ?>
            <?php if (!empty($unverified)): ?>
                <br><a href="<?= h(url('author', 'resendForm')) ?>">Send the confirmation link again</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <form method="post" action="<?= h(url('login', 'loginSubmit')) ?>">
        <?= csrfField() ?>

        <label for="email">Your email address</label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= h($email) ?>" required>

        <label for="password">Your password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <p class="hint"><a href="<?= h(url('password', 'forgotForm')) ?>">Forgotten your password?</a></p>

        <button type="submit">Log in</button>
    </form>

    <p>Don't have an account? <a href="<?= h(url('author', 'registrationForm')) ?>">Click here to register</a>.</p>
</section>
