# Política de segurança

## Versões com suporte

| Versão | Suporte |
|---|---|
| 2.x (`main`) | sim |

## Como relatar uma vulnerabilidade

**Não abra uma issue pública.** Use o relato privado do GitHub:
[**Security → Report a vulnerability**](https://github.com/JonathanMar/IFCar/security/advisories/new).

Inclua o que for possível: a rota ou o arquivo afetado, os passos para reproduzir, o impacto e uma sugestão de
correção. A resposta inicial vem em até 7 dias. Pedimos que a falha não seja divulgada antes da correção.

## O que está no escopo

- Autenticação e sessão: login, limite de tentativas, confirmação de e-mail, recuperação de senha (links de uso
  único) e encerramento de sessões ao trocar a senha.
- Autorização: acesso a rotas privadas e a ações de dono (cancelar carona) e de administrador (`/admin`).
- Reservas: a disputa pela última vaga e a consistência do contador.
- Exposição indevida de contato (e-mail e telefone) a quem não divide a carona.
- Injeção de SQL, HTML ou JavaScript a partir de dados do usuário; CSRF; cabeçalhos e cookies de sessão.

## Boas práticas de quem publica

- Rode atrás de HTTPS. Use `TRUST_PROXY=1` **apenas** atrás de um proxy confiável que reescreve `X-Forwarded-*`.
- Defina `DATABASE_URL`, `APP_URL`, as variáveis de SMTP e `ADMIN_EMAILS` por ambiente; nunca versione segredos
  (veja [`.env.example`](.env.example)).
- Use `ALLOWED_EMAIL_DOMAINS` para restringir o cadastro aos e-mails institucionais.
- Não suba o banco de produção para fora do ambiente controlado: ele contém dados pessoais sujeitos à LGPD.
- Mantenha as dependências atualizadas (o Dependabot já abre PRs mensais de Composer, Actions e Docker).
