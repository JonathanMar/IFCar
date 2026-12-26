<?php
require __DIR__ . '/partials/campo.php';
$contato = static function (IFCar\Domain\User $p): void { ?>
    <span class="contact"><strong><?= e($p->name) ?></strong>
        <?php if ($p->phone !== null): ?>
        <span><?= e(telefone($p->phone)) ?></span>
        <span class="calls">
            <a class="btn" href="tel:+55<?= e($p->phone) ?>" aria-label="Ligar para <?= e($p->name) ?>">Ligar</a>
            <?php if (strlen($p->phone) === 11): ?><a class="btn btn-quiet" href="https://wa.me/55<?= e($p->phone) ?>" rel="noopener noreferrer" target="_blank" aria-label="Abrir WhatsApp de <?= e($p->name) ?>">WhatsApp</a><?php endif ?>
        </span>
        <?php endif ?>
        <a class="mail" href="mailto:<?= e($p->email) ?>"><?= e($p->email) ?></a></span>
<?php };
?>
<p class="back"><a href="/caronas">Ver todas as caronas</a></p>
<article class="detail">
    <div class="detail-main">
        <h1><span class="visually-hidden">Carona de <?= e($ride->origin) ?> para <?= e($ride->destination) ?></span>
            <span class="track" aria-hidden="true"><span><?= e($ride->origin) ?></span><span><?= e($ride->destination) ?></span></span></h1>
        <dl class="facts">
            <div><dt>Saída</dt><dd><?= e(dia($ride->departsAt)) ?>, <?= $ride->departsAt->format('H:i') ?></dd></div>
            <div><dt>Quem dirige</dt><dd><?= e($ride->driverName) ?></dd></div>
            <div><dt>Veículo</dt><dd><?= e($ride->car) ?></dd></div>
            <?php if ($ride->notes !== ''): ?><div><dt>Observações</dt><dd><?= e($ride->notes) ?></dd></div><?php endif ?>
        </dl>
    </div>
    <aside class="panel" aria-label="Sua participação">
        <?php if ($ride->cancelled): ?>
        <p class="big">Carona cancelada</p>
        <?php elseif (!$ride->isOpen()): ?>
        <p class="big">Esta carona já saiu</p>
        <?php else: ?>
        <p class="big"><?= vagas($ride->seatsLeft()) ?></p><p>de <?= $ride->seats ?> oferecidas</p>
        <?php endif ?>

        <?php if ($driver !== null): ?>
        <p>Você tem vaga nesta carona. Combine com:</p><?php $contato($driver) ?>
        <?php endif ?>
        <?php if ($isDriver): ?>
            <h2>Passageiros</h2>
            <?php if ($passengers === []): ?><p>Ninguém reservou ainda.</p><?php else: ?>
            <ul class="people"><?php foreach ($passengers as $p): ?><li><?php $contato($p) ?></li><?php endforeach ?></ul>
            <?php endif ?>
        <?php endif ?>

        <?php if ($ride->isOpen()):
            [$action, $label, $class, $confirm] = match (true) {
                $isDriver => ['cancelar', 'Cancelar carona', 'btn btn-danger', 'Cancelar esta carona para todos os passageiros?'],
                $isPassenger => ['desistir', 'Cancelar reserva', 'btn btn-danger', 'Cancelar sua reserva nesta carona?'],
                $ride->seatsLeft() > 0 => ['reservar', 'Reservar vaga', 'btn', ''],
                default => ['', '', '', ''],
            };
            if ($action !== ''): ?>
        <form method="post" action="/caronas/<?= $ride->id ?>/<?= $action ?>"<?= $confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <?php if ($action === 'reservar' && $askPhone): $campo('phone', 'Seu telefone (opcional)', $old, $errors, ['type' => 'tel', 'autocomplete' => 'tel-national', 'maxlength' => 20, 'placeholder' => '(35) 99999-0000'], 'Para combinarem o encontro. Só quem dirige vê, e fica salvo no seu perfil.'); endif ?>
            <button class="<?= $class ?>"><?= $label ?></button>
        </form>
        <?php endif; endif ?>
        <?php if ($isPassenger || ($isDriver && $passengers !== [])): ?><a class="tap" href="/caronas/<?= $ride->id ?>/denunciar">Denunciar um problema</a><?php endif ?>
    </aside>
</article>
