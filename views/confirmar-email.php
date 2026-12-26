<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Confirme seu e-mail</h1>
    <p>Abra o link que enviamos para reservar e oferecer caronas. Enquanto isso, você já pode <a href="/caronas">ver as próximas</a>.</p>
    <form method="post" action="/confirmar-email" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('email', 'Seu e-mail', $old, $errors, ['type' => 'email', 'autocomplete' => 'email', 'required' => true, 'maxlength' => 254], 'Não chegou? Olhe o spam. Se digitou errado, corrija aqui.') ?>
        <button class="btn">Enviar de novo</button>
    </form>
</div>
