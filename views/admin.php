<?php
$acao = static function (string $path, string $label, string $class, string $csrf, string $confirm = ''): void { ?>
    <form method="post" action="<?= e($path) ?>"<?= $confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '' ?>><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="btn <?= $class ?>"><?= e($label) ?></button></form>
<?php };
?>
<div class="head"><h1>Administração</h1></div>
<section aria-labelledby="denuncias">
    <h2 id="denuncias">Denúncias abertas</h2>
    <?php if ($reports === []): ?><p class="empty">Nenhuma denúncia para analisar.</p><?php else: ?>
    <ul class="cards">
    <?php foreach ($reports as $r): ?>
        <li class="panel">
            <h3><?= e(IFCar\Domain\Reports::REASONS[$r['reason']] ?? $r['reason']) ?></h3>
            <p>Sobre <strong><?= e($r['reported_name']) ?></strong> (<?= e($r['reported_email']) ?>)<br>
                Relato de <?= e($r['reporter_name'] ?? 'conta excluída') ?>, <?= e((new DateTimeImmutable((string) $r['created_at']))->format('d/m/Y H:i')) ?>
                <?php if ($r['ride_id'] !== null): ?><br><a href="/caronas/<?= e($r['ride_id']) ?>">Ver a carona</a><?php endif ?></p>
            <p class="quote"><?= e($r['details']) ?></p>
            <div class="actions">
                <?php $acao("/admin/denuncias/{$r['id']}/arquivar", 'Arquivar', 'btn-quiet', $csrf) ?>
                <?php if ($r['suspended_at'] === null): $acao("/admin/pessoas/{$r['reported_id']}/suspender", 'Suspender conta', 'btn-danger', $csrf, "Suspender {$r['reported_name']}? As próximas caronas dessa pessoa serão canceladas."); else: ?><p>Conta já suspensa.</p><?php endif ?>
            </div>
        </li>
    <?php endforeach ?>
    </ul>
    <?php endif ?>
</section>
<section aria-labelledby="suspensas">
    <h2 id="suspensas">Contas suspensas</h2>
    <?php if ($suspended === []): ?><p class="empty">Nenhuma conta suspensa.</p><?php else: ?>
    <ul class="cards">
    <?php foreach ($suspended as $p): ?>
        <li class="panel"><p><strong><?= e($p->name) ?></strong><br><?= e($p->email) ?></p><div class="actions"><?php $acao("/admin/pessoas/$p->id/reativar", 'Reativar conta', 'btn-quiet', $csrf) ?></div></li>
    <?php endforeach ?>
    </ul>
    <?php endif ?>
</section>
