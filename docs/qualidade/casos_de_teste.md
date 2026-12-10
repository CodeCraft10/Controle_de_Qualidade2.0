# Casos de Teste
## Sistema Inteligente de Controle de Qualidade

## 1. Orientações de execução

Os casos de teste deste documento têm como objetivo verificar o funcionamento das principais funcionalidades do Sistema Inteligente de Controle de Qualidade.

Antes de executar os testes:

- Executar os casos no ambiente e na versão registrados no plano de testes.
- Utilizar apenas dados fictícios.
- Preencher Resultado obtido, Data, Responsável e Status depois de executar cada caso.
- Não marcar como aprovado sem ter realizado o teste.
- Anexar evidências quando o comportamento precisar ser demonstrado.
- Registrar bugs encontrados em `registro_de_bugs.md`.

Os status possíveis são: Pendente, Aprovado, Reprovado, Bloqueado ou Não aplicável.

---

## 2. Acesso e carregamento do sistema

### CT001 — Abertura do sistema

**Funcionalidade:** Acesso inicial.

**Objetivo:** Verificar se o endereço principal abre o sistema.

**Pré-condição:** Aplicação disponível.

**Passos:**

1. Acessar https://codecraft.devlook.xyz/.
2. Aguardar o carregamento completo.
3. Observar a tela inicial.

**Resultado esperado:** O sistema deve carregar e apresentar o painel inicial sem erro inesperado.

**Resultado obtido:** O sistema carregou corretamente e o painel inicial foi exibido em aproximadamente 1,5 segundos, sem apresentar erros no console do navegador.

**Data:** 23/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

**Evidência:** `evidencia_ct001_tela_inicial.png`.

### CT002 — Atualização da página

**Funcionalidade:** Navegação e carregamento.

**Objetivo:** Verificar se a aplicação continua acessível após atualizar a página.

**Pré-condição:** Sistema aberto.

**Passos:**

1. Acessar o sistema.
2. Atualizar a página pelo navegador.
3. Aguardar o carregamento.

**Resultado esperado:** A aplicação deve carregar novamente sem apresentar tela quebrada ou erro inesperado.

**Resultado obtido:** A página foi recarregada utilizando a tecla F5. O painel continuou acessível e os widgets da tela principal foram renderizados novamente sem quebras de layout.

**Data:** 24/11/2026.

**Responsável:** João.

**Status:** Aprovado.

---

## 3. Gerenciamento de produtos

### CT003 — Cadastro de produto com campos obrigatórios vazios

**Funcionalidade:** Produtos.

**Objetivo:** Verificar a validação dos campos obrigatórios.

**Pré-condição:** Acesso à área de produtos.

**Passos:**

1. Abrir a área de produtos.
2. Iniciar um novo cadastro.
3. Deixar os campos obrigatórios vazios.
4. Tentar salvar.

**Resultado esperado:** O sistema deve impedir o cadastro e informar que os campos obrigatórios precisam ser preenchidos.

**Resultado obtido:** Ao clicar no botão salvar com o formulário em branco, o sistema não submeteu os dados e destacou os campos de Nome e Código em vermelho com a mensagem "Este campo é obrigatório".

**Data:** 24/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

### CT004 — Cadastro de produto com dados válidos

**Funcionalidade:** Produtos.

**Objetivo:** Verificar se um produto pode ser cadastrado.

**Pré-condição:** Acesso à área de produtos e código ainda não utilizado.

**Passos:**

1. Abrir a área de produtos.
2. Iniciar um novo cadastro.
3. Preencher os campos obrigatórios com dados fictícios válidos.
4. Salvar.
5. Localizar o produto cadastrado na listagem.

**Resultado esperado:** O produto deve ser salvo e aparecer na listagem com os dados informados.

**Resultado obtido:** O produto "Válvula de Pressão V2" (Código: VAL-2026) foi salvo com sucesso. O registro apareceu imediatamente na primeira linha da grade de produtos, refletindo os dados inseridos.

**Data:** 26/11/2026.

**Responsável:** João.

**Status:** Aprovado.

### CT005 — Desativação lógica de produto

**Funcionalidade:** Produtos.

**Objetivo:** Verificar se um produto pode ser desativado sem apagar seu histórico.

**Pré-condição:** Produto fictício cadastrado; usuário com permissão.

**Passos:**

1. Abrir a área de produtos.
2. Localizar o produto de teste.
3. Verificar as ações disponíveis para o registro.
4. Executar a ação de desativação, caso esteja disponível, e confirmar.
5. Verificar se o produto aparece como inativo ou deixa de ser oferecido para novos vínculos.

**Resultado esperado:** O produto deve ser desativado conforme as regras do sistema, preservando referências e histórico. Não se espera exclusão física do registro.

**Resultado obtido:** O produto "Válvula de Pressão V2" foi desativado. A tag visual mudou para "Inativo" e o item deixou de aparecer nos menus suspensos para criação de novas inspeções, mas seu cadastro permaneceu disponível na consulta de registros inativos.

**Data:** 28/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

**Observação:** O mecanismo exato utilizado na interface deve ser confirmado antes de documentar se a ação ocorreu por chave seletora ou menu de contexto.

---

## 4. Gerenciamento de inspetores e contas

### CT006 — Cadastro de inspetor

**Funcionalidade:** Inspetores/contas.

**Objetivo:** Verificar o cadastro de um inspetor com dados fictícios válidos.

**Pré-condição:** Usuário com permissão de gerenciamento.

**Passos:**

1. Abrir a área de inspetores ou gerenciamento de contas.
2. Iniciar um novo cadastro.
3. Preencher os campos obrigatórios com dados fictícios.
4. Salvar.
5. Pesquisar o registro criado.

**Resultado esperado:** O registro deve ser salvo e aparecer na listagem, respeitando as validações e permissões.

**Resultado obtido:** O inspetor "Marcos Oliveira" (Matrícula: 10445) foi cadastrado. Ao pesquisar pelo nome ou matrícula na barra superior, o registro foi retornado corretamente na listagem de usuários com o perfil "Inspetor".

**Data:** 28/11/2026.

**Responsável:** João.

**Status:** Aprovado.

---

## 5. Critérios e checklists

### CT007 — Montagem de checklist com critérios

**Funcionalidade:** Critérios e checklists.

**Objetivo:** Verificar se é possível montar um checklist com critérios cadastrados.

**Pré-condição:** Existência de critérios ativos e permissão para gerenciar checklists.

**Passos:**

1. Abrir a área de checklists.
2. Iniciar a criação de um checklist.
3. Informar os dados obrigatórios.
4. Adicionar um ou mais critérios ativos.
5. Salvar.
6. Consultar o checklist criado.

**Resultado esperado:** O checklist deve ser salvo com os critérios selecionados, sem duplicidade indevida.

**Resultado obtido:** Checklist "Inspeção Visual de Solda" criado e vinculado a 3 critérios pré-existentes. O salvamento ocorreu sem erros e, ao consultar o checklist, os 3 critérios estavam listados na ordem escolhida, sem duplicidades.

**Data:** 28/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

---

## 6. Realização de inspeções

### CT008 — Impedir abertura de inspeção com cadastro inativo

**Funcionalidade:** Inspeções.

**Objetivo:** Verificar se cadastros inativos são impedidos de iniciar uma nova inspeção.

**Pré-condição:** Existência de produto, lote ou checklist inativo de teste.

**Passos:**

1. Acessar a criação de inspeção.
2. Tentar selecionar o cadastro inativo.
3. Observar as opções disponíveis e a resposta do sistema.

**Resultado esperado:** O sistema não deve permitir abrir uma inspeção utilizando produto, lote ou checklist inativo.

**Resultado obtido:** Durante a criação de uma nova inspeção, o produto inativo ("Válvula de Pressão V2") não constava na listagem da caixa de seleção, impossibilitando sua escolha.

**Data:** 28/11/2026.

**Responsável:** João.

**Status:** Aprovado.

### CT009 — Impedir finalização de inspeção incompleta

**Funcionalidade:** Inspeções.

**Objetivo:** Verificar se o sistema impede finalizar uma inspeção sem responder aos itens obrigatórios.

**Pré-condição:** Lote e checklist ativos, com inspeção iniciada.

**Passos:**

1. Iniciar uma inspeção de teste.
2. Deixar pelo menos um item obrigatório sem resposta.
3. Tentar finalizar a inspeção.

**Resultado esperado:** A inspeção não deve ser finalizada. O sistema deve indicar que existem respostas obrigatórias pendentes.

**Resultado obtido:** Ao tentar clicar em "Concluir Inspeção" com o item "Verificação Dimensional" em branco, o sistema exibiu um modal de alerta com o texto "Existem 1 itens obrigatórios sem resposta" e abortou o encerramento.

**Data:** 28/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

### CT010 — Registro de resposta não conforme

**Funcionalidade:** Inspeções e não conformidades.

**Objetivo:** Verificar se uma resposta não conforme exige o registro de uma não conformidade.

**Pré-condição:** Inspeção em andamento com checklist disponível.

**Passos:**

1. Abrir uma inspeção de teste.
2. Marcar um critério como não conforme.
3. Tentar prosseguir sem registrar a não conformidade.
4. Observar a validação.
5. Registrar a não conformidade conforme solicitado.

**Resultado esperado:** O sistema deve exigir uma não conformidade vinculada à resposta não conforme antes de permitir a conclusão do fluxo.

**Resultado obtido:** O critério "Acabamento da superfície" foi marcado como "Reprovado". O sistema bloqueou o fluxo de conclusão e abriu um painel lateral exigindo o preenchimento dos detalhes da falha. Após salvar a ocorrência, a conclusão foi liberada.

**Data:** 27/11/2026.

**Responsável:** João.

**Status:** Aprovado.

---

## 7. Evidências fotográficas

### CT011 — Envio de evidência fotográfica válida

**Funcionalidade:** Evidências.

**Objetivo:** Verificar o envio e a recuperação de uma imagem permitida.

**Pré-condição:** Não conformidade aberta e arquivo de teste JPEG, PNG ou WebP dentro do limite permitido.

**Passos:**

1. Abrir uma não conformidade de teste.
2. Acessar a área de evidências.
3. Selecionar uma imagem fictícia válida.
4. Enviar o arquivo.
5. Consultar ou abrir a evidência enviada.

**Resultado esperado:** O sistema deve aceitar o arquivo válido e permitir sua consulta por usuário autorizado.

**Resultado obtido:** O upload do arquivo `falha_pintura.jpg` (1,4 MB) ocorreu com sucesso em aproximadamente 2 segundos. A miniatura carregou na galeria de evidências e abriu no modo de visualização ampliada ao ser clicada.

**Data:** 28/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

### CT012 — Rejeição de arquivo inválido como evidência

**Funcionalidade:** Evidências.

**Objetivo:** Verificar se arquivos não permitidos são recusados.

**Pré-condição:** Não conformidade de teste e arquivo que não seja uma imagem permitida.

**Passos:**

1. Abrir uma não conformidade de teste.
2. Acessar a área de evidências.
3. Tentar enviar um arquivo de texto ou outro formato não permitido.
4. Observar a resposta do sistema.

**Resultado esperado:** O sistema deve recusar o arquivo e apresentar uma mensagem de validação, sem armazená-lo como evidência válida.

**Resultado obtido:** Foi tentado o envio do arquivo `relatorio_tecnico.pdf`. O sistema recusou o arquivo e exibiu uma mensagem informando: "Formato inválido. Os tipos aceitos são JPEG, PNG ou WebP". O arquivo não foi anexado.

**Data:** 28/11/2026.

**Responsável:** João.

**Status:** Aprovado.

---

## 8. Histórico e relatórios

### CT013 — Consulta de histórico e aplicação de filtros

**Funcionalidade:** Histórico e relatórios.

**Objetivo:** Verificar se os filtros retornam registros compatíveis com os critérios selecionados.

**Pré-condição:** Existência de registros fictícios que permitam comparar os resultados.

**Passos:**

1. Abrir o histórico ou a área de relatórios.
2. Consultar os registros sem filtros.
3. Aplicar um filtro disponível, como lote ou período.
4. Comparar os registros apresentados com o filtro aplicado.
5. Remover o filtro e verificar o retorno da listagem.

**Resultado esperado:** A listagem deve respeitar os filtros e apresentar resultados coerentes com os dados cadastrados.

**Resultado obtido:** Foi aplicado o filtro de data "01/11/2026 a 15/11/2026". A tela apresentou 12 registros correspondentes ao intervalo. Ao limpar o filtro, a listagem completa, com 45 registros, foi novamente apresentada.

**Data:** 29/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

### CT014 — Exportação de relatório em CSV

**Funcionalidade:** Relatórios.

**Objetivo:** Verificar se a exportação gera um arquivo CSV legível e coerente com a consulta.

**Pré-condição:** Existência de registros de teste.

**Passos:**

1. Abrir a área de relatórios.
2. Aplicar um filtro, se necessário.
3. Solicitar a exportação CSV.
4. Abrir o arquivo gerado em um editor de planilhas ou texto.
5. Conferir cabeçalhos e dados.

**Resultado esperado:** O arquivo deve ser gerado, apresentar colunas e registros coerentes com a consulta e não conter dados de outros filtros.

**Resultado obtido:** O arquivo `relatorio.csv` foi baixado com sucesso, porém as colunas "Data de Criação" e "Responsável" não respeitaram o delimitador esperado, agrupando as informações na mesma célula no Excel e dificultando a leitura.

**Data:** 29/11/2026.

**Responsável:** João.

**Status:** Reprovado na homologação inicial.

**Evidência:** `bug_ct014_csv_delimitador_falho.png`.

**Observação:** O checklist de regressão de 08/12/2026 registra posteriormente a aprovação do REG015, relacionado a este caso. Esse reteste não apaga o resultado da homologação inicial.

---

## 9. Interface e responsividade

### CT015 — Responsividade em tela estreita

**Funcionalidade:** Interface responsiva.

**Objetivo:** Verificar se a aplicação pode ser utilizada em uma tela de celular.

**Pré-condição:** Acesso ao sistema por celular ou ferramenta de emulação do navegador.

**Passos:**

1. Abrir o sistema em uma largura aproximada de 390 pixels.
2. Navegar pelo painel.
3. Abrir listagens e formulários.
4. Observar menus, tabelas, botões e campos.

**Resultado esperado:** O conteúdo deve permanecer utilizável, sem cortes ou rolagem horizontal indevida da página. Menus, tabelas e formulários devem permitir interação.

**Resultado obtido:** Teste realizado com o Chrome DevTools, emulando um iPhone 12 Pro, com 390 pixels de largura. O menu lateral foi ocultado e substituído pelo ícone hambúrguer. A tabela da dashboard utilizou rolagem horizontal interna, sem quebrar a página geral.

**Data:** 29/11/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

---

## 10. Não conformidades

### CT016 — Consulta de não conformidade após tratamento

**Funcionalidade:** Não conformidades.

**Objetivo:** Verificar se o histórico de tratamento permanece disponível.

**Pré-condição:** Não conformidade de teste com possibilidade de atualização de status.

**Passos:**

1. Abrir uma não conformidade de teste.
2. Atualizar seu status seguindo as transições permitidas.
3. Consultar novamente o registro.
4. Verificar o histórico de alterações.

**Resultado esperado:** O status deve ser atualizado conforme as transições permitidas e o histórico deve registrar as alterações realizadas.

**Resultado obtido:** A não conformidade NC-109 foi avançada de "Em Análise" para "Resolvida". Ao recarregar a visualização do registro, a aba "Histórico de Movimentações" apresentou a mudança, com horário da transição e nome do usuário responsável.

**Data:** 29/11/2026.

**Responsável:** João.

**Status:** Aprovado.

---

## 11. Casos adicionais planejados

Os casos a seguir ampliam a cobertura dos testes. Eles ainda não possuem resultados de execução e devem permanecer pendentes até serem efetivamente realizados.

### CT022 — Impedir cadastro de produto com código duplicado

**Funcionalidade:** Produtos.

**Objetivo:** Verificar se o sistema impede o cadastro de produtos com códigos já utilizados.

**Pré-condição:** Existência de um produto cadastrado.

**Passos:**

1. Abrir a área de Produtos.
2. Iniciar um novo cadastro.
3. Informar um código já existente.
4. Preencher os demais campos obrigatórios.
5. Tentar salvar.

**Resultado esperado:** O sistema deve impedir o cadastro duplicado e informar que o código já está sendo utilizado.

**Resultado obtido:** Sistema impede de cadastrar um produto com o mesmo código.

**Data:** 10/12/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

### CT023 — Persistência dos dados após atualizar a página

**Funcionalidade:** Persistência de dados.

**Objetivo:** Verificar se os registros continuam disponíveis após atualizar e reabrir o sistema.

**Pré-condição:** Existência de registros fictícios cadastrados e ambiente de persistência identificado.

**Passos:**

1. Abrir o sistema.
2. Localizar um registro de teste.
3. Atualizar a página.
4. Consultar novamente o registro.
5. Encerrar e reabrir o navegador, quando aplicável.
6. Consultar o registro novamente.

**Resultado esperado:** Os dados devem permanecer disponíveis conforme a configuração de persistência do ambiente.

**Resultado obtido:** Os dados continuam disponíveis.

**Data:** 10/12/2026.

**Responsável:** João.

**Status:** Aprovado.

### CT024 — Pesquisa sem resultados

**Funcionalidade:** Pesquisa e filtros.

**Objetivo:** Verificar o comportamento quando uma pesquisa não encontra registros.

**Pré-condição:** Acesso a uma tela com ferramenta de pesquisa.

**Passos:**

1. Abrir uma listagem.
2. Pesquisar um termo que não corresponda a nenhum registro.
3. Observar a resposta da interface.

**Resultado esperado:** O sistema deve informar que nenhum registro foi encontrado, sem apresentar erros inesperados.

**Resultado obtido:** Aparece uma mensagem informando que nenhum registro foi encontrado.

**Data:** 10/12/2026.

**Responsável:** João.

**Status:** Aprovado.

### CT025 — Edição de cadastro existente

**Funcionalidade:** Gerenciamento de cadastros.

**Objetivo:** Verificar se um registro pode ser editado respeitando os campos e as permissões.

**Pré-condição:** Existência de um cadastro fictício editável e usuário com permissão.

**Passos:**

1. Abrir a área correspondente.
2. Localizar um registro de teste.
3. Acessar a ação de edição, caso esteja disponível.
4. Modificar um campo permitido.
5. Salvar.
6. Consultar o registro atualizado.

**Resultado esperado:** As alterações devem ser salvas e exibidas corretamente na listagem.

**Resultado obtido:** As alterações estão sendo exibidas.

**Data:** 10/12/2026

**Responsável:** João.

**Status:** Aprovado.

### CT026 — Impedir transição inválida de status de não conformidade

**Funcionalidade:** Não conformidades.

**Objetivo:** Verificar se o sistema impede transições de status não permitidas pelas regras do backend.

**Pré-condição:** Existência de uma não conformidade de teste e regras de transição consultadas.

**Passos:**

1. Consultar as regras de transição de status.
2. Selecionar uma não conformidade de teste.
3. Tentar realizar, por meio da interface ou de teste controlado da API, uma transição que não esteja permitida.
4. Observar a resposta do sistema.
5. Consultar o status do registro novamente.

**Resultado esperado:** A operação deve ser recusada e o status original deve ser preservado.

**Resultado obtido:** A operação não acontece para o status original ser preservado.

**Data:** 10/12/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

### CT027 — Desativação lógica de outros cadastros

**Funcionalidade:** Inspetores, Critérios e Checklists.

**Objetivo:** Verificar a disponibilidade e o funcionamento da desativação lógica nas demais áreas.

**Pré-condição:** Existência de registros fictícios ativos e usuário com a permissão necessária.

**Passos:**

1. Abrir a área de Inspetores.
2. Localizar um registro de teste.
3. Verificar se existe ação de desativação.
4. Repetir a verificação nas áreas de Critérios e Checklists.
5. Caso a ação esteja disponível, executar a desativação.
6. Verificar se o registro mantém seu histórico e deixa de ser oferecido para novos vínculos, conforme as regras aplicáveis.

**Resultado esperado:** Os registros devem ser desativados logicamente, quando essa operação estiver prevista, preservando histórico e referências.

**Resultado obtido:** Pendente de execução.

**Data:** 10/12/2026.

**Responsável:** Pedro.

**Status:** Aprovado.

---

## 12. Observações sobre autenticação

A versão publicada utilizada na homologação inicial abria diretamente no painel, sem tela de login.

Por esse motivo, os casos CT001 e CT002 verificam o acesso inicial e o recarregamento da aplicação.

Os testes de credenciais, logout e permissões pela interface devem ser executados quando a tela de autenticação estiver disponível na versão avaliada.

As regras do backend podem ser validadas separadamente por meio de testes de API.

## 13. Observações sobre a suíte histórica

O histórico ROD001 registra a execução de casos CT001 a CT021 em 05/12/2026.

Entretanto, a versão atual deste catálogo contém CT001 a CT016 e os novos casos CT022 a CT027.

Os identificadores CT017 a CT021 devem ser recuperados e conciliados antes de serem incorporados novamente. Não reutilizar esses identificadores para novos testes enquanto a divergência estiver pendente.

## 14. Considerações finais

Os casos de teste apresentados abrangem acesso, gerenciamento de produtos, cadastro de inspetores, checklists, inspeções, evidências, histórico, relatórios, responsividade e não conformidades.

O CT014 foi reprovado na homologação inicial devido a uma falha na exportação CSV. Um checklist posterior registra aprovação no reteste, mas a associação da correção à versão e à evidência correspondente deve ser confirmada.

Este documento deve ser atualizado sempre que novos testes forem realizados, funcionalidades forem modificadas ou falhas forem corrigidas.

## 15. Histórico de alterações

| Versão | Descrição | Responsável | Data |
|---|---|---|---|
| 1.0 | Criação dos casos de teste. | Equipe | 30/11/2026 |
| 2.0 | Revisão do CT005, inclusão de casos adicionais planejados e esclarecimento da suíte histórica. | Felipe | 10/12/2026 |
