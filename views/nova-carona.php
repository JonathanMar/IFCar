<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Oferecer carona</h1>
    <form method="post" action="/caronas/nova" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $lugar('origin', 'Saindo de', $old['origin'] ?? '', $errors, required: true) ?>
        <?php $lugar('destination', 'Indo para', $old['destination'] ?? '', $errors, required: true) ?>
        <div class="pair">
            <?php $escolha('date', 'Dia', proximosDias(), $old['date'] ?? '', $errors) ?>
            <?php $campo('time', 'Horário', $old, $errors, ['type' => 'time', 'required' => true]) ?>
        </div>
        <?php $escolha('seats', 'Vagas para passageiros', array_combine(range(1, 6), array_map(vagas(...), range(1, 6))), $old['seats'] ?? '', $errors) ?>
        <?php $campo('car', 'Veículo', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 60], 'Modelo e cor do carro ou da moto, para reconhecerem você no ponto.') ?>
        <?php $campo('notes', 'Observações (opcional)', $old, $errors, ['maxlength' => 280], 'Onde você espera ou por onde passa, por exemplo.') ?>
        <?php if ($askPhone): $campo('phone', 'Seu telefone (opcional)', $old, $errors, ['type' => 'tel', 'autocomplete' => 'tel-national', 'maxlength' => 20, 'placeholder' => '(35) 99999-0000'], 'Para combinarem o encontro. Só quem reservar vê, e fica salvo no seu perfil.'); endif ?>
        <button class="btn">Publicar carona</button>
    </form>
</div>
