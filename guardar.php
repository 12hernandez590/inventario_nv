<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/src/validaciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Obtener los datos del formulario
$nombre = $_POST['nombre'] ?? '';
$marca = $_POST['marca'] ?? '';
$categoria = $_POST['categoria'] ?? '';
$cantidad = $_POST['cantidad'] ?? '';
$precio = $_POST['precio'] ?? '';

// Comprobar que los datos tengan el tipo esperado
if (
    !is_string($nombre) ||
    !is_string($marca) ||
    !is_string($categoria) ||
    !is_string($cantidad) ||
    !is_string($precio)
) {
    header('Location: index.php?estado=incompleto');
    exit;
}

// Eliminar espacios innecesarios
$nombre = trim($nombre);
$marca = trim($marca);
$categoria = trim($categoria);
$cantidad = trim($cantidad);
$precio = trim($precio);

// Verificar campos vacíos
if (
    $nombre === '' ||
    $marca === '' ||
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

// Validar la marca del producto
if (!validarMarcaProducto($marca)) {
    header('Location: index.php?estado=marca_invalida');
    exit;
}

// Validar la categoría (es opcional, con un máximo de 50 caracteres)
if (!validarCategoriaProducto($categoria)) {
    header('Location: index.php?estado=categoria_invalida');
    exit;
}

// Validar la cantidad
if (!validarCantidadProducto($cantidad)) {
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

// Guardar en la base de datos
$sentencia = $conexion->prepare(
    'INSERT INTO productos (nombre, marca, categoria, cantidad, precio)
     VALUES (:nombre, :marca, :categoria, :cantidad, :precio)'
);

$sentencia->execute([
    'nombre' => $nombre,
    'marca' => $marca,
    'categoria' => $categoria,
    'cantidad' => (int) $cantidad,
    'precio' => $precio
]);

// Regresar al formulario
header('Location: index.php?estado=guardado');
exit;