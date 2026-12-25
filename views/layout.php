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
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
</head>
<body>
<a class="skip" href="#conteudo">Ir para o conteúdo</a>
<?php if ($demo): ?>
<aside class="demo" aria-label="Aviso"><p>Demonstração com dados fictícios e temporários. Não use informações reais.</p></aside>
<?php endif ?>
<header class="top">
    <div class="wrap top-row">
        <a class="brand" href="/"><img src="/assets/favicon.svg" alt="" width="36" height="36">IFCar</a>
        <nav aria-label="Principal"<?= $user ? ' class="tabs"' : '' ?>>
        <?php if ($user): ?>
            <a href="/caronas"<?= $title === 'Próximas caronas' ? ' aria-current="page"' : '' ?>>Caronas</a>
            <a href="/minhas-viagens"<?= $title === 'Minhas viagens' ? ' aria-current="page"' : '' ?>>Minhas viagens</a>
            <a href="/perfil"<?= $title === 'Perfil' ? ' aria-current="page"' : '' ?>>Perfil</a>
            <form method="post" action="/sair"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="link">Sair</button></form>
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
<?= $content ?>
</main>
<footer class="wrap foot">
    <p>Projeto acadêmico de código aberto, sem vínculo oficial com o IFSULDEMINAS. <a href="https://github.com/JonathanMar/IFCar">Código no GitHub</a></p>
</footer>
</body>
</html>
