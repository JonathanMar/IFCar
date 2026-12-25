<?php /** @var list<IFCar\Domain\Ride> $list */ ?>
<ul class="rides">
<?php foreach ($list as $ride): ?>
    <li>
        <a class="ride" href="/caronas/<?= $ride->id ?>">
            <span class="when"><time datetime="<?= $ride->departsAt->format('Y-m-d\TH:i') ?>"><b><?= $ride->departsAt->format('H:i') ?></b> <?= e(quando($ride->departsAt)) ?></time></span>
            <span class="route"><span class="from">De <?= e($ride->origin) ?></span> <span class="to"><?= e($ride->destination) ?></span> <span class="who"><?= e($ride->driverName) ?>, <?= e($ride->car) ?></span></span>
            <span class="seats<?= $ride->seatsLeft() < 1 || $ride->cancelled ? ' is-full' : '' ?>">
            <?php if ($ride->cancelled): ?>Cancelada<?php elseif (!$ride->isOpen()): ?>Encerrada<?php else: ?>
                <span class="dots" aria-hidden="true"><?= str_repeat('<i class="on"></i>', $ride->seatsTaken) . str_repeat('<i></i>', $ride->seatsLeft()) ?></span>
                <?= vagas($ride->seatsLeft()) ?>
            <?php endif ?>
            </span>
        </a>
    </li>
<?php endforeach ?>
</ul>
