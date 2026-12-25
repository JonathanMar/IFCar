<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Criar conta</h1>
    <form method="post" action="/cadastro" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('name', 'Nome', $old, $errors, ['autocomplete' => 'name', 'required' => true, 'minlength' => 3, 'maxlength' => 80]) ?>
        <?php $campo('email', 'E-mail', $old, $errors, ['type' => 'email', 'autocomplete' => 'username', 'required' => true, 'maxlength' => 254], $domains === [] ? '' : 'Use o institucional: @' . implode(' ou @', $domains)) ?>
        <?php $campo('phone', 'WhatsApp (opcional)', $old, $errors, ['type' => 'tel', 'autocomplete' => 'tel-national', 'maxlength' => 20], 'Só quem divide a carona com você vê este número.') ?>
        <?php $campo('password', 'Senha', $old, $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'required' => true, 'minlength' => 8], 'Pelo menos 8 caracteres.') ?>
        <button class="btn">Criar conta</button>
    </form>
    <p>Já tem conta? <a href="/entrar">Entrar</a></p>
</div>
