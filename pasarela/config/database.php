<?php
/**
 * Configuración compartida de la pasarela.
 *
 * - Wompi real: reemplaza las dos llaves de abajo (o usa variables de entorno).
 * - Sin llaves: la pasarela entra en modo demostración y no cobra dinero.
 * - Base de datos: SQLite por defecto, sin importar SQL. MySQL es opcional
 *   configurando NODO_DB=mysql y NODO_DB_HOST/NODO_DB_NAME/NODO_DB_USER/NODO_DB_PASS.
 */

const WOMPI_PUBLIC_KEY = 'pub_test_REEMPLAZAR';
const WOMPI_INTEGRITY_SECRET = 'test_integrity_REEMPLAZAR';
const WOMPI_API_BASE = 'https://sandbox.wompi.co/v1';

/** Cantidad máxima permitida por producto en un pedido. */
const MAX_CANTIDAD_POR_PRODUCTO = 20;

function entorno(string $clave, string $porDefecto = ''): string
{
    $valor = getenv($clave);
    return ($valor === false || $valor === '') ? $porDefecto : $valor;
}

function llavePublicaWompi(): string
{
    return entorno('WOMPI_PUBLIC_KEY', WOMPI_PUBLIC_KEY);
}

function llaveIntegridadWompi(): string
{
    return entorno('WOMPI_INTEGRITY_SECRET', WOMPI_INTEGRITY_SECRET);
}

function wompiConfigurado(): bool
{
    $publica = llavePublicaWompi();
    $integridad = llaveIntegridadWompi();

    return $publica !== ''
        && $integridad !== ''
        && stripos($publica, 'REEMPLAZAR') === false
        && stripos($integridad, 'REEMPLAZAR') === false;
}

function modoPago(): string
{
    return wompiConfigurado() ? 'real' : 'demo';
}

/**
 * Catálogo canónico. Los precios se recalculan aquí: el navegador nunca
 * define el monto cobrado.
 */
function catalogo(): array
{
    return [
        'mouse'     => ['nombre' => 'Mouse inalámbrico', 'precio' => 45000],
        'teclado'   => ['nombre' => 'Teclado USB',       'precio' => 65000],
        'audifonos' => ['nombre' => 'Audífonos',         'precio' => 85000],
        'paquete'   => ['nombre' => 'Paquete completo',  'precio' => 165000],
    ];
}

/**
 * Acepta un array de items o un JSON (string) y devuelve solo productos
 * válidos del catálogo, con cantidades enteras dentro del rango permitido.
 */
function normalizarItems($entrada): array
{
    if (is_string($entrada)) {
        try {
            $entrada = json_decode($entrada, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            return [];
        }
    }

    if (!is_array($entrada)) {
        return [];
    }

    $catalogo = catalogo();
    $items = [];

    foreach ($entrada as $item) {
        if (!is_array($item)) {
            continue;
        }

        $id = (string)($item['id'] ?? $item['producto'] ?? '');
        if (!isset($catalogo[$id])) {
            continue;
        }

        $cantidad = filter_var(
            $item['cantidad'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => MAX_CANTIDAD_POR_PRODUCTO]]
        );

        if ($cantidad === false) {
            continue;
        }

        if (isset($items[$id])) {
            $items[$id]['cantidad'] = min(
                MAX_CANTIDAD_POR_PRODUCTO,
                $items[$id]['cantidad'] + $cantidad
            );
            continue;
        }

        $items[$id] = [
            'id'       => $id,
            'nombre'   => $catalogo[$id]['nombre'],
            'precio'   => (int)$catalogo[$id]['precio'],
            'cantidad' => (int)$cantidad,
        ];
    }

    return array_values($items);
}

/** Total del pedido en pesos COP. */
function totalPedido(array $items): int
{
    $total = 0;
    foreach ($items as $item) {
        $total += (int)$item['precio'] * (int)$item['cantidad'];
    }
    return $total;
}

function formatoCOP(int $pesos): string
{
    return '$ ' . number_format($pesos, 0, ',', '.') . ' COP';
}

function rutaSqlite(): string
{
    return dirname(__DIR__) . '/datos/pedidos.sqlite';
}

function driverDb(): string
{
    return strtolower(entorno('NODO_DB', 'auto')) === 'mysql' ? 'mysql' : 'sqlite';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $driverSolicitado = strtolower(entorno('NODO_DB', 'auto'));
    $opciones = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if ($driverSolicitado === 'mysql') {
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Solicitaste MySQL pero la extensión pdo_mysql no está habilitada.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            entorno('NODO_DB_HOST', '127.0.0.1'),
            entorno('NODO_DB_PORT', '3306'),
            entorno('NODO_DB_NAME', 'tienda_pagos')
        );

        $pdo = new PDO($dsn, entorno('NODO_DB_USER', 'root'), entorno('NODO_DB_PASS', ''), $opciones);
        $driver = 'mysql';
    } elseif ($driverSolicitado === 'sqlite' || $driverSolicitado === 'auto') {
        $ruta = rutaSqlite();
        $directorio = dirname($ruta);
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo crear el directorio de la base de datos SQLite.');
        }

        $pdo = new PDO('sqlite:' . $ruta, null, null, $opciones);
        $driver = 'sqlite';
    } else {
        throw new RuntimeException('NODO_DB debe ser "auto", "sqlite" o "mysql".');
    }

    asegurarEsquema($pdo, $driver);
    return $pdo;
}

function asegurarEsquema(PDO $pdo, string $driver): void
{
    if ($driver === 'mysql') {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS pedidos (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                referencia VARCHAR(80) NOT NULL UNIQUE,
                items_json TEXT NOT NULL,
                total_centavos BIGINT UNSIGNED NOT NULL,
                estado VARCHAR(30) NOT NULL DEFAULT \'PENDING\',
                transaccion_id VARCHAR(120) DEFAULT NULL,
                creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    } else {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS pedidos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                referencia VARCHAR(80) NOT NULL UNIQUE,
                items_json TEXT NOT NULL,
                total_centavos BIGINT NOT NULL,
                estado VARCHAR(30) NOT NULL DEFAULT \'PENDING\',
                transaccion_id VARCHAR(120) DEFAULT NULL,
                creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    // Compatibilidad con una instalación anterior que no tenía items_json.
    if (!in_array('items_json', columnasPedido($pdo, $driver), true)) {
        $pdo->exec("ALTER TABLE pedidos ADD COLUMN items_json TEXT NOT NULL DEFAULT ''");
        columnasPedido($pdo, $driver, true);
    }
}

/** Columnas actuales de la tabla pedidos (con caché por solicitud). */
function columnasPedido(PDO $pdo, string $driver, bool $actualizar = false): array
{
    static $cache = [];
    $clave = $driver . ':' . ($driver === 'mysql' ? entorno('NODO_DB_NAME', 'tienda_pagos') : rutaSqlite());

    if ($actualizar || !isset($cache[$clave])) {
        if ($driver === 'mysql') {
            $consulta = $pdo->query(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos'"
            );
        } else {
            $consulta = $pdo->query('PRAGMA table_info(pedidos)');
        }

        $columnas = [];
        while ($fila = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $columnas[] = $driver === 'mysql' ? $fila['COLUMN_NAME'] : $fila['name'];
        }
        $cache[$clave] = $columnas;
    }

    return $cache[$clave];
}

function responderError(int $codigo, string $mensaje): void
{
    http_response_code($codigo);
    echo json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}
