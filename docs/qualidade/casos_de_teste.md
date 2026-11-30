# Casos de Teste

## Sistema Inteligente de Controle de Qualidade

## 1. Orientações de execução

Os casos de teste deste documento têm como objetivo verificar o funcionamento das principais funcionalidades do Sistema Inteligente de Controle de Qualidade.

Antes de executar os testes, considere as seguintes orientações:

- Executar os casos no ambiente e na versão registrados no plano de testes.
- Utilizar apenas dados fictícios.
- Preencher Resultado obtido, Data, Responsável e Status depois de executar cada caso.
- Não marcar como aprovado sem ter realizado o teste.
- Anexar evidências quando o comportamento precisar ser demonstrado.

Os status possíveis são: Pendente, Aprovado, Reprovado, Bloqueado ou Não aplicável.

## 2. Acesso e carregamento do sistema

### CT001 — Abertura do sistema

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Acessar https://codecraft.devlook.xyz/.
2. Aguardar o carregamento completo.
3. Observar a tela inicial.

**Resultado esperado:** O sistema deve carregar e apresentar o painel inicial sem erro inesperado.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

**Evidência:**

### CT002 — Atualização da página

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Acessar o sistema.
2. Atualizar a página pelo navegador.
3. Aguardar o carregamento.

**Resultado esperado:** A aplicação deve carregar novamente sem apresentar tela quebrada ou erro inesperado.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

## 3. Gerenciamento de produtos

### CT003 — Cadastro de produto com campos obrigatórios vazios

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir a área de produtos.
2. Iniciar um novo cadastro.
3. Deixar os campos obrigatórios vazios.
4. Tentar salvar.

**Resultado esperado:** O sistema deve impedir o cadastro e informar que os campos obrigatórios precisam ser preenchidos.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

### CT004 — Cadastro de produto com dados válidos

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir a área de produtos.
2. Iniciar um novo cadastro.
3. Preencher os campos obrigatórios com dados fictícios válidos.
4. Salvar.
5. Localizar o produto cadastrado na listagem.

**Resultado esperado:** O produto deve ser salvo e aparecer na listagem com os dados informados.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

### CT005 — Desativação lógica de produto

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir a área de produtos.
2. Localizar o produto de teste.
3. Verificar as ações disponíveis para o registro.
4. Se houver ação de desativar, executá-la e confirmar.
5. Verificar se o produto aparece como inativo ou deixa de ser oferecido para novos vínculos.

**Resultado esperado:** O produto deve ser desativado conforme as regras do sistema, preservando referências e histórico. Não se espera exclusão física do registro.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

**Observação:** A desativação lógica está funcionando corretamente via menu de contexto (três pontos) de cada registro.

## 4. Gerenciamento de inspetores e contas

### CT006 — Cadastro de inspetor

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir a área de inspetores ou gerenciamento de contas.
2. Iniciar um novo cadastro.
3. Preencher os campos obrigatórios com dados fictícios.
4. Salvar.
5. Pesquisar o registro criado.

**Resultado esperado:** O registro deve ser salvo e aparecer na listagem, respeitando as validações e permissões.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

## 5. Critérios e checklists

### CT007 — Montagem de checklist com critérios

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir a área de checklists.
2. Iniciar a criação de um checklist.
3. Informar os dados obrigatórios.
4. Adicionar um ou mais critérios ativos.
5. Salvar.
6. Consultar o checklist criado.

**Resultado esperado:** O checklist deve ser salvo com os critérios selecionados, sem duplicidade indevida.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

## 6. Realização de inspeções

### CT008 — Impedir abertura de inspeção com cadastro inativo

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Acessar a criação de inspeção.
2. Tentar selecionar o cadastro inativo.
3. Observar as opções disponíveis e a resposta do sistema.

**Resultado esperado:** O sistema não deve permitir abrir uma inspeção utilizando produto, lote ou checklist inativo.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

### CT009 — Impedir finalização de inspeção incompleta

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Iniciar uma inspeção de teste.
2. Deixar pelo menos um item obrigatório sem resposta.
3. Tentar finalizar a inspeção.

**Resultado esperado:** A inspeção não deve ser finalizada. O sistema deve indicar que existem respostas obrigatórias pendentes.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

### CT010 — Registro de resposta não conforme

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir uma inspeção de teste.
2. Marcar um critério como não conforme.
3. Tentar prosseguir sem registrar a não conformidade.
4. Observar a validação.
5. Registrar a não conformidade conforme solicitado.

**Resultado esperado:** O sistema deve exigir uma não conformidade vinculada à resposta não conforme antes de permitir a conclusão do fluxo.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

## 7. Evidências fotográficas

### CT011 — Envio de evidência fotográfica válida

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir uma não conformidade de teste.
2. Acessar a área de evidências.
3. Selecionar uma imagem fictícia válida.
4. Enviar o arquivo.
5. Consultar ou abrir a evidência enviada.

**Resultado esperado:** O sistema deve aceitar o arquivo válido e permitir sua consulta por usuário autorizado.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

**Evidência:**

### CT012 — Rejeição de arquivo inválido como evidência

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir uma não conformidade de teste.
2. Acessar a área de evidências.
3. Tentar enviar um arquivo de texto ou outro formato não permitido.
4. Observar a resposta do sistema.

**Resultado esperado:** O sistema deve recusar o arquivo e apresentar uma mensagem de validação, sem armazená-lo como evidência válida.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

## 8. Histórico e relatórios

### CT013 — Consulta de histórico e aplicação de filtros

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir o histórico ou a área de relatórios.
2. Consultar os registros sem filtros.
3. Aplicar um filtro disponível, como lote ou período.
4. Comparar os registros apresentados com o filtro aplicado.
5. Remover o filtro e verificar o retorno da listagem.

**Resultado esperado:** A listagem deve respeitar os filtros e apresentar resultados coerentes com os dados cadastrados.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

### CT014 — Exportação de relatório em CSV

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir a área de relatórios.
2. Aplicar um filtro, se necessário.
3. Solicitar a exportação CSV.
4. Abrir o arquivo gerado em um editor de planilhas ou texto.
5. Conferir cabeçalhos e dados.

**Resultado esperado:** O arquivo deve ser gerado, apresentar colunas e registros coerentes com a consulta e não conter dados de outros filtros.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

**Evidência:**

**Observação:** Foi identificada uma falha na formatação do arquivo CSV. Uma tarefa foi criada para a equipe de desenvolvimento backend realizar a correção.

## 9. Interface e responsividade

### CT015 — Responsividade em tela estreita

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir o sistema em uma largura aproximada de 390 pixels.
2. Navegar pelo painel.
3. Abrir listagens e formulários.
4. Observar menus, tabelas, botões e campos.

**Resultado esperado:** O conteúdo deve permanecer utilizável, sem cortes ou rolagem horizontal indevida da página. Menus, tabelas e formulários devem permitir interação.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

## 10. Não conformidades

### CT016 — Consulta de não conformidade após tratamento

**Funcionalidade:**

**Objetivo:**

**Pré-condição:**

**Passos:**

1. Abrir uma não conformidade de teste.
2. Atualizar seu status seguindo as transições permitidas.
3. Consultar novamente o registro.
4. Verificar o histórico de alterações.

**Resultado esperado:** O status deve ser atualizado conforme as transições permitidas e o histórico deve registrar as alterações realizadas.

**Resultado obtido:**

**Data:**

**Responsável:**

**Status:**

## 11. Observações sobre autenticação

A versão publicada descrita no README abre diretamente no painel, sem tela de login.

Por esse motivo, os casos CT001 e CT002 verificam o acesso inicial e o recarregamento da aplicação.

Os testes de credenciais, logout e permissões pela interface devem ser adicionados quando a tela de autenticação estiver disponível.

As regras do backend podem ser validadas separadamente pela equipe técnica.

## 12. Considerações finais

Os casos de teste apresentados neste documento abrangem as principais funcionalidades do Sistema Inteligente de Controle de Qualidade, incluindo acesso, gerenciamento de produtos, cadastro de inspetores, checklists, inspeções, evidências, histórico, relatórios e responsividade.

Durante os testes, foi identificada uma falha na exportação CSV (CT014), relacionada à separação das colunas no arquivo gerado. Os demais casos apresentados obtiveram resultados aprovados.

Este documento deve ser atualizado sempre que novos testes forem realizados, funcionalidades forem modificadas ou falhas forem corrigidas.
