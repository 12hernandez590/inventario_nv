<?php

$conexion = null;
$codigoSalida = 0;

try {
    require __DIR__ . '/conexion_pruebas.php';
    require_once __DIR__ . '/../src/validaciones.php';
    require_once __DIR__ . '/../src/migraciones.php';

    echo "Conectado correctamente." . PHP_EOL;
    echo "Base utilizada: "
        . $conexion->query('SELECT DATABASE()')->fetchColumn()
        . PHP_EOL;

    $columnasAntes = $conexion
        ->query('SHOW COLUMNS FROM productos')
        ->fetchAll(PDO::FETCH_COLUMN);

    $idProductoAntiguo = null;
    if (!in_array('sku', $columnasAntes, true)) {
        $conexion->exec(
            "INSERT INTO productos (nombre, cantidad)
             VALUES ('Producto antiguo', 1)"
        );
        $idProductoAntiguo = $conexion->lastInsertId();
    }

    asegurarSkuProductos($conexion);

    if ($idProductoAntiguo !== null) {
        $consultaAntiguo = $conexion->prepare(
            'SELECT sku FROM productos WHERE id = :id'
        );
        $consultaAntiguo->execute(['id' => $idProductoAntiguo]);
        $skuAntiguo = $consultaAntiguo->fetchColumn();
        $skuEsperado = 'SKU-' . str_pad($idProductoAntiguo, 6, '0', STR_PAD_LEFT);

        if ($skuAntiguo !== $skuEsperado) {
            throw new Exception('El producto antiguo no recibió su SKU.');
        }

        $eliminarAntiguo = $conexion->prepare(
            'DELETE FROM productos WHERE id = :id'
        );
        $eliminarAntiguo->execute(['id' => $idProductoAntiguo]);
        echo "CORRECTO: el producto anterior recibió un SKU." . PHP_EOL;
    }

    $conexion->beginTransaction();

    // =====================================
    // I1: REGISTRAR Y RECUPERAR DATO VÁLIDO
    // =====================================

    echo PHP_EOL . "=== PRUEBA I1: DATO VALIDO ===" . PHP_EOL;

    $nombre = 'Prueba';
    $sku = 'PRU-001';
    $cantidad = 5;

    $consulta = $conexion->prepare(
        'INSERT INTO productos (nombre, sku, cantidad)
         VALUES (:nombre, :sku, :cantidad)'
    );

    $consulta->execute([
        'nombre' => $nombre,
        'sku' => $sku,
        'cantidad' => $cantidad
    ]);

    $id = $conexion->lastInsertId();

    echo "Correcto: inserción realizada. ID: $id" . PHP_EOL;

    $consulta = $conexion->prepare(
        'SELECT nombre, sku, cantidad
         FROM productos
         WHERE id = :id'
    );

    $consulta->execute(['id' => $id]);

    $producto = $consulta->fetch();

    if (
        $producto !== false
        && $producto['nombre'] === $nombre
        && $producto['sku'] === $sku
        && (int) $producto['cantidad'] === $cantidad
    ) {
        echo "CORRECTO: producto recuperado con los datos esperados."
            . PHP_EOL;
    } else {
        echo "ERROR: los datos recuperados no coinciden." . PHP_EOL;
        $codigoSalida = 1;
    }

    // =====================================
    // I2: RECHAZAR DATO INVÁLIDO
    // =====================================

    echo PHP_EOL . "=== PRUEBA I2: DATO INVALIDO ===" . PHP_EOL;

    $cantidadAntes = (int) $conexion
        ->query('SELECT COUNT(*) FROM productos')
        ->fetchColumn();

    $cantidadInvalida = 0;
    $consulta = $conexion->prepare(
        'INSERT INTO productos (nombre, sku, cantidad)
         VALUES (:nombre, :sku, :cantidad)'
    );

    if (!validarCantidadProducto($cantidadInvalida)) {
        echo "CORRECTO: la cantidad '$cantidadInvalida' fue rechazada."
            . PHP_EOL;
    } else {
        $consulta->execute([
            'nombre' => 'Producto inválido',
            'sku' => 'INV-001',
            'cantidad' => $cantidadInvalida
        ]);
        echo "ERROR: la cantidad inválida fue aceptada." . PHP_EOL;
        $codigoSalida = 1;
    }

    $cantidadDespues = (int) $conexion
        ->query('SELECT COUNT(*) FROM productos')
        ->fetchColumn();

    if ($cantidadAntes === $cantidadDespues) {
        echo "CORRECTO: no se creó ningún registro adicional."
            . PHP_EOL;
    } else {
        echo "ERROR: se encontró un registro adicional." . PHP_EOL;
        $codigoSalida = 1;
    }

    // =====================================
    // I3: RECHAZAR SKU DUPLICADO
    // =====================================

    echo PHP_EOL . "=== PRUEBA I3: SKU DUPLICADO ===" . PHP_EOL;

    $cantidadAntes = (int) $conexion
        ->query('SELECT COUNT(*) FROM productos')
        ->fetchColumn();

    try {
        $consulta = $conexion->prepare(
            'INSERT INTO productos (nombre, sku, cantidad)
             VALUES (:nombre, :sku, :cantidad)'
        );
        $consulta->execute([
            'nombre' => 'Producto duplicado',
            'sku' => 'PRU-001',
            'cantidad' => 5
        ]);

        echo "ERROR: el SKU duplicado fue aceptado." . PHP_EOL;
        $codigoSalida = 1;
    } catch (PDOException $error) {
        echo "CORRECTO: el SKU duplicado fue rechazado." . PHP_EOL;
    }

    $cantidadDespues = (int) $conexion
        ->query('SELECT COUNT(*) FROM productos')
        ->fetchColumn();

    if ($cantidadAntes === $cantidadDespues) {
        echo "CORRECTO: no se creó ningún registro adicional."
            . PHP_EOL;
    } else {
        echo "ERROR: se encontró un registro adicional." . PHP_EOL;
        $codigoSalida = 1;
    }

} catch (Throwable $error) {

    echo "ERROR: " . $error->getMessage() . PHP_EOL;
    $codigoSalida = 1;

} finally {

    if ($conexion !== null && $conexion->inTransaction()) {
        $conexion->rollBack();
        echo PHP_EOL . "Limpieza: registros de prueba eliminados."
            . PHP_EOL;
    }
}

exit($codigoSalida);