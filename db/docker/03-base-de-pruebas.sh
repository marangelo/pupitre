#!/bin/sh
# Crea db_acm_tests (base de php artisan test) con el mismo script que db_acm.
# Corre solo al crear el volumen de MySQL. Para un volumen que ya existe:
#   docker exec cn_acm_mysql sh /docker-entrypoint-initdb.d/03-base-de-pruebas.sh
# Si la base ya tiene tablas, no hace nada.
set -e
BASE=db_acm_tests
CLAVE="${MYSQL_ROOT_PASSWORD}"

MYSQL_PWD="$CLAVE" mysql -uroot -e "CREATE DATABASE IF NOT EXISTS $BASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

TABLAS=$(MYSQL_PWD="$CLAVE" mysql -uroot -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$BASE'")
if [ "$TABLAS" = "0" ]; then
    MYSQL_PWD="$CLAVE" mysql -uroot "$BASE" < /docker-entrypoint-initdb.d/01-colegio.sql
    echo "$BASE creada con el esquema del colegio."
else
    echo "$BASE ya tiene $TABLAS tablas: no se toca."
fi
