<div align="center">

# IFCar

**Caronas curtas dentro do campus e até o centro da cidade.**
Da guarita ao refeitório, do refeitório ao centro: quem já vai de carro publica as vagas, quem está a pé reserva a sua.

<sub>Campus carpooling web app · PHP 8.3+ without a framework, PostgreSQL, server-rendered HTML. Docs in Brazilian Portuguese.</sub>

[![Testes](https://github.com/JonathanMar/IFCar/actions/workflows/testes.yml/badge.svg)](https://github.com/JonathanMar/IFCar/actions/workflows/testes.yml)
[![Licença: MIT](https://img.shields.io/badge/licen%C3%A7a-MIT-green.svg)](LICENSE)

<img src="docs/img/inicio.jpg" alt="Página inicial do IFCar: uma placa de rodovia verde mostra as próximas saídas, com saída, destino e horário" width="100%">

<sub>Pessoas e caronas das telas são fictícias.</sub>

</div>

## O que é

O Campus Muzambinho do IFSULDEMINAS é espalhado, e o centro fica a cerca de 2 km em linha reta. O IFCar junta quem
está a pé com quem já vai fazer o mesmo caminho de carro ou moto.

Fiz a primeira versão do IFCar em 2023, no começo da faculdade. Em 2026 voltei ao código, descobri que nem o login
funcionava mais e refiz o projeto. A stack continua PHP e JavaScript puros; o que mudou foi o cuidado com regras de
negócio, segurança, acessibilidade e testes.

| Para quem | O que dá para fazer |
|---|---|
| **Quem dirige** | Publicar trajeto, horário, carro e vagas; ver quem reservou; cancelar até a hora da saída |
| **Quem vai junto** | Filtrar por saída, destino e dia, reservar e desistir da vaga |
| **Todos** | Ver o contato só de quem divide a carona; recuperar a senha; denunciar um problema; excluir a conta e os dados |
| **Quem administra** | Analisar denúncias e suspender contas |

As regras e os critérios de aceite estão em [`docs/produto.md`](docs/produto.md).

<table>
<tr>
<td width="50%"><img src="docs/img/caronas.jpg" alt="Lista de próximas caronas com horário, saída, destino, motorista e vagas"><br><b>Próximas caronas.</b> Filtro por saída, destino e dia.</td>
<td width="50%"><img src="docs/img/carona.jpg" alt="Detalhe da carona vista por quem dirige, com o contato do passageiro"><br><b>Detalhe.</b> O contato só aparece para quem participa.</td>
</tr>
</table>

<img src="docs/img/celular.jpg" alt="IFCar no telefone: lista de caronas, formulário para oferecer carona e vaga reservada com o contato de quem dirige" width="100%">

## O que mudou desde 2023

| Antes | Agora |
|---|---|
| Login e cadastro respondiam 404: os arquivos mudaram de pasta e o JavaScript não | Fluxo completo coberto por testes |
| Reservar percorria todas as caronas e gravava em uma o contador de outra | Um `UPDATE` condicional na carona escolhida, dentro de transação |
| Ninguém sabia quem reservou: havia só um contador | Tabela de reservas, uma por pessoa e carona |
| O ponto de encontro era texto livre, e a lista de pontos ficou comentada no código | Pontos do campus e da cidade em uma lista; toda carona sai do campus ou chega nele |
| Rotas de carona não conferiam a sessão | Rotas privadas exigem login, e só quem oferece pode cancelar |
| Senha do banco versionada no código | Configuração por variáveis de ambiente |
| Texto do usuário impresso direto no HTML | Saída escapada e Content Security Policy sem código inline |

## Começar

Com PHP 8.3+ (extensões `pdo_sqlite` e `mbstring`) e Composer:

```bash
git clone https://github.com/JonathanMar/IFCar.git
cd IFCar
composer install
composer demo     # opcional: cria pessoas e caronas fictícias
composer start    # http://localhost:8000
```

Ou com Docker e PostgreSQL: `docker compose up --build` e abra `http://localhost:8080`. Os e-mails ficam em
`http://localhost:8025`.

Não há demonstração hospedada. Para ver o IFCar com dados fictícios e o botão "Entrar como visitante", só com Docker:

```bash
docker build -t ifcar .
docker run --rm -p 127.0.0.1:8080:80 -e APP_DEMO=1 ifcar    # http://localhost:8080
```

As opções ficam em [`.env.example`](.env.example): banco, envio de e-mail, domínios aceitos no
cadastro e modo demonstração. Sem servidor de e-mail, as mensagens são gravadas em `var/emails`.

## Como funciona

```mermaid
flowchart LR
    N[Navegador] --> I[public/index.php]
    I --> A[App<br/>rotas, CSRF, login]
    A --> C[Controllers]
    C --> D[Domain<br/>regras e SQL]
    D --> B[(PostgreSQL<br/>ou SQLite)]
    C --> V[Views PHP]
```

O `App` recebe um `Request` e devolve um `Response` sem tocar em `$_POST` ou `$_SESSION`. Por isso os testes exercitam a
aplicação inteira, de rota a banco, sem subir servidor.

**Os pontos.** Ficam em [`src/Domain/Places.php`](src/Domain/Places.php), são 39 no campus e 6 na cidade, com nomes do
OpenStreetMap (© colaboradores, ODbL) e de documentos do campus. Para usar o IFCar em outro lugar, troque as listas.

**No telefone.** É onde o app é usado: o menu fica embaixo, ao alcance do polegar, e dá para instalar na tela inicial.

**A última vaga.** Ler o contador e gravar depois permite que duas pessoas levem o mesmo lugar. Aqui a condição vai no
próprio `UPDATE ... WHERE seats_taken < seats`, e o banco serializa a disputa. Um teste põe oito processos atrás de uma
vaga e confere que só um consegue, em SQLite e em PostgreSQL.

## Segurança e privacidade

- Senhas com bcrypt, limite de tentativas de login e a mesma resposta para conta inexistente e senha errada.
- Confirmação de e-mail e recuperação de senha com links de uso único, que expiram e ficam no banco só como hash.
- Trocar a senha encerra as sessões dos outros aparelhos.
- Token CSRF em todo `POST`; cookie de sessão `HttpOnly`, `SameSite=Lax` e `Secure` sob HTTPS.
- Sessões no banco, com o identificador guardado como hash e trocado a cada login.
- E-mail e telefone visíveis só entre quem divide a carona. A exclusão da conta apaga os dados e devolve as vagas.
- Dados antigos são descartados: caronas em 90 dias, contas não confirmadas em 7.
- Denúncias chegam a quem administra, que pode suspender contas.

## Testes

```bash
composer test       # PHPUnit
composer analyse    # PHPStan, nível 8
```

A cada pull request, o GitHub Actions roda os dois em PHP 8.3, 8.4 e 8.5, com SQLite e PostgreSQL, e sobe a imagem Docker
para conferir se responde.

## Publicar

O `Dockerfile` serve em qualquer hospedagem de contêiner. As tabelas são criadas na inicialização. Fora da
demonstração, o contêiner só sobe com:

| Variável | Para quê |
|---|---|
| `DATABASE_URL` | PostgreSQL permanente |
| `APP_URL` | Endereço público, usado nos links dos e-mails |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD` | Envio de e-mail |
| `MAIL_FROM` | Remetente e contato público |
| `ADMIN_EMAILS` | Quem recebe denúncias e abre `/admin` |

Use também `TRUST_PROXY=1` atrás de um proxy confiável e `ALLOWED_EMAIL_DOMAINS` para aceitar só e-mails institucionais.

Com `APP_DEMO=1`, o contêiner ignora o banco real, não envia e-mails e usa um SQLite temporário: os dados somem quando ele reinicia e não são
compartilhados entre instâncias.

## Limitações

- O IFCar confirma que a pessoa tem acesso ao e-mail, mas não verifica identidade, habilitação nem veículo.
- Os nomes dos pontos vieram de mapas e páginas públicas, sem conferência no local. Para o que faltar, há "Outro ponto do
  campus".
- Os termos e a política de privacidade foram escritos para este projeto e não passaram por revisão jurídica.

## Contribuir

Correções, novos pontos de carona, acessibilidade e documentação são bem-vindos. Veja o
[CONTRIBUTING.md](CONTRIBUTING.md) e o [Código de Conduta](CODE_OF_CONDUCT.md). Encontrou uma falha de segurança?
Não abra issue pública: siga o [SECURITY.md](SECURITY.md).

## Licença

[MIT](LICENSE). A fonte Overpass usa a [SIL Open Font License](public/assets/fonts/OFL.txt). Projeto acadêmico
independente, sem vínculo oficial com o IFSULDEMINAS.

Feito por [Jonathan Marcon](https://www.linkedin.com/in/jonathan-marcon/).
