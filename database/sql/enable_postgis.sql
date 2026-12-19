-- Run this script once on your PostgreSQL database before running migrations.
-- Requires a superuser or a role with CREATE EXTENSION privilege.
--
-- Via psql:
--   psql -U postgres -d eventfinder -f database/sql/enable_postgis.sql
--
-- Via pgAdmin:
--   Open the "eventfinder" database > Query Tool > paste and execute.

CREATE EXTENSION IF NOT EXISTS postgis;
CREATE EXTENSION IF NOT EXISTS postgis_topology;
