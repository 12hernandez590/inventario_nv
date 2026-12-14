<?php

$idSolicitud = bin2hex(random_bytes(8));
$inicioSolicitud = microtime(true);


require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/src/validaciones.php';

function registrarEtapa(
    string $id,
    string $etapa,
    float $inicio
): void {
    $tiempoMs = round((microtime(true) - $inicio) * 1000, 2);

    $mensaje = date('c')
        . " | solicitud=$id"
        . " | etapa=$etapa"
        . " | transcurrido_ms=$tiempoMs"
        . PHP_EOL;

    error_log(
        $mensaje,
        3,
        'C:/laragon/inventario-logs/eventos.log'
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

registrarEtapa($idSolicitud, 'recepcion', $inicioSolicitud);

// Obtener los datos del formulario
$nombre = $_POST['nombre'] ?? '';
$sku = $_POST['sku'] ?? '';
$cantidad = $_POST['cantidad'] ?? '';
$precio = $_POST['precio'] ?? '';

// Comprobar que los datos tengan el tipo esperado
if (
    !is_string($nombre) ||
    !is_string($sku) ||
    !is_string($cantidad) ||
    !is_string($precio)
) {
    header('Location: index.php?estado=incompleto');
    exit;
}

// Eliminar espacios innecesarios
$nombre = trim($nombre);
$sku = strtoupper(trim($sku));
$cantidad = trim($cantidad);
$precio = trim($precio);

// Verificar campos vacíos
if (
    $nombre === '' ||
    $cantidad === '' ||
    $precio === ''
) {
    header('Location: index.php?estado=incompleto');
    exit;
}

// Validar el nombre del producto
if (!validarNombreProducto($nombre)) {
    header('Location: index.php?estado=nombre_invalido');
    exit;
}

// Validar el codigo SKU solo si la columna existe
$columnas = $conexion
    ->query('SHOW COLUMNS FROM productos')
    ->fetchAll(PDO::FETCH_COLUMN);
$tieneSku = in_array('sku', $columnas, true);

if ($tieneSku && $sku === '') {
    header('Location: index.php?estado=incompleto');
    exit;
}

if ($tieneSku && !validarSkuProducto($sku)) {
    header('Location: index.php?estado=sku_invalido');
    exit;
}

// Validar la cantidad
if (!validarCantidadProducto($cantidad)) {
    $mensaje = date('c')
    . " | WARNING | solicitud=$idSolicitud | Registro rechazado: cantidad invalida"
    . PHP_EOL;

    error_log(
        $mensaje,
        3,
        'C:/laragon/inventario-logs/eventos.log'

    );

    header('Location: index.php?estado=cantidad_invalida');
    exit;
}

// Validar el precio: máximo 8 enteros y 2 decimales
if (
    !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precio) ||
    (float) $precio <= 0
) {
    header('Location: index.php?estado=precio_invalido');
    exit;
}

registrarEtapa($idSolicitud, 'validacion_correcta', $inicioSolicitud);

// Guardar en la base de datos
$ifTieneSku = $tieneSku
    ? 'INSERT INTO productos (nombre, sku, cantidad, precio)
       VALUES (:nombre, :sku, :cantidad, :precio)'
    : 'INSERT INTO productos (nombre, cantidad, precio)
       VALUES (:nombre, :cantidad, :precio)';

$sentencia = $conexion->prepare($ifTieneSku);

registrarEtapa($idSolicitud, 'inicio_insercion', $inicioSolicitud);

try {
    $parametros = [
        'nombre' => $nombre,
        'cantidad' => (int) $cantidad,
        'precio' => $precio
    ];

    if ($tieneSku) {
        $parametros['sku'] = $sku;
    }

    $sentencia->execute($parametros);
} catch (PDOException $error) {
    if ((int) $error->getCode() === 23000) {
        header('Location: index.php?estado=sku_duplicado');
        exit;
    }

    throw $error;
}

registrarEtapa($idSolicitud, 'fin_insercion', $inicioSolicitud);

$mensaje = date('c')
    . " | INFO | solicitud=$idSolicitud | Producto registrado correctamente"
    . PHP_EOL;

error_log(
    $mensaje,
    3,
    'C:/laragon/inventario-logs/eventos.log'
);

registrarEtapa($idSolicitud, 'envio_redireccion', $inicioSolicitud);

// Regresar al formulario
header('Location: index.php?estado=guardado');
exit;