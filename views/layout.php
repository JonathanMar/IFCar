<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($title) ?> | IFCar</title>
    <meta name="description" content="Caronas curtas dentro do campus e até o centro da cidade. Ofereça uma vaga ou encontre quem está saindo.">
    <meta name="theme-color" content="#00643c">
    <meta property="og:title" content="IFCar: caronas dentro do campus e até o centro">
    <meta property="og:description" content="Ofereça uma vaga ou encontre quem está saindo.">
    <meta property="og:type" content="website">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/icon-180.png">
    <link rel="manifest" href="/assets/manifest.webmanifest">
    <link rel="preload" href="/assets/fonts/overpass.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
    <script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body>
<a class="skip" href="#conteudo">Ir para o conteúdo</a>
<?php if ($demo): ?>
<aside class="demo" aria-label="Aviso"><p>Demonstração: não use seus dados reais.</p></aside>
<?php endif ?>
<header class="top">
    <div class="wrap top-row">
        <a class="brand" href="/"><img src="/assets/favicon.svg" alt="" width="36" height="36">IFCar</a>
        <nav aria-label="Principal"<?= $user ? ' class="tabs"' : '' ?>>
        <?php if ($user): ?>
            <a href="/caronas"<?= $title === 'Próximas caronas' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 16v-4l2-5.5h12L20 12v4zM4 12h16M6.5 16v2.5M17.5 16v2.5"/></svg> Caronas</a>
            <a class="only-phone" href="/caronas/nova"<?= $title === 'Oferecer carona' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4.5v15M4.5 12h15"/></svg> Oferecer</a>
            <a href="/minhas-viagens"<?= $title === 'Minhas viagens' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 20V10a4 4 0 0 1 8 0v4a4 4 0 0 0 4 4M15 15l3 3-3 3M6 4v.01"/></svg> Viagens</a>
            <a href="/perfil"<?= $title === 'Perfil' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 11.5a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5zM4.5 20a7.5 7.5 0 0 1 15 0"/></svg> Perfil</a>
            <form class="only-wide" method="post" action="/sair"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="link">Sair</button></form>
        <?php else: ?>
            <a href="/entrar"<?= $title === 'Entrar' ? ' aria-current="page"' : '' ?>>Entrar</a>
            <a href="/cadastro"<?= $title === 'Criar conta' ? ' aria-current="page"' : '' ?>>Criar conta</a>
        <?php endif ?>
        </nav>
    </div>
</header>
<main id="conteudo" class="wrap">
<?php if ($flash): ?>
    <p class="flash <?= $flash['type'] === 'erro' ? 'flash-error' : '' ?>" role="<?= $flash['type'] === 'erro' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></p>
<?php endif ?>
<?php if ($mustConfirm && $title !== 'Confirme seu e-mail' && $title !== 'Confirmar e-mail'): ?>
    <p class="flash">Falta confirmar seu e-mail para reservar ou oferecer. <a href="/confirmar-email">Confirmar agora</a></p>
<?php endif ?>
<?= $content ?>
</main>
<footer class="wrap foot">
    <p>Projeto acadêmico de código aberto, sem vínculo oficial com o IFSULDEMINAS. <a href="https://github.com/JonathanMar/IFCar">Código no GitHub</a></p>
    <p class="legal"><a href="/termos">Termos de uso</a> <a href="/privacidade">Privacidade</a></p>
</footer>
</body>
</html>
