<?php use IFCar\Domain\Retention; ?>
<article class="text">
    <h1>Privacidade</h1>
    <p>Quem cuida dos dados é Jonathan Marcon, responsável pelo projeto. Contato para qualquer pedido: <?php require __DIR__ . '/partials/contato.php' ?></p>
    <?php if ($demo): ?><p class="flash">Esta é a demonstração: os dados são temporários e nenhum e-mail é enviado. Não use seus dados reais.</p><?php endif ?>
    <h2>O que guardamos e para quê</h2>
    <dl class="facts">
        <div><dt>Nome, e-mail e senha</dt><dd>Para a sua conta. A senha é guardada de forma que nem nós conseguimos ler.</dd></div>
        <div><dt>Telefone e veículo, se você informar</dt><dd>Para combinar o encontro.</dd></div>
        <div><dt>Caronas e reservas</dt><dd>Para o IFCar funcionar e para analisar denúncias.</dd></div>
        <div><dt>Denúncias</dt><dd>Para proteger quem usa. Só quem administra lê.</dd></div>
        <div><dt>Registros de acesso, com endereço IP</dt><dd>Para segurança e para corrigir falhas.</dd></div>
    </dl>
    <h2>Quem vê</h2>
    <p>Quem tem conta vê seu nome, veículo e trajeto nas caronas que você oferece. Seu e-mail e telefone só aparecem para quem divide a carona com você. Não vendemos dados, não mostramos anúncios e não usamos rastreadores.</p>
    <p>Usamos empresas de hospedagem, banco de dados e envio de e-mail para manter o IFCar no ar. Elas podem processar os dados fora do Brasil.</p>
    <h2>Por quanto tempo</h2>
    <ul>
        <li>Caronas e reservas: <?= Retention::RIDE_DAYS ?> dias depois da saída.</li>
        <li>Denúncias: <?= Retention::REPORT_DAYS ?> dias depois de analisadas.</li>
        <li>Contas sem e-mail confirmado: <?= Retention::UNCONFIRMED_DAYS ?> dias.</li>
        <li>Demais dados da conta: até você excluí-la. Cópias de segurança podem durar mais alguns dias.</li>
    </ul>
    <h2>Seus direitos</h2>
    <p>Você pode corrigir seus dados e excluir a conta no <a href="/perfil">perfil</a>. Para receber uma cópia, tirar dúvidas ou exercer outros direitos da LGPD, fale pelo contato acima.</p>
    <h2>Cookies</h2>
    <p>Só um, para manter você conectado. Ele dura até 7 dias.</p>
</article>
