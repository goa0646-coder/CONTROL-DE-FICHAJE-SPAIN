#!/bin/bash
# Deja la BD local de PRUEBA (inda_video) vacía y con la semilla. Nunca apuntar a producción.
set -e
cd "$(dirname "$0")/.."
mysql -e "DROP DATABASE IF EXISTS inda_video; CREATE DATABASE inda_video CHARACTER SET utf8mb4"
php public_html/app/migrar.php >/dev/null
php video/semilla.php
