<?php
require __DIR__ . '/../vendor/autoload.php';
require 'db_config.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

header('Content-Type: application/json');

$archivo = $_FILES['excelFile']['tmp_name'];
if (!$archivo) {
  echo json_encode(["error" => "No se recibió archivo"]);
  exit;
}

$hoja = IOFactory::load($archivo)->getActiveSheet();
$filas = $hoja->toArray(null, true, true, true);

$datos = [];
foreach ($filas as $i => $fila) {
  if ($i === 1) continue; // Saltar encabezado

  $numero_serie  = trim($fila['A']);
  $modelo        = trim($fila['B']);
  $tipo          = trim($fila['C']);
  $ubicacion     = trim($fila['D']);
  $departamento  = trim($fila['E']);
  $mes_celda     = trim($fila['F']); // Formato 'YYYY-MM'
  $total_actual  = intval($fila['G']);
  $color_actual  = intval($fila['H']);
  $bn_actual     = intval($fila['I']);
  $duplex_actual = intval($fila['J']);
  $simples_actual= intval($fila['K']);

  // Mes en formato fecha
  $mes = $mes_celda . "-01";

  // Verificar impresora por número de serie
  $q = $conn->prepare("SELECT id FROM impresoras WHERE numero_serie = ?");
  $q->bind_param("s", $numero_serie);
  $q->execute();
  $res = $q->get_result();
  $imp = $res->fetch_assoc();

  if (!$imp) {
    $qInsert = $conn->prepare("INSERT INTO impresoras (numero_serie, modelo, tipo, ubicacion, departamento) VALUES (?, ?, ?, ?, ?)");
    $qInsert->bind_param("sssss", $numero_serie, $modelo, $tipo, $ubicacion, $departamento);
    $qInsert->execute();
    $impresora_id = $qInsert->insert_id;
  } else {
    $impresora_id = $imp['id'];
  }

  // Insertar contadores actuales
  $qContador = $conn->prepare("INSERT INTO contadores_mensuales (impresora_id, mes, total_paginas, paginas_color, paginas_bn, paginas_duplex, paginas_simples)
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
      total_paginas = VALUES(total_paginas),
      paginas_color = VALUES(paginas_color),
      paginas_bn = VALUES(paginas_bn),
      paginas_duplex = VALUES(paginas_duplex),
      paginas_simples = VALUES(paginas_simples)");
  $qContador->bind_param("isiiiii", $impresora_id, $mes, $total_actual, $color_actual, $bn_actual, $duplex_actual, $simples_actual);
  $qContador->execute();

  // Consultar mes anterior
  $mes_anterior = date('Y-m-01', strtotime('-1 month', strtotime($mes)));
  $qAnt = $conn->prepare("SELECT * FROM contadores_mensuales WHERE impresora_id = ? AND mes = ?");
  $qAnt->bind_param("is", $impresora_id, $mes_anterior);
  $qAnt->execute();
  $resAnt = $qAnt->get_result();
  $prev = $resAnt->fetch_assoc();

  // Calcular consumo mensual
  $consumo_total   = $prev ? max(0, $total_actual  - intval($prev['total_paginas']))     : 0;
  $consumo_color   = $prev ? max(0, $color_actual  - intval($prev['paginas_color']))     : 0;
  $consumo_bn      = $prev ? max(0, $bn_actual     - intval($prev['paginas_bn']))        : 0;
  $consumo_duplex  = $prev ? max(0, $duplex_actual - intval($prev['paginas_duplex']))    : 0;
  $consumo_simples = $prev ? max(0, $simples_actual - intval($prev['paginas_simples']))  : 0;

  // Insertar consumos mensuales
  $qConsumo = $conn->prepare("INSERT INTO consumos_mensuales (impresora_id, mes, consumo_total, consumo_color, consumo_bn, consumo_duplex, consumo_simples)
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
      consumo_total = VALUES(consumo_total),
      consumo_color = VALUES(consumo_color),
      consumo_bn = VALUES(consumo_bn),
      consumo_duplex = VALUES(consumo_duplex),
      consumo_simples = VALUES(consumo_simples)");
  $qConsumo->bind_param("isiiiii", $impresora_id, $mes, $consumo_total, $consumo_color, $consumo_bn, $consumo_duplex, $consumo_simples);
  $qConsumo->execute();

  // Validación para visualización
  $validacion = ($consumo_total === $consumo_color + $consumo_bn && $consumo_total === $consumo_duplex + $consumo_simples) ? "✅" : "⚠️";

  $datos[] = [
    "numero_serie" => $numero_serie,
    "modelo"       => $modelo,
    "departamento" => $departamento,
    "ubicacion"    => $ubicacion,
    "mes"          => $mes,
    "total"        => $consumo_total,
    "color"        => $consumo_color,
    "bn"           => $consumo_bn,
    "duplex"       => $consumo_duplex,
    "simples"      => $consumo_simples,
    "validacion"   => $validacion
  ];
}

echo json_encode($datos);
?>