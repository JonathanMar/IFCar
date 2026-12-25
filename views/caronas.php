<?php require __DIR__ . '/partials/campo.php'; $filtered = $from !== '' || $to !== '' || $date !== '' ?>
<div class="head">
    <h1>Próximas caronas</h1>
    <a class="btn" href="/caronas/nova">Oferecer carona</a>
</div>
<form class="search" method="get" action="/caronas" role="search">
    <?php $lugar('de', 'Saindo de', $from, empty: 'Qualquer ponto') ?>
    <?php $lugar('para', 'Indo para', $to, empty: 'Qualquer ponto') ?>
    <div class="field"><label for="dia">Dia</label><input type="date" id="dia" name="dia" value="<?= e($date) ?>"></div>
    <button class="btn btn-quiet">Buscar</button>
    <?php if ($filtered): ?><a class="clear" href="/caronas">Limpar busca</a><?php endif ?>
</form>
<?php if ($rides === []): ?>
<div class="empty">
    <?php if ($filtered): ?>
    <p><strong>Nenhuma carona com essa busca.</strong></p><p>Tente outro ponto por perto ou deixe um dos campos em aberto. Se você vai dirigir, ofereça a sua.</p>
    <?php else: ?>
    <p><strong>Nenhuma carona marcada.</strong></p><p>Vai de carro? Ofereça as vagas que sobram.</p>
    <?php endif ?>
</div>
<?php else: $list = $rides; require __DIR__ . '/partials/lista.php'; endif ?>
<?php if ($page > 1 || $hasNext): $link = static fn (int $p): string => '/caronas?' . http_build_query(['de' => $from, 'para' => $to, 'dia' => $date, 'pagina' => $p]) ?>
<nav class="pages" aria-label="Páginas">
    <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>">Página anterior</a><?php endif ?>
    <?php if ($hasNext): ?><a href="<?= e($link($page + 1)) ?>">Próxima página</a><?php endif ?>
</nav>
<?php endif ?>
