<?php

/** @var string $username */
/** @var string|null $message */
/** @var \Framework\Support\LinkGenerator $link */

$minLength = \App\Models\User::MIN_PASSWORD_LENGTH;
?>

<h1>Registrácia</h1>

<?php if ($message !== null) { ?>
    <p class="error" role="alert"><?= htmlspecialchars($message) ?></p>
<?php } ?>

<form method="post" action="<?= $link->url('auth.register') ?>" class="report-form">
    <label for="username">Meno</label>
    <input type="text" id="username" name="username" maxlength="50" autocomplete="username" required
           value="<?= htmlspecialchars($username) ?>">

    <label for="password">Heslo</label>
    <input type="password" id="password" name="password" minlength="<?= $minLength ?>" autocomplete="new-password"
           required>

    <label for="passwordConfirm">Heslo znova</label>
    <input type="password" id="passwordConfirm" name="passwordConfirm" minlength="<?= $minLength ?>"
           autocomplete="new-password" required>

    <div><button type="submit" class="btn">Registrovať sa</button></div>
</form>
