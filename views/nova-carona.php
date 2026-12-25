<?php require __DIR__ . '/partials/campo.php'; $hoje = new DateTimeImmutable() ?>
<div class="narrow">
    <h1>Oferecer carona</h1>
    <form method="post" action="/caronas/nova" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $campo('origin', 'Saída', $old, $errors, ['required' => true, 'minlength' => 3, 'maxlength' => 80], 'Cidade e ponto de encontro, como "Guaxupé, Rodoviária".') ?>
        <?php $campo('destination', 'Destino', $old, $errors, ['required' => true, 'minlength' => 3, 'maxlength' => 80]) ?>
        <div class="pair">
            <?php $campo('date', 'Dia', $old, $errors, ['type' => 'date', 'required' => true, 'min' => $hoje->format('Y-m-d'), 'max' => $hoje->modify('+60 days')->format('Y-m-d')]) ?>
            <?php $campo('time', 'Horário', $old, $errors, ['type' => 'time', 'required' => true]) ?>
        </div>
        <?php $campo('seats', 'Vagas para passageiros', $old, $errors, ['type' => 'number', 'required' => true, 'min' => 1, 'max' => 6, 'inputmode' => 'numeric']) ?>
        <?php $campo('car', 'Carro', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 60], 'Modelo e cor, para reconhecerem você no ponto.') ?>
        <?php $campo('notes', 'Observações (opcional)', $old, $errors, ['maxlength' => 280]) ?>
        <button class="btn">Publicar carona</button>
    </form>
</div>
