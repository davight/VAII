<?php

/** @var \Framework\Support\LinkGenerator $link */
?>

<h1>Boli ste odhlásený</h1>

<p>
    <a class="btn" href="<?= $link->url('auth.login') ?>">Prihlásiť sa znova</a>
    <a class="btn" href="<?= $link->url('home.index') ?>">Domov</a>
</p>
