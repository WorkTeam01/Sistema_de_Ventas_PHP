-- =============================================================
-- Migración 016 — Juego de caracteres utf8mb4 / utf8mb4_spanish_ci en las 20 tablas
-- Las tablas estaban en utf8, en utf8 sin colación declarada o en utf8mb4 sin colación
-- declarada (según el servidor, utf8mb4_general_ci o utf8mb4_0900_ai_ci). Esta migración
-- las unifica para que cualquier carácter de 4 bytes (emojis) se guarde sin pérdida y la
-- comparación de texto sea la misma en todas las tablas y en todos los servidores.
--
-- Precondiciones:
--   * Un usuario con privilegios sobre todas las tablas (una tabla sin privilegios es
--     invisible en information_schema y se omitiría).
--   * Migraciones 011 a 014 aplicadas (la 015 es de una sola vez y no es precondición).
--     Sin ellas aborta antes de tocar nada: una tb_almacen.imagen todavía TEXT pasaría a
--     MEDIUMTEXT y dejaría sin efecto la 014.
--   * Ejecutarla sin ventas en curso y con un respaldo reciente: reescribe las tablas y las
--     bloquea mientras dura la conversión.
--
-- Comprobaciones previas (abortan SIN modificar nada, antes del primer ALTER):
--   * Tamaño de índice: en utf8mb4 cada carácter ocupa hasta 4 bytes. En tablas COMPACT o
--     REDUNDANT una columna indexada admite 767 bytes; en cualquier formato un índice
--     completo admite 3072. Solo cuentan las columnas char/varchar.
--   * Choques de unicidad: dos valores distintos bajo la colación actual pueden pasar a ser
--     iguales bajo utf8mb4_spanish_ci (por ejemplo 'ß' y 'ss' desde una colación general).
--
-- El aborto informa cuántas tablas se bloquean y la primera, con su columna cuando el motivo
-- es una unicidad, y el motivo (ver nota de la migración 012). El texto viaja como nombre de
-- tabla, que el servidor limita a 64 caracteres: los motivos son cortos y, si aun así no cabe,
-- se recorta por la derecha «tabla.columna», nunca el recuento ni el motivo. «dup» es un valor
-- que deja de ser distinto bajo la colación nueva; para un índice único se informa su primera
-- columna de texto, que basta para localizarlo.
--
-- Reejecutable: solo actúan las tablas cuya colación o la de alguna de sus columnas difiera
-- de utf8mb4_spanish_ci; una base convertida no cambia y una a medias retoma lo pendiente.
-- Una tabla ausente se omite. No se cambia el juego de caracteres por defecto de la base.
-- Reversible por tabla: ALTER TABLE <tabla> CONVERT TO CHARACTER SET utf8 COLLATE utf8_spanish_ci;
-- solo es seguro si ningún dato tiene caracteres de 4 bytes.
-- =============================================================

SET @cs = 'utf8mb4';
SET @co = 'utf8mb4_spanish_ci';

-- Las 20 tablas del esquema, en el orden de schema.sql.
SET @tablas = 'tb_almacen,tb_carrito,tb_categorias,tb_clientes,tb_compras,tb_proveedores,tb_roles,tb_usuarios,tb_ventas,tb_activity_log,tb_ajustes_stock,tb_devoluciones,tb_devolucion_items,tb_metodos_pago,tb_pagos,tb_permisos,tb_rol_permiso,tb_pos_reservas,tb_intentos_auth,tb_sesiones_recordadas';

-- Las listas de bloqueos y de índices pueden superar el límite por defecto de GROUP_CONCAT.
SET SESSION group_concat_max_len = 1000000;

-- 1. Migraciones previas: tres tablas y una columna.
SET @previas = (SELECT COUNT(*) FROM `information_schema`.`TABLES`
                WHERE `TABLE_SCHEMA` = DATABASE()
                  AND `TABLE_NAME` IN ('tb_pos_reservas', 'tb_intentos_auth', 'tb_sesiones_recordadas'))
             + (SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
                WHERE `TABLE_SCHEMA` = DATABASE()
                  AND `TABLE_NAME` = 'tb_devoluciones' AND `COLUMN_NAME` = 'token_formulario');

SET @sql = IF(@previas = 4, 'DO 0',
              'SELECT 1 FROM `016 abortada - aplica primero 011 a 014`');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Tablas pendientes: colación de la tabla o de alguna columna con colación (texto y ENUM)
-- distinta de la objetivo.
SET @pendientes = (SELECT GROUP_CONCAT(`t`.`TABLE_NAME` ORDER BY FIND_IN_SET(`t`.`TABLE_NAME`, @tablas))
                   FROM `information_schema`.`TABLES` `t`
                   WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_TYPE` = 'BASE TABLE'
                     AND FIND_IN_SET(`t`.`TABLE_NAME`, @tablas) > 0
                     AND (`t`.`TABLE_COLLATION` <> @co
                          OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c`
                                     WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA`
                                       AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME`
                                       AND `c`.`COLLATION_NAME` IS NOT NULL
                                       AND `c`.`COLLATION_NAME` <> @co)));

-- 3a. Tamaño de índice, por índice de cada tabla pendiente.
SET @b_indice = (SELECT GROUP_CONCAT(DISTINCT CONCAT(`x`.`tabla`, ' (indice)') ORDER BY `x`.`orden` SEPARATOR ';')
                 FROM (SELECT `s`.`TABLE_NAME` AS `tabla`,
                              FIND_IN_SET(`s`.`TABLE_NAME`, @tablas) AS `orden`
                       FROM `information_schema`.`STATISTICS` `s`
                       JOIN `information_schema`.`COLUMNS` `c`
                         ON `c`.`TABLE_SCHEMA` = `s`.`TABLE_SCHEMA`
                        AND `c`.`TABLE_NAME` = `s`.`TABLE_NAME`
                        AND `c`.`COLUMN_NAME` = `s`.`COLUMN_NAME`
                       JOIN `information_schema`.`TABLES` `t`
                         ON `t`.`TABLE_SCHEMA` = `s`.`TABLE_SCHEMA`
                        AND `t`.`TABLE_NAME` = `s`.`TABLE_NAME`
                       WHERE `s`.`TABLE_SCHEMA` = DATABASE()
                         AND FIND_IN_SET(`s`.`TABLE_NAME`, @pendientes) > 0
                         AND `c`.`DATA_TYPE` IN ('char', 'varchar')
                       GROUP BY `s`.`TABLE_NAME`, `s`.`INDEX_NAME`, `t`.`ROW_FORMAT`
                       HAVING SUM(IFNULL(`s`.`SUB_PART`, `c`.`CHARACTER_MAXIMUM_LENGTH`) * 4) > 3072
                           OR (`t`.`ROW_FORMAT` IN ('Compact', 'Redundant')
                               AND MAX(IFNULL(`s`.`SUB_PART`, `c`.`CHARACTER_MAXIMUM_LENGTH`) * 4) > 767)
                      ) `x`);

-- 3b. Choques de unicidad: por cada índice único de una tabla pendiente con alguna columna
-- de texto, se agrupa por la tupla ya en la colación objetivo (CONVERT para que valga también
-- sobre columnas utf8). Las filas con algún NULL no cuentan: el índice único las admite.
SET @consultas = (SELECT GROUP_CONCAT(`q`.`consulta` SEPARATOR ' UNION ALL ')
                  FROM (SELECT CONCAT('SELECT ', FIND_IN_SET(`s`.`TABLE_NAME`, @tablas), ' AS o, ''',
                                      `s`.`TABLE_NAME`, '.',
                                      SUBSTRING_INDEX(GROUP_CONCAT(IF(`c`.`COLLATION_NAME` IS NOT NULL, `s`.`COLUMN_NAME`, NULL)
                                                                   ORDER BY `s`.`SEQ_IN_INDEX`), ',', 1),
                                      ' (dup)'' AS b FROM (SELECT 1 FROM `',
                                      `s`.`TABLE_NAME`, '` WHERE ',
                                      GROUP_CONCAT(CONCAT('`', `s`.`COLUMN_NAME`, '` IS NOT NULL')
                                                   ORDER BY `s`.`SEQ_IN_INDEX` SEPARATOR ' AND '),
                                      ' GROUP BY ',
                                      GROUP_CONCAT(IF(`c`.`COLLATION_NAME` IS NULL,
                                                      CONCAT('`', `s`.`COLUMN_NAME`, '`'),
                                                      CONCAT('CONVERT(`', `s`.`COLUMN_NAME`, '` USING utf8mb4) COLLATE utf8mb4_spanish_ci'))
                                                   ORDER BY `s`.`SEQ_IN_INDEX` SEPARATOR ', '),
                                      ' HAVING COUNT(*) > 1 LIMIT 1) q') AS `consulta`
                        FROM `information_schema`.`STATISTICS` `s`
                        JOIN `information_schema`.`COLUMNS` `c`
                          ON `c`.`TABLE_SCHEMA` = `s`.`TABLE_SCHEMA`
                         AND `c`.`TABLE_NAME` = `s`.`TABLE_NAME`
                         AND `c`.`COLUMN_NAME` = `s`.`COLUMN_NAME`
                        WHERE `s`.`TABLE_SCHEMA` = DATABASE()
                          AND `s`.`NON_UNIQUE` = 0
                          AND FIND_IN_SET(`s`.`TABLE_NAME`, @pendientes) > 0
                        GROUP BY `s`.`TABLE_NAME`, `s`.`INDEX_NAME`
                        HAVING SUM(`c`.`COLLATION_NAME` IS NOT NULL) > 0
                       ) `q`);

SET @b_unico = NULL;
SET @sql = IF(@consultas IS NULL, 'DO 0',
              CONCAT('SELECT GROUP_CONCAT(DISTINCT `u`.`b` ORDER BY `u`.`o` SEPARATOR '';'') INTO @b_unico FROM (',
                     @consultas, ') `u`'));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Aborta con un error cuyo texto lleva el informe (ver nota de la migración 012). Los
-- bloqueos de índice van antes que los de unicidad; «primera» es la primera de esa lista.
SET @bloqueos = NULLIF(CONCAT_WS(';', @b_indice, @b_unico), '');
SET @primera = SUBSTRING_INDEX(@bloqueos, ';', 1);
SET @cabecera = CONCAT('016 abortada - ', LENGTH(@bloqueos) - LENGTH(REPLACE(@bloqueos, ';', '')) + 1,
                       ' bloqueos; primera: ');
SET @motivo = SUBSTRING(@primera, LOCATE(' (', @primera));
SET @sql = IF(@bloqueos IS NULL, 'DO 0',
              CONCAT('SELECT 1 FROM `', @cabecera,
                     LEFT(SUBSTRING_INDEX(@primera, ' (', 1),
                          GREATEST(0, 64 - CHAR_LENGTH(@cabecera) - CHAR_LENGTH(@motivo))),
                     @motivo, '`'));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4. Conversión, una tabla por bloque y en el orden de schema.sql. La condición se evalúa al
-- llegar a cada bloque (no se reutiliza @pendientes), así un fallo a medias se retoma
-- reejecutando. CONVERT TO pasaría una columna TEXT a MEDIUMTEXT (el servidor elige el tipo
-- que cabe en utf8mb4), por eso esas columnas se redeclaran TEXT en la misma sentencia,
-- con su nulabilidad original. Los ENUM los convierte CONVERT TO sin tocar sus valores.

-- tb_almacen
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_almacen' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_almacen` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci, MODIFY `descripcion` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_carrito
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_carrito' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_carrito` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_categorias
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_categorias' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_categorias` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_clientes
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_clientes' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_clientes` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_compras
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_compras' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_compras` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_proveedores
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_proveedores' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_proveedores` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_roles
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_roles' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_roles` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_usuarios
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_usuarios' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_usuarios` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci, MODIFY `password_user` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_ventas
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_ventas' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_ventas` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_activity_log
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_activity_log' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_activity_log` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci, MODIFY `datos_anteriores` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL, MODIFY `datos_nuevos` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_ajustes_stock
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_ajustes_stock' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_ajustes_stock` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_devoluciones
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_devoluciones' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_devoluciones` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_devolucion_items
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_devolucion_items' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_devolucion_items` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_metodos_pago
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_metodos_pago' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_metodos_pago` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_pagos
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_pagos' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_pagos` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_permisos
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_permisos' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_permisos` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_rol_permiso
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_rol_permiso' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_rol_permiso` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_pos_reservas
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_pos_reservas' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_pos_reservas` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_intentos_auth
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_intentos_auth' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_intentos_auth` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- tb_sesiones_recordadas
SET @sql = IF(
  EXISTS (SELECT 1 FROM `information_schema`.`TABLES` `t` WHERE `t`.`TABLE_SCHEMA` = DATABASE() AND `t`.`TABLE_NAME` = 'tb_sesiones_recordadas' AND `t`.`TABLE_TYPE` = 'BASE TABLE' AND (`t`.`TABLE_COLLATION` <> @co OR EXISTS (SELECT 1 FROM `information_schema`.`COLUMNS` `c` WHERE `c`.`TABLE_SCHEMA` = `t`.`TABLE_SCHEMA` AND `c`.`TABLE_NAME` = `t`.`TABLE_NAME` AND `c`.`COLLATION_NAME` IS NOT NULL AND `c`.`COLLATION_NAME` <> @co))),
  'ALTER TABLE `tb_sesiones_recordadas` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
