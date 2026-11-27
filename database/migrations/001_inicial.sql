CREATE TABLE usuarios (
  id SERIAL PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  perfil VARCHAR(20) NOT NULL CHECK (perfil IN ('ADMIN', 'GESTOR', 'INSPETOR')),
  ativo BOOLEAN NOT NULL DEFAULT TRUE,
  criado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE produtos (
  id SERIAL PRIMARY KEY,
  codigo VARCHAR(50) NOT NULL UNIQUE,
  nome VARCHAR(120) NOT NULL,
  descricao TEXT,
  ativo BOOLEAN NOT NULL DEFAULT TRUE,
  criado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE lotes (
  id SERIAL PRIMARY KEY,
  produto_id INTEGER NOT NULL REFERENCES produtos(id),
  codigo VARCHAR(50) NOT NULL,
  quantidade INTEGER NOT NULL CHECK (quantidade > 0),
  data_fabricacao DATE,
  status VARCHAR(20) NOT NULL DEFAULT 'PENDENTE'
    CHECK (status IN ('PENDENTE', 'EM_INSPECAO', 'APROVADO', 'REPROVADO')),
  ativo BOOLEAN NOT NULL DEFAULT TRUE,
  criado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (produto_id, codigo)
);

CREATE TABLE criterios (
  id SERIAL PRIMARY KEY,
  nome VARCHAR(120) NOT NULL UNIQUE,
  descricao TEXT,
  tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('BOOLEANO', 'NUMERICO', 'TEXTO')),
  valor_minimo NUMERIC,
  valor_maximo NUMERIC,
  ativo BOOLEAN NOT NULL DEFAULT TRUE,
  criado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (valor_minimo IS NULL OR valor_maximo IS NULL OR valor_minimo <= valor_maximo)
);

CREATE TABLE checklists (
  id SERIAL PRIMARY KEY,
  nome VARCHAR(120) NOT NULL UNIQUE,
  descricao TEXT,
  ativo BOOLEAN NOT NULL DEFAULT TRUE,
  criado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE checklist_itens (
  id SERIAL PRIMARY KEY,
  checklist_id INTEGER NOT NULL REFERENCES checklists(id) ON DELETE RESTRICT,
  criterio_id INTEGER NOT NULL REFERENCES criterios(id) ON DELETE RESTRICT,
  obrigatorio BOOLEAN NOT NULL DEFAULT TRUE,
  ordem INTEGER NOT NULL DEFAULT 1 CHECK (ordem > 0),
  UNIQUE (checklist_id, criterio_id),
  UNIQUE (checklist_id, ordem)
);

CREATE TABLE inspecoes (
  id SERIAL PRIMARY KEY,
  lote_id INTEGER NOT NULL REFERENCES lotes(id) ON DELETE RESTRICT,
  checklist_id INTEGER NOT NULL REFERENCES checklists(id) ON DELETE RESTRICT,
  inspetor_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE RESTRICT,
  status VARCHAR(20) NOT NULL DEFAULT 'EM_ANDAMENTO'
    CHECK (status IN ('EM_ANDAMENTO', 'FINALIZADA')),
  observacao TEXT,
  iniciada_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finalizada_em TIMESTAMPTZ
);

CREATE TABLE respostas_inspecao (
  id SERIAL PRIMARY KEY,
  inspecao_id INTEGER NOT NULL REFERENCES inspecoes(id) ON DELETE RESTRICT,
  checklist_item_id INTEGER NOT NULL REFERENCES checklist_itens(id) ON DELETE RESTRICT,
  valor_booleano BOOLEAN,
  valor_numerico NUMERIC,
  valor_texto TEXT,
  conforme BOOLEAN,
  observacao TEXT,
  respondida_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (inspecao_id, checklist_item_id)
);

CREATE TABLE nao_conformidades (
  id SERIAL PRIMARY KEY,
  inspecao_id INTEGER NOT NULL REFERENCES inspecoes(id) ON DELETE RESTRICT,
  resposta_id INTEGER REFERENCES respostas_inspecao(id) ON DELETE RESTRICT,
  descricao TEXT NOT NULL,
  severidade VARCHAR(20) NOT NULL CHECK (severidade IN ('BAIXA', 'MEDIA', 'ALTA', 'CRITICA')),
  status VARCHAR(20) NOT NULL DEFAULT 'ABERTA' CHECK (status IN ('ABERTA', 'EM_ANALISE', 'RESOLVIDA')),
  criado_por INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE RESTRICT,
  criado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE evidencias (
  id SERIAL PRIMARY KEY,
  nao_conformidade_id INTEGER NOT NULL REFERENCES nao_conformidades(id) ON DELETE RESTRICT,
  nome_original VARCHAR(255) NOT NULL,
  nome_arquivo VARCHAR(255) NOT NULL UNIQUE,
  mime_type VARCHAR(50) NOT NULL,
  tamanho INTEGER NOT NULL CHECK (tamanho > 0),
  caminho TEXT NOT NULL,
  enviado_por INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE RESTRICT,
  criado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_lotes_produto ON lotes(produto_id);
CREATE INDEX idx_inspecoes_lote ON inspecoes(lote_id);
CREATE INDEX idx_inspecoes_inspetor ON inspecoes(inspetor_id);
CREATE INDEX idx_inspecoes_status ON inspecoes(status);
CREATE INDEX idx_respostas_inspecao ON respostas_inspecao(inspecao_id);
CREATE INDEX idx_nao_conformidades_inspecao ON nao_conformidades(inspecao_id);
