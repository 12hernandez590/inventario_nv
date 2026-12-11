<?php

function validarNombreProducto(string $nombre): bool
{
    $nombre = trim($nombre);

    return mb_strlen($nombre, 'UTF-8') >= 3
        && mb_strlen($nombre, 'UTF-8') <= 50;
}

function validarCantidadProducto($cantidad): bool
{
    if (!is_int($cantidad) && !is_string($cantidad)) {
        return false;
    }

    return filter_var(
        $cantidad,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) !== false;
}

function validarMarcaProducto(string $marca): bool
{
    $marca = trim($marca);

    return mb_strlen($marca, 'UTF-8') >= 2
        && mb_strlen($marca, 'UTF-8') <= 25;
}

function validarCategoriaProducto(string $categoria): bool
{
    return mb_strlen(trim($categoria), 'UTF-8') <= 50;
}