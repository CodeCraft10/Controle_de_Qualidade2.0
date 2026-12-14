# Histórico de Execução de Testes

## Sistema Inteligente de Controle de Qualidade

## 1. Objetivo

Registrar cada rodada de testes para acompanhar a evolução da qualidade entre versões, commits e correções.

Este documento complementa `casos_de_teste.md` e `relatorio_homologação.md`. Os resultados detalhados de cada caso continuam nos próprios casos de teste.

## 2. Orientações

* Criar um registro para cada rodada.

* Informar a data real da execução e a versão/commit avaliado.

* Contabilizar somente testes efetivamente executados.

* Não contar casos pendentes como aprovados.

* Relacionar bugs encontrados ou reabertos.

* Guardar evidências em `evidencias/`.

* Ao repetir um teste após correção, criar novo registro sem apagar o anterior.

## 3. Resumo das rodadas

| Rodada | Data | Versão/commit | Ambiente | Responsável | Aprovados | Reprovados | Bloqueados | Não executados | Referência | 
| ----- | ----- | ----- | ----- | ----- | ----- | ----- | ----- | ----- | ----- | 
| ROD001 | 05/12/2026 | `v1.0.0-rc1` (`a3f9c21`) | Homologação | Felipe | 18 | 2 | 1 | 0 | `relatorio_homologação.md` | 
| ROD002 | 08/12/2026 | `v1.0.0-rc2` (`b7e4d10`) | Homologação | Felipe | 16 | 0 | 0 | 0 | `checklist_de_testes_regressao.md` |

## 4. Modelo de registro detalhado

### ROD001 — Validação inicial da release v1.0.0-rc1

**Objetivo da rodada:** Validar os fluxos principais de inspeção de qualidade, registro de não conformidades e geração de relatórios antes da homologação final.

| Campo | Informação | 
| ----- | ----- | 
| Data e horário | 05/12/2026 às 14:30 | 
| Versão/tag/commit | `v1.0.0-rc1` (commit `a3f9c21`) | 
| Ambiente (local/homologação/produção) | Homologação | 
| Sistema operacional | Windows 11 Pro (23H2) | 
| Navegador e versão | Google Chrome 131.0.6778.86 | 
| Resolução/tamanho de tela | 1920x1080 | 
| Banco/persistência configurado | PostgreSQL 16.2 (base de homologação) | 
| Responsável | Felipe | 

**Escopo executado:** Casos de teste CT001 a CT021, cobrindo autenticação, cadastro de lotes, inspeção automatizada, registro de defeitos e exportação de relatórios.

| Resultado | Quantidade | 
| ----- | ----- | 
| Aprovados | 18 | 
| Reprovados | 2 | 
| Bloqueados | 1 | 
| Não aplicáveis | 0 | 
| Não executados | 0 | 

**Bugs identificados ou relacionados:**

| ID do bug | Descrição | Situação | Caso relacionado | 
| ----- | ----- | ----- | ----- | 
| BUG001 | Erro ao exportar relatório de inspeção em PDF quando o lote possui mais de 50 itens. | Em correção | CT014 | 
| BUG002 | Filtro por data na tela de histórico de lotes não considera o fuso horário local. | Corrigido | CT018 | 

**Evidências:** `evidencias/rod001/ct014_erro_exportacao_pdf.png`, `evidencias/rod001/ct018_filtro_data.png` e `evidencias/rod001/log_execucao_rod001.txt`.

**Conclusão:** A rodada apresentou 85,7% de aprovação (18 de 21 casos executados). Os dois defeitos encontrados (BUG001 e BUG002) impactam a exportação de relatórios e os filtros de consulta, sendo necessário concluir as correções e realizar os retestes antes da liberação em produção.

## 5. Histórico de retestes

| Data | Bug/tarefa | Caso repetido | Versão/commit da correção | Resultado do reteste | Evidência | 
| ----- | ----- | ----- | ----- | ----- | ----- | 
| 08/12/2026 | BUG002 | CT018 | `v1.0.0-rc2` (`b7e4d10`) | Aprovado | `evidencias/retestes/ct018_reteste_aprovado.png` | 

Um bug só deve ser marcado como resolvido depois que a correção for verificada. Se o problema continuar, registre o resultado e mantenha ou reabra o bug conforme o fluxo da equipe.

## 6. Relação com os demais documentos

- `casos_de_teste.md`: passos, resultados esperados e observados.
- `registro_de_bugs.md`: descrição, gravidade, responsável e situação dos problemas.
- `matriz_de_rastreabilidade.md`: relação entre requisitos e casos.
- `relatorio_homologação.md`: consolidação da avaliação de uma versão.
- `checklist_de_testes_regressao.md`: verificações repetidas após alterações.
- `plano_de_testes.md`: escopo, estratégia e critérios de execução.

## 7. Histórico de alterações

| Versão | Descrição | Responsável | Data | 
| ----- | ----- | ----- | ----- | 
| 2.0 | Criação do histórico de execução. | Felipe | 04/12/2026 | 
