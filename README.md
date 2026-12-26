# CRM web design

CRM em português para uma empresa de web design, em PHP e SQLite3, para instalar no seu próprio alojamento. Inclui painel com gráficos, agenda, oportunidades, propostas, projetos, invoices, clientes, renovações, e-mails, vários utilizadores e atualização a partir do GitHub.

## O que o alojamento precisa

- PHP 7.4 ou superior, com as extensões `sqlite3`, `zip`, `mbstring`, `openssl` e `curl`
- HTTPS ativo
- Permissão para o PHP escrever na pasta do CRM

Não precisa de MySQL, Composer nem linha de comandos.

## Instalar

1. [Descarregue o código](https://github.com/naoavr/crm-iddigital/archive/HEAD.zip) e descompacte-o.
2. Envie `index.php` e a pasta `app` para uma pasta do seu alojamento, por exemplo `crm`. Inclua o ficheiro `app/.htaccess`, que alguns programas escondem.
3. Abra logo esse endereço no browser e crie a conta de administrador. Até o fazer, quem abrir o endereço primeiro pode criá-la.
4. Em **Definições** (ícone no canto superior direito), preencha o envio de e-mails com os dados SMTP do seu serviço e crie contas para a equipa.

Num servidor Nginx, que ignora o `.htaccess`, bloqueie a pasta dos dados: `location ^~ /crm/dados/ { deny all; }`. As definições avisam se a pasta estiver acessível.

## Clientes, pessoas e tarefas

Um cliente é uma empresa ou um particular. Uma empresa tem um contacto principal e as pessoas que juntar. Nos projetos, cada tarefa fica com a sua equipa ou com uma pessoa designada pelo cliente. As oportunidades, propostas, projetos e invoices também podem ter uma pessoa designada, que recebe os e-mails.

## Dados demo

Em Definições, "Criar dados demo" junta clientes e trabalhos inventados para experimentar o CRM. "Retirar dados demo" apaga-os sem tocar nos seus registos, depois de guardar uma cópia dos dados.

## Atualizar

O CRM procura versões novas no GitHub e avisa o administrador no ícone das definições. A atualização começa quando o administrador carrega em **Atualizar**. O CRM:

1. descarrega e verifica a versão nova;
2. guarda em `dados/copias` a base de dados, a configuração e o código atual (ficam as últimas 5 cópias);
3. troca `index.php` e a pasta `app`.

A pasta `dados`, com os clientes, os utilizadores e a configuração, nunca é substituída. Alterações feitas à mão dentro de `app` perdem-se: faça-as no GitHub.

O repositório tem de estar público para as atualizações funcionarem.

## Cópias e problemas

- **Cópia de segurança:** Definições, "Descarregar cópia". Guarde também `dados/config.php`.
- **Voltar atrás:** apague a pasta `app` e copie para o lugar dela a que está em `dados/copias/<data>/app`, juntamente com o `index.php`. Só reponha a base de dados se for preciso, porque perde o que registou depois da cópia.
- **Palavra-passe perdida:** crie o ficheiro `dados/repor.txt` com o e-mail na primeira linha e a nova palavra-passe na segunda, e abra o CRM. O ficheiro é apagado a seguir.

As invoices servem para pedir e controlar pagamentos e não substituem o documento fiscal.
