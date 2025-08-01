<?php
function validarRegistro($registro) {
  $errores = [];

  if (empty($registro['fecha']) || !validaFecha($registro['fecha'])) {
    $errores[] = "Fecha inválida";
  }

  if (empty($registro['impresoraID'])) {
    $errores[] = "ID de impresora faltante";
  }

  if (!is_numeric($registro['contador']) || $registro['contador'] < 0) {
    $errores[] = "Contador inválido o negativo";
  }

  return $errores;
}

function validaFecha($fecha) {
  $d = DateTime::createFromFormat('Y-m-d', $fecha);
  return $d && $d->format('Y-m-d') === $fecha;
}
?>