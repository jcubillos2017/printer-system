<?php
header('Content-Type: application/json');
require_once 'db_config.php';

// Entrada desde JS
$input = json_decode(file_get_contents("php://input"), true);
$mes = $input['mes'] ?? null;
$impresora = $input['impresora'] ?? null;

if (!$mes) {
    echo json_encode(['error' => 'Mes no proporcionado']);
    exit;
}

$mesInicio = $mes . "-01";

$sql = "
    SELECT 
        i.id,
        CONCAT(i.modelo, ' - ', i.numero_serie) AS impresora,
        cm.consumo_color AS color,
        cm.consumo_bn AS bn,
        cm.consumo_duplex AS duplex,
        cm.consumo_simples AS simples,
        cm.total_paginas
    FROM consumos_mensuales cm
    JOIN impresoras i ON cm.impresora_id = i.id
    WHERE cm.mes = ?
";

$params = [$mesInicio];

if ($impresora) {
    $sql .= " AND i.id = ?";
    $params[] = $impresora;
}

$sql .= " ORDER BY cm.total_paginas DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$result = $stmt->get_result();
$datos = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($datos);
?>