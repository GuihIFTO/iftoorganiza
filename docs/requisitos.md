# Levantamento de requisitos: IFTO Organiza

## 1. Problema

Estudantes do IFTO costumam anotar trabalhos, provas e atividades em lugares diferentes (caderno, mensagens, memória) e perdem prazos. O IFTO Organiza reúne essas tarefas em um só lugar, mostra o que está pendente e o progresso, e fica disponível de qualquer dispositivo com navegador.

## 2. Objetivo

Oferecer uma aplicação web em que o estudante, usando sua conta institucional, cadastra tarefas acadêmicas com disciplina e prazo, acompanha o que falta e marca o que concluiu.

## 3. Usuários

| Ator | Descrição |
| --- | --- |
| Estudante ou servidor do IFTO | Tem conta Google institucional (`@ifto.edu.br` ou subdomínio, como `@estudante.ifto.edu.br`). Gerencia as próprias tarefas. |
| Administrador | Mantém o servidor (Render), o banco (PostgreSQL) e a configuração do login do Google. Não usa a tela do sistema. |

## 4. Requisitos funcionais

| Código | Requisito |
| --- | --- |
| RF01 | O sistema deve permitir entrar com uma conta Google institucional do IFTO. |
| RF02 | O sistema deve recusar contas que não sejam institucionais do IFTO, mostrando uma mensagem orientando a escolher a conta correta. |
| RF03 | O sistema deve permitir sair da conta. |
| RF04 | O sistema deve permitir cadastrar uma tarefa com título, disciplina e prazo de entrega. |
| RF05 | O sistema deve listar as tarefas do usuário logado. |
| RF06 | O sistema deve permitir editar título, disciplina e prazo de uma tarefa. |
| RF07 | O sistema deve permitir marcar uma tarefa como concluída e voltar para pendente. |
| RF08 | O sistema deve permitir excluir uma tarefa, pedindo confirmação. |
| RF09 | O sistema deve permitir excluir de uma vez todas as tarefas concluídas, pedindo confirmação. |
| RF10 | O sistema deve permitir filtrar as tarefas por situação (todas, pendentes, concluídas). |
| RF11 | O sistema deve permitir buscar tarefas pelo título ou pela disciplina. |
| RF12 | O sistema deve permitir ordenar as tarefas por prazo (mais próximas ou mais distantes). |
| RF13 | O sistema deve mostrar o total de tarefas, quantas estão pendentes e concluídas, e o percentual concluído. |
| RF14 | O sistema deve destacar como atrasadas as tarefas pendentes com prazo anterior a hoje. |
| RF15 | O sistema deve permitir alternar entre tema claro e escuro. |
| RF16 | O sistema deve mostrar o nome e a foto da conta Google no painel. |
| RF17 | O sistema deve importar para o banco as tarefas que a versão anterior guardava no navegador, sem duplicar. |
| RF18 | O sistema deve ter uma página de política de privacidade acessível sem login. |

## 5. Regras de negócio

| Código | Regra |
| --- | --- |
| RN01 | Cada usuário só vê, altera e exclui as próprias tarefas. |
| RN02 | Título tem no máximo 100 caracteres, disciplina no máximo 60, e título, disciplina e prazo são obrigatórios. |
| RN03 | O prazo deve ser uma data válida no formato ano-mês-dia. |
| RN04 | Uma tarefa nova começa como pendente. |
| RN05 | Só são aceitas contas Google com e-mail verificado e domínio `ifto.edu.br` ou subdomínio dele. |
| RN06 | A importação aceita até 500 tarefas por pedido, ignora as inválidas e não repete uma tarefa já importada. |

## 6. Requisitos não funcionais

| Código | Requisito |
| --- | --- |
| RNF01 | O backend deve ser feito em Laravel. |
| RNF02 | Os dados devem ficar em banco relacional (PostgreSQL em produção, SQLite no desenvolvimento), criado por migrations. |
| RNF03 | O sistema deve funcionar nos navegadores atuais, em computador e celular. |
| RNF04 | A credencial de login deve ficar em cookie HttpOnly e Secure, e não pode ser gravada no banco. |
| RNF05 | Todas as entradas do usuário devem ser validadas no servidor. |
| RNF06 | Os dados do usuário não devem ser compartilhados com terceiros além dos serviços de hospedagem, conforme a política de privacidade. |
| RNF07 | O sistema deve estar publicado na internet, com banco configurado e integrado. |
| RNF08 | O código deve ser versionado em Git, com testes automatizados dos fluxos de login e de tarefas. |

## 7. Casos de uso

| Código | Caso de uso | Atores | Requisitos |
| --- | --- | --- | --- |
| UC01 | Entrar no sistema | Estudante | RF01, RF02, RN05 |
| UC02 | Sair do sistema | Estudante | RF03 |
| UC03 | Cadastrar tarefa | Estudante | RF04, RN02, RN03, RN04 |
| UC04 | Editar tarefa | Estudante | RF06, RN01 |
| UC05 | Concluir ou reabrir tarefa | Estudante | RF07, RN01 |
| UC06 | Excluir tarefa | Estudante | RF08, RN01 |
| UC07 | Limpar tarefas concluídas | Estudante | RF09, RN01 |
| UC08 | Consultar tarefas (filtrar, buscar, ordenar) | Estudante | RF05, RF10, RF11, RF12, RF14 |
| UC09 | Acompanhar progresso | Estudante | RF13 |

### UC03: Cadastrar tarefa

- **Pré-condição:** o estudante está logado.
- **Fluxo principal:** (1) clica em "Nova tarefa"; (2) informa título, disciplina e prazo; (3) clica em "Salvar tarefa"; (4) o sistema valida, grava no banco e mostra a tarefa na lista como pendente.
- **Fluxo alternativo:** se algum campo estiver vazio ou inválido, o sistema mantém a janela aberta, mostra a mensagem de erro e não perde o que foi digitado.
- **Pós-condição:** a tarefa existe no banco, ligada à conta do estudante.

## 8. Modelo de dados

**users**: `id`, `google_id`, nome, e-mail e datas de criação e atualização.

**tasks**: `id`, `user_id` (chave estrangeira para `users`, com exclusão em cascata), `title` (100), `subject` (60), `due_date`, `completed` (padrão falso), `imported_id` (opcional, único por usuário) e datas de criação e atualização.

Relação: um usuário tem muitas tarefas.

## 9. Tecnologias

Laravel 13 e PHP 8.5 no backend, Blade, HTML, CSS e JavaScript no frontend, PostgreSQL (do Render) em produção, Docker e Render para hospedar o Laravel e dar o endereço público, e login com Google Identity Services.
