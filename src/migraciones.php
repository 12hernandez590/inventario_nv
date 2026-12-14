<?php

function asegurarSkuProductos(PDO $conexion): void
{
    $columnaSku = $conexion
        ->query("SHOW COLUMNS FROM productos LIKE 'sku'")
        ->fetch(PDO::FETCH_ASSOC);

    if ($columnaSku === false) {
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

    $columnasPorIndice = [];
    foreach ($indices as $indice) {
        if ((int) $indice['Non_unique'] === 0) {
            $columnasPorIndice[$indice['Key_name']][] =
                $indice['Column_name'];
        }
    }

    $skuUnico = false;
    foreach ($columnasPorIndice as $columnasIndice) {
        if ($columnasIndice === ['sku']) {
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
}
