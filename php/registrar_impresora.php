<?php
require 'db_config.php';
header('Content-Type: application/json');

// Obtener datos desde POST
$datos = json_decode(file_get_contents("php://input"), true);

$serie       = $datos["numero_serie"]   ?? null;
$modelo      = $datos["modelo"]         ?? "";
$tipo        = $datos["tipo"]           ?? "";
$ubicacion   = $datos["ubicacion"]      ?? "";
$departamento= $datos["departamento"]   ?? "";

if (!$serie || !$tipo) {
  echo json_encode(["error" => "Faltan datos obligatorios"]);
  exit;
}

// Verificar existencia
$q = $conn->prepare("SELECT id FROM impresoras WHERE numero_serie = ?");
$q->bind_param("s", $serie);
$q->execute();
$res = $q->get_result();
if ($res->num_rows > 0) {
  echo json_encode(["error" => "Ya existe una impresora con ese número de serie"]);
  exit;
}

// Insertar
$insert = $conn->prepare("INSERT INTO impresoras (numero_serie, modelo, tipo, ubicacion, departamento)
                          VALUES (?, ?, ?, ?, ?)");
$insert->bind_param("sssss", $serie, $modelo, $tipo, $ubicacion, $departamento);
$ok = $insert->execute();

if ($ok) {
  echo json_encode(["exito" => true, "id" => $insert->insert_id]);
} else {
  echo json_encode(["error" => "No se pudo registrar la impresora"]);
}
?>