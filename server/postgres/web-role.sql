-- web-role.sql - read-only database access for the website. Safe to run more than once.
--
-- Run on the query server as root (the file is read by root, the SQL runs as postgres):
--   runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 -d dstar_global < web-role.sql
--
-- php-fpm runs as the OS user "apache". With peer authentication over the local socket,
-- that OS user logs in as the database role of the same name, so no password is needed
-- or stored anywhere. The role can only read the three tables the site uses.
-- dbrestore re-grants SELECT after every restore, because restores recreate the tables.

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

-- The site's tables. Not unsync_user_mng (e-mail addresses, password hashes) or anything else.
GRANT SELECT ON public.sync_mng, public.sync_rip, public.sync_gip TO apache;
