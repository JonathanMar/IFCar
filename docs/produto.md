# Produto: regras e critérios de aceite

O que o IFCar precisa garantir para ser usado de verdade no campus. Os testes ficam em `tests/` e no GitHub Actions.

## Conta

| Regra | Critério de aceite |
|---|---|
| Recuperar a senha por e-mail | O link vale 1 hora e uma única vez; pedir outro invalida o anterior |
| Não revelar quem tem conta na recuperação | A resposta é igual com ou sem conta; no máximo 3 pedidos por e-mail a cada 15 minutos |
| Trocar a senha protege a conta | Os outros aparelhos são desconectados e a pessoa recebe um aviso |
| Só e-mail confirmado reserva ou oferece | Sem confirmar, dá para ver as caronas; o link vale 24 horas e abrir a página não basta, é preciso tocar no botão |
| Corrigir e-mail digitado errado | Só antes de confirmar; o link enviado ao endereço antigo deixa de valer |

## Carona

| Regra | Critério de aceite |
|---|---|
| Uma ponta sempre no campus | Trajeto só entre pontos da cidade é recusado |
| Ponto fora da lista | "Outro ponto" exige dizer qual é nas observações |
| A última vaga é de uma pessoa só | Oito reservas ao mesmo tempo resultam em uma |
| Avisar quem é afetado | Reserva e desistência avisam quem dirige; cancelamento avisa os passageiros |
| E-mail fora do ar não atrapalha | A reserva continua valendo, e o cancelamento orienta a avisar por telefone |

## Segurança entre pessoas

| Regra | Critério de aceite |
|---|---|
| Contato só entre quem divide a carona | Outras contas não veem e-mail nem telefone; os avisos por e-mail não levam telefone |
| Denunciar | Só participantes da carona; a outra pessoa não é avisada |
| Analisar denúncias | Só e-mails em `ADMIN_EMAILS`; para os demais, `/admin` não existe |
| Suspender uma conta | Derruba a sessão, cancela as próximas caronas, avisa os passageiros e devolve as vagas |

## Dados

| Regra | Critério de aceite |
|---|---|
| Guardar só o necessário | Caronas saem após 90 dias, denúncias 180 dias após a análise, contas não confirmadas após 7 dias |
| Demonstração separada | Com `APP_DEMO=1`, o banco real é ignorado e nenhum e-mail sai |
| Não publicar incompleto | Fora da demonstração, o contêiner não sobe sem banco, e-mail, endereço e quem administra |

## Fora desta versão

Caronas recorrentes, avaliação de pessoas, conversa dentro do app e pagamento (cobrar pela carona é proibido nos termos).
