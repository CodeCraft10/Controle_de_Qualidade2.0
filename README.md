# Controle de Qualidade — Backend

API REST do Sistema Inteligente de Controle de Qualidade, implementada em PHP com PostgreSQL.

## Instalação e execução

Use PHP 8.1 ou superior com as extensões `pdo_pgsql` e `mbstring` habilitadas, além de PostgreSQL 14 ou superior. Crie um banco PostgreSQL vazio para uma instalação nova. No Windows com XAMPP, use `C:\xampp\php\php.exe` se o comando `php` estiver fora do PATH e habilite `extension=pdo_pgsql` no `php.ini` indicado por `php --ini`.

Copie `.env.example` para `.env` e configure os valores antes de executar os comandos.

- `DATABASE_URL` recebe a conexão no formato `postgresql://usuario:senha@host:porta/banco`.
- `JWT_SECRET` recebe uma chave aleatória com pelo menos 32 caracteres.
- `ADMIN_EMAIL` e `ADMIN_PASSWORD` são usados pelo seed.
- `UPLOAD_DIR` e `MAX_FILE_SIZE` definem a pasta e o limite em bytes das evidências.

```bash
php scripts/migrate.php
php scripts/seed.php
php scripts/serve.php
```

O servidor de desenvolvimento usa `http://127.0.0.1:3000` por padrão. Verifique com `GET /api/saude`. Para outro servidor web, use `public/` como raiz e encaminhe as rotas da API para `public/index.php`. Configure `upload_max_filesize` e `post_max_size` de acordo com `MAX_FILE_SIZE`, deixando espaço adicional para os campos do formulário.

## Testes

Habilite a extensão PHP `curl`. Configure um banco separado, execute as migrações e o seed nesse banco e inicie a API com a mesma configuração. O teste cria registros e envia uma evidência.

```powershell
$env:TEST_API_URL = 'http://127.0.0.1:3000'
php test/fluxo-api.php
```

O fluxo cobre login, autorização, cadastros, inspeção, finalização, não conformidades, evidências e relatórios.

## Regras principais

- Senhas são armazenadas com bcrypt e nunca retornam pela API.
- Rotas privadas exigem `Authorization: Bearer <token>`.
- `ADMIN` gerencia usuários; `ADMIN` e `GESTOR` mantêm cadastros e consultam relatórios; `INSPETOR` acessa apenas suas inspeções.
- Produtos, lotes, critérios, checklists e usuários são desativados para preservar relacionamentos.
- Uma inspeção finalizada não pode receber novas respostas nem ser finalizada novamente.
- Todos os itens obrigatórios devem ser respondidos antes da finalização.
- Critérios numéricos com limites calculam automaticamente a conformidade. Critérios booleanos, textuais ou numéricos sem limites exigem o campo `conforme`.
- Ao finalizar uma inspeção, o lote passa para `INSPECIONADO`. A API não decide aprovação ou reprovação sem a regra da equipe.
- Evidências aceitam JPEG, PNG ou WebP, conferem a assinatura real do arquivo e respeitam o limite configurado.
- Consultas SQL recebem parâmetros; valores do usuário não são concatenados ao SQL.

## Indicadores

- Taxa de conclusão: `inspeções finalizadas / total de inspeções × 100`.
- Taxa de conformidade: `respostas conformes / total de respostas × 100`.
- Não conformidades: agrupadas por severidade e status.

Os filtros `de` e `ate` usam datas no formato `AAAA-MM-DD` e incluem o dia final completo.

## Documentação da API

A lista de endpoints e exemplos está em [docs/API.md](docs/API.md).

## Pendências de integração

O repositório remoto estava vazio no início desta implementação. Ainda precisam ser confirmados com a equipe:

- a modelagem oficial do banco preparada por Luiz;
- os campos e formatos esperados pelo frontend de João;
- a fórmula de aprovação ou reprovação de lotes;
- o formato oficial de relatório, caso seja diferente de JSON e CSV;
- a estratégia de armazenamento definitivo das imagens em produção.

As consultas atuais usam uma modelagem inicial documentada em `database/migrations`. Mudanças de contrato devem ser feitas por novas migrações, sem alterar migrações já aplicadas.
