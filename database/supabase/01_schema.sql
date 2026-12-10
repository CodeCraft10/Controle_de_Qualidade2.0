-- Executar como postgres antes de scripts/migrate.php.
BEGIN;

CREATE SCHEMA IF NOT EXISTS gp4_v2 AUTHORIZATION postgres;
REVOKE ALL ON SCHEMA gp4_v2 FROM PUBLIC, anon, authenticated, service_role;

COMMIT;
