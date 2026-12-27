## O que muda

<!-- Resumo em 1–3 frases. Feche a issue relacionada com "Closes #123". -->

## Como testar

<!-- Passos para conferir a mudança (comando, rota, tela). -->

## Checklist

- [ ] `composer test` passa localmente; teste novo para o comportamento novo
- [ ] `composer analyse` (PHPStan nível 8) sem erros
- [ ] Documentação atualizada (README, `docs/produto.md`, `.env.example`) se mudou configuração ou comportamento
- [ ] Sem dados pessoais reais nem segredos no diff
- [ ] Prints anexados se mexeu na interface (use `composer demo` ou `APP_DEMO=1`)
