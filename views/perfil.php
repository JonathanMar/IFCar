<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Perfil</h1>
    <form method="post" action="/perfil" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('name', 'Nome', $old, $errors, ['autocomplete' => 'name', 'required' => true, 'minlength' => 3, 'maxlength' => 80]) ?>
        <?php $campo('phone', 'Telefone (opcional)', $old, $errors, ['type' => 'tel', 'autocomplete' => 'tel-national', 'maxlength' => 20, 'placeholder' => '(35) 99999-0000'], 'Com DDD. Só quem divide a carona com você vê.') ?>
        <?php $campo('car', 'Veículo (opcional)', $old, $errors, ['maxlength' => 60], 'Já vem preenchido quando você oferece uma carona.') ?>
        <button class="btn">Salvar alterações</button>
    </form>
    <form method="post" action="/perfil/senha" class="form aside" aria-labelledby="senha">
        <h2 id="senha">Trocar a senha</h2>
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('current', 'Senha atual', [], $errors, ['type' => 'password', 'autocomplete' => 'current-password', 'required' => true]) ?>
        <?php $campo('password', 'Nova senha', [], $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'required' => true, 'minlength' => 8], 'Pelo menos 8 caracteres.') ?>
        <button class="btn btn-quiet">Trocar a senha</button>
    </form>
    <?php if ($isAdmin): ?><p class="aside"><a class="btn btn-quiet" href="/admin">Abrir administração</a></p><?php endif ?>
    <form method="post" action="/sair" class="aside"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="btn btn-quiet">Sair da conta</button></form>
    <section class="aside" aria-labelledby="excluir">
        <h2 id="excluir">Excluir conta</h2>
        <p>Apaga seus dados, suas caronas e suas reservas. Não dá para desfazer.</p>
        <form method="post" action="/perfil/excluir" data-confirm="Excluir sua conta e todos os seus dados? Não dá para desfazer.">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="btn btn-danger">Excluir conta</button>
        </form>
    </section>
</div>
