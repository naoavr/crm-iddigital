# CRM web design

CRM em português para uma empresa de web design: painel com gráficos, agenda, oportunidades, propostas, projetos, invoices, clientes e renovações.

Todo o código está em `index.html`, sem instalação nem dependências a compilar. O tipo de letra Inter vem do Google Fonts.

## Onde funciona

- **No Claude:** o CRM guarda e lê os dados na base de dados do artefacto do Claude. É aí que deve ser usado no dia a dia.
- **Fora do Claude** (ficheiro aberto no browser, GitHub Pages ou outro alojamento): só funciona o modo "Ver com dados de exemplo", e nada fica guardado. Para o usar a sério fora do Claude, é preciso ligá-lo a outra base de dados e juntar um início de sessão.

## Dados

Este repositório tem apenas código. Os registos dos clientes não estão aqui, e os nomes que aparecem no modo de exemplo são inventados.

As invoices servem para pedir e controlar pagamentos e não substituem o documento fiscal.

## Atualizações

O GitHub é a origem do código. Cada alteração entra primeiro neste repositório e só depois é publicada no CRM do Claude, no mesmo endereço. O CRM não vai buscar o código ao GitHub sozinho: a publicação é um passo à parte, pedido ao Claude.

Uma atualização substitui apenas o `index.html`. Ficam como estavam:

- os registos (clientes, oportunidades, propostas, projetos, invoices, renovações e contactos);
- a configuração da instalação, em "Dados da empresa";
- as preferências de cada computador, como o tipo de gráficos e a aplicação de e-mail.
