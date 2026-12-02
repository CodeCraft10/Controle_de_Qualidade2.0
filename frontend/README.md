# Frontend GP4 em PHP

O PHP renderiza as páginas e envia os formulários para a API existente. A organização acompanha o backend: `public/index.php` recebe as requisições, `src/rotas.php` aponta para os controladores e `src/views/` guarda os templates HTML.

## Como rodar

Use PHP 8.1+ com `curl`, `pdo_pgsql` e `mbstring`, além de PostgreSQL para a API. Na raiz, configure o `.env` do backend com os valores do seu banco e crie a conta inicial com o seed.

```sh
php scripts/migrate.php
php scripts/seed.php
php scripts/serve.php
```

Em outro terminal, na mesma raiz, rode:

```sh
php -d upload_max_filesize=5M -d post_max_size=6M -S 127.0.0.1:5173 -t frontend/public
```

Abra http://127.0.0.1:5173. O frontend usa `http://127.0.0.1:3000/api` por padrão. Caso a API esteja em outro endereço, defina `GP4_API_URL` no ambiente do processo do frontend. Ajuste os limites de upload de ambos os servidores se mudar `MAX_FILE_SIZE` no backend.

Em produção, a raiz pública é `frontend/public`. Use HTTPS e habilite sessões PHP. O navegador recebe o cookie de sessão. O token da API fica no servidor e é descartado da sessão ao sair ou quando a API o rejeita.

## Fluxo

O administrador cadastra produtos, lotes, inspetores, critérios e checklists. O gestor pode manter os cadastros de qualidade e consultar inspetores. O inspetor acessa as próprias inspeções e ocorrências. As permissões são verificadas pela API.

Cada resposta é salva individualmente por um formulário. Salve o item antes de preencher o próximo, pois o envio recarrega a página. Para concluir, confira as respostas salvas e confirme a finalização. O lote passa a inspecionado. O CSV contém os registros do período aplicado ao relatório.

Consulte [rotas e validação](docs/VALIDACAO.md).
