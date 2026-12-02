# Rotas e validação do frontend

| Etapa | Rota e resultado esperado |
| --- | --- |
| F01 — Navegação | Menu lateral no computador e botão de menu no celular. |
| F02 — Sessão | `#/login`. Erro de credenciais, menu por perfil e saída. |
| F03 — Cadastros | `#/produtos`, `#/lotes`, `#/criterios`, `#/checklists` e `#/inspetores`. Listagem, busca, detalhe pelo ID e criação em `/novo`. |
| F04 — Inspeções | `#/inspecoes` e `#/inspecoes/:id`. Abertura, respostas, revisão e finalização. |
| F05 — Ocorrências | `#/nao-conformidades`, `#/nao-conformidades/:id` e `#/nao-conformidades/nova/:inspecaoId`. Registro, situação e evidências. |
| F06 — Consultas | `#/historico`, `#/painel` e `#/relatorios`. Filtros, indicadores e exportação CSV. |
| F07 — Integração | Execução contra a API PHP e o PostgreSQL, incluindo a consulta em tela pequena. |

## Esboços

```text
Desktop
+----------------+---------------------------------------------------+
| Marca e menu   | Conta do usuário                            Sair  |
|                +---------------------------------------------------+
| Operação       | Título da página                              Ação|
| Cadastros      | Filtros ou formulário                             |
| Consultas      | Indicadores, registros ou detalhes                |
+----------------+---------------------------------------------------+

Celular
+----------------------------------+
| Menu               Usuário / Sair|
| Título                           |
| Filtros empilhados               |
| Registros (rolagem na tabela)    |
+----------------------------------+

Inspeção
Lote e responsável → Checklist → Salvar respostas → Revisar → Finalizar
                         ↓
                 Ocorrência → Evidência
```

## Verificação executada

- `npm run build` concluiu a compilação de produção.
- `test/fluxo-api.php` concluiu o fluxo do backend com PHP 8.4 e PostgreSQL 17 em banco de teste.
- No Chromium, foram verificados login inválido, login válido, saída, recarregamento e acesso com os três perfis.
- O fluxo no navegador criou produto, lote, inspetor, dois critérios e checklist. Foi conferida a edição de produto, a resposta numérica fora dos limites, a resposta booleana, o bloqueio de finalização com item pendente e a confirmação de saída com resposta em edição.
- Após finalizar, o fluxo registrou a ocorrência, enviou, abriu e baixou a foto, atualizou o estado da ocorrência, filtrou o histórico por lote e exportou o CSV.
- No celular, a página foi verificada em 390 × 844 com tabela preenchida, menu recolhível e acesso restrito aos relatórios.

As capturas contêm dados fictícios inseridos no banco de teste por meio da API real. A revisão completa com leitor de tela e a homologação com os usuários ficam para a equipe.

- [Painel no computador](capturas/painel-desktop.png)
- [Inspeção concluída no computador](capturas/inspecao-desktop.png)
- [Inspeções no celular](capturas/inspecoes-celular.png)
