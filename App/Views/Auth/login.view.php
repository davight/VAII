<?php

/** @var string|null $message */
/** @var \Framework\Support\LinkGenerator $link */
?>

<h1>Prihlásenie</h1>

<?php if ($message !== null) { ?>
    <p class="error" role="alert"><?= htmlspecialchars($message) ?></p>
<?php } ?>

<form method="post" action="<?= $link->url('auth.login') ?>" class="report-form">
    <label for="username">Meno</label>
    <input type="text" id="username" name="username" maxlength="50" autocomplete="username" required autofocus>

    <label for="password">Heslo</label>
    <input type="password" id="password" name="password" autocomplete="current-password" required>

    <div><button type="submit" class="btn">Prihlásiť sa</button></div>
</form>

<p>Nemáte účet? <a href="<?= $link->url('auth.register') ?>">Zaregistrujte sa</a>.</p>
