<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Criar conta</h1>
    <form method="post" action="/cadastro" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('name', 'Nome', $old, $errors, ['autocomplete' => 'name', 'required' => true, 'minlength' => 3, 'maxlength' => 80]) ?>
        <?php $campo('email', 'E-mail', $old, $errors, ['type' => 'email', 'autocomplete' => 'username', 'required' => true, 'maxlength' => 254], $domains === [] ? '' : 'Use o institucional: @' . implode(' ou @', $domains)) ?>
        <?php $campo('phone', 'Telefone (opcional)', $old, $errors, ['type' => 'tel', 'autocomplete' => 'tel-national', 'maxlength' => 20, 'placeholder' => '(35) 99999-0000'], 'Com DDD. Só quem divide a carona com você vê.') ?>
        <?php $campo('password', 'Senha', $old, $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'required' => true, 'minlength' => 8], 'Pelo menos 8 caracteres.') ?>
        <div class="field">
            <label class="check"><input type="checkbox" id="terms" name="terms" value="1" required<?= ($old['terms'] ?? '') === '1' ? ' checked' : '' ?><?= isset($errors['terms']) ? ' aria-invalid="true" aria-describedby="terms-erro"' : '' ?>>
                <span>Li e aceito os <a href="/termos" target="_blank">termos de uso</a> e a <a href="/privacidade" target="_blank">política de privacidade</a>. Se tenho menos de 18 anos, meu responsável autorizou.</span></label>
            <?php if (isset($errors['terms'])): ?><p class="error" id="terms-erro"><?= e($errors['terms']) ?></p><?php endif ?>
        </div>
        <button class="btn">Criar conta</button>
    </form>
    <p>Já tem conta? <a class="tap" href="/entrar">Entrar</a></p>
</div>
