# Controle de Qualidade — Backend

API REST do Sistema Inteligente de Controle de Qualidade. O backend usa Node.js, Express e PostgreSQL e mantém regras de autenticação, cadastros, inspeções, não conformidades, evidências e relatórios.

## Instalação e execução

Requisitos: Node.js 20 ou superior e PostgreSQL 14 ou superior.

```bash
npm install
copy .env.example .env
npm run migrate
npm run seed
npm run dev
```

Antes das migrações, edite o `.env`:

- `DATABASE_URL`: conexão no formato `postgresql://usuario:senha@host:porta/banco`;
- `JWT_SECRET`: chave aleatória com pelo menos 32 caracteres;
- `ADMIN_EMAIL` e `ADMIN_PASSWORD`: credenciais usadas pelo seed;
- `UPLOAD_DIR` e `MAX_FILE_SIZE`: pasta e limite, em bytes, das evidências.

A API inicia por padrão em `http://localhost:3000`. Verifique com `GET /api/saude`.

## Testes

```bash
npm test
```

Os testes usam PostgreSQL em memória e não alteram o banco de desenvolvimento. Eles cobrem login, autorização, produtos, lotes, checklist, inspeção, respostas, finalização incompleta e repetida, não conformidade e validação de evidências.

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
