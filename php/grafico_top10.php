<?php
require 'db_config.php';
header('Content-Type: application/json');

// Obtener el último mes cargado
//$qMes = $conn->query("SELECT MAX(mes) AS ultimo_mes FROM consumos_mensuales");
//$ultimo = $qMes->fetch_assoc()['ultimo_mes'];

$mes = $_GET['mes'] ?? '';
$anio = $_GET['anio'] ?? '';

if ($mes && $anio ) {
    $fecha = "$anio-$mes-01";

} else {
    $qMes = $conn->query("SELECT MAX(mes) AS ultimo_mes FROM consumos_mensuales");
    $row  = $qMes->fetch_assoc();
    $fecha = $row["ultimo_mes"]; // ✅ usamos directamente el resultado

}

if (!$fecha) {
  echo json_encode(["mes" => null, "top10" => [], "error" => "No hay datos disponibles"]);
  exit;
}
$sql = "SELECT 
          i.numero_serie,
          i.modelo,
          i.departamento,
          i.ubicacion,
          c.consumo_total
        FROM consumos_mensuales c
        JOIN impresoras i ON c.impresora_id = i.id
        WHERE c.mes = ?
        ORDER BY c.consumo_total DESC
        LIMIT 10";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $fecha);
$stmt->execute();
$res = $stmt->get_result();

$datos = [];
while ($row = $res->fetch_assoc()) {
  $datos[] = [
    "serie"       => $row["numero_serie"],
    "modelo"      => $row["modelo"],
    "departamento"=> $row["departamento"],
    "ubicacion"   => $row["ubicacion"],
    "total"       => intval($row["consumo_total"])
  ];
}

echo json_encode(["mes" => $fecha, "top10" => $datos]);
?>