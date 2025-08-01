<?php
require_once 'db_config.php'; // conexión
$limite = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$inicio = ($pagina - 1) * $limite;

// Total de registros para paginación
$total_sql = "SELECT COUNT(*) FROM consumos_mensuales";
$total_result = $conn->query($total_sql);
$total_registros = $total_result->fetch_row()[0];
$total_paginas = ceil($total_registros / $limite);

// Consulta principal con JOIN
$sql = "SELECT CONCAT(i.modelo, ' - ', i.numero_serie) AS impresora, cm.mes, cm.anio, cm.total_paginas
        FROM consumos_mensuales cm
        JOIN impresoras i ON cm.impresora_id = i.id
        ORDER BY cm.anio DESC, cm.mes DESC
        LIMIT $inicio, $limite";

$resultado = $conn->query($sql);
?>
