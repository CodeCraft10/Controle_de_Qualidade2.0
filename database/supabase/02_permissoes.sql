-- Executar como postgres depois de scripts/migrate.php.
-- Definir a senha e habilitar LOGIN separadamente; nunca versionar a senha.
BEGIN;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'gp4_v2_app') THEN
        CREATE ROLE gp4_v2_app NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;
    END IF;
END;
$$;

REVOKE ALL ON ALL TABLES IN SCHEMA gp4_v2 FROM PUBLIC, anon, authenticated, service_role, gp4_v2_app;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA gp4_v2 FROM PUBLIC, anon, authenticated, service_role, gp4_v2_app;
REVOKE ALL ON SCHEMA gp4_v2 FROM gp4_v2_app;
GRANT CONNECT ON DATABASE postgres TO gp4_v2_app;
GRANT USAGE ON SCHEMA gp4_v2 TO gp4_v2_app;
GRANT SELECT, INSERT ON TABLE
    gp4_v2.usuarios,
    gp4_v2.produtos,
    gp4_v2.lotes,
    gp4_v2.criterios,
    gp4_v2.checklists,
    gp4_v2.checklist_itens,
    gp4_v2.inspecoes,
    gp4_v2.respostas_inspecao,
    gp4_v2.nao_conformidades,
    gp4_v2.evidencias
TO gp4_v2_app;
GRANT UPDATE ON TABLE
    gp4_v2.usuarios,
    gp4_v2.produtos,
    gp4_v2.lotes,
    gp4_v2.criterios,
    gp4_v2.checklists,
    gp4_v2.inspecoes,
    gp4_v2.respostas_inspecao,
    gp4_v2.nao_conformidades
TO gp4_v2_app;
GRANT DELETE ON TABLE gp4_v2.checklist_itens TO gp4_v2_app;
GRANT USAGE ON ALL SEQUENCES IN SCHEMA gp4_v2 TO gp4_v2_app;

ALTER TABLE gp4_v2.usuarios ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.produtos ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.lotes ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.criterios ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.checklists ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.checklist_itens ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.inspecoes ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.respostas_inspecao ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.nao_conformidades ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.evidencias ENABLE ROW LEVEL SECURITY;
ALTER TABLE gp4_v2.migrations ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS app_select ON gp4_v2.usuarios;
CREATE POLICY app_select ON gp4_v2.usuarios FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.usuarios;
CREATE POLICY app_insert ON gp4_v2.usuarios FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.usuarios;
CREATE POLICY app_update ON gp4_v2.usuarios FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.produtos;
CREATE POLICY app_select ON gp4_v2.produtos FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.produtos;
CREATE POLICY app_insert ON gp4_v2.produtos FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.produtos;
CREATE POLICY app_update ON gp4_v2.produtos FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.lotes;
CREATE POLICY app_select ON gp4_v2.lotes FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.lotes;
CREATE POLICY app_insert ON gp4_v2.lotes FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.lotes;
CREATE POLICY app_update ON gp4_v2.lotes FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.criterios;
CREATE POLICY app_select ON gp4_v2.criterios FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.criterios;
CREATE POLICY app_insert ON gp4_v2.criterios FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.criterios;
CREATE POLICY app_update ON gp4_v2.criterios FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.checklists;
CREATE POLICY app_select ON gp4_v2.checklists FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.checklists;
CREATE POLICY app_insert ON gp4_v2.checklists FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.checklists;
CREATE POLICY app_update ON gp4_v2.checklists FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.checklist_itens;
CREATE POLICY app_select ON gp4_v2.checklist_itens FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.checklist_itens;
CREATE POLICY app_insert ON gp4_v2.checklist_itens FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_delete ON gp4_v2.checklist_itens;
CREATE POLICY app_delete ON gp4_v2.checklist_itens FOR DELETE TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.inspecoes;
CREATE POLICY app_select ON gp4_v2.inspecoes FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.inspecoes;
CREATE POLICY app_insert ON gp4_v2.inspecoes FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.inspecoes;
CREATE POLICY app_update ON gp4_v2.inspecoes FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.respostas_inspecao;
CREATE POLICY app_select ON gp4_v2.respostas_inspecao FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.respostas_inspecao;
CREATE POLICY app_insert ON gp4_v2.respostas_inspecao FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.respostas_inspecao;
CREATE POLICY app_update ON gp4_v2.respostas_inspecao FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.nao_conformidades;
CREATE POLICY app_select ON gp4_v2.nao_conformidades FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.nao_conformidades;
CREATE POLICY app_insert ON gp4_v2.nao_conformidades FOR INSERT TO gp4_v2_app WITH CHECK (true);
DROP POLICY IF EXISTS app_update ON gp4_v2.nao_conformidades;
CREATE POLICY app_update ON gp4_v2.nao_conformidades FOR UPDATE TO gp4_v2_app USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS app_select ON gp4_v2.evidencias;
CREATE POLICY app_select ON gp4_v2.evidencias FOR SELECT TO gp4_v2_app USING (true);
DROP POLICY IF EXISTS app_insert ON gp4_v2.evidencias;
CREATE POLICY app_insert ON gp4_v2.evidencias FOR INSERT TO gp4_v2_app WITH CHECK (true);

COMMIT;
