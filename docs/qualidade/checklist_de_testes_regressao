# Checklist de Testes de Regressão

## Sistema Inteligente de Controle de Qualidade

## 1. Objetivo

Repetir verificações após correções ou alterações para confirmar que o problema foi resolvido sem prejudicar outras funcionalidades.

## 2. Como utilizar

1. Registre a correção ou alteração avaliada.

2. Identifique os casos de teste relacionados.

3. Execute os itens aplicáveis no ambiente e versão informados.

4. Marque cada item como Aprovado, Reprovado, Bloqueado ou Não aplicável.

5. Registre novas falhas em `registro_de_bugs.md`.

6. Salve evidências em `evidencias/retestes/` ou `evidencias/bugs/`.

**Atenção:** os itens abaixo refletem a execução da rodada de regressão registrada na seção 3.

## 3. Identificação da rodada

| Campo | Preenchimento | 
| ----- | ----- | 
| Correção/alteração avaliada | Ajuste no filtro por data no histórico de lotes para considerar o fuso horário local | 
| Bug ou tarefa relacionada | BUG002 | 
| Versão/commit | `v1.0.0-rc2` (`b7e4d10`) | 
| Ambiente | Homologação | 
| Navegador e versão | Google Chrome 131.0.6778.86 | 
| Data da execução | 08/12/2026 | 
| Responsável | Felipe | 

## 4. Checklist

### Acesso e carregamento

| ID | Verificação | Caso relacionado | Status | Observação/evidência | 
| ----- | ----- | ----- | ----- | ----- | 
| REG001 | A aplicação abre e apresenta o painel inicial. | CT001 | Aprovado | Carregamento normal sem erros no console. | 
| REG002 | Atualizar a página não quebra a aplicação. | CT002 | Aprovado | Estado e sessão mantidos após F5. | 

### Cadastros

| ID | Verificação | Caso relacionado | Status | Observação/evidência | 
| ----- | ----- | ----- | ----- | ----- | 
| REG003 | Campos obrigatórios continuam sendo validados. | CT003 | Aprovado | Mensagens de validação exibidas corretamente. | 
| REG004 | É possível cadastrar e localizar um produto válido. | CT004 | Aprovado | Produto cadastrado e listado na busca. | 
| REG005 | A desativação lógica preserva o registro e impede novos vínculos quando aplicável. | CT005 | Aprovado | Registro mantido no histórico e oculto para novos vínculos. | 
| REG006 | O cadastro de inspetor respeita validações e permissões. | CT006 | Aprovado | Validações de perfil e campos obrigatórios ok. | 
| REG007 | O checklist pode ser criado com critérios ativos. | CT007 | Aprovado | Checklist salvo com 5 critérios ativos. | 
| REG008 | Cadastros inativos não ficam disponíveis para novas inspeções. | CT008 | Aprovado | Produtos e critérios inativos não aparecem no seletor. | 

### Inspeções e não conformidades

| ID | Verificação | Caso relacionado | Status | Observação/evidência | 
| ----- | ----- | ----- | ----- | ----- | 
| REG009 | Inspeções incompletas não podem ser finalizadas. | CT009 | Aprovado | Botão de finalizar bloqueado até preenchimento total. | 
| REG010 | Respostas não conformes exigem o registro da ocorrência conforme as regras. | CT010 | Aprovado | Modal de não conformidade acionado corretamente. | 
| REG011 | O histórico de tratamento permanece disponível. | CT016 | Aprovado | Linha do tempo de ocorrências preservada. | 

### Evidências

| ID | Verificação | Caso relacionado | Status | Observação/evidência | 
| ----- | ----- | ----- | ----- | ----- | 
| REG012 | Imagens permitidas podem ser enviadas e consultadas por usuário autorizado. | CT011 | Aprovado | Upload de PNG/JPG e visualização ok. | 
| REG013 | Formatos não permitidos são recusados. | CT012 | Aprovado | Arquivo `.exe` e `.pdf` recusados com alerta ao usuário. | 

### Histórico, relatórios e interface

| ID | Verificação | Caso relacionado | Status | Observação/evidência | 
| ----- | ----- | ----- | ----- | ----- | 
| REG014 | Filtros apresentam registros compatíveis com os critérios. | CT013 | Aprovado | Filtro por data validado com fuso local (`evidencias/retestes/reg014_filtro_data.png`). | 
| REG015 | A exportação CSV gera colunas e dados coerentes. | CT014 | Aprovado | CSV gerado corretamente com acentuação UTF-8. | 
| REG016 | A interface continua utilizável em telas estreitas. | CT015 | Aprovado | Layout responsivo validado em 390x844. | 

## 5. Verificações adicionais

* [x] Verificar telas ou módulos que compartilham o componente alterado.

* [x] Verificar mensagens de sucesso e erro.

* [x] Verificar persistência dos dados após atualizar a página.

* [x] Verificar filtros e pesquisas.

* [x] Verificar permissões quando a alteração envolver operações protegidas.

* [x] Verificar preservação do histórico e das referências.

## 6. Resultado da rodada

| Indicador | Quantidade | 
| ----- | ----- | 
| Aprovados | 16 | 
| Reprovados | 0 | 
| Bloqueados | 0 | 
| Não aplicáveis | 0 | 
| Não executados | 0 | 

**Conclusão:** A correção do BUG002 foi validada com sucesso e todos os 16 itens do checklist de regressão foram aprovados sem impactos colaterais nas demais funcionalidades do sistema.

**Bugs novos ou reabertos:** Nenhum bug novo identificado ou reaberto nesta rodada.

**Evidências:** `evidencias/retestes/reg014_filtro_data.png`, `evidencias/retestes/ct018_reteste_aprovado.png` e `evidencias/retestes/log_regressao_v1.0.0-rc2.txt`.

## 7. Histórico de alterações

| Versão | Descrição | Responsável | Data | 
| ----- | ----- | ----- | ----- | 
| 1.0 | Criação do checklist de regressão. | Felipe | 09/12/2026 | 
