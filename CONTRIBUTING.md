# Como contribuir

Obrigado pelo interesse! Correções, novos pontos de carona, melhorias na interface, acessibilidade, documentação e
traduções são bem-vindos.

Ao participar, você concorda com o [Código de Conduta](CODE_OF_CONDUCT.md).

## Por onde começar

- **Achou um erro?** Abra uma [issue de bug](https://github.com/JonathanMar/IFCar/issues/new/choose) com os passos
  para reproduzir, o sistema operacional, a versão do PHP e, se possível, o log.
- **Quer adaptar o IFCar para outro campus?** Os pontos ficam em [`src/Domain/Places.php`](src/Domain/Places.php);
  abra uma issue se quiser discutir a mudança antes.
- **Ideia de funcionalidade?** Abra uma issue antes de começar algo grande, para combinar o caminho.
- **Vulnerabilidade?** Não abra issue pública: siga o [SECURITY.md](SECURITY.md).

## Ambiente de desenvolvimento

Com PHP 8.3+ (extensões `pdo_sqlite` e `mbstring`) e [Composer](https://getcomposer.org/):

```bash
git clone https://github.com/JonathanMar/IFCar.git
cd IFCar
composer install
composer demo       # opcional: cria pessoas e caronas fictícias (SQLite em var/)
composer start      # http://localhost:8000
```

Sem `DATABASE_URL`, o IFCar usa SQLite em `var/ifcar.sqlite`. Para desenvolver com PostgreSQL e caixa de e-mail de
teste, use `docker compose up --build` (app em `http://localhost:8080`, Mailpit em `http://localhost:8025`). As
opções ficam em [`.env.example`](.env.example).

O editor pega o estilo do [`.editorconfig`](.editorconfig).

### Onde fica cada coisa

| Pasta | O que tem |
|---|---|
| `public/index.php` | ponto de entrada; monta o `App` e despacha a rota |
| `src/` | `App` (rotas, CSRF, login), `Controllers`, `Domain` (regras e SQL) e e-mail |
| `src/Domain/Places.php` | os pontos do campus e da cidade |
| `views/` | views PHP (HTML escapado, sem código inline) |
| `database/` | estrutura do banco |
| `tests/` | testes de ponta a ponta (PHPUnit), de rota a banco |
| `docs/produto.md` | regras de negócio e critérios de aceite |

## Testes

```bash
composer test       # PHPUnit
composer analyse    # PHPStan, nível 8
```

Toda mudança de comportamento vem com teste. Os testes sobem a aplicação e percorrem os fluxos por dentro
(sem subir servidor), em SQLite e em PostgreSQL. A CI roda `test` e `analyse` em **PHP 8.3, 8.4 e 8.5**, com os dois
bancos, e sobe a imagem Docker para conferir se responde; o pull request só entra com tudo verde.

## Dados reais e segurança

- **Nunca** inclua no Git, em issues ou em prints: dados pessoais reais (e-mail, telefone, nome), segredos de
  produção (`DATABASE_URL`, senha de SMTP) ou o conteúdo de `var/`. Para prints, use `composer demo`.
- Rotas privadas exigem sessão; mantenha a verificação de login e de dono ao criar rotas novas.
- Todo `POST` leva token CSRF, e toda saída para o HTML é escapada. Não introduza HTML a partir de dado do usuário.

## Branches e commits

- Crie uma branch a partir da `main`: `fix/...`, `feat/...` ou `docs/...`.
- Mensagens no padrão [Conventional Commits](https://www.conventionalcommits.org/pt-br/), em português:
  `fix: impede reservar a própria carona`.
- Um pull request por assunto, preenchendo o modelo.
