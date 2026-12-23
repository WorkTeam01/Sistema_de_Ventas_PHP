<?php

declare(strict_types=1);

/**
 * Datos de demostración: un minimarket boliviano con 6 meses de historial hasta hoy.
 *
 *   php database/seed_demo.php           carga (reemplaza una carga anterior)
 *   php database/seed_demo.php --clean   quita solo lo que cargó este script
 *
 * Solo para desarrollo local. Cuenta lo que ya existe antes de borrar y no toca
 * filas ajenas: lo propio se reconoce por el prefijo `DM-` en el código de producto
 * y por el dominio `@demo.local` en usuarios, clientes y proveedores.
 */

use App\Core\Config;
use App\Core\Database;
use App\Models\User;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';

const DEMO_PRODUCT_PREFIX = 'DM-';
const DEMO_EMAIL_DOMAIN = '@demo.local';
const DEMO_PASSWORD = 'demo1234';
const DEMO_SEED = 20261201;

/** Falla con un mensaje claro y código de salida 1. */
function abort(string $message): never
{
    fwrite(STDERR, "seed_demo: $message\n");
    exit(1);
}

/**
 * La carga solo corre en una máquina de desarrollo: un `APP_ENV` de producción o una
 * `APP_URL` que no apunta a esta máquina la bloquean.
 */
function assertLocalEnvironment(): void
{
    $env = strtolower((string) Config::get('APP_ENV', ''));
    if (in_array($env, ['production', 'prod', 'staging'], true)) {
        abort("APP_ENV=$env: este seeder solo corre en desarrollo local.");
    }

    $host = (string) parse_url((string) Config::get('APP_URL', ''), PHP_URL_HOST);
    if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        abort("APP_URL apunta a '$host', que no es esta máquina: no se carga nada.");
    }
}

/** @return array<string,int> id_rol por nombre de rol */
function roleIds(PDO $pdo): array
{
    $ids = [];
    foreach ($pdo->query('SELECT id_rol, rol FROM tb_roles') as $row) {
        $ids[(string) $row['rol']] = (int) $row['id_rol'];
    }
    foreach (['Administrador', 'Vendedor'] as $needed) {
        if (!isset($ids[$needed])) {
            abort("falta el rol '$needed': importa primero database/schema.sql y un seeder base.");
        }
    }

    return $ids;
}

/** @return array<string,int> id_metodo_pago por nombre */
function paymentMethodIds(PDO $pdo): array
{
    $ids = [];
    foreach ($pdo->query('SELECT id_metodo_pago, nombre FROM tb_metodos_pago WHERE activo = 1') as $row) {
        $ids[(string) $row['nombre']] = (int) $row['id_metodo_pago'];
    }
    foreach (['Efectivo', 'QR', 'Tarjeta', 'Transferencia bancaria'] as $needed) {
        if (!isset($ids[$needed])) {
            abort("falta el método de pago activo '$needed'.");
        }
    }

    return $ids;
}

/** Cuenta lo que quitaría la limpieza, para mostrarlo antes de borrar. */
function countDemoRows(PDO $pdo): array
{
    $users = demoUserIds($pdo);
    $in = $users ? implode(',', $users) : '0';

    return [
        'usuarios' => count($users),
        'productos' => (int) $pdo->query("SELECT COUNT(*) FROM tb_almacen WHERE codigo LIKE 'DM-%'")->fetchColumn(),
        'ventas' => (int) $pdo->query("SELECT COUNT(*) FROM tb_ventas WHERE id_usuario IN ($in)")->fetchColumn(),
        'compras' => (int) $pdo->query("SELECT COUNT(*) FROM tb_compras WHERE id_usuario IN ($in)")->fetchColumn(),
        'clientes' => (int) $pdo->query("SELECT COUNT(*) FROM tb_clientes WHERE email_cliente LIKE '%@demo.local'")->fetchColumn(),
        'proveedores' => (int) $pdo->query("SELECT COUNT(*) FROM tb_proveedores WHERE email LIKE '%@demo.local'")->fetchColumn(),
    ];
}

/** @return int[] */
function demoUserIds(PDO $pdo): array
{
    return array_map('intval', $pdo->query("SELECT id_usuario FROM tb_usuarios WHERE email LIKE '%@demo.local'")->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Las reservas del POS sobreviven a la limpieza (su secuencia no debe retroceder), así que dejan de apuntar
 * a los usuarios demo: con `NULL` si la columna lo admite y, en una base sin la migración 011, con el primer
 * usuario que no es demo.
 */
function releaseReservationsOf(PDO $pdo, string $demoUserIds): void
{
    $nullable = $pdo->query(
        "SELECT IS_NULLABLE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_pos_reservas' AND COLUMN_NAME = 'id_usuario'"
    )->fetchColumn() === 'YES';

    if ($nullable) {
        $pdo->exec("UPDATE tb_pos_reservas SET id_usuario = NULL WHERE id_usuario IN ($demoUserIds)");

        return;
    }

    $fallback = $pdo->query("SELECT MIN(id_usuario) FROM tb_usuarios WHERE email NOT LIKE '%@demo.local'")->fetchColumn();
    if ($fallback === false || $fallback === null) {
        abort('no hay otro usuario al que pasar las reservas del POS; crea uno antes de limpiar.');
    }
    $pdo->exec("UPDATE tb_pos_reservas SET id_usuario = " . (int) $fallback . " WHERE id_usuario IN ($demoUserIds)");
}

/** Borra solo lo propio, de hijo a padre. Las reservas del POS no se borran: su secuencia no debe retroceder. */
function cleanDemo(PDO $pdo): void
{
    $users = demoUserIds($pdo);
    $in = $users ? implode(',', $users) : '0';

    $saleIds = $pdo->query("SELECT id_venta FROM tb_ventas WHERE id_usuario IN ($in)")->fetchAll(PDO::FETCH_COLUMN);
    $saleList = $saleIds ? implode(',', array_map('intval', $saleIds)) : '0';
    $nros = $pdo->query("SELECT nro_venta FROM tb_ventas WHERE id_usuario IN ($in)")->fetchAll(PDO::FETCH_COLUMN);
    $nroList = $nros ? implode(',', array_map('intval', $nros)) : '0';

    $pdo->exec("DELETE FROM tb_devolucion_items WHERE id_devolucion IN (SELECT id_devolucion FROM tb_devoluciones WHERE id_venta IN ($saleList))");
    $pdo->exec("DELETE FROM tb_devoluciones WHERE id_venta IN ($saleList)");
    $pdo->exec("DELETE FROM tb_pagos WHERE id_venta IN ($saleList)");
    $pdo->exec("DELETE FROM tb_carrito WHERE nro_venta IN ($nroList)");
    $pdo->exec("DELETE FROM tb_ventas WHERE id_venta IN ($saleList)");
    $pdo->exec("DELETE FROM tb_compras WHERE id_usuario IN ($in)");
    $pdo->exec("DELETE FROM tb_ajustes_stock WHERE id_producto IN (SELECT id_producto FROM tb_almacen WHERE codigo LIKE 'DM-%')");
    $pdo->exec("DELETE FROM tb_almacen WHERE codigo LIKE 'DM-%'");
    $pdo->exec("DELETE FROM tb_clientes WHERE email_cliente LIKE '%@demo.local'");
    $pdo->exec("DELETE FROM tb_proveedores WHERE email LIKE '%@demo.local'");
    releaseReservationsOf($pdo, $in);
    $pdo->exec("DELETE FROM tb_usuarios WHERE email LIKE '%@demo.local'");

    // Una categoría propia queda huérfana al borrar sus productos; una ajena con el mismo nombre sigue en uso.
    $names = array_column(catalog()['categories'], 'name');
    $marks = implode(',', array_fill(0, count($names), '?'));
    $stmt = $pdo->prepare(
        "DELETE FROM tb_categorias WHERE nombre_categoria IN ($marks)
         AND id_categoria NOT IN (SELECT DISTINCT id_categoria FROM tb_almacen)"
    );
    $stmt->execute($names);
}

/**
 * Catálogo de un minimarket. Precios y costos en bolivianos; `weight` es la popularidad
 * relativa; `low` deja el producto por debajo de su mínimo al día de hoy.
 */
function catalog(): array
{
    return [
        'categories' => [
            ['key' => 'aba', 'name' => 'Abarrotes'],
            ['key' => 'beb', 'name' => 'Bebidas'],
            ['key' => 'snk', 'name' => 'Snacks y dulces'],
            ['key' => 'lim', 'name' => 'Limpieza'],
            ['key' => 'cui', 'name' => 'Cuidado personal'],
        ],
        'suppliers' => [
            ['key' => 'abarrotes', 'name' => 'Marcelo Quispe', 'company' => 'Distribuidora Andina', 'phone' => '77123401', 'address' => 'Av. Grigotá 1450, Santa Cruz', 'cats' => ['aba', 'snk']],
            ['key' => 'bebidas', 'name' => 'Rosa Mamani', 'company' => 'Bebidas del Oriente', 'phone' => '77123402', 'address' => 'Av. Cristo Redentor 3200, Santa Cruz', 'cats' => ['beb']],
            ['key' => 'limpieza', 'name' => 'Daniel Rojas', 'company' => 'Importadora Rojas', 'phone' => '77123403', 'address' => 'Calle Los Pinos 80, Santa Cruz', 'cats' => ['lim', 'cui']],
        ],
        'products' => [
            // code, name, category, cost, price, weight, min, low
            ['ABA-001', 'Arroz 1 kg', 'aba', 7.80, 9.50, 10, 30, false],
            ['ABA-002', 'Azúcar 1 kg', 'aba', 6.50, 8.00, 9, 30, false],
            ['ABA-003', 'Aceite vegetal 1 L', 'aba', 11.50, 14.00, 8, 24, true],
            ['ABA-004', 'Fideo spaghetti 400 g', 'aba', 4.70, 6.00, 7, 24, false],
            ['ABA-005', 'Harina de trigo 1 kg', 'aba', 6.00, 7.50, 5, 20, false],
            ['ABA-006', 'Sal yodada 1 kg', 'aba', 2.50, 3.50, 4, 20, false],
            ['ABA-007', 'Atún en lata 170 g', 'aba', 8.80, 11.00, 3, 12, true],
            ['ABA-008', 'Lenteja 500 g', 'aba', 7.20, 9.00, 2, 12, false],
            ['BEB-001', 'Gaseosa cola 2 L', 'beb', 9.80, 12.00, 10, 24, true],
            ['BEB-002', 'Gaseosa 500 ml', 'beb', 3.80, 5.00, 9, 36, false],
            ['BEB-003', 'Agua mineral 2 L', 'beb', 4.50, 6.00, 6, 24, false],
            ['BEB-004', 'Jugo de naranja 1 L', 'beb', 8.00, 10.00, 4, 12, false],
            ['SNK-001', 'Galletas de agua', 'snk', 3.40, 4.50, 8, 30, false],
            ['SNK-002', 'Galletas rellenas', 'snk', 4.20, 5.50, 7, 30, false],
            ['SNK-003', 'Papas fritas 100 g', 'snk', 6.20, 8.00, 5, 18, false],
            ['SNK-004', 'Chocolate en barra', 'snk', 4.50, 6.00, 5, 18, false],
            ['LIM-001', 'Detergente en polvo 1 kg', 'lim', 14.50, 18.00, 5, 15, true],
            ['LIM-002', 'Lavandina 1 L', 'lim', 5.20, 7.00, 4, 15, false],
            ['LIM-003', 'Jabón de lavar (barra)', 'lim', 3.00, 4.00, 4, 20, false],
            ['LIM-004', 'Papel higiénico x4', 'lim', 9.50, 12.00, 5, 15, true],
            ['CUI-001', 'Jabón de tocador', 'cui', 2.60, 3.50, 4, 20, false],
            ['CUI-002', 'Pasta dental 90 g', 'cui', 9.20, 12.00, 3, 12, true],
        ],
        'clients' => [
            ['Carmen Justiniano', '4821735', '70112233'], ['Luis Vaca', '5310468', '70112234'],
            ['Tienda "La Esperanza"', '1012345021', '70112235'], ['Rosa Cuéllar', '6129044', '70112236'],
            ['Mario Suárez', '3987120', '70112237'], ['Elena Parada', '7204518', '70112238'],
            ['Restaurante El Fogón', '1023456022', '70112239'], ['Jorge Antelo', '4455871', '70112240'],
            ['Silvia Roca', '5873301', '70112241'], ['Pedro Chávez', '6642109', '70112242'],
            ['Lidia Moreno', '3321984', '70112243'], ['Kiosco "Don Beto"', '1034567023', '70112244'],
            ['Ana Salvatierra', '7019653', '70112245'], ['Raúl Peña', '4098762', '70112246'],
        ],
    ];
}

/** Ventas por día según el día de la semana y el avance del historial (0 = primer día, 1 = hoy). */
function salesForDay(DateTimeImmutable $day, float $progress): int
{
    $base = 7.0 + 4.0 * $progress;
    $factor = match ((int) $day->format('N')) {
        6 => 1.35,
        7 => 0.7,
        5 => 1.15,
        default => 1.0,
    };

    return max(3, (int) round($base * $factor + mt_rand(-2, 2)));
}

/**
 * Genera en memoria todo el movimiento: ventas, compras y ajuste de stock inicial.
 *
 * @return array{sales: array, purchases: array, products: array, opening: array}
 */
function buildMovements(DateTimeImmutable $now, array $catalog): array
{
    mt_srand(DEMO_SEED);

    $today = $now->setTime(0, 0);
    $start = $today->modify('first day of this month')->modify('-5 months');
    $totalDays = (int) $start->diff($today)->days;

    $products = [];
    $pool = [];
    foreach ($catalog['products'] as $i => [$code, $name, $cat, $cost, $price, $weight, $min, $low]) {
        $products[$i] = compact('code', 'name', 'cat', 'cost', 'price', 'weight', 'min', 'low');
        for ($k = 0; $k < $weight; $k++) {
            $pool[] = $i;
        }
    }

    $sales = [];
    $soldPerProduct = array_fill(0, count($products), 0);

    for ($d = 0; $d <= $totalDays; $d++) {
        $day = $start->modify("+$d days");
        $isToday = $d === $totalDays;
        $count = $isToday ? 6 : salesForDay($day, $totalDays > 0 ? $d / $totalDays : 1.0);

        // Horario de atención de 08:00 a 20:00; hoy solo hasta la hora actual.
        $nowMinute = (int) floor(($now->getTimestamp() - $today->getTimestamp()) / 60);
        $openMinute = $isToday && $nowMinute <= 9 * 60 ? 0 : 8 * 60;
        $span = $isToday ? max(1, $nowMinute - $openMinute) : 12 * 60;

        $times = [];
        for ($s = 0; $s < $count; $s++) {
            $times[] = ($openMinute + mt_rand(0, $span - 1)) * 60 + mt_rand(0, 59);
        }
        sort($times);

        foreach ($times as $seconds) {
            $lines = [];
            $linesCount = mt_rand(1, 5);
            for ($l = 0; $l < $linesCount; $l++) {
                $p = $pool[mt_rand(0, count($pool) - 1)];
                if (isset($lines[$p])) {
                    continue;
                }
                $qty = mt_rand(1, 100) <= 12 ? mt_rand(4, 10) : mt_rand(1, 3);
                $lines[$p] = $qty;
            }

            $totalCents = 0;
            foreach ($lines as $p => $qty) {
                $totalCents += (int) round($products[$p]['price'] * 100) * $qty;
                $soldPerProduct[$p] += $qty;
            }

            $clientRoll = mt_rand(1, 100);
            $sales[] = [
                'at' => $day->modify("+$seconds seconds")->format('Y-m-d H:i:s'),
                'lines' => $lines,
                'total' => $totalCents,
                'client' => $clientRoll <= 30 ? mt_rand(0, count($catalog['clients']) - 1) : null,
                'seller' => mt_rand(1, 100) <= 75 ? 'seller' : 'admin',
                'payment' => paymentPlan($totalCents),
            ];
        }
    }

    // Reposición cada 10 días por producto, sobre lo vendido en la ventana anterior; los productos
    // marcados `low` dejan de reponerse el último mes y por eso terminan bajo su mínimo.
    $purchases = [];
    $cutoffLow = $today->modify('-34 days');
    $byDayProduct = [];
    foreach ($sales as $sale) {
        $dayKey = substr($sale['at'], 0, 10);
        foreach ($sale['lines'] as $p => $qty) {
            $byDayProduct[$p][$dayKey] = ($byDayProduct[$p][$dayKey] ?? 0) + $qty;
        }
    }
    foreach ($products as $p => $product) {
        $stepOffset = ($p * 3) % 10;
        for ($d = 10 + $stepOffset; $d <= $totalDays; $d += 10) {
            $date = $start->modify("+$d days");
            if ($product['low'] && $date > $cutoffLow) {
                continue;
            }
            $sold = 0;
            for ($w = 1; $w <= 10; $w++) {
                $sold += $byDayProduct[$p][$date->modify("-$w days")->format('Y-m-d')] ?? 0;
            }
            $qty = (int) ceil($sold * (mt_rand(95, 108) / 100));
            if ($qty < 1) {
                continue;
            }
            $purchases[] = ['product' => $p, 'date' => $date->format('Y-m-d'), 'qty' => $qty, 'cost' => $product['cost']];
        }
    }

    // Las compras de un mes no pueden superar el 80 % de lo vendido en ese mes hasta hoy.
    $revenueByMonth = [];
    foreach ($sales as $sale) {
        $month = substr($sale['at'], 0, 7);
        $revenueByMonth[$month] = ($revenueByMonth[$month] ?? 0) + $sale['total'] / 100;
    }
    usort($purchases, fn ($a, $b) => [$a['date'], $a['product']] <=> [$b['date'], $b['product']]);
    $spent = [];
    $purchases = array_values(array_filter($purchases, function (array $pu) use (&$spent, $revenueByMonth): bool {
        $month = substr($pu['date'], 0, 7);
        $cost = $pu['qty'] * $pu['cost'];
        if (($spent[$month] ?? 0) + $cost > 0.8 * ($revenueByMonth[$month] ?? 0)) {
            return false;
        }
        $spent[$month] = ($spent[$month] ?? 0) + $cost;

        return true;
    }));

    // El stock inicial sale de los movimientos para que el stock actual cuadre y nunca baje de cero.
    $final = [];
    $opening = [];
    foreach ($products as $p => $product) {
        $purchased = array_sum(array_column(array_filter($purchases, fn ($x) => $x['product'] === $p), 'qty'));
        $target = $product['low'] ? max(1, intdiv($product['min'], 3)) : (int) round($product['min'] * mt_rand(14, 24) / 10);
        $opening[$p] = max(0, $target + $soldPerProduct[$p] - $purchased);
        $final[$p] = $opening[$p] + $purchased - $soldPerProduct[$p];
    }

    // Comprobación cronológica: si algún día el stock quedara negativo, se sube el inicial.
    $events = [];
    foreach ($sales as $sale) {
        foreach ($sale['lines'] as $p => $qty) {
            $events[] = [$sale['at'], $p, -$qty];
        }
    }
    foreach ($purchases as $pu) {
        $events[] = [$pu['date'] . ' 00:00:01', $pu['product'], $pu['qty']];
    }
    usort($events, fn ($a, $b) => strcmp($a[0], $b[0]));
    $running = $opening;
    $lowest = $opening;
    foreach ($events as [, $p, $delta]) {
        $running[$p] += $delta;
        $lowest[$p] = min($lowest[$p], $running[$p]);
    }
    foreach ($products as $p => $_) {
        if ($lowest[$p] < 0) {
            $opening[$p] += -$lowest[$p];
            $final[$p] += -$lowest[$p];
        }
    }

    return [
        'sales' => $sales,
        'purchases' => $purchases,
        'products' => $products,
        'opening' => $opening,
        'final' => $final,
        'start' => $start->format('Y-m-d'),
    ];
}

/** Define cómo se paga una venta: un método casi siempre, dos en una de cada ocho. */
function paymentPlan(int $totalCents): array
{
    $roll = mt_rand(1, 100);
    if ($roll <= 12 && $totalCents >= 2000) {
        $cash = (int) round($totalCents * mt_rand(40, 60) / 100 / 100) * 100;
        $cash = min(max($cash, 100), $totalCents - 100);

        return [['Efectivo', $cash], ['QR', $totalCents - $cash]];
    }
    $method = match (true) {
        $roll <= 70 => 'Efectivo',
        $roll <= 88 => 'QR',
        $roll <= 95 => 'Transferencia bancaria',
        default => 'Tarjeta',
    };

    return [[$method, $totalCents]];
}

function seedDemo(PDO $pdo, DateTimeImmutable $now): array
{
    $catalog = catalog();
    $roles = roleIds($pdo);
    $methods = paymentMethodIds($pdo);
    $data = buildMovements($now, $catalog);
    $startAt = $data['start'] . ' 07:00:00';
    $hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT, ['cost' => User::PASSWORD_COST]);

    $userInsert = $pdo->prepare(
        'INSERT INTO tb_usuarios (nombres, email, password_user, id_rol, fyh_creacion) VALUES (?, ?, ?, ?, ?)'
    );
    $userInsert->execute(['Administrador Demo', 'demo.admin' . DEMO_EMAIL_DOMAIN, $hash, $roles['Administrador'], $startAt]);
    $adminId = (int) $pdo->lastInsertId();
    $userInsert->execute(['Vendedor Demo', 'demo.vendedor' . DEMO_EMAIL_DOMAIN, $hash, $roles['Vendedor'], $startAt]);
    $sellerId = (int) $pdo->lastInsertId();

    $categoryIds = [];
    foreach ($catalog['categories'] as $cat) {
        $found = $pdo->prepare('SELECT id_categoria FROM tb_categorias WHERE nombre_categoria = ?');
        $found->execute([$cat['name']]);
        $id = $found->fetchColumn();
        if ($id === false) {
            $pdo->prepare('INSERT INTO tb_categorias (nombre_categoria, fyh_creacion) VALUES (?, ?)')->execute([$cat['name'], $startAt]);
            $id = $pdo->lastInsertId();
        }
        $categoryIds[$cat['key']] = (int) $id;
    }

    $supplierByCategory = [];
    $supplierInsert = $pdo->prepare(
        'INSERT INTO tb_proveedores (nombre_proveedor, celular, telefono, empresa, email, direccion, fyh_creacion) VALUES (?, ?, NULL, ?, ?, ?, ?)'
    );
    foreach ($catalog['suppliers'] as $sup) {
        $supplierInsert->execute([$sup['name'], $sup['phone'], $sup['company'], $sup['key'] . DEMO_EMAIL_DOMAIN, $sup['address'], $startAt]);
        $id = (int) $pdo->lastInsertId();
        foreach ($sup['cats'] as $c) {
            $supplierByCategory[$c] = $id;
        }
    }

    $clientIds = [];
    $clientInsert = $pdo->prepare(
        'INSERT INTO tb_clientes (nombre_cliente, nit_ci_cliente, celular_cliente, email_cliente, fyh_creacion) VALUES (?, ?, ?, ?, ?)'
    );
    $startTs = strtotime($data['start']);
    $monthStartTs = strtotime($now->format('Y-m-01'));
    $recent = 3;
    foreach ($catalog['clients'] as $i => [$name, $nit, $phone]) {
        // Los últimos clientes nacen en el mes en curso para que el panel muestre "clientes nuevos".
        $isRecent = $i >= count($catalog['clients']) - $recent;
        $from = $isRecent ? $monthStartTs : $startTs;
        $span = $isRecent ? max(60, $now->getTimestamp() - $monthStartTs) : max(60, $monthStartTs - $startTs);
        $fraction = $isRecent ? ($i - (count($catalog['clients']) - $recent) + 1) / $recent : ($i + 1) / (count($catalog['clients']) - $recent + 1);
        $created = date('Y-m-d H:i:s', $from + (int) ($span * min(0.95, $fraction)));
        $clientInsert->execute([$name, $nit, $phone, 'cliente' . ($i + 1) . DEMO_EMAIL_DOMAIN, $created]);
        $clientIds[$i] = (int) $pdo->lastInsertId();
    }

    $productIds = [];
    $productInsert = $pdo->prepare(
        'INSERT INTO tb_almacen (codigo, nombre, stock, stock_minimo, stock_maximo, precio_compra, precio_venta, fecha_ingreso, id_usuario, id_categoria, fyh_creacion)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $adjustInsert = $pdo->prepare(
        "INSERT INTO tb_ajustes_stock (id_producto, tipo, cantidad, stock_anterior, stock_posterior, motivo, id_usuario, usuario_nombre, fyh_creacion)
         VALUES (?, 'entrada', ?, 0, ?, 'Stock inicial (datos de demostración)', ?, 'Administrador Demo', ?)"
    );
    foreach ($data['products'] as $i => $p) {
        $productInsert->execute([
            DEMO_PRODUCT_PREFIX . $p['code'], $p['name'], $data['final'][$i], $p['min'], $p['min'] * 4,
            $p['cost'], $p['price'], $data['start'], $adminId, $categoryIds[$p['cat']], $startAt,
        ]);
        $productIds[$i] = (int) $pdo->lastInsertId();
        if ($data['opening'][$i] > 0) {
            $adjustInsert->execute([$productIds[$i], $data['opening'][$i], $data['opening'][$i], $adminId, $startAt]);
        }
    }

    $nextPurchase = (int) $pdo->query('SELECT COALESCE(MAX(nro_compra), 0) FROM tb_compras')->fetchColumn();
    $purchaseInsert = $pdo->prepare(
        'INSERT INTO tb_compras (id_producto, nro_compra, fecha_compra, id_proveedor, comprobante, id_usuario, precio_compra, cantidad, fyh_creacion)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    usort($data['purchases'], fn ($a, $b) => [$a['date'], $a['product']] <=> [$b['date'], $b['product']]);
    foreach ($data['purchases'] as $pu) {
        $nextPurchase++;
        $supplier = $supplierByCategory[$data['products'][$pu['product']]['cat']];
        $purchaseInsert->execute([
            $productIds[$pu['product']], $nextPurchase, $pu['date'], $supplier,
            sprintf('FAC-DEMO-%04d', $nextPurchase), $adminId, $pu['cost'], $pu['qty'], $pu['date'] . ' 09:30:00',
        ]);
    }

    $reservation = $pdo->prepare('INSERT INTO tb_pos_reservas (id_usuario, fyh_creacion, fyh_liberacion) VALUES (?, ?, ?)');
    $saleInsert = $pdo->prepare(
        'INSERT INTO tb_ventas (nro_venta, id_cliente, id_usuario, total_pagado, fyh_creacion) VALUES (?, ?, ?, ?, ?)'
    );
    $lineInsert = $pdo->prepare(
        'INSERT INTO tb_carrito (nro_venta, id_producto, cantidad, precio_unitario, fyh_creacion) VALUES (?, ?, ?, ?, ?)'
    );
    $payInsert = $pdo->prepare('INSERT INTO tb_pagos (id_venta, id_metodo_pago, monto, fyh_creacion) VALUES (?, ?, ?, ?)');

    foreach ($data['sales'] as $sale) {
        $userId = $sale['seller'] === 'seller' ? $sellerId : $adminId;
        $reservation->execute([$userId, $sale['at'], $sale['at']]);
        $nro = (int) $pdo->lastInsertId();
        $saleInsert->execute([
            $nro, $sale['client'] === null ? null : $clientIds[$sale['client']], $userId,
            number_format($sale['total'] / 100, 2, '.', ''), $sale['at'],
        ]);
        $saleId = (int) $pdo->lastInsertId();
        foreach ($sale['lines'] as $p => $qty) {
            $lineInsert->execute([$nro, $productIds[$p], $qty, $data['products'][$p]['price'], $sale['at']]);
        }
        foreach ($sale['payment'] as [$method, $cents]) {
            $payInsert->execute([$saleId, $methods[$method], number_format($cents / 100, 2, '.', ''), $sale['at']]);
        }
    }

    return $data;
}

/** Resumen mensual para comprobar que las ventas superan a las compras. */
function monthlySummary(PDO $pdo): array
{
    $sales = $pdo->query(
        "SELECT DATE_FORMAT(v.fyh_creacion, '%Y-%m') m, SUM(v.total_pagado) t FROM tb_ventas v
         JOIN tb_usuarios u ON u.id_usuario = v.id_usuario WHERE u.email LIKE '%@demo.local' GROUP BY m"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    $purchases = $pdo->query(
        "SELECT DATE_FORMAT(c.fecha_compra, '%Y-%m') m, SUM(c.precio_compra * c.cantidad) t FROM tb_compras c
         JOIN tb_usuarios u ON u.id_usuario = c.id_usuario WHERE u.email LIKE '%@demo.local' GROUP BY m"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    ksort($sales);

    $rows = [];
    foreach ($sales as $month => $total) {
        $rows[$month] = ['ventas' => (float) $total, 'compras' => (float) ($purchases[$month] ?? 0)];
    }

    return $rows;
}

Config::load();
assertLocalEnvironment();

$flags = array_slice($argv, 1);
$unknown = array_diff($flags, ['--clean']);
if ($unknown) {
    abort('opción desconocida: ' . implode(' ', $unknown) . ' (usa --clean o ninguna).');
}

$pdo = Database::pdo();
$timezone = new DateTimeZone((string) Config::get('APP_TIMEZONE', 'America/La_Paz'));
$now = new DateTimeImmutable('now', $timezone);

$before = countDemoRows($pdo);
echo 'Datos demo existentes: ' . json_encode($before, JSON_UNESCAPED_UNICODE) . "\n";

try {
    $pdo->beginTransaction();
    cleanDemo($pdo);
    if (!in_array('--clean', $flags, true)) {
        $data = seedDemo($pdo, $now);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    abort('falló y no se cambió nada: ' . $e->getMessage());
}

if (in_array('--clean', $flags, true)) {
    echo "Datos demo eliminados.\n";
    exit(0);
}

echo 'Cargado: ' . json_encode(countDemoRows($pdo), JSON_UNESCAPED_UNICODE) . "\n";
echo "Ventas vs compras por mes (Bs):\n";
foreach (monthlySummary($pdo) as $month => $row) {
    printf("  %s  ventas %9.2f  compras %9.2f  %s\n", $month, $row['ventas'], $row['compras'], $row['ventas'] > $row['compras'] ? 'ok' : 'REVISAR');
}
$low = (int) $pdo->query("SELECT COUNT(*) FROM tb_almacen WHERE codigo LIKE 'DM-%' AND stock < stock_minimo")->fetchColumn();
echo "Productos bajo el mínimo: $low\n";
echo "Usuarios: demo.admin@demo.local y demo.vendedor@demo.local, contraseña " . DEMO_PASSWORD . "\n";
