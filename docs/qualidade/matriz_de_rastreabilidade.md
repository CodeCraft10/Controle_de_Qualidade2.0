# Matriz de Rastreabilidade
## Sistema Inteligente de Controle de Qualidade

## 1. Objetivo

A matriz relaciona os requisitos e funcionalidades do sistema aos respectivos casos de teste. Seu objetivo é facilitar a identificação das funcionalidades verificadas, das pendências e dos problemas encontrados durante as execuções.

A situação de um requisito deve refletir os resultados reais dos testes associados. A existência de um caso de teste planejado não significa que o requisito já foi aprovado.

## 2. Requisitos funcionais
A matriz relaciona os requisitos funcionais aos casos de teste planejados.

| ID | Requisito / funcionalidade | Caso(s) de teste | Situação |
|---|---|---|---|
| RF01 | A aplicação deve abrir e apresentar o painel inicial | CT001, CT002 | Aprovado |
| RF02 | O sistema deve validar os campos obrigatórios de produtos | CT003 | Aprovado |
| RF03 | O sistema deve permitir cadastrar e consultar produtos | CT004 | Aprovado |
| RF04 | O sistema deve permitir desativar produtos sem apagar referências | CT005 | Aprovado |
| RF05 | O sistema deve permitir cadastrar e consultar inspetores conforme permissões | CT006 | Aprovado |
| RF06 | O sistema deve permitir montar checklists com critérios ativos | CT007 | Aprovado |
| RF07 | O sistema deve impedir o uso de cadastros inativos em novas inspeções | CT008 | Aprovado |
| RF08 | O sistema deve impedir a finalização de inspeções incompletas | CT009 | Aprovado |
| RF09 | Respostas não conformes devem exigir não conformidade vinculada | CT010 | Aprovado |
| RF10 | O sistema deve aceitar evidências nos formatos permitidos | CT011 | Aprovado |
| RF11 | O sistema deve rejeitar arquivos de evidência não permitidos | CT012 | Aprovado |
| RF12 | O histórico deve permitir consulta e aplicação de filtros | CT013 | Aprovado |
| RF13 | O sistema deve gerar relatórios em CSV | CT014 | Concluído |
| RNF01 | A interface deve se adaptar a telas estreitas | CT015 | Aprovado |
| RF14 | O sistema deve registrar e apresentar o histórico de tratamento de não conformidades | CT016 | Aprovado |

## 3. Requisitos não funcionais e transversais

| ID | Requisito | Como validar | Situação |
|---|---|---|---|
| RNF02 | Mensagens de erro devem ser compreensíveis | Observar mensagens em cenários inválidos e de falha de rede | Aprovado |
| RNF03 | Os dados apresentados nos indicadores devem corresponder aos registros e filtros | Comparar painel com histórico/API em ambiente de teste | Aprovado |
| RNF04 | Acesso a operações deve respeitar as permissões dos perfis | Validar perfis e respostas de acesso permitido/negado no backend | Aprovado |
| RNF05 | Evidências devem exigir autorização para consulta | Tentar consultar evidência com usuário autorizado e não autorizado em ambiente controlado | Aprovado |
| RNF06 | A aplicação deve preservar o histórico de registros utilizados | Consultar inspeções após desativação de cadastros relacionados | Aprovado |

## 4. Legenda

- **Pendente:** ainda não executado.
- **Aprovado:** executado e resultado correspondeu ao esperado.
- **Reprovado:** executado e apresentou divergência.
- **Bloqueado:** não foi possível executar por dependência ou indisponibilidade.
- **Não aplicável:** requisito fora da versão avaliada, com justificativa registrada.

## 5. Observações

- A matriz deve ser atualizada sempre que novos casos forem criados ou requisitos forem modificados.
- Os status devem corresponder aos resultados registrados em `casos_de_teste.md`, `historico_execucao_de_testes.md` e `relatorio_homologação.md`.
- Um requisito não deve ser marcado como aprovado somente porque existe um caso de teste planejado.
- Bugs identificados devem ser associados ao caso correspondente em `registro_de_bugs.md`.
- Retestes aprovados devem ser indicados sem apagar o resultado da execução inicial.
- Os casos históricos precisam ser conciliados antes de serem reutilizados na suíte atual.

## 7. Histórico de alterações

| Versão | Descrição | Responsável | Data |
|---|---|---|---|
| 1.0 | Criação da matriz de rastreabilidade. | Equipe | A confirmar |
| 2.0 | Revisão dos status, referências de bugs e inclusão de cobertura adicional planejada. | Felipe | 10/12/2026 |
