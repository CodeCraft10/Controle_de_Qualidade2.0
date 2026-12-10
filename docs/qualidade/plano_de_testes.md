# Plano de Testes
## Sistema Inteligente de Controle de Qualidade

## 1. Objetivo

Definir o escopo, a estratégia, os critérios e as responsabilidades dos testes do Sistema Inteligente de Controle de Qualidade. O objetivo é verificar se as funcionalidades implementadas atendem aos requisitos do projeto e identificar problemas antes da entrega.

## 2. Visão geral do sistema

O sistema é uma aplicação web responsiva destinada ao gerenciamento de produtos, lotes, inspetores, critérios, checklists, inspeções, não conformidades, evidências e relatórios.

### Tecnologias identificadas na documentação do projeto

- Frontend: HTML5, CSS3, JavaScript e Vite.
- Backend: PHP 8.2+, sem framework.
- Banco de dados: MySQL 8.4 no ambiente com Compose.
- Persistência alternativa: armazenamento JSON local quando `DATABASE_DSN` não está configurado.
- Versionamento: Git e GitHub.

## 3. Escopo dos testes

### 3.1 Funcionalidades incluídas

- Abertura do sistema, navegação e atualização da página.
- Cadastro, consulta, busca e desativação lógica de produtos.
- Cadastro e consulta de lotes.
- Cadastro e consulta de inspetores.
- Cadastro de critérios e montagem de checklists.
- Abertura, preenchimento e finalização de inspeções.
- Validação de respostas obrigatórias e respostas não aplicáveis.
- Registro e tratamento de não conformidades.
- Envio, consulta e recuperação de evidências fotográficas.
- Consulta do histórico, filtros, indicadores e relatórios.
- Exportação de dados em CSV.
- Responsividade e apresentação em dispositivos móveis.
- Mensagens de validação e tratamento de erros.

### 3.2 Itens com limitação na versão avaliada

A versão publicada descrita no README abre diretamente no painel e não apresenta tela de login. Portanto, os testes de autenticação pela interface não fazem parte da execução manual dessa versão. As regras de autenticação e permissões continuam existindo no backend e possuem validações próprias.

A arquitetura permite persistência JSON local ou MySQL, conforme a configuração do ambiente. O ambiente utilizado em cada execução deve ser registrado no relatório.

### 3.3 Fora do escopo inicial

- Testes de carga e estresse.
- Auditoria completa de segurança ou teste de invasão.
- Avaliação formal de acessibilidade com leitores de tela.
- Integrações futuras ainda não implementadas.
- Validações de funcionalidades que não estejam disponíveis na versão avaliada.

## 4. Estratégia de testes

Os testes serão realizados principalmente de forma manual, utilizando a aplicação como um usuário comum. Quando necessário, serão consultadas as regras documentadas e os resultados poderão ser comparados com o comportamento da API.

Tipos de teste:
- **Funcional:** verifica se cada funcionalidade executa sua tarefa.
- **Validação:** verifica campos obrigatórios, formatos e dados inválidos.
- **Integração:** verifica se frontend, backend e persistência trabalham corretamente em conjunto.
- **Regressão:** repete testes de funcionalidades já verificadas após correções.
- **Usabilidade:** observa clareza, facilidade de navegação e mensagens apresentadas.
- **Responsividade:** verifica o comportamento em diferentes larguras de tela.
- **API:** verifica endpoints, códigos HTTP, validações, autenticação e autorização.

## 5. Ambiente de testes

| Item | Ambiente utilizado |
|---|---|
| URL | https://codecraft.devlook.xyz/ |
| Sistema operacional | Windows |
| Navegador | Google Chrome |
| Resolução desktop | Resolução da tela do computador, por exemplo, 1920 × 1080 |
| Resolução mobile/emulação | Modelo do celular ou resolução emulada, por exemplo, 390 × 844 |
| Persistência | MySQL |

## 6. Critérios de entrada

- Aplicação disponível para acesso.
- Funcionalidade que será testada implementada.
- Dados fictícios preparados, quando necessários.
- Requisitos ou regras da funcionalidade consultados.
- Ambiente e versão registrados.

## 7. Critérios de aprovação

Um caso será aprovado quando o resultado observado corresponder ao resultado esperado. Será reprovado quando houver diferença reproduzível. Será bloqueado quando não for possível executar por indisponibilidade ou dependência ausente. Não executar um teste não significa que ele foi aprovado.

## 8. Classificação de gravidade dos bugs

- **Crítica:** compromete gravemente o funcionamento do sistema, a integridade dos dados ou impede sua utilização de maneira geral.
- **Alta:** impede uma funcionalidade essencial ou compromete significativamente um fluxo importante.
- **Média:** prejudica uma funcionalidade, mas existe alternativa para continuar o uso.
- **Baixa:** problema visual, textual ou inconveniência de menor impacto.

## 9. Critérios de encerramento

Uma rodada poderá ser considerada concluída quando:

- Todos os casos previstos tiverem um status registrado.
- Os bugs encontrados estiverem documentados com passos de reprodução.
- Os casos reprovados tiverem sido comunicados à equipe.
- As correções entregues tiverem sido retestadas.
- As evidências relevantes estiverem organizadas.
- O relatório de homologação estiver preenchido com os resultados reais.
- As pendências e limitações estiverem descritas.
- 
## 10. Registro de evidências

Quando possível, anexar capturas de tela que demonstrem o comportamento observado.

Nomear os arquivos com o identificador do caso ou do bug, por exemplo:

- `CT010-registro-nao-conformidade.png`
- `CT014-exportacao-csv.png`
- `BUG006-csv-delimitador.png`

As evidências devem:

- Utilizar dados fictícios.
- Não mostrar credenciais, tokens ou informações pessoais.
- Ser armazenadas em pastas organizadas.
- Estar relacionadas ao caso ou bug correspondente.
- 
## 11. Responsabilidades

- **Felipe — Testes, documentação e gestão da qualidade:** preparar e executar casos de teste, registrar evidências, documentar bugs, manter a matriz de rastreabilidade e elaborar os relatórios.
- **Desenvolvedores:** analisar e corrigir os problemas encaminhados, informando a alteração realizada para permitir o reteste.
- **Equipe:** revisar os resultados, discutir as pendências e participar da homologação final.

## 12. Documentos relacionados

- `casos_de_teste.md`: passos, resultados esperados e observados.
- `registro_de_bugs.md`: descrição, gravidade, responsável e situação dos problemas.
- `matriz_de_rastreabilidade.md`: relação entre requisitos e casos de teste.
- `relatorio_homologação.md`: consolidação da avaliação de uma versão.
- `checklist_de_testes_regressao.md`: verificações repetidas após alterações.
- `historico_execucao_de_testes.md`: registro das rodadas de execução.
- `testes_de_api.md`: planejamento e resultados dos testes de API, quando aplicável.
- `manual_do_usuario.md`: orientações para utilização do sistema.

## 13. Situação do plano

Este documento define o planejamento e os critérios de teste. Sua existência não representa a aprovação do sistema.

A execução dos casos deve ser registrada em `casos_de_teste.md`, no histórico de execução e nos relatórios correspondentes.

## 14. Histórico de alterações

| Versão | Descrição | Responsável | Data |
|---|---|---|---|
| 1.0 | Criação do plano de testes. | Equipe | 30/11/2026 |
| 1.1 | Atualização do plano conforme a arquitetura documentada e ampliação do escopo. | Felipe | 30/11/2026 |
| 2.0 | Revisão das modalidades de teste, ambiente, classificação de bugs e critérios de execução. | Felipe | 10/12/2026 |
