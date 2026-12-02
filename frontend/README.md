# Frontend GP4

Interface em HTML, CSS e JavaScript com Vite. O frontend usa a API PHP e o PostgreSQL descritos em [docs/API.md](../docs/API.md).

## Como rodar

1. Na raiz do repositório, configure o `.env` do backend com um PostgreSQL e as credenciais de desenvolvimento. Execute os comandos abaixo.
2. Em outro terminal, entre em `frontend/`, instale as dependências e inicie o Vite.
3. Abra http://127.0.0.1:5173 e entre com a conta criada pelo seed da API.

```sh
# Na raiz
php scripts/migrate.php
php scripts/seed.php
php scripts/serve.php
```

```sh
# Em outro terminal, dentro de frontend/
npm ci
npm run dev
```

Use PHP 8.1+ com `pdo_pgsql` e `mbstring`, PostgreSQL 14+ e Node.js 22.12+ (ou Node 20.19 na linha 20). O Vite direciona `/api` a `http://127.0.0.1:3000` por padrão. Se a API rodar em outra porta, copie o `.env.example` desta pasta para `.env.local` e ajuste `API_PROXY_TARGET`. Se o navegador precisar chamar uma origem diferente, configure `VITE_API_BASE_URL` com a URL completa da API, incluindo `/api`.

`npm run build` gera a pasta `dist/`. Para servir a interface em produção, publique essa pasta como arquivos estáticos e encaminhe `/api` ao PHP, ou defina a URL pública da API antes do build. Variáveis `VITE_*` são públicas no navegador.

## Uso

- **ADMIN** cria contas de inspetor e administra cadastros, inspeções, ocorrências e relatórios.
- **GESTOR** administra cadastros, atribui inspeções a inspetores, acompanha ocorrências e acessa relatórios. Pode consultar inspetores.
- **INSPETOR** acessa as próprias inspeções e ocorrências e consulta os catálogos. A API verifica todas as permissões.

A sessão fica na memória da aba. Ao recarregar, faça login novamente. Na abertura por gestor, selecione um inspetor ativo. Em inspeções, o resultado de um critério numérico com limites é calculado pela API. Salve as respostas obrigatórias, revise e finalize. A finalização marca o lote como inspecionado. Para registrar uma ocorrência, abra a inspeção e use **Registrar não conformidade**.

O CSV usa os registros do relatório filtrado. A interface gera o arquivo em UTF-8 e protege valores de texto que poderiam ser interpretados como fórmulas.

[Rotas e validação](docs/VALIDACAO.md)
