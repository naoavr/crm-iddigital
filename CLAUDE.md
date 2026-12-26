# Regras para alterar o CRM

Plataforma em PHP e SQLite3, instalada em alojamento próprio. O GitHub é a origem das atualizações.

- `index.php`: entrada. `app/`: todo o código. `dados/`: criada na instalação, com a base de dados e a configuração, fora do repositório.
- `app/crm.html`: ecrã do CRM. `app/ponte.js` liga-o a `app/api.php`.
- `app/atualizar.php`: atualização a partir do GitHub. Substitui só `index.php` e `app/`.

## Publicar uma versão

As instalações leem o ramo principal do repositório (HEAD). Só oferecem a atualização quando `app/versao.json` sobe de versão. Suba-a no mesmo commit que fica pronto a instalar, com uma nota do que mudou, e teste antes uma atualização a partir da versão anterior com dados.

Não mudar o nome nem a visibilidade do repositório: as instalações existentes deixariam de receber atualizações.

## Preservar os dados

- Uma atualização nunca apaga, repõe nem semeia registos, e nunca escreve em `dados/`, exceto cópias de segurança.
- Alterações à estrutura da base de dados: só com um passo novo no fim de `migracoes()`, em `app/base.php`. Nunca alterar um passo já publicado.
- Não mudar o nome nem retirar coleções, campos ou estados já em uso. Campos novos são opcionais, e o código tem de abrir registos antigos sem eles.
- Os dados demo (`app/demo.php`) só se criam a pedido do administrador, têm ids começados por `demo-` e retiram-se nas Definições. Nenhum registo real pode usar esse prefixo.
- Um cliente sem `tipo` conta como empresa. A pessoa `principal` é o campo `contacto` do cliente; as outras estão em `pessoas`.
- Definições novas em `dados/config.php` são opcionais e têm valor por omissão no código.
- O código tem de correr em PHP 7.4 e em alojamento partilhado, sem Composer nem linha de comandos.
- O repositório é público: nunca guardar aqui dados de clientes, exportações, IBAN ou palavras-passe.
