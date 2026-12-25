<section class="hero">
    <div class="hero-text">
        <h1>Tem lugar no carro de alguém que vai para o mesmo lado.</h1>
        <p class="lead">Da guarita ao refeitório, do refeitório ao centro: veja quem está saindo, reserve sua vaga e poupe a caminhada.</p>
        <div class="actions">
        <?php if ($demo): ?>
            <form method="post" action="/visitante"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="btn">Entrar como visitante</button></form>
            <a class="btn btn-quiet" href="/cadastro">Criar conta</a>
        <?php else: ?>
            <a class="btn" href="/cadastro">Criar conta</a>
            <a class="btn btn-quiet" href="/entrar">Entrar</a>
        <?php endif ?>
        </div>
    </div>
    <div class="sign-post">
        <section class="sign" aria-labelledby="saidas">
            <h2 id="saidas">Próximas saídas</h2>
            <?php if ($rides === []): ?>
            <p class="sign-empty">Nenhuma saída marcada. Crie sua conta e ofereça a primeira carona.</p>
            <?php else: ?>
            <ul>
            <?php foreach ($rides as $ride): ?>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 3 12h6v10h6V12h6z"/></svg>
                    <span class="sign-to"><?= e($ride->destination) ?><small>de <?= e($ride->origin) ?></small></span>
                    <span class="sign-when"><?= $ride->departsAt->format('H:i') ?><small><?= e(quando($ride->departsAt)) ?></small></span>
                </li>
            <?php endforeach ?>
            </ul>
            <?php endif ?>
        </section>
    </div>
</section>
<section class="how" aria-labelledby="como">
    <h2 id="como">Como funciona</h2>
    <dl>
        <div><dt>Para quem dirige</dt><dd>Já vai passar por lá? Publique o trajeto, o horário e quantas vagas sobram. Você vê quem reservou e pode cancelar até a hora da saída.</dd></div>
        <div><dt>Para quem vai junto</dt><dd>Escolha de onde sai e para onde vai e reserve com um toque. Se mudar de ideia, a vaga volta para a lista.</dd></div>
        <div><dt>Seus dados</dt><dd>Seu e-mail e telefone só aparecem para quem divide a carona com você. Dá para excluir a conta quando quiser.</dd></div>
    </dl>
</section>
