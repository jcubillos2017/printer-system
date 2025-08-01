<?php
require 'db_config.php';
header('Content-Type: application/json');

// Último mes cargado
$qMes = $conn->query("SELECT MAX(mes) AS ultimo_mes FROM consumos_mensuales");
$ultimo = $qMes->fetch_assoc()['ultimo_mes'];

$sql = "SELECT 
          i.numero_serie,
          i.modelo,
          i.departamento,
          c.consumo_color,
          c.consumo_bn
        FROM consumos_mensuales c
        JOIN impresoras i ON c.impresora_id = i.id
        WHERE c.mes = ?
        ORDER BY GREATEST(c.consumo_color, c.consumo_bn) DESC
        LIMIT 10";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $ultimo);
$stmt->execute();
$res = $stmt->get_result();

$datos = [];
while ($row = $res->fetch_assoc()) {
  $tipo = ($row['consumo_color'] >= $row['consumo_bn']) ? "Color" : "B/N";
  $valor = max($row['consumo_color'], $row['consumo_bn']);
  $datos[] = [
    "serie"       => $row["numero_serie"],
    "modelo"      => $row["modelo"],
    "departamento"=> $row["departamento"],
    "tipo"        => $tipo,
    "consumo"     => intval($valor)
  ];
}

echo json_encode([
  "mes" => $ultimo,
  "top10" => $datos
]);
?>