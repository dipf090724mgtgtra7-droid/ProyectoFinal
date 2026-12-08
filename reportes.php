<?php
session_start();
require_once "conexion.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: dashboard.php");
    exit;
}

// 1. Promedio de horas por aplicacion (General)
$sql = "SELECT a.nombre_app, a.es_productiva, ROUND(AVG(r.horas_uso), 2) AS promedio_horas, COUNT(r.id) AS total_registros
        FROM registro_uso r
        JOIN aplicaciones a ON r.app_id = a.id
        GROUP BY a.id, a.nombre_app, a.es_productiva
        ORDER BY promedio_horas DESC";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_general = $consulta->fetchAll();

// 2. Promedio en apps productivas
$sql = "SELECT a.nombre_app, ROUND(AVG(r.horas_uso), 2) AS promedio_horas
        FROM registro_uso r
        JOIN aplicaciones a ON r.app_id = a.id
        WHERE a.es_productiva = 1
        GROUP BY a.id, a.nombre_app
        ORDER BY promedio_horas DESC";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_productivas = $consulta->fetchAll();

// 3. Promedio en apps no productivas
$sql = "SELECT a.nombre_app, ROUND(AVG(r.horas_uso), 2) AS promedio_horas
        FROM registro_uso r
        JOIN aplicaciones a ON r.app_id = a.id
        WHERE a.es_productiva = 0
        GROUP BY a.id, a.nombre_app
        ORDER BY promedio_horas DESC";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_no_productivas = $consulta->fetchAll();

// 4. Promedio diario por grupo de edades
$sql = "SELECT
            CASE
                WHEN d.edad < 18 THEN 'Menores de 18'
                WHEN d.edad <= 25 THEN '18 a 25 años'
                WHEN d.edad <= 40 THEN '26 a 40 años'
                ELSE 'Mayores de 40'
            END AS grupo_edad,
            ROUND(AVG(d.horas_dia), 2) AS promedio_horas
        FROM (
            SELECT u.id, u.edad, r.fecha, SUM(r.horas_uso) AS horas_dia
            FROM registro_uso r
            JOIN usuarios u ON r.usuario_id = u.id
            WHERE u.edad IS NOT NULL
            GROUP BY u.id, u.edad, r.fecha
        ) d
        GROUP BY grupo_edad";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_edades = $consulta->fetchAll();

// 5. Promedio diario por sexo (Total, Productivas y No Productivas)
$sql = "SELECT
            d.sexo,
            ROUND(AVG(d.horas_dia), 2) AS promedio_total,
            ROUND(AVG(d.horas_prod), 2) AS promedio_productivas,
            ROUND(AVG(d.horas_no_prod), 2) AS promedio_no_productivas
        FROM (
            SELECT 
                u.id, 
                u.sexo, 
                r.fecha, 
                SUM(r.horas_uso) AS horas_dia,
                SUM(CASE WHEN a.es_productiva = 1 THEN r.horas_uso ELSE 0 END) AS horas_prod,
                SUM(CASE WHEN a.es_productiva = 0 THEN r.horas_uso ELSE 0 END) AS horas_no_prod
            FROM registro_uso r
            JOIN usuarios u ON r.usuario_id = u.id
            JOIN aplicaciones a ON r.app_id = a.id
            WHERE u.sexo IS NOT NULL
            GROUP BY u.id, u.sexo, r.fecha
        ) d
        GROUP BY d.sexo";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_sexo = $consulta->fetchAll();

// 6. Promedio diario por escolaridad (Total, Productivas y No Productivas)
$sql = "SELECT
            d.escolaridad,
            ROUND(AVG(d.horas_dia), 2) AS promedio_total,
            ROUND(AVG(d.horas_prod), 2) AS promedio_productivas,
            ROUND(AVG(d.horas_no_prod), 2) AS promedio_no_productivas
        FROM (
            SELECT 
                u.id, 
                u.escolaridad, 
                r.fecha, 
                SUM(r.horas_uso) AS horas_dia,
                SUM(CASE WHEN a.es_productiva = 1 THEN r.horas_uso ELSE 0 END) AS horas_prod,
                SUM(CASE WHEN a.es_productiva = 0 THEN r.horas_uso ELSE 0 END) AS horas_no_prod
            FROM registro_uso r
            JOIN usuarios u ON r.usuario_id = u.id
            JOIN aplicaciones a ON r.app_id = a.id
            WHERE u.escolaridad IS NOT NULL
            GROUP BY u.id, u.escolaridad, r.fecha
        ) d
        GROUP BY d.escolaridad
        ORDER BY FIELD(d.escolaridad, 'Primaria', 'Secundaria', 'Preparatoria', 'Licenciatura')";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$reporte_escolaridad = $consulta->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes de Uso</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav>
        <a href="dashboard.php">Volver al Inicio</a> |
        <a href="logout.php">Cerrar sesion</a>
    </nav>

    <h2>Reportes de Uso (Promedio de Horas)</h2>
    <p>Hola, <strong><?= htmlspecialchars($_SESSION["nombre_completo"]) ?></strong>.</p>

    <h3>Promedio de horas por aplicacion (General)</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Aplicacion</th>
                <th>Tipo</th>
                <th>Promedio de horas</th>
                <th>Encuestas registradas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_general as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["nombre_app"]) ?></td>
                    <td><?= $fila["es_productiva"] == 1 ? "Productiva" : "No productiva" ?></td>
                    <td><?= $fila["promedio_horas"] ?> hrs</td>
                    <td><?= $fila["total_registros"] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Promedio diario por sexo</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Sexo</th>
                <th>Promedio total diario</th>
                <th>Promedio en productivas</th>
                <th>Promedio en no productivas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_sexo as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["sexo"]) ?></td>
                    <td><strong><?= $fila["promedio_total"] ?> hrs</strong></td>
                    <td><?= $fila["promedio_productivas"] ?> hrs</td>
                    <td><?= $fila["promedio_no_productivas"] ?> hrs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Promedio diario por escolaridad</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Escolaridad</th>
                <th>Promedio total diario</th>
                <th>Promedio en productivas</th>
                <th>Promedio en no productivas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_escolaridad as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["escolaridad"]) ?></td>
                    <td><strong><?= $fila["promedio_total"] ?> hrs</strong></td>
                    <td><?= $fila["promedio_productivas"] ?> hrs</td>
                    <td><?= $fila["promedio_no_productivas"] ?> hrs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Promedio diario por grupo de edades</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Grupo de edad</th>
                <th>Promedio de horas diarias</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_edades as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["grupo_edad"]) ?></td>
                    <td><?= $fila["promedio_horas"] ?> hrs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Promedio de horas en apps productivas</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Aplicacion</th>
                <th>Promedio de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_productivas as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["nombre_app"]) ?></td>
                    <td><?= $fila["promedio_horas"] ?> hrs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Promedio de horas en apps no productivas</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Aplicacion</th>
                <th>Promedio de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_no_productivas as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["nombre_app"]) ?></td>
                    <td><?= $fila["promedio_horas"] ?> hrs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <script src="charts.js"></script>
</body>
</html>
