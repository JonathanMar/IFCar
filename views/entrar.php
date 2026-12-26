<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Entrar</h1>
    <?php if (isset($errors['form'])): ?><p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p><?php endif ?>
    <form method="post" action="/entrar" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('email', 'E-mail', $old, $errors, ['type' => 'email', 'autocomplete' => 'username', 'required' => true]) ?>
        <?php $campo('password', 'Senha', $old, $errors, ['type' => 'password', 'autocomplete' => 'current-password', 'required' => true]) ?>
        <button class="btn">Entrar</button>
    </form>
    <p><a class="tap" href="/esqueci-a-senha">Esqueci a senha</a></p>
    <p>Ainda não tem conta? <a class="tap" href="/cadastro">Criar conta</a></p>
    <?php if ($demo): ?>
    <form method="post" action="/visitante" class="aside"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><p>Só quer conhecer?</p><button class="btn btn-quiet">Entrar como visitante</button></form>
    <?php endif ?>
</div>
