<?php
session_start();
require_once "conexion.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: dashboard.php");
    exit;
}

$sql = "SELECT 
            r.id AS registro_id,
            r.encuesta_id,
            r.usuario_id,
            r.horas_uso,
            r.fecha,
            u.edad,
            u.sexo,
            u.escolaridad,
            a.id AS app_id,
            a.nombre_app,
            a.es_productiva
        FROM registro_uso r
        JOIN usuarios u ON r.usuario_id = u.id
        JOIN aplicaciones a ON r.app_id = a.id";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$registros = $consulta->fetchAll(PDO::FETCH_ASSOC);

$apps_stats = [];
$encuestas = [];

foreach ($registros as $fila) {
    $app_id = $fila["app_id"];
    $horas = floatval($fila["horas_uso"]);

    if (!isset($apps_stats[$app_id])) {
        $apps_stats[$app_id] = [
            "nombre_app" => $fila["nombre_app"],
            "es_productiva" => $fila["es_productiva"],
            "suma_horas" => 0,
            "conteo" => 0
        ];
    }
    $apps_stats[$app_id]["suma_horas"] += $horas;
    $apps_stats[$app_id]["conteo"]++;

    $clave_encuesta = !empty($fila["encuesta_id"]) 
        ? $fila["encuesta_id"] 
        : $fila["usuario_id"] . "_" . $fila["fecha"];

    if (!isset($encuestas[$clave_encuesta])) {
        $encuestas[$clave_encuesta] = [
            "edad" => $fila["edad"],
            "sexo" => $fila["sexo"],
            "escolaridad" => $fila["escolaridad"],
            "total" => 0,
            "prod" => 0,
            "no_prod" => 0
        ];
    }

    $encuestas[$clave_encuesta]["total"] += $horas;
    if ($fila["es_productiva"] == 1) {
        $encuestas[$clave_encuesta]["prod"] += $horas;
    } else {
        $encuestas[$clave_encuesta]["no_prod"] += $horas;
    }
}

$reporte_general = [];
$reporte_productivas = [];
$reporte_no_productivas = [];

foreach ($apps_stats as $app) {
    $promedio = round($app["suma_horas"] / $app["conteo"], 2);
    $item = [
        "nombre_app" => $app["nombre_app"],
        "es_productiva" => $app["es_productiva"],
        "promedio_horas" => $promedio,
        "total_registros" => $app["conteo"]
    ];
    $reporte_general[] = $item;

    if ($app["es_productiva"] == 1) {
        $reporte_productivas[] = $item;
    } else {
        $reporte_no_productivas[] = $item;
    }
}

usort($reporte_general, fn($a, $b) => $b["promedio_horas"] <=> $a["promedio_horas"]);
usort($reporte_productivas, fn($a, $b) => $b["promedio_horas"] <=> $a["promedio_horas"]);
usort($reporte_no_productivas, fn($a, $b) => $b["promedio_horas"] <=> $a["promedio_horas"]);

$grupos_sexo = [];
$grupos_escolaridad = [];
$grupos_edad = [];

foreach ($encuestas as $enc) {
    if (!empty($enc["sexo"])) {
        $s = $enc["sexo"];
        if (!isset($grupos_sexo[$s])) {
            $grupos_sexo[$s] = ["total" => 0, "prod" => 0, "no_prod" => 0, "encuestas" => 0];
        }
        $grupos_sexo[$s]["total"] += $enc["total"];
        $grupos_sexo[$s]["prod"] += $enc["prod"];
        $grupos_sexo[$s]["no_prod"] += $enc["no_prod"];
        $grupos_sexo[$s]["encuestas"]++;
    }

    if (!empty($enc["escolaridad"])) {
        $esc = $enc["escolaridad"];
        if (!isset($grupos_escolaridad[$esc])) {
            $grupos_escolaridad[$esc] = ["total" => 0, "prod" => 0, "no_prod" => 0, "encuestas" => 0];
        }
        $grupos_escolaridad[$esc]["total"] += $enc["total"];
        $grupos_escolaridad[$esc]["prod"] += $enc["prod"];
        $grupos_escolaridad[$esc]["no_prod"] += $enc["no_prod"];
        $grupos_escolaridad[$esc]["encuestas"]++;
    }

    if (!empty($enc["edad"])) {
        $edad = intval($enc["edad"]);
        if ($edad < 18) {
            $rango = "Menores de 18";
        } elseif ($edad <= 25) {
            $rango = "18 a 25 años";
        } elseif ($edad <= 40) {
            $rango = "26 a 40 años";
        } else {
            $rango = "Mayores de 40";
        }

        if (!isset($grupos_edad[$rango])) {
            $grupos_edad[$rango] = ["total" => 0, "encuestas" => 0];
        }
        $grupos_edad[$rango]["total"] += $enc["total"];
        $grupos_edad[$rango]["encuestas"]++;
    }
}

$reporte_sexo = [];
foreach ($grupos_sexo as $sexo => $datos) {
    $n = $datos["encuestas"];
    $reporte_sexo[] = [
        "sexo" => $sexo,
        "encuestas" => $n,
        "promedio_total" => round($datos["total"] / $n, 2),
        "promedio_productivas" => round($datos["prod"] / $n, 2),
        "promedio_no_productivas" => round($datos["no_prod"] / $n, 2)
    ];
}

$orden_escolaridad = ["Primaria", "Secundaria", "Preparatoria", "Licenciatura"];
$reporte_escolaridad = [];
foreach ($orden_escolaridad as $nivel) {
    if (isset($grupos_escolaridad[$nivel])) {
        $datos = $grupos_escolaridad[$nivel];
        $n = $datos["encuestas"];
        $reporte_escolaridad[] = [
            "escolaridad" => $nivel,
            "encuestas" => $n,
            "promedio_total" => round($datos["total"] / $n, 2),
            "promedio_productivas" => round($datos["prod"] / $n, 2),
            "promedio_no_productivas" => round($datos["no_prod"] / $n, 2)
        ];
    }
}

$reporte_edades = [];
foreach ($grupos_edad as $rango => $datos) {
    $n = $datos["encuestas"];
    $reporte_edades[] = [
        "grupo_edad" => $rango,
        "encuestas" => $n,
        "promedio_horas" => round($datos["total"] / $n, 2)
    ];
}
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
                <th>Registros</th>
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

    <h3>Promedio por encuesta segun sexo</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Sexo</th>
                <th>Encuestas</th>
                <th>Promedio total</th>
                <th>Promedio en productivas</th>
                <th>Promedio en no productivas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_sexo as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["sexo"]) ?></td>
                    <td><?= $fila["encuestas"] ?></td>
                    <td><strong><?= $fila["promedio_total"] ?> hrs</strong></td>
                    <td><?= $fila["promedio_productivas"] ?> hrs</td>
                    <td><?= $fila["promedio_no_productivas"] ?> hrs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Promedio por encuesta segun escolaridad</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Escolaridad</th>
                <th>Encuestas</th>
                <th>Promedio total</th>
                <th>Promedio en productivas</th>
                <th>Promedio en no productivas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_escolaridad as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["escolaridad"]) ?></td>
                    <td><?= $fila["encuestas"] ?></td>
                    <td><strong><?= $fila["promedio_total"] ?> hrs</strong></td>
                    <td><?= $fila["promedio_productivas"] ?> hrs</td>
                    <td><?= $fila["promedio_no_productivas"] ?> hrs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>

    <h3>Promedio por encuesta segun grupo de edades</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Grupo de edad</th>
                <th>Encuestas</th>
                <th>Promedio de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reporte_edades as $fila): ?>
                <tr>
                    <td><?= htmlspecialchars($fila["grupo_edad"]) ?></td>
                    <td><?= $fila["encuestas"] ?></td>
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
