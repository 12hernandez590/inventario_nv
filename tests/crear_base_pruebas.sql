CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    marca VARCHAR(25) NOT NULL,
    categoria VARCHAR(50) NOT NULL DEFAULT '',
    cantidad INT NOT NULL
);
