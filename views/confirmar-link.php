<div class="narrow">
<?php if ($token === ''): ?>
    <h1>Este link não vale mais</h1>
    <p>Ele já foi usado ou passou do prazo de 24 horas. Entre na sua conta para pedir outro.</p>
    <a class="btn" href="<?= $user ? '/confirmar-email' : '/entrar' ?>"><?= $user ? 'Pedir outro link' : 'Entrar' ?></a>
<?php else: ?>
    <h1>Confirmar e-mail</h1>
    <p>Falta só um toque para liberar sua conta.</p>
    <form method="post" action="/confirmar-email/link" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="token" value="<?= e($token) ?>">
        <button class="btn">Confirmar meu e-mail</button>
    </form>
<?php endif ?>
</div>
