# Registro de Bugs
## Sistema Inteligente de Controle de Qualidade

## 1. Objetivo

Registrar problemas identificados durante os testes do sistema, facilitando a comunicação com a equipe de desenvolvimento, o acompanhamento das correções e a realização dos retestes.

Cada bug deve possuir um identificador único. Os registros antigos não devem ser apagados quando uma correção for realizada.

## 2. Status dos bugs

- **Aberto:** problema identificado e ainda não corrigido.
- **Em análise:** problema comunicado, aguardando investigação ou confirmação.
- **Em correção:** equipe de desenvolvimento trabalhando na solução.
- **Em revisão:** correção disponibilizada, aguardando reteste.
- **Resolvido:** correção verificada por meio de reteste aprovado.
- **Reaberto:** problema voltou a ocorrer após uma correção.

## 3. Resumo dos registros

| ID | Descrição | Gravidade | Status |
|---|---|---|---|
| BUG001 | Mensagem de erro em formulário incorreto | Baixa | Resolvido conforme registro original |
| BUG002 | Filtro de produtos não atualiza resultados | Média | Resolvido conforme registro original |
| BUG003 | Finalização de inspeção incompleta | Alta | Resolvido conforme registro original |
| BUG004 | Aceitação de arquivo de evidência inválido | Média | Resolvido conforme registro original |
| BUG005 | Ação de desativação não localizada em alguns cadastros | A definir | Em análise |
| BUG006 | Falha na exportação de relatório CSV | Média | Reteste registrado como aprovado; encerramento a confirmar |
| BUG007 | Falha na exportação de relatório PDF com mais de 50 itens | A definir | Em correção no registro histórico |
| BUG008 | Filtro de data não considera o fuso horário local | A definir | Resolvido conforme histórico de reteste |

---
### BUG001 — Mensagem de erro não apresentada ao preencher formulário incorretamente

- **Data:** 17/11/26
- **Funcionalidade:** Cadastro de Produtos
- **Caso relacionado:** CT003
- **Gravidade:** Baixa
- **Responsável pela correção:** João
- **Status:** Resolvido

#### Descrição
Possibilidade de o sistema não apresentar uma mensagem clara quando o usuário tenta cadastrar um produto sem preencher os campos obrigatórios.

#### Resultado esperado
O sistema deve impedir o cadastro e informar quais campos precisam ser preenchidos.

#### Resultado obtido
O cadatro do sistema só é completo se todos os campos estiverem preenchidos.

---

### BUG002 — Filtro de registros não atualiza os resultados

- **Data:** 17/11/26
- **Funcionalidade:** Consulta de Produtos
- **Caso relacionado:** CT013
- **Gravidade:** Média
- **Responsável pela correção:** João
- **Status:** Resolvido

#### Descrição
Possibilidade de o filtro de pesquisa não atualizar corretamente a lista de produtos após a aplicação de um critério de busca.

#### Resultado esperado
A lista deve apresentar somente os registros correspondentes ao filtro selecionado.

#### Resultado obtido
A lista está atualizada com resultados.
---

### BUG003 — Sistema permite finalizar inspeção incompleta

- **Data:** 17/11/26
- **Funcionalidade:** Inspeções
- **Caso relacionado:** CT009
- **Gravidade:** Alta
- **Responsável pela correção:** João
- **Status:** Resolvido

#### Descrição
Possibilidade de o sistema permitir a finalização de uma inspeção mesmo quando existem critérios obrigatórios sem resposta.

#### Resultado esperado
O sistema deve impedir a finalização enquanto houver respostas obrigatórias pendentes.

#### Resultado obtido
Agora o sistema só permite a finalização se a inspeção estiver completa.

---

### BUG004 — Arquivo de evidência inválido é aceito

- **Data:** 18/11/26
- **Funcionalidade:** Envio de evidências
- **Caso relacionado:** CT012
- **Gravidade:** Média
- **Responsável pela correção:** João
- **Status:** Resolvido

#### Descrição
Possibilidade de o sistema aceitar arquivos em formatos não permitidos durante o envio de evidências de uma inspeção.

#### Resultado esperado
O sistema deve rejeitar arquivos que não atendam aos formatos e limites definidos nas regras do projeto.

#### Resultado obtido
Após o bug ser corrigido, o envio de evidências aceita os arquivos.

## BUG005 — Ação de desativação não localizada em alguns cadastros

- **Data:** 23/11/2026
- **Funcionalidade:** Inspetores, Critérios e Checklists
- **Caso relacionado:** Verificação complementar de desativação
- **Gravidade:** Grave
- **Responsável pela correção:** Pedro
- **Status:** Resolvido

### Descrição

Durante a homologação, não foi localizada a ação de desativação nas áreas de Inspetores, Critérios e Checklists.

### Resultado esperado

O sistema deve disponibilizar a desativação lógica dos registros, quando aplicável, preservando suas referências e seu histórico.

### Resultado obtido

A ação não foi localizada durante a verificação registrada no relatório de homologação.

### Observação

O backend prevê desativação lógica. É necessário confirmar com a equipe se a ação está disponível na interface, se depende de permissão ou se existe outro fluxo para executá-la.

## BUG006 — Falha na exportação de relatório CSV

- **Data:** 23/11/2026
- **Funcionalidade:** Relatórios
- **Caso relacionado:** CT014
- **Gravidade:** Média
- **Responsável pela correção:** Pedro
- **Status:** Resolvido

### Descrição

A exportação de relatório CSV apresentou problemas na separação das colunas "Data de Criação" e "Responsável", fazendo com que as informações fossem agrupadas na mesma célula durante a abertura do arquivo no Excel.

### Resultado esperado

O arquivo deve apresentar cabeçalhos e informações separados corretamente, permitindo a leitura das colunas.

### Resultado obtido

A homologação inicial registrou a falha no CT014. O checklist de regressão de 08/12/2026 registra a aprovação do REG015, relacionado ao CT014.

### Evidência inicial

`bug_ct014_csv_delimitador_falho.png`

### Reteste

O checklist registra a exportação CSV como aprovada, mas a evidência específica da correção e o commit correspondente precisam ser associados a este bug antes do encerramento definitivo.

---

## 4. Orientações para atualização

- Criar um novo ID para cada bug identificado.
- Não reutilizar IDs de problemas antigos.
- Registrar os passos necessários para reproduzir a falha.
- Associar o bug ao caso de teste correto.
- Anexar evidências sem credenciais ou dados pessoais.
- Atualizar o status somente quando houver informação sobre a correção.
- Marcar como resolvido apenas depois de um reteste aprovado.
- Preservar os registros antigos para manter o histórico do projeto.

## 5. Histórico de alterações

| Versão | Descrição | Responsável | Data |
|---|---|---|---|
| 1.0 | Registro inicial de bugs. | Equipe | 17/11/2026 |
| 2.0 | Padronização dos registros, inclusão dos problemas históricos e revisão das referências. | Felipe | 10/12/2026 |
