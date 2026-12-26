# Regras para alterar e publicar o CRM

O código vive neste repositório. A instalação em uso é o artefacto do Claude `d8c59368-ee48-46f1-8308-a227c7640b09`, cujos dados estão na base de dados do artefacto.

## Publicar uma atualização

1. Fazer a alteração aqui, com commit e push, antes de publicar.
2. Comparar o artefacto publicado com o último `index.html` publicado a partir daqui. Se tiver alterações que não estão no repositório, trazê-las primeiro.
3. Contar os documentos da base de dados (`db_usage`).
4. Publicar o `index.html` do repositório no mesmo artefacto (mesmo slug, com `base_version`). Nunca criar um artefacto novo: ficaria sem os dados.
5. Contar de novo e confirmar que o número de documentos não desceu por causa da publicação.

## Preservar os dados

- Uma atualização nunca apaga, repõe nem semeia registos. O modo de exemplo fica só em memória.
- Não mudar o nome nem retirar coleções (`clientes`, `oportunidades`, `propostas`, `projetos`, `invoices`, `renovacoes`, `contactos`, `empresa`), campos ou valores de estado já em uso. Campos novos são opcionais, e o código tem de abrir registos antigos que não os tenham.
- `empresa/dados` é a configuração da instalação. Não a escrever numa atualização.
- Manter as chaves `crm-painel` e `crm-email` do `localStorage`.
- Não alterar as permissões da base de dados (ler e escrever: `interact`) sem pedido do dono.
- O repositório é público: nunca guardar aqui dados de clientes, exportações CSV, IBAN ou palavras-passe.
