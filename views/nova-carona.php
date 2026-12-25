<?php require __DIR__ . '/partials/campo.php'; $hoje = new DateTimeImmutable() ?>
<div class="narrow">
    <h1>Oferecer carona</h1>
    <form method="post" action="/caronas/nova" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $lugar('origin', 'Saindo de', $old['origin'] ?? '', $errors, required: true) ?>
        <?php $lugar('destination', 'Indo para', $old['destination'] ?? '', $errors, required: true) ?>
        <div class="pair">
            <?php $campo('date', 'Dia', $old, $errors, ['type' => 'date', 'required' => true, 'min' => $hoje->format('Y-m-d'), 'max' => $hoje->modify('+7 days')->format('Y-m-d')]) ?>
            <?php $campo('time', 'Horário', $old, $errors, ['type' => 'time', 'required' => true]) ?>
        </div>
        <?php $campo('seats', 'Vagas para passageiros', $old, $errors, ['type' => 'number', 'required' => true, 'min' => 1, 'max' => 6, 'inputmode' => 'numeric']) ?>
        <?php $campo('car', 'Veículo', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 60], 'Modelo e cor do carro ou da moto, para reconhecerem você no ponto.') ?>
        <?php $campo('notes', 'Observações (opcional)', $old, $errors, ['maxlength' => 280], 'Onde você espera ou por onde passa, por exemplo.') ?>
        <button class="btn">Publicar carona</button>
    </form>
</div>
