-- web-role.sql - read-only database access for the website. Safe to run more than once.
--
-- Run on the query server as root (the file is read by root, the SQL runs as postgres):
--   runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 -d dstar_global < web-role.sql
--
-- php-fpm runs as the OS user "apache". With peer authentication over the local socket,
-- that OS user logs in as the database role of the same name, so no password is needed
-- or stored anywhere. The role can only read the three tables the site uses.
-- Imports re-grant SELECT on the tables they build (see server/sbin/dstarquery-import).

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'apache') THEN
    CREATE ROLE apache LOGIN;
  END IF;
END
$$;

ALTER ROLE apache NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION LOGIN CONNECTION LIMIT 50;
ALTER ROLE apache SET default_transaction_read_only = on;   -- belt and braces: no writes even if granted
ALTER ROLE apache SET statement_timeout = '5s';             -- no runaway queries

-- Only the superuser and the web role may connect; nobody else may create objects in public.
REVOKE CONNECT ON DATABASE dstar_global FROM PUBLIC;
REVOKE CONNECT ON DATABASE postgres FROM PUBLIC;
GRANT  CONNECT ON DATABASE dstar_global TO apache;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT  USAGE  ON SCHEMA public TO apache;

-- The site's tables only. dstarquery-import re-grants these after every import, because each
-- import swaps in freshly built tables.
DO $$
DECLARE t text;
BEGIN
  FOREACH t IN ARRAY ARRAY['sync_mng', 'sync_rip', 'feed_status'] LOOP
    IF to_regclass('public.' || t) IS NOT NULL THEN
      EXECUTE format('GRANT SELECT ON public.%I TO apache', t);
    END IF;
  END LOOP;
END
$$;
