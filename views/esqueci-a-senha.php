<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Recuperar senha</h1>
    <?php if ($demo): ?><p class="flash">A demonstração não envia e-mails. Aqui você só vê como a recuperação funciona.</p><?php endif ?>
    <p>Digite o e-mail da sua conta. Você vai receber um link para criar uma nova senha.</p>
    <form method="post" action="/esqueci-a-senha" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('email', 'E-mail', $old, $errors, ['type' => 'email', 'autocomplete' => 'username', 'required' => true, 'maxlength' => 254]) ?>
        <button class="btn">Enviar link</button>
    </form>
    <p><a class="tap" href="/entrar">Voltar para entrar</a></p>
</div>
