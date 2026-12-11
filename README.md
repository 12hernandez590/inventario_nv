# Inventario

## 1. ¿Qué hace el proyecto?

- Agregar nuevos productos con nombre, marca, categoría, cantidad y precio.
- Corregir el precio de productos registrados.
- Corregir el nombre de productos registrados.
- Ver el listado de productos registrados.
- Mostrar la fecha de registro.
- Validar que los campos no queden vacíos.
- Indicar si el producto está disponible o agotado según su cantidad.
---
## 2. ¿Qué tecnología utiliza?
- PHP 8.1.10 o compatible
- MariaDB
- HTML5
- CSS3
- Apache (usualmente con Laragon en Windows)

## 3. ¿Qué se necesita instalar?
- Laragon o xampp
- PHP
- MySQL o MariaDB
- Un navegador web 

## 4.configuro y ejecuto?
-Clonar o copiar el proyecto
-Crear la base de datos
-Configurar la conexión

## 5. Agregar precio a una base existente

Si la base de datos ya fue creada antes de agregar el campo de precio, ejecuta
`migracion_precio.sql` una sola vez sobre la base `inventario`. Los productos
existentes conservarán sus datos y recibirán un precio inicial de `0.00`.
Las instalaciones nuevas ya incluyen la columna `precio` en `base_datos.sql`.

Si la base de datos ya existía antes de agregar el campo de marca, ejecuta
`migracion_marca.sql` una sola vez desde phpMyAdmin. Los productos existentes
recibirán la marca `Sin marca`. Las instalaciones nuevas ya incluyen la columna
`marca` en `base_datos.sql`.

Si la base de datos ya existía antes de agregar el campo de categoría, ejecuta
`migracion_categoria.sql` una sola vez desde phpMyAdmin. Las instalaciones nuevas
ya incluyen la columna `categoria` en `base_datos.sql`.

La categoría es opcional y admite hasta 50 caracteres. Desde la carpeta del
proyecto, ejecuta las pruebas unitarias con:

```powershell
php tests\test_validaciones.php
```

Las pruebas de integración requieren una base de pruebas configurada con
`DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASSWORD`. Crea en ella la tabla definida
en `tests\crear_base_pruebas.sql` y ejecuta:

```powershell
php tests\test_integracion_productos.php
```