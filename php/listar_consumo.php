<?php
require 'db_config.php';
header('Content-Type: application/json');

// Parámetros opcionales de filtrado
$mes          = $_GET['mes'] ?? null;
$departamento = $_GET['departamento'] ?? null;
$serie        = $_GET['numero_serie'] ?? null;

$sql = "SELECT 
          i.numero_serie,
          i.modelo,
          i.tipo,
          i.ubicacion,
          i.departamento,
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
$types = "";

if ($mes) {
  $sql .= " AND c.mes = ?";
  $types .= "s";
  $params[] = $mes;
}

if ($departamento) {
  $sql .= " AND i.departamento = ?";
  $types .= "s";
  $params[] = $departamento;
}

if ($serie) {
  $sql .= " AND i.numero_serie = ?";
  $types .= "s";
  $params[] = $serie;
}

$sql .= " ORDER BY c.mes ASC, i.departamento ASC";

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
    "tipo"            => $row['tipo'],
    "ubicacion"       => $row['ubicacion'],
    "departamento"    => $row['departamento'],
    "mes"             => $row['mes'],
    "consumo_total"   => intval($row['consumo_total']),
    "color"           => intval($row['consumo_color']),
    "bn"              => intval($row['consumo_bn']),
    "duplex"          => intval($row['consumo_duplex']),
    "simples"         => intval($row['consumo_simples'])
  ];
}

echo json_encode($salida);
?>