<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
<?php if ($token === ''): ?>
    <h1>Este link não vale mais</h1>
    <p>Ele já foi usado ou passou do prazo de 1 hora.</p>
    <a class="btn" href="/esqueci-a-senha">Pedir outro link</a>
<?php else: ?>
    <h1>Criar nova senha</h1>
    <form method="post" action="/redefinir-senha" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="token" value="<?= e($token) ?>">
        <?php $campo('password', 'Nova senha', [], $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'required' => true, 'minlength' => 8], 'Pelo menos 8 caracteres. Os outros aparelhos serão desconectados.') ?>
        <button class="btn">Salvar nova senha</button>
    </form>
<?php endif ?>
</div>
