CREATE TABLE impresoras (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_serie VARCHAR(50) unique not null,
  modelo VARCHAR(50),
  tipo ENUM('Color', 'B/N') NOT null,
  ubicacion VARCHAR(100),
  departamento VARCHAR(100)
);

CREATE TABLE contadores_mensuales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  impresora_id INT NOT NULL,
  mes DATE NOT NULL,
  total_paginas INT,
  paginas_color INT,
  paginas_bn INT,
  paginas_duplex INT,
  paginas_simples INT,
  FOREIGN KEY (impresora_id) REFERENCES impresoras(id),
  UNIQUE (impresora_id, mes) -- Evita duplicados por mes
);

CREATE TABLE consumos_mensuales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  impresora_id INT NOT NULL,
  mes DATE NOT NULL,
  consumo_total INT,
  consumo_color INT,
  consumo_bn INT,
  consumo_duplex INT,
  consumo_simples INT,
  FOREIGN KEY (impresora_id) REFERENCES impresoras(id),
  UNIQUE (impresora_id, mes)
);




SELECT i.modelo, i.departamento, 
       SUM(c.color + c.blanco_negro) AS total_impresiones
FROM contadores_mensuales c
JOIN impresoras i ON c.impresora_id = i.id
GROUP BY i.id
ORDER BY total_impresiones DESC;

