<?php
session_start();
require_once "conexion.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: dashboard.php");
    exit;
}

$sql = "SELECT a.nombre_app, a.es_productiva, SUM(r.horas_uso) AS total_horas
        FROM registro_uso r
        JOIN aplicaciones a ON r.app_id = a.id
        GROUP BY a.id, a.nombre_app, a.es_productiva";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_general = $consulta->fetchAll();

$sql = "SELECT a.nombre_app, SUM(r.horas_uso) AS total_horas
        FROM registro_uso r
        JOIN aplicaciones a ON r.app_id = a.id
        WHERE a.es_productiva = 1
        GROUP BY a.id, a.nombre_app";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_productivas = $consulta->fetchAll();

$sql = "SELECT a.nombre_app, SUM(r.horas_uso) AS total_horas
        FROM registro_uso r
        JOIN aplicaciones a ON r.app_id = a.id
        WHERE a.es_productiva = 0
        GROUP BY a.id, a.nombre_app";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_no_productivas = $consulta->fetchAll();

$sql = "SELECT
            CASE
                WHEN u.edad < 18 THEN 'Menores de 18'
                WHEN u.edad <= 25 THEN '18 a 25 años'
                WHEN u.edad <= 40 THEN '26 a 40 años'
                ELSE 'Mayores de 40'
            END AS grupo_edad,
            SUM(r.horas_uso) AS total_horas
        FROM registro_uso r
        JOIN usuarios u ON r.usuario_id = u.id
        GROUP BY grupo_edad";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_edades = $consulta->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav>
        <a href="dashboard.php">Volver al Inicio</a> |
        <a href="logout.php">Cerrar sesion</a>
    </nav>

    <h2>Reportes de Uso</h2>
    <p>Hola, <strong><?= htmlspecialchars($_SESSION["nombre_completo"]) ?></strong>.</p>

    <h3>Horas de uso por aplicaciones en general</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Aplicación</th>
                <th>Tipo</th>
                <th>Total de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_general as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["nombre_app"]) ?></td>
                    <td><?= $fila["es_productiva"] == 1 ? "Productiva" : "No productiva" ?></td>
                    <td><?= $fila["total_horas"] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Horas en apps productivas</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Aplicacion</th>
                <th>Total de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_productivas as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["nombre_app"]) ?></td>
                    <td><?= $fila["total_horas"] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Horas en apps no productivas</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Aplicacion</th>
                <th>Total de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_no_productivas as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["nombre_app"]) ?></td>
                    <td><?= $fila["total_horas"] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Horas en el celular por grupo de edades</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Grupo de edad</th>
                <th>Total de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_edades as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["grupo_edad"]) ?></td>
                    <td><?= $fila["total_horas"] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <script src="charts.js"></script>
</body>
</html>