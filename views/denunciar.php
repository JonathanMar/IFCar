<?php require __DIR__ . '/partials/campo.php' ?>
<div class="narrow">
    <h1>Denunciar um problema</h1>
    <p>Em perigo agora? Ligue <a href="tel:190">190</a>. O IFCar não atende emergências.</p>
<?php if ($others === []): ?>
    <p class="empty">Ninguém reservou esta carona, então não há quem denunciar.</p>
<?php else: ?>
    <form method="post" action="/caronas/<?= $rideId ?>/denunciar" class="form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php $escolha('person', 'Pessoa', count($others) === 1 ? $others : ['' => 'Escolha a pessoa'] + $others, $old['person'] ?? '', $errors) ?>
        <?php $escolha('reason', 'Motivo', ['' => 'Escolha o motivo'] + IFCar\Domain\Reports::REASONS, $old['reason'] ?? '', $errors) ?>
        <div class="field">
            <label for="details">O que aconteceu</label>
            <p class="hint" id="details-dica">Quem cuida do IFCar lê este relato. A outra pessoa não é avisada.</p>
            <textarea id="details" name="details" rows="5" required minlength="10" maxlength="500" aria-describedby="details-dica<?= isset($errors['details']) ? ' details-erro' : '' ?>"<?= isset($errors['details']) ? ' aria-invalid="true"' : '' ?>><?= e($old['details'] ?? '') ?></textarea>
            <?php if (isset($errors['details'])): ?><p class="error" id="details-erro"><?= e($errors['details']) ?></p><?php endif ?>
        </div>
        <button class="btn">Enviar denúncia</button>
    </form>
<?php endif ?>
    <p><a class="tap" href="/caronas/<?= $rideId ?>">Voltar para a carona</a></p>
</div>
