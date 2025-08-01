<?php
require 'db_config.php';
header('Content-Type: application/json');

// Definir el rango de meses
$inicio = new DateTime("2024-11-01");
$fin    = new DateTime("2025-06-01");
$meses = [];

while ($inicio <= $fin) {
  $meses[] = $inicio->format("Y-m-01");
  $inicio->modify("+1 month");
}

// Obtener impresoras
$q1 = $conn->query("SELECT id, numero_serie, modelo, departamento FROM impresoras");
$impresoras = [];
while ($row = $q1->fetch_assoc()) {
  $impresoras[$row['id']] = [
    "serie" => $row['numero_serie'],
    "modelo" => $row['modelo'],
    "departamento" => $row['departamento'],
    "meses" => array_fill_keys($meses, false) // inicia todos en false
  ];
}

// Verificar registros existentes por mes
$q2 = $conn->query("SELECT impresora_id, mes FROM contadores_mensuales");
while ($row = $q2->fetch_assoc()) {
  $id   = $row['impresora_id'];
  $mes  = $row['mes'];
  if (isset($impresoras[$id]['meses'][$mes])) {
    $impresoras[$id]['meses'][$mes] = true;
  }
}

echo json_encode($impresoras);
?>