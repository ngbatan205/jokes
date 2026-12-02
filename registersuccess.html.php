<section class="panel">
    <h2>Check your email</h2>
    <p>Your account has been created. We have sent you an email with a link to confirm your email address.
        You can log in after you have opened that link. The link is valid for 24 hours.</p>
    <p class="hint">No email? Check your spam folder, or
        <a href="<?= h(url('author', 'resendForm')) ?>">send the confirmation link again</a>.</p>
    <p><a class="button" href="<?= h(url('login', 'loginForm')) ?>">Go to log in</a></p>
</section>
