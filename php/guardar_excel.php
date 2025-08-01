<?php
require 'db_config.php';
header('Content-Type: application/json');

// Leer JSON desde el cuerpo del POST
$input = file_get_contents('php://input');
$datos = json_decode($input, true);

if (!$datos || !is_array($datos)) {
  echo json_encode(["error" => "Datos inválidos o vacíos"]);
  exit;
}

$insertados = 0;
$rechazados = 0;

foreach ($datos as $registro) {
  $serie         = $registro['numero_serie'];
  $mes           = $registro['mes'];
  $departamento  = $registro['departamento'];
  $ubicacion     = $registro['ubicacion'];
  $total         = $registro['total'];
  $color         = $registro['color'];
  $bn            = $registro['bn'];
  $duplex        = $registro['duplex'];
  $simples       = $registro['simples'];

  // Buscar impresora
  $q = $conn->prepare("SELECT id FROM impresoras WHERE numero_serie = ?");
  $q->bind_param("s", $serie);
  $q->execute();
  $res = $q->get_result();
  $imp = $res->fetch_assoc();

  if (!$imp) {
    $rechazados++;
    continue;
  }

  $impresora_id = $imp['id'];

  // Inserción en contadores (por si no se hizo en upload_excel.php)
  $qContador = $conn->prepare("INSERT INTO contadores_mensuales (impresora_id, mes, total_paginas, paginas_color, paginas_bn, paginas_duplex, paginas_simples)
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
      total_paginas = VALUES(total_paginas),
      paginas_color = VALUES(paginas_color),
      paginas_bn = VALUES(paginas_bn),
      paginas_duplex = VALUES(paginas_duplex),
      paginas_simples = VALUES(paginas_simples)");
  $qContador->bind_param("isiiiii", $impresora_id, $mes, $total, $color, $bn, $duplex, $simples);
  $qContador->execute();

  // Inserción en consumos
  $qConsumo = $conn->prepare("INSERT INTO consumos_mensuales (impresora_id, mes, consumo_total, consumo_color, consumo_bn, consumo_duplex, consumo_simples)
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
      consumo_total = VALUES(consumo_total),
      consumo_color = VALUES(consumo_color),
      consumo_bn = VALUES(consumo_bn),
      consumo_duplex = VALUES(consumo_duplex),
      consumo_simples = VALUES(consumo_simples)");
  $qConsumo->bind_param("isiiiii", $impresora_id, $mes, $total, $color, $bn, $duplex, $simples);
  $qConsumo->execute();

  $insertados++;
}

echo json_encode([
  "insertados" => $insertados,
  "rechazados" => $rechazados
]);
?>