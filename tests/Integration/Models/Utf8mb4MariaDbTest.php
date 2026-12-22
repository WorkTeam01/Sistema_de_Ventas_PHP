<?php

declare(strict_types=1);

namespace Tests\Integration\Models;

use PDOException;
use Tests\Concerns\RefreshMariaDatabase;
use Tests\TestCase;

final class Utf8mb4MariaDbTest extends TestCase
{
    use RefreshMariaDatabase;

    private const CHARSET = 'utf8mb4';
    private const COLLATION = 'utf8mb4_spanish_ci';
    private const MIGRATION = __DIR__ . '/../../../database/migrations/016_utf8mb4.sql';
    private const PREVIOUS_SCHEMA = __DIR__ . '/../../fixtures/schema_1.21.1.sql';

    // Textos de motivo del aborto de la 016: «016 abortada - N bloqueos; primera: tb_x.col (motivo)».
    // El aviso viaja como identificador de una consulta fallida (máximo 64 caracteres), por eso
    // los motivos son cortos.
    private const ABORT_PREFIX = '016 abortada';
    private const REASON_INDEX_SIZE = 'indice';
    private const REASON_UNIQUE_COLLISION = 'dup';
    private const REASON_MISSING_MIGRATIONS = 'aplica primero 011 a 014';

    // Se comparan charset y colación reales, no el nombre: MariaDB/MySQL alias utf8 como utf8mb3.
    public function test_new_schema_has_only_utf8mb4_spanish_ci(): void
    {
        $tables = $this->pdo->query(
            "SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
        )->fetchAll();

        $this->assertNotEmpty($tables);

        $offending = [];
        foreach ($tables as $table) {
            if ($table['TABLE_COLLATION'] !== self::COLLATION) {
                $offending[] = "{$table['TABLE_NAME']} ({$table['TABLE_COLLATION']})";
            }
        }
        $this->assertSame([], $offending, 'Tablas fuera de ' . self::COLLATION);

        // Cubre texto y ENUM: todo lo que tiene colación.
        $columns = $this->pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME, CHARACTER_SET_NAME, COLLATION_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND COLLATION_NAME IS NOT NULL"
        )->fetchAll();

        $this->assertNotEmpty($columns);

        $offending = [];
        foreach ($columns as $column) {
            if ($column['CHARACTER_SET_NAME'] !== self::CHARSET || $column['COLLATION_NAME'] !== self::COLLATION) {
                $offending[] = "{$column['TABLE_NAME']}.{$column['COLUMN_NAME']} ({$column['COLLATION_NAME']})";
            }
        }
        $this->assertSame([], $offending, 'Columnas fuera de ' . self::COLLATION);
    }

    // schema.sql deja la sesión en modo no estricto, donde un carácter no representable se
    // trunca en silencio: por eso se compara el valor leído y no se espera una excepción.
    public function test_four_byte_characters_round_trip(): void
    {
        $emoji = "Café 😀 ñandú 🍺";

        $modes = [
            'no estricto' => '',
            'estricto' => 'STRICT_ALL_TABLES',
        ];

        foreach ($modes as $label => $sqlMode) {
            $this->pdo->exec("SET SESSION sql_mode = '{$sqlMode}'");
            $this->pdo->exec('DELETE FROM tb_categorias');
            $this->pdo->exec('DELETE FROM tb_clientes');
            $this->pdo->exec('DELETE FROM tb_proveedores');

            $this->pdo->prepare('INSERT INTO tb_categorias (nombre_categoria) VALUES (?)')
                ->execute([$emoji]);
            $this->pdo->prepare(
                'INSERT INTO tb_clientes (nombre_cliente, nit_ci_cliente, celular_cliente, email_cliente)
                 VALUES (?, ?, ?, ?)'
            )->execute([$emoji, '123', '70000000', 'emoji@test.com']);
            $this->pdo->prepare(
                'INSERT INTO tb_proveedores (nombre_proveedor, celular, empresa, direccion)
                 VALUES (?, ?, ?, ?)'
            )->execute([$emoji, '70000000', $emoji, $emoji]);

            $this->assertSame(
                $emoji,
                $this->pdo->query('SELECT nombre_categoria FROM tb_categorias')->fetchColumn(),
                "tb_categorias en modo {$label}"
            );
            $this->assertSame(
                $emoji,
                $this->pdo->query('SELECT nombre_cliente FROM tb_clientes')->fetchColumn(),
                "tb_clientes en modo {$label}"
            );
            $this->assertSame(
                [$emoji, $emoji, $emoji],
                array_values($this->pdo->query('SELECT nombre_proveedor, empresa, direccion FROM tb_proveedores')->fetch()),
                "tb_proveedores en modo {$label}"
            );
        }
    }

    public function test_migration_aborts_on_an_index_that_does_not_fit(): void
    {
        $this->installPreviousSchema();
        // Con COMPACT cada columna indexada admite 767 bytes y varchar(255) en utf8mb4 ocupa 1020.
        $this->pdo->exec('ALTER TABLE tb_clientes ROW_FORMAT=COMPACT');
        $before = $this->tableCollations();

        $this->assertMigrationAborts(self::REASON_INDEX_SIZE, 'tb_clientes');

        $this->assertSame($before, $this->tableCollations());
    }

    // Medido en MariaDB 10.4: 'ß' y 'ss' son distintos en utf8mb4_general_ci e iguales en
    // utf8mb4_spanish_ci. tb_metodos_pago (colación general) tiene UNIQUE sobre `nombre`.
    public function test_migration_aborts_when_a_unique_value_would_collide(): void
    {
        $this->installPreviousSchema();
        $this->pdo->exec("INSERT INTO tb_metodos_pago (nombre, tipo) VALUES ('ß', 'efectivo'), ('ss', 'no_efectivo')");
        $before = $this->tableCollations();

        $this->assertMigrationAborts(self::REASON_UNIQUE_COLLISION, 'tb_metodos_pago');

        $this->assertSame($before, $this->tableCollations());
        $this->assertSame('2', (string)$this->pdo->query('SELECT COUNT(*) FROM tb_metodos_pago')->fetchColumn());
    }

    // Medido en MariaDB 10.4: 'Ñandú' = 'Nandu' en utf8mb4_general_ci y unicode_ci, pero no en
    // utf8mb4_spanish_ci; con otra colación destino el UNIQUE de email cambiaría de significado.
    public function test_unique_indexes_keep_their_meaning(): void
    {
        $this->installPreviousSchema();
        $this->pdo->exec('SET NAMES utf8mb4');

        $insertClient = $this->pdo->prepare(
            'INSERT INTO tb_clientes (nombre_cliente, nit_ci_cliente, celular_cliente, email_cliente) VALUES (?, ?, ?, ?)'
        );
        $insertClient->execute(['Cliente A', '1001', '70000001', 'Ñandú']);
        $insertClient->execute(['Cliente B', '1002', '70000002', 'Nandu']);
        // Con colación general 'Ñandú' y 'Nandu' ya chocarían: el valor previo es distinto a propósito.
        $this->pdo->exec("INSERT INTO tb_metodos_pago (nombre, tipo) VALUES ('Efectivo2', 'efectivo')");

        $this->pdo->exec($this->migrationSql());

        $this->assertSame([], $this->objectsOutsideTargetCollation());
        $this->assertSame(
            '1',
            (string)$this->pdo->query("SELECT COUNT(*) FROM tb_metodos_pago WHERE nombre = 'Efectivo2'")->fetchColumn(),
            'Los datos previos de tb_metodos_pago deben sobrevivir'
        );

        try {
            $insertClient->execute(['Cliente C', '1003', '70000003', 'ÑANDÚ']);
            $this->fail('Una diferencia solo de mayúsculas debía chocar con el UNIQUE de email_cliente');
        } catch (PDOException $e) {
            $this->assertSame('23000', $e->getCode());
        }
        $this->assertSame(
            '2',
            (string)$this->pdo->query('SELECT COUNT(*) FROM tb_clientes')->fetchColumn(),
            'Ñandú y Nandu siguen siendo dos valores distintos'
        );

        $insertMethod = $this->pdo->prepare('INSERT INTO tb_metodos_pago (nombre, tipo) VALUES (?, ?)');
        $insertMethod->execute(['Ñandú', 'no_efectivo']);
        $insertMethod->execute(['Nandu', 'no_efectivo']);
        $this->assertSame(
            '2',
            (string)$this->pdo->query("SELECT COUNT(*) FROM tb_metodos_pago WHERE nombre IN ('Ñandú', 'Nandu')")->fetchColumn()
        );
    }

    public function test_migration_aborts_without_previous_migrations(): void
    {
        $this->installPreviousSchema();
        $this->pdo->exec('DROP TABLE tb_pos_reservas');
        $before = $this->tableCollations();

        $this->assertMigrationAborts(self::REASON_MISSING_MIGRATIONS);

        $this->assertSame($before, $this->tableCollations());
    }

    public function test_unique_collision_notice_names_table_and_column(): void
    {
        $this->installPreviousSchema();
        $this->pdo->exec("INSERT INTO tb_metodos_pago (nombre, tipo) VALUES ('ß', 'efectivo'), ('ss', 'no_efectivo')");

        $this->assertSame(
            '016 abortada - 1 bloqueos; primera: tb_metodos_pago.nombre (dup)',
            $this->abortNotice()
        );
    }

    // El aviso es el nombre de una tabla inexistente y MySQL/MariaDB limitan los identificadores
    // a 64 caracteres: se mide con cada tabla.columna única del esquema como primera del informe.
    public function test_abort_notices_fit_in_an_identifier(): void
    {
        $targets = $this->uniqueTextColumns();

        $notices = [];

        $this->installPreviousSchema();
        $this->pdo->exec('ALTER TABLE tb_clientes ROW_FORMAT=COMPACT');
        $notices['indice largo'] = $this->abortNotice();

        $this->installPreviousSchema();
        $this->pdo->exec('DROP TABLE tb_pos_reservas');
        $notices['migraciones previas'] = $this->abortNotice();

        foreach ($targets as [$table, $column]) {
            $this->installPreviousSchema();
            if (!$this->insertCollidingRows($table, $column)) {
                continue;
            }
            $notices["choque {$table}.{$column}"] = $this->abortNotice();
        }

        // Solo choca lo que hoy no tiene colación spanish: 'ß' y 'ss' ya son iguales en las demás.
        $this->assertArrayHasKey('choque tb_metodos_pago.nombre', $notices);

        $longest = 0;
        foreach ($notices as $label => $notice) {
            $length = mb_strlen($notice);
            $longest = max($longest, $length);
            $this->assertLessThanOrEqual(64, $length, "{$label}: «{$notice}» ({$length})");
        }
        $this->assertGreaterThan(0, $longest);
    }

    public function test_migration_converts_a_fresh_previous_version_schema(): void
    {
        $this->installPreviousSchema();
        $this->seedAccentedData();

        $tables = array_keys($this->tableCollations());
        $this->assertCount(20, $tables);

        $before = [
            'counts' => $this->rowCounts($tables),
            'hashes' => $this->rowHashes($tables),
            'structure' => $this->structureWithoutCollation(),
            'indexes' => $this->indexSignatures(),
            'foreignKeys' => $this->foreignKeySignatures(),
        ];
        $this->assertSame(
            ['tb_activity_log.datos_anteriores', 'tb_activity_log.datos_nuevos', 'tb_almacen.descripcion', 'tb_usuarios.password_user'],
            $this->textColumns(),
            'La base previa debe tener las 4 columnas TEXT'
        );

        $this->pdo->exec($this->migrationSql());

        $this->assertSame($before['counts'], $this->rowCounts($tables), 'Conteo de filas');
        $this->assertSame($before['hashes'], $this->rowHashes($tables), 'Hash de datos');
        $this->assertSame($before['structure'], $this->structureWithoutCollation(), 'Tipos, nulabilidad y valores por defecto');
        $this->assertSame($before['indexes'], $this->indexSignatures(), 'Índices');
        $this->assertSame($before['foreignKeys'], $this->foreignKeySignatures(), 'Claves foráneas');
        $this->assertSame(
            ['tb_activity_log.datos_anteriores', 'tb_activity_log.datos_nuevos', 'tb_almacen.descripcion', 'tb_usuarios.password_user'],
            $this->textColumns(),
            'TEXT debe seguir siendo TEXT'
        );
        $this->assertSame([], $this->objectsOutsideTargetCollation());
    }

    public function test_migrated_and_fresh_schemas_have_the_same_columns(): void
    {
        $fresh = $this->columnsWithCollation();
        $freshTables = $this->tableCollations();

        $this->installPreviousSchema();
        $this->pdo->exec($this->migrationSql());

        $this->assertSame(array_keys($freshTables), array_keys($this->tableCollations()), 'Mismas tablas');
        $this->assertSame($freshTables, $this->tableCollations(), 'Colación de cada tabla');
        $this->assertSame($fresh, $this->columnsWithCollation(), 'Columnas con tipo, juego de caracteres y colación');
    }

    public function test_migration_is_rerunnable(): void
    {
        $this->installPreviousSchema();
        $this->seedAccentedData();
        $tables = array_keys($this->tableCollations());

        $this->pdo->exec($this->migrationSql());
        $afterFirstRun = $this->storageSnapshot($tables);
        $createdAt = $this->tableCreationTimes();

        // CREATE_TIME tiene resolución de segundos: sin la pausa, una reescritura pasaría inadvertida.
        sleep(1);
        $this->pdo->exec($this->migrationSql());

        $this->assertSame($afterFirstRun, $this->storageSnapshot($tables), 'Estado de information_schema y datos');
        $this->assertSame($createdAt, $this->tableCreationTimes(), 'Ninguna tabla debe reescribirse en la segunda ejecución');
        $this->assertSame([], $this->objectsOutsideTargetCollation());
    }

    public function test_migration_resumes_a_partial_run(): void
    {
        $this->installPreviousSchema();
        $this->seedAccentedData();
        $tables = array_keys($this->tableCollations());
        $dataBefore = ['counts' => $this->rowCounts($tables), 'hashes' => $this->rowHashes($tables)];

        $this->pdo->exec('ALTER TABLE tb_ventas CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci');

        $collations = $this->tableCollations();
        $this->assertSame(self::COLLATION, $collations['tb_ventas']);
        // MariaDB 10.6+ informa el alias `utf8` como `utf8mb3`.
        $this->assertSame('utf8_spanish_ci', str_replace('utf8mb3_', 'utf8_', $collations['tb_clientes']));
        $convertedAt = $this->tableCreationTimes()['tb_ventas'];

        sleep(1);
        $this->pdo->exec($this->migrationSql());

        $this->assertSame([], $this->objectsOutsideTargetCollation());
        $this->assertSame(
            $convertedAt,
            $this->tableCreationTimes()['tb_ventas'],
            'La tabla ya convertida no debe reescribirse'
        );
        $this->assertSame($dataBefore['counts'], $this->rowCounts($tables), 'Conteo de filas');
        $this->assertSame($dataBefore['hashes'], $this->rowHashes($tables), 'Hash de datos');
    }

    private function seedAccentedData(): void
    {
        $this->pdo->exec('SET NAMES utf8mb4');
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $this->pdo->exec("SET SESSION sql_mode = ''");

        $rows = [
            "INSERT INTO tb_roles (id_rol, rol) VALUES (1, 'Administración')",
            "INSERT INTO tb_usuarios (id_usuario, nombres, email, password_user, id_rol)
             VALUES (1, 'Andrés Núñez', 'andres@test.com', '\$2y\$10\$Ñandú.café', 1)",
            "INSERT INTO tb_categorias (id_categoria, nombre_categoria) VALUES (1, 'Café y té')",
            "INSERT INTO tb_clientes (id_cliente, nombre_cliente, nit_ci_cliente, celular_cliente, email_cliente)
             VALUES (1, 'Ñandú Pérez', '123456', '70000000', 'nandu@test.com')",
            "INSERT INTO tb_proveedores (id_proveedor, nombre_proveedor, celular, empresa, direccion)
             VALUES (1, 'José Peña', '71111111', 'Cafetería Ñoño', 'Av. Cañoto 123')",
            "INSERT INTO tb_almacen (id_producto, codigo, nombre, descripcion, stock, precio_compra, precio_venta, fecha_ingreso, id_usuario, id_categoria)
             VALUES (1, 'CAF-001', 'Café molido', 'Café de la sierra, tostado a mano ñandú', 10, 5.50, 8.00, '2026-01-15', 1, 1)",
            "INSERT INTO tb_ventas (id_venta, nro_venta, id_cliente, id_usuario, total_pagado) VALUES (1, 1, 1, 1, 16.00)",
            "INSERT INTO tb_carrito (id_carrito, nro_venta, id_producto, cantidad, precio_unitario) VALUES (1, 1, 1, 2, 8.00)",
            "INSERT INTO tb_compras (id_compra, id_producto, nro_compra, fecha_compra, id_proveedor, comprobante, id_usuario, precio_compra, cantidad)
             VALUES (1, 1, 1, '2026-01-10', 1, 'Factura Nº 1', 1, 5.50, 20)",
            "INSERT INTO tb_activity_log (id_log, id_usuario, usuario_nombre, accion, entidad, entidad_id, descripcion, datos_anteriores, datos_nuevos, ip_address)
             VALUES (1, 1, 'Andrés Núñez', 'update', 'product', 1, 'Cambio de precio del café', '{\"nombre\":\"Café\"}', '{\"nombre\":\"Café molido ñandú\"}', '127.0.0.1')",
            "INSERT INTO tb_ajustes_stock (id_ajuste, id_producto, tipo, cantidad, stock_anterior, stock_posterior, motivo, id_usuario, usuario_nombre)
             VALUES (1, 1, 'entrada', 5, 5, 10, 'Reposición de año', 1, 'Andrés Núñez')",
            "INSERT INTO tb_devoluciones (id_devolucion, nro_devolucion, id_venta, id_usuario, motivo, monto, token_formulario)
             VALUES (1, 1, 1, 1, 'Envase dañado, devolución parcial', 8.00, 'abcdefabcdefabcdefabcdefabcdefab')",
            "INSERT INTO tb_devolucion_items (id_detalle, id_devolucion, id_producto, cantidad, precio_unitario) VALUES (1, 1, 1, 1, 8.00)",
            "INSERT INTO tb_metodos_pago (id_metodo_pago, nombre, tipo) VALUES (1, 'Efectivo', 'efectivo'), (2, 'Transferencia QR', 'no_efectivo')",
            "INSERT INTO tb_pagos (id_pago, id_venta, id_metodo_pago, monto) VALUES (1, 1, 1, 16.00)",
            "INSERT INTO tb_permisos (id_permiso, clave, descripcion, modulo) VALUES (1, 'view_sales', 'Ver ventas del día', 'ventas')",
            "INSERT INTO tb_rol_permiso (id_rol, id_permiso) VALUES (1, 1)",
            "INSERT INTO tb_pos_reservas (id_reserva, id_usuario) VALUES (1, 1)",
            "INSERT INTO tb_intentos_auth (id_intento, tipo, ip, correo, id_usuario) VALUES (1, 'login', '127.0.0.1', 'andrés@test.com', 1)",
            "INSERT INTO tb_sesiones_recordadas (id_sesion, id_usuario, selector, token_hash, fyh_expira, ip, user_agent)
             VALUES (1, 1, 'abcdefabcdefabcdefabcdef', '" . str_repeat('a', 64) . "', '2027-01-01 00:00:00', '127.0.0.1', 'Navegador Ñ')",
        ];

        foreach ($rows as $sql) {
            $this->pdo->exec($sql);
        }
    }

    /**
     * @param list<string> $tables
     * @return array<string, int>
     */
    private function rowCounts(array $tables): array
    {
        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = (int)$this->pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        }

        return $counts;
    }

    // El hash se calcula en PHP sobre los valores leídos (no con CHECKSUM TABLE, que depende de la colación).
    /**
     * @param list<string> $tables
     * @return array<string, string>
     */
    private function rowHashes(array $tables): array
    {
        $this->pdo->exec('SET NAMES utf8mb4');
        $hashes = [];
        foreach ($tables as $table) {
            $rows = $this->pdo->query("SELECT * FROM `{$table}` ORDER BY 1, 2")->fetchAll(\PDO::FETCH_NUM);
            $hashes[$table] = md5(json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }

        return $hashes;
    }

    // Se excluyen charset y colación: son justo lo que cambia la migración.
    /** @return array<string, array<string, string>> */
    private function structureWithoutCollation(): array
    {
        $rows = $this->pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
             FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
             ORDER BY TABLE_NAME, ORDINAL_POSITION"
        )->fetchAll();

        $structure = [];
        foreach ($rows as $row) {
            $structure["{$row['TABLE_NAME']}.{$row['COLUMN_NAME']}"] = [
                'position' => (string)$row['ORDINAL_POSITION'],
                'type' => (string)$row['COLUMN_TYPE'],
                'nullable' => (string)$row['IS_NULLABLE'],
                'default' => (string)$row['COLUMN_DEFAULT'],
                'extra' => (string)$row['EXTRA'],
            ];
        }

        return $structure;
    }

    /** @return array<string, string> */
    private function indexSignatures(): array
    {
        $rows = $this->pdo->query(
            "SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE,
                    GROUP_CONCAT(CONCAT(COLUMN_NAME, ':', IFNULL(SUB_PART, '')) ORDER BY SEQ_IN_INDEX) AS cols
             FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
             GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE ORDER BY TABLE_NAME, INDEX_NAME"
        )->fetchAll();

        $signatures = [];
        foreach ($rows as $row) {
            $signatures["{$row['TABLE_NAME']}.{$row['INDEX_NAME']}"] = "unique=" . (1 - (int)$row['NON_UNIQUE']) . " {$row['cols']}";
        }

        return $signatures;
    }

    /** @return array<string, string> */
    private function foreignKeySignatures(): array
    {
        $rows = $this->pdo->query(
            "SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, r.UPDATE_RULE, r.DELETE_RULE, k.REFERENCED_TABLE_NAME,
                    GROUP_CONCAT(CONCAT(k.COLUMN_NAME, '>', k.REFERENCED_COLUMN_NAME) ORDER BY k.ORDINAL_POSITION) AS cols
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.TABLE_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME
             WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL
             GROUP BY k.TABLE_NAME, k.CONSTRAINT_NAME, r.UPDATE_RULE, r.DELETE_RULE, k.REFERENCED_TABLE_NAME
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME"
        )->fetchAll();

        $signatures = [];
        foreach ($rows as $row) {
            $signatures["{$row['TABLE_NAME']}.{$row['CONSTRAINT_NAME']}"] =
                "{$row['cols']} -> {$row['REFERENCED_TABLE_NAME']} update={$row['UPDATE_RULE']} delete={$row['DELETE_RULE']}";
        }

        return $signatures;
    }

    /** @return list<string> columnas cuyo tipo es exactamente TEXT */
    private function textColumns(): array
    {
        return $this->pdo->query(
            "SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE = 'text' AND COLUMN_TYPE = 'text'
             ORDER BY TABLE_NAME, COLUMN_NAME"
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** @return array<string, array<string, ?string>> */
    private function columnsWithCollation(): array
    {
        $rows = $this->pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, CHARACTER_SET_NAME, COLLATION_NAME
             FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
             ORDER BY TABLE_NAME, ORDINAL_POSITION"
        )->fetchAll();

        $columns = [];
        foreach ($rows as $row) {
            $columns["{$row['TABLE_NAME']}.{$row['COLUMN_NAME']}"] = [
                'type' => $row['COLUMN_TYPE'],
                'charset' => $row['CHARACTER_SET_NAME'],
                'collation' => $row['COLLATION_NAME'],
            ];
        }

        return $columns;
    }

    /** @return list<string> tablas y columnas que no están en utf8mb4_spanish_ci */
    private function objectsOutsideTargetCollation(): array
    {
        $offending = [];
        foreach ($this->tableCollations() as $table => $collation) {
            if ($collation !== self::COLLATION) {
                $offending[] = "{$table} ({$collation})";
            }
        }
        foreach ($this->columnsWithCollation() as $name => $column) {
            if ($column['collation'] !== null
                && ($column['charset'] !== self::CHARSET || $column['collation'] !== self::COLLATION)) {
                $offending[] = "{$name} ({$column['collation']})";
            }
        }

        return $offending;
    }

    private function installPreviousSchema(): void
    {
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($this->pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN) as $table) {
            $this->pdo->exec("DROP TABLE `{$table}`");
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $this->pdo->exec(file_get_contents(self::PREVIOUS_SCHEMA));
    }

    private function migrationSql(): string
    {
        $path = realpath(self::MIGRATION);
        if ($path === false) {
            $this->fail('Falta database/migrations/016_utf8mb4.sql');
        }

        return file_get_contents($path);
    }

    /** @return array<string, ?string> tabla => CREATE_TIME (cambia cuando ALTER reconstruye la tabla) */
    private function tableCreationTimes(): array
    {
        return $this->pdo->query(
            "SELECT TABLE_NAME, CREATE_TIME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    /**
     * @param list<string> $tables
     * @return array<string, mixed>
     */
    private function storageSnapshot(array $tables): array
    {
        return [
            'tables' => $this->pdo->query(
                "SELECT TABLE_NAME, TABLE_COLLATION, ROW_FORMAT, ENGINE FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"
            )->fetchAll(),
            'columns' => $this->columnsWithCollation(),
            'structure' => $this->structureWithoutCollation(),
            'indexes' => $this->indexSignatures(),
            'foreignKeys' => $this->foreignKeySignatures(),
            'counts' => $this->rowCounts($tables),
            'hashes' => $this->rowHashes($tables),
        ];
    }

    /** @return array<string, string> tabla => TABLE_COLLATION */
    private function tableCollations(): array
    {
        return $this->pdo->query(
            "SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    private function assertMigrationAborts(string $reason, ?string $firstTable = null): void
    {
        $notice = $this->abortNotice();

        $this->assertStringContainsString($reason, $notice);
        if ($firstTable !== null) {
            $this->assertStringContainsString($firstTable, $notice);
        }
    }

    /** Ejecuta la 016, exige que aborte y devuelve el aviso tal como llega al operador. */
    private function abortNotice(): string
    {
        try {
            $this->pdo->exec($this->migrationSql());
        } catch (PDOException $e) {
            // 1146 («Table 'bd.aviso' doesn't exist») o, si el aviso excede el límite, 1103 («Incorrect table name 'aviso'»).
            $this->assertSame(
                1,
                preg_match("/(?:Table '[^.']*\\.|Incorrect table name ')(" . self::ABORT_PREFIX . ".*?)'(?: doesn't exist)?$/s", $e->getMessage(), $m),
                $e->getMessage()
            );

            return $m[1];
        }

        $this->fail('La migración debía abortar');
    }

    /** @return list<array{string, string}> tabla y primera columna de texto de cada índice único con texto */
    private function uniqueTextColumns(): array
    {
        return array_map('array_values', $this->pdo->query(
            "SELECT s.TABLE_NAME, SUBSTRING_INDEX(GROUP_CONCAT(IF(c.COLLATION_NAME IS NOT NULL, s.COLUMN_NAME, NULL)
                    ORDER BY s.SEQ_IN_INDEX), ',', 1) AS col
             FROM information_schema.STATISTICS s
             JOIN information_schema.COLUMNS c ON c.TABLE_SCHEMA = s.TABLE_SCHEMA
              AND c.TABLE_NAME = s.TABLE_NAME AND c.COLUMN_NAME = s.COLUMN_NAME
             WHERE s.TABLE_SCHEMA = DATABASE() AND s.NON_UNIQUE = 0
             GROUP BY s.TABLE_NAME, s.INDEX_NAME
             HAVING SUM(c.COLLATION_NAME IS NOT NULL) > 0
             ORDER BY s.TABLE_NAME, col"
        )->fetchAll());
    }

    /** Dos filas que chocan en `$column` bajo utf8mb4_spanish_ci y no en los demás índices únicos; false si la colación actual ya las distingue como iguales. */
    private function insertCollidingRows(string $table, string $column): bool
    {
        $others = $this->pdo->query(
            "SELECT DISTINCT COLUMN_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}' AND NON_UNIQUE = 0
               AND COLUMN_NAME <> '{$column}'"
        )->fetchAll(\PDO::FETCH_COLUMN);

        $columns = array_merge([$column], $others);
        $quoted = implode(', ', array_map(static fn (string $c): string => "`{$c}`", $columns));
        $rows = [];
        foreach (['ß', 'ss'] as $i => $value) {
            $values = ["'{$value}'"];
            foreach ($others as $_) {
                $values[] = "'" . ($i + 1) . "'";
            }
            $rows[] = '(' . implode(', ', $values) . ')';
        }

        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $this->pdo->exec("INSERT INTO `{$table}` ({$quoted}) VALUES " . implode(', ', $rows));

            return true;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return false;
        } finally {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
