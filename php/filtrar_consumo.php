<?php
require 'db_config.php';
header('Content-Type: application/json');

// Parámetros opcionales
$anio   = $_GET['anio']   ?? null;
$desde  = $_GET['desde']  ?? null;
$hasta  = $_GET['hasta']  ?? null;
$serie  = $_GET['serie']  ?? null;

$sql = "SELECT 
          i.numero_serie,
          i.modelo,
          i.departamento,
          i.ubicacion,
          c.mes,
          c.consumo_total,
          c.consumo_color,
          c.consumo_bn,
          c.consumo_duplex,
          c.consumo_simples
        FROM consumos_mensuales c
        JOIN impresoras i ON c.impresora_id = i.id
        WHERE 1=1";

$params = [];
$types  = "";

// Filtro por año
if ($anio) {
  $sql .= " AND YEAR(c.mes) = ?";
  $types .= "s";
  $params[] = $anio;
}

// Filtro por rango
if ($desde && $hasta) {
  $sql .= " AND c.mes BETWEEN ? AND ?";
  $types .= "ss";
  $params[] = $desde;
  $params[] = $hasta;
}

// Filtro por impresora
if ($serie) {
  $sql .= " AND i.numero_serie = ?";
  $types .= "s";
  $params[] = $serie;
}

$sql .= " ORDER BY c.mes ASC, i.numero_serie ASC";

$stmt = $conn->prepare($sql);
if (count($params)) {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

$salida = [];
while ($row = $res->fetch_assoc()) {
  $salida[] = [
    "numero_serie"    => $row['numero_serie'],
    "modelo"          => $row['modelo'],
    "departamento"    => $row['departamento'],
    "ubicacion"       => $row['ubicacion'],
    "mes"             => $row['mes'],
    "total"           => intval($row['consumo_total']),
    "color"           => intval($row['consumo_color']),
    "bn"              => intval($row['consumo_bn']),
    "duplex"          => intval($row['consumo_duplex']),
    "simples"         => intval($row['consumo_simples'])
  ];
}

echo json_encode($salida);
?>