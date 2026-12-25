<div class="head"><h1>Minhas viagens</h1><a class="btn only-wide" href="/caronas/nova">Oferecer carona</a></div>
<section aria-labelledby="passageiro">
    <h2 id="passageiro">Vou de passageiro</h2>
    <?php if ($riding === []): ?><p class="empty">Você ainda não reservou vaga. <a class="tap" href="/caronas">Ver próximas caronas</a></p>
    <?php else: $list = $riding; require __DIR__ . '/partials/lista.php'; endif ?>
</section>
<section aria-labelledby="motorista">
    <h2 id="motorista">Vou dirigindo</h2>
    <?php if ($driving === []): ?><p class="empty">Você ainda não ofereceu carona. <a class="tap" href="/caronas/nova">Oferecer carona</a></p>
    <?php else: $list = $driving; require __DIR__ . '/partials/lista.php'; endif ?>
</section>
