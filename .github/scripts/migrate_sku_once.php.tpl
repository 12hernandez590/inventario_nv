<?php

header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Metodo no permitido.\n");
}

$token = $_POST['token'] ?? '';

if (
    !is_string($token)
    || !hash_equals('__MIGRATION_TOKEN__', $token)
) {
    http_response_code(403);
    exit("No autorizado.\n");
}

if (!unlink(__FILE__)) {
    http_response_code(500);
    error_log('No se pudo eliminar el migrador temporal de SKU.');
    exit("No se pudo cerrar el migrador temporal.\n");
}

try {
    require __DIR__ . '/config/conexion.php';

    $columnas = $conexion
        ->query('SHOW COLUMNS FROM productos')
        ->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('sku', $columnas, true)) {
        $conexion->exec(
            'ALTER TABLE productos
             ADD COLUMN sku VARCHAR(30) NULL AFTER nombre'
        );
    }

    $conexion->exec(
        "UPDATE productos
         SET sku = CONCAT('SKU-', LPAD(id, 6, '0'))
         WHERE sku IS NULL OR sku = ''"
    );

    $indices = $conexion
        ->query('SHOW INDEX FROM productos')
        ->fetchAll(PDO::FETCH_ASSOC);

    $skuUnico = false;
    foreach ($indices as $indice) {
        if (
            $indice['Column_name'] === 'sku'
            && (int) $indice['Non_unique'] === 0
        ) {
            $skuUnico = true;
            break;
        }
    }

    if (!$skuUnico) {
        $conexion->exec(
            'ALTER TABLE productos
             ADD UNIQUE KEY productos_sku_unique (sku)'
        );
    }

    $conexion->exec(
        'ALTER TABLE productos
         MODIFY COLUMN sku VARCHAR(30) NOT NULL'
    );

    echo "SKU agregado correctamente a los productos.\n";
} catch (Throwable $error) {
    error_log('Error al migrar SKU: ' . $error->getMessage());
    http_response_code(500);
    echo "No se pudo completar la migracion SKU.\n";
}
