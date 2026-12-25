-- Crea la base de ACM y un usuario para la app en el MySQL 5.7 de WAMP.
-- Correr una sola vez como root (phpMyAdmin > SQL, o la consola de MySQL de WAMP).
-- Cambia 'cambia-esta-clave' y usa la misma en DB_PASSWORD del .env.
--
-- El usuario se crea con host '%' porque desde Docker la conexión no llega como
-- localhost sino por la red del contenedor (host.docker.internal).

CREATE DATABASE IF NOT EXISTS db_acm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'acm'@'%' IDENTIFIED BY 'cambia-esta-clave';
CREATE USER IF NOT EXISTS 'acm'@'localhost' IDENTIFIED BY 'cambia-esta-clave';

GRANT ALL PRIVILEGES ON db_acm.* TO 'acm'@'%';
GRANT ALL PRIVILEGES ON db_acm.* TO 'acm'@'localhost';
FLUSH PRIVILEGES;
