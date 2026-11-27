# Endpoints da API

Todas as respostas de erro possuem ao menos `{ "mensagem": "..." }`. As rotas, exceto saúde e login, exigem token JWT.

## Autenticação e usuários

| Método | Rota | Acesso | Finalidade |
|---|---|---|---|
| GET | `/api/saude` | Público | Verifica se a API responde |
| POST | `/api/auth/login` | Público | Realiza login |
| GET | `/api/auth/perfil` | Autenticado | Retorna o usuário atual |
| GET | `/api/usuarios?perfil=INSPETOR` | Admin/Gestor | Lista usuários ou inspetores |
| GET | `/api/usuarios/:id` | Admin/Gestor | Consulta usuário |
| POST | `/api/usuarios` | Admin | Cadastra usuário |
| PUT | `/api/usuarios/:id` | Admin | Atualiza usuário |
| DELETE | `/api/usuarios/:id` | Admin | Desativa usuário |

```http
POST /api/auth/login
Content-Type: application/json

{"email":"admin@exemplo.com","senha":"minha-senha"}
```

```json
{
  "token": "jwt...",
  "usuario": { "id": 1, "nome": "Administrador", "email": "admin@exemplo.com", "perfil": "ADMIN" }
}
```

## Cadastros

| Método | Rota | Acesso | Finalidade |
|---|---|---|---|
| GET/POST | `/api/produtos` | Todos / Admin-Gestor | Lista ou cadastra produtos |
| GET/PUT/DELETE | `/api/produtos/:id` | Todos / Admin-Gestor | Consulta, altera ou desativa produto |
| GET/POST | `/api/lotes` | Todos / Admin-Gestor | Lista ou cadastra lotes |
| GET/PUT/DELETE | `/api/lotes/:id` | Todos / Admin-Gestor | Consulta, altera ou desativa lote |
| GET/POST | `/api/criterios` | Todos / Admin-Gestor | Lista ou cadastra critérios |
| GET/PUT/DELETE | `/api/criterios/:id` | Todos / Admin-Gestor | Consulta, altera ou desativa critério |
| GET/POST | `/api/checklists` | Todos / Admin-Gestor | Lista ou cadastra checklists |
| GET/PUT/DELETE | `/api/checklists/:id` | Todos / Admin-Gestor | Consulta, altera ou desativa checklist |
| PUT | `/api/checklists/:id/itens` | Admin/Gestor | Substitui itens antes do primeiro uso |

Exemplo de checklist:

```json
{
  "nome": "Inspeção de recebimento",
  "descricao": "Verificações na chegada do lote",
  "itens": [
    { "criterio_id": 1, "obrigatorio": true },
    { "criterio_id": 2, "obrigatorio": false }
  ]
}
```

## Inspeções

| Método | Rota | Finalidade |
|---|---|---|
| GET | `/api/inspecoes` | Histórico paginado e filtrável |
| GET | `/api/inspecoes/:id` | Inspeção com itens e respostas |
| POST | `/api/inspecoes` | Inicia inspeção |
| PUT | `/api/inspecoes/:id/respostas/:itemId` | Registra ou corrige resposta |
| POST | `/api/inspecoes/:id/finalizar` | Finaliza após validar itens obrigatórios |

Filtros do histórico: `pagina`, `limite`, `status`, `lote_id`, `inspetor_id`, `de` e `ate`. Inspetores sempre recebem apenas seus próprios registros.

```json
{
  "lote_id": 4,
  "checklist_id": 2,
  "inspetor_id": 7,
  "observacao": "Inspeção da amostra inicial"
}
```

Resposta de critério booleano ou textual:

```json
{
  "valor": false,
  "conforme": false,
  "observacao": "Foi encontrada uma avaria"
}
```

Para critérios numéricos com mínimo ou máximo, `conforme` é calculado pela API.

## Não conformidades e evidências

| Método | Rota | Acesso | Finalidade |
|---|---|---|---|
| GET/POST | `/api/nao-conformidades` | Autenticado | Lista ou registra ocorrência |
| GET | `/api/nao-conformidades/:id` | Autenticado | Consulta ocorrência e evidências |
| PATCH | `/api/nao-conformidades/:id/status` | Admin/Gestor | Altera status |
| POST | `/api/nao-conformidades/:id/evidencias` | Autenticado | Envia `multipart/form-data`, campo `arquivo` |
| GET | `/api/nao-conformidades/:id/evidencias/:evidenciaId` | Autenticado | Consulta a imagem autorizada |

```json
{
  "inspecao_id": 10,
  "resposta_id": 31,
  "descricao": "Embalagem rasgada",
  "severidade": "MEDIA"
}
```

Severidades: `BAIXA`, `MEDIA`, `ALTA`, `CRITICA`. Status: `ABERTA`, `EM_ANALISE`, `RESOLVIDA`.

## Indicadores e relatórios

| Método | Rota | Finalidade |
|---|---|---|
| GET | `/api/relatorios/indicadores?de=&ate=` | Totais e taxas de conclusão/conformidade |
| GET | `/api/relatorios/dashboard?de=&ate=` | Séries por dia e produto |
| GET | `/api/relatorios/inspecoes?de=&ate=` | Relatório em JSON |
| GET | `/api/relatorios/inspecoes?formato=csv` | Exportação CSV |

Essas rotas são restritas a `ADMIN` e `GESTOR`.
