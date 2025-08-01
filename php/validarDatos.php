<?php
include 'validaciones.php';

// Supongamos que recibes los datos por POST en JSON
$input = json_decode(file_get_contents("php://input"), true);
$erroresGlobales = [];

foreach ($input as $registro) {
  $errores = validarRegistro($registro);
  if (!empty($errores)) {
    $erroresGlobales[] = [
      'registro' => $registro,
      'errores' => $errores
    ];
  }
}

$response = [
  'validacionExitosa' => empty($erroresGlobales),
  'errores' => $erroresGlobales
];

header('Content-Type: application/json');
echo json_encode($response);
?>