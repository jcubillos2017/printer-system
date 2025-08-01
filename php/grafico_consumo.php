<?php
require 'db_config.php';
header('Content-Type: application/json');

// Parámetro opcional: año
$año = $_GET['año'] ?? date('Y');

// Consulta con agrupamiento por departamento y mes
$sql = "SELECT 
          i.departamento,
          DATE_FORMAT(c.mes, '%Y-%m') AS mes,
          SUM(c.consumo_total)   AS total,
          SUM(c.consumo_color)   AS color,
          SUM(c.consumo_bn)      AS bn,
          SUM(c.consumo_duplex)  AS duplex,
          SUM(c.consumo_simples) AS simples
        FROM consumos_mensuales c
        JOIN impresoras i ON c.impresora_id = i.id
        WHERE YEAR(c.mes) = ?
        GROUP BY i.departamento, mes
        ORDER BY mes ASC, i.departamento ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $año);
$stmt->execute();
$res = $stmt->get_result();

$datos = [];
while ($row = $res->fetch_assoc()) {
  $datos[] = [
    "departamento" => $row["departamento"],
    "mes"          => $row["mes"],
    "total"        => intval($row["total"]),
    "color"        => intval($row["color"]),
    "bn"           => intval($row["bn"]),
    "duplex"       => intval($row["duplex"]),
    "simples"      => intval($row["simples"])
  ];
}

echo json_encode($datos);
?>