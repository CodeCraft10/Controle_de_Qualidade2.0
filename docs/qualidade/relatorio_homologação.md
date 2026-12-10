# Relatório de Homologação

## Sistema Inteligente de Controle de Qualidade

## 1. Identificação

- **Projeto:** Sistema Inteligente de Controle de Qualidade.
- **Responsável pelos testes:** Felipe — Testes, documentação e gestão da qualidade.
- **Execução dos testes:** Pedro e João.
- **Data da execução:** 23/11/2026.
- **URL:** https://controle-qualidade-v2.onrender.com/
- **Navegador e versão:** Google Chrome 131.0.6778.86.
- **Sistema operacional:** Windows 11 Pro.
- **Ambiente de persistência:** MySQL 8.4.

## 2. Objetivo

Registrar os resultados da homologação, verificando se as funcionalidades avaliadas atendem aos requisitos definidos para o Sistema Inteligente de Controle de Qualidade.

## 3. Resumo da execução

A homologação contemplou 16 casos de teste, distribuídos entre as principais funcionalidades do sistema.

| Resultado | Quantidade |
|---|---:|
| Aprovados | 15 |
| Reprovados | 1 |
| Bloqueados | 0 |
| Não aplicáveis | 0 |
| Pendentes | 0 |
| **Total de casos** | **16** |

**Percentual de aprovação:** 93,75%.

## 4. Casos executados

A tabela apresenta os casos executados durante a homologação, seus respectivos resultados e as principais observações identificadas.

| Caso | Funcionalidade | Resultado | Observação/evidência |
|---|---|---|---|
| CT001 | Acesso inicial | Aprovado | Carregamento em aproximadamente 1,5 segundos, sem erros no console. Evidência: evidencia_ct001_tela_inicial.png (Pedro). |
| CT002 | Navegação e carregamento | Aprovado | Recarregamento via F5 sem quebras de layout (João). |
| CT003 | Produtos | Aprovado | Validação de campos obrigatórios exibida corretamente em vermelho (Pedro). |
| CT004 | Produtos | Aprovado | Produto "Válvula de Pressão V2" (VAL-2026) salvo e listado corretamente (João). |
| CT005 | Produtos | Aprovado | Desativação lógica funcional via chave seletora, preservando histórico (Pedro). |
| CT006 | Inspetores/contas | Aprovado | Inspetor "Marcos Oliveira" (10445) cadastrado e localizado na busca (João). |
| CT007 | Critérios e checklists | Aprovado | Checklist "Inspeção Visual de Solda" salvo com 3 critérios sem duplicidade (Pedro). |
| CT008 | Inspeções | Aprovado | Produto inativo não apareceu nas opções de seleção para nova inspeção (João). |
| CT009 | Inspeções | Aprovado | Sistema bloqueou conclusão e exibiu alerta de item obrigatório pendente (Pedro). |
| CT010 | Inspeções e não conformidades | Aprovado | Resposta não conforme exigiu registro de não conformidade antes de prosseguir (João). |
| CT011 | Evidências | Aprovado | Upload de falha_pintura.jpg (1,4 MB) concluído e visualizado na galeria (Pedro). |
| CT012 | Evidências | Aprovado | Arquivo relatorio_tecnico.pdf recusado com mensagem de formato inválido (João). |
| CT013 | Histórico e relatórios | Aprovado | Filtro por período retornou 12 registros; limpeza restaurou os 45 totais (Pedro). |
| CT014 | Relatórios | Reprovado | Colunas aglutinadas por falha no delimitador CSV. Evidência: bug_ct014_csv_delimitador_falho.png (João). |
| CT015 | Interface responsiva | Aprovado | Layout funcional em 390px (emulação iPhone 12 Pro), com menu hambúrguer e scroll interno na tabela (Pedro). |
| CT016 | Não conformidades | Aprovado | Status da NC-109 atualizado para "Resolvida" com registro completo no histórico (João). |

## 5. Bugs encontrados

Durante a homologação, foram identificados dois registros de problemas que precisam de acompanhamento pela equipe de desenvolvimento.

### BUG005 — Ação de desativação não localizada

- **Descrição:** ação de desativação não localizada nas áreas de Inspetores, Critérios e Checklists.
- **Gravidade:** A definir.
- **Status:** Em análise.
- **Observação:** a disponibilidade da ação deve ser confirmada com a equipe, considerando permissões e regras de desativação lógica.

### BUG006 — Falha na exportação de relatório CSV

- **Descrição:** a exportação de relatório em CSV (CT014) não separou corretamente as colunas "Data de Criação" e "Responsável", agrupando as informações na mesma célula.
- **Gravidade:** Média.
- **Status:** Reprovado na homologação inicial; reteste posterior registrado como aprovado no checklist de regressão.
- **Evidência inicial:** `bug_ct014_csv_delimitador_falho.png`.

## 6. Limitações e pontos não avaliados

Durante esta rodada de homologação, algumas funcionalidades e verificações não foram contempladas.

- **Autenticação:** a versão publicada utilizada na homologação inicial abria diretamente no painel e não apresentava tela de login. Por isso, testes de autenticação, logout e permissões pela interface não foram incluídos nesta rodada.
- **Testes de desempenho:** testes de carga e estresse não fizeram parte do escopo.
- **Segurança:** não foi realizada uma auditoria completa de segurança.
- **Acessibilidade:** não foi realizada avaliação formal com leitores de tela.
- **Integrações futuras:** recursos ainda não implementados não foram avaliados.
- **Desativação lógica:** validada em Produtos (CT005), mas a disponibilidade da ação nas demais áreas segue pendente de confirmação (BUG005).

## 7. Retestes e atualizações posteriores

O checklist de regressão registra uma execução em 08/12/2026, na versão `v1.0.0-rc2`, commit `b7e4d10`.

Nessa rodada, foram registrados:

- Aprovação do REG014, relacionado à verificação de filtros e datas.
- Aprovação do REG015, relacionado ao CT014 e à exportação CSV.
- 16 verificações aprovadas e nenhuma reprovação no checklist.

A aprovação posterior do CSV deve ser vinculada à evidência específica da correção e ao commit correspondente antes do encerramento definitivo do BUG006.

O resultado inicial do CT014 permanece registrado como reprovado nesta homologação. O reteste posterior não deve apagar esse histórico.

## 8. Conclusão

**Resultado da homologação inicial: Aprovado com ressalvas e correções pendentes.**

Dos 16 casos de teste executados, 15 foram aprovados, representando um percentual de aprovação inicial de 93,75%.

Os resultados demonstram que os principais fluxos de cadastro, montagem de checklists, execução de inspeções, registro de não conformidades, envio de evidências e responsividade atenderam aos resultados esperados nos cenários documentados.

Entretanto, foram identificados pontos que precisam de acompanhamento:

1. **BUG006:** falha na formatação e separação de colunas na exportação CSV, reprovada inicialmente no CT014. O reteste posterior foi registrado como aprovado, mas a evidência e a versão da correção precisam ser vinculadas ao bug.
2. **BUG005:** confirmação da disponibilidade da ação de desativação lógica nas áreas de Inspetores, Critérios e Checklists.

A liberação definitiva para entrega deve considerar a confirmação dessas pendências e a avaliação da equipe responsável.

## 9. Responsável

**Felipe — Testes, documentação e gestão da qualidade.**

Responsável pelo acompanhamento dos testes, organização dos resultados, documentação dos problemas identificados e gestão da qualidade do projeto.

## 10. Histórico de alterações

| Versão | Descrição | Responsável | Data |
|---|---|---|---|
| 1.0 | Registro da homologação inicial. | Felipe | 30/11/2026 |
| 2.0 | Padronização dos IDs de bugs, separação dos retestes e revisão do período de execução. | Felipe | 10/12/2026 |
