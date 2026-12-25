<div class="head">
    <h1>Próximas caronas</h1>
    <a class="btn" href="/caronas/nova">Oferecer carona</a>
</div>
<form class="search" method="get" action="/caronas" role="search">
    <div class="field"><label for="q">Cidade ou local</label><input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="80"></div>
    <div class="field"><label for="dia">Dia</label><input type="date" id="dia" name="dia" value="<?= e($date) ?>"></div>
    <button class="btn btn-quiet">Buscar</button>
    <?php if ($q !== '' || $date !== ''): ?><a class="clear" href="/caronas">Limpar busca</a><?php endif ?>
</form>
<?php if ($rides === []): ?>
<div class="empty">
    <?php if ($q !== '' || $date !== ''): ?>
    <p><strong>Nenhuma carona com essa busca.</strong></p><p>Tente só o nome da cidade ou outro dia. Se você vai dirigir, ofereça a sua.</p>
    <?php else: ?>
    <p><strong>Nenhuma carona marcada.</strong></p><p>Vai de carro? Ofereça as vagas que sobram.</p>
    <?php endif ?>
</div>
<?php else: $list = $rides; require __DIR__ . '/partials/lista.php'; endif ?>
<?php if ($page > 1 || $hasNext): $link = static fn (int $p): string => '/caronas?' . http_build_query(['q' => $q, 'dia' => $date, 'pagina' => $p]) ?>
<nav class="pages" aria-label="Páginas">
    <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>">Página anterior</a><?php endif ?>
    <?php if ($hasNext): ?><a href="<?= e($link($page + 1)) ?>">Próxima página</a><?php endif ?>
</nav>
<?php endif ?>
