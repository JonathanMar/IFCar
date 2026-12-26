<div class="narrow">
    <h1>Verifique seu e-mail</h1>
    <?php if ($demo): ?><p class="flash">A demonstração não envia e-mails: nenhuma mensagem saiu.</p><?php endif ?>
    <p>Se existir uma conta com <strong><?= e($email) ?></strong>, enviamos um link para criar uma nova senha. Ele vale por 1 hora.</p>
    <p>Não chegou em alguns minutos? Olhe a caixa de spam ou <a href="/esqueci-a-senha">peça outro link</a>.</p>
    <a class="btn" href="/entrar">Voltar para entrar</a>
</div>
