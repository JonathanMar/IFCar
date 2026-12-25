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
    <form method="post" action="/sair" class="aside"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="btn btn-quiet">Sair da conta</button></form>
    <section class="aside" aria-labelledby="excluir">
        <h2 id="excluir">Excluir conta</h2>
        <p>Apaga seus dados, suas caronas e suas reservas. Não dá para desfazer.</p>
        <form method="post" action="/perfil/excluir" data-confirm="Excluir sua conta e todos os seus dados? Não dá para desfazer.">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="btn btn-danger">Excluir conta</button>
        </form>
    </section>
</div>
