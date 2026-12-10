#!/bin/sh
# First start of the production database: the rattil database with its owner / app / platform roles.
set -e
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname postgres \
  -v db="${APP_DB:-rattil}" -v owner_password="$DB_OWNER_PASSWORD" -v app_password="$DB_PASSWORD" -v platform_password="$DB_PLATFORM_PASSWORD" \
  -f /setup/roles.sql
