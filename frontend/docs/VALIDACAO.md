# Rotas do frontend PHP

As páginas usam o parâmetro `pagina`. O detalhe usa `id` e a criação de cadastro ou inspeção usa `novo=1`.

| Página | Uso |
| --- | --- |
| `login` | Entrada com uma conta da API. |
| `produtos`, `lotes`, `criterios`, `checklists`, `inspetores` | Lista, busca, detalhe e formulários conforme o perfil. |
| `inspecoes` | Abertura, respostas por tipo, revisão e finalização. |
| `nao-conformidades` | Lista, tratamento e fotos. Use `inspecao` para registrar uma nova ocorrência vinculada. |
| `historico` | Filtros e paginação das inspeções. |
| `painel`, `relatorios` | Indicadores, filtros por período e CSV para gestão. |

## Validação realizada

- Sintaxe verificada com `php -l` em todos os arquivos PHP do frontend.
- O teste existente `test/fluxo-api.php` passou com PHP 8.4 e PostgreSQL 17.
- No Chromium com JavaScript desativado, foram conferidos login válido e inválido, formulários de cadastro, respostas numéricas, booleanas e de texto, revisão, finalização, fotos, busca no histórico, painel e CSV.
- O cenário também verificou sessão após recarregar, saída, restrição do inspetor ao relatório e rejeição de um POST com token de formulário inválido.
- Em 390 × 844, a tabela preenchida rolou dentro da própria área.

As capturas foram feitas com registros fictícios no banco de teste.

- [Painel no computador](capturas/painel-desktop.png)
- [Inspeção concluída](capturas/inspecao-desktop.png)
- [Inspeções no celular](capturas/inspecoes-celular.png)
