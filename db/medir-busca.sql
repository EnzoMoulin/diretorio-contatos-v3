-- Mede a busca trigram canônica do schema (a que o índice GIN atende):
--   SELECT count(*) FROM contatos
--    WHERE busca_texto ILIKE '%' || norm_texto(:'termo') || '%';
-- com o índice presente (-v indice=1) ou derrubado dentro da própria transação
-- (-v indice=0), e desfaz tudo no ROLLBACK. Serve à linha "antes/depois do
-- índice" do docs/benchmark.md; não substitui EXPLAIN nem o teste.
--
-- Uso:
--   psql "$DATABASE_URL" -v termo=vara -v repeticoes=50 -v indice=1 \
--        -f db/medir-busca.sql
\set QUIET on
BEGIN;
SELECT set_config('bench.termo', :'termo', true);
SELECT set_config('bench.repeticoes', :'repeticoes', true);
SELECT set_config('bench.indice', :'indice', true);

DO $$
DECLARE
    i integer;
    n bigint;
    t0 timestamptz;
    total integer := current_setting('bench.repeticoes')::integer;
BEGIN
    IF current_setting('bench.indice') = '0' THEN
        EXECUTE 'DROP INDEX IF EXISTS ix_contatos_busca_trgm';
    END IF;
    EXECUTE 'DROP TABLE IF EXISTS medicao_busca';
    EXECUTE 'CREATE TEMP TABLE medicao_busca (rodada integer, ms double precision, linhas bigint)';
    FOR i IN 1..total LOOP
        t0 := clock_timestamp();
        EXECUTE 'SELECT count(*) FROM contatos
                  WHERE busca_texto ILIKE ''%'' || norm_texto($1) || ''%'''
            INTO n USING current_setting('bench.termo');
        EXECUTE 'INSERT INTO medicao_busca VALUES ($1, $2, $3)'
            USING i, extract(epoch FROM clock_timestamp() - t0) * 1000, n;
    END LOOP;
END $$;

SELECT 'indice=' || current_setting('bench.indice') AS medicao,
       linhas,
       round(percentile_cont(0.50) WITHIN GROUP (ORDER BY ms)::numeric, 2) AS p50_ms,
       round(percentile_cont(0.95) WITHIN GROUP (ORDER BY ms)::numeric, 2) AS p95_ms,
       round(min(ms)::numeric, 2) AS min_ms,
       round(max(ms)::numeric, 2) AS max_ms
  FROM medicao_busca
 GROUP BY linhas
 ORDER BY 1;
ROLLBACK;
