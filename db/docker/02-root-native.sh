#!/bin/sh
# Se ejecuta una sola vez, al crear el volumen de MySQL (docker-entrypoint-initdb.d).
# Deja root con mysql_native_password para que entren clientes de escritorio
# que no soportan caching_sha2_password (MariaDB, HeidiSQL o Navicat viejos).
set -e
mysql -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
ALTER USER 'root'@'%' IDENTIFIED WITH mysql_native_password BY '$MYSQL_ROOT_PASSWORD';
ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY '$MYSQL_ROOT_PASSWORD';
SQL
