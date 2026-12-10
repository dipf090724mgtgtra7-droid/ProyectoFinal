<?php
session_start();
require_once "conexion.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}
$usuario_id = $_SESSION["user_id"];
$mensaje = "";
$error = "";

$opciones_sexo = ["Femenino", "Masculino", "Otro"];
$opciones_escolaridad = ["Primaria", "Secundaria", "Preparatoria", "Licenciatura"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $edad = intval($_POST["edad"] ?? 0);
    $sexo = $_POST["sexo"] ?? "";
    $escolaridad = $_POST["escolaridad"] ?? "";
    $horas = $_POST["horas"] ?? [];
    $fecha = date("Y-m-d");

    $total_horas = 0;
    foreach ($horas as $cantidad) {
        $val = floatval($cantidad);
        if ($val >= 0) {
            $total_horas += $val;
        }
    }

    if ($edad <= 0) {
        $error = "Por favor, ingresa una edad valida.";
    } elseif (!in_array($sexo, $opciones_sexo, true)) {
        $error = "Por favor, selecciona un sexo valido.";
    } elseif (!in_array($escolaridad, $opciones_escolaridad, true)) {
        $error = "Por favor, selecciona un nivel de escolaridad valido.";
    } elseif ($total_horas <= 0) {
        $error = "Debes ingresar horas mayores a 0 en al menos una aplicacion.";
    } elseif ($total_horas > 24) {
        $error = "La suma total de horas ($total_horas hrs) no puede sobrepasar las 24 horas al dia.";
    } else {
        try {
            $sql = "UPDATE usuarios SET edad = ?, sexo = ?, escolaridad = ? WHERE id = ?";
            $consulta = $pdo->prepare($sql);
            $consulta->execute([$edad, $sexo, $escolaridad, $usuario_id]);

           $encuesta_id = uniqid("enc_", true);
            $sql = "INSERT INTO registro_uso (encuesta_id, usuario_id, app_id, horas_uso, fecha) VALUES (?, ?, ?, ?, ?)";
            $consulta = $pdo->prepare($sql);
            $guardados = 0;

            foreach ($horas as $app_id => $cantidad) {
                $cantidad = floatval($cantidad);
                if ($cantidad > 0) {
                    $consulta->execute([$encuesta_id, $usuario_id, $app_id, $cantidad, $fecha]);
                    $guardados++;
                }
            }

            $mensaje = "Encuesta guardada correctamente. Se registraron $guardados aplicaciones ($total_horas hrs en total).";
        } catch (PDOException $e) {
            $error = "No fue posible guardar la encuesta.";
        }
    }
}

$sql = "SELECT edad, sexo, escolaridad FROM usuarios WHERE id = ?";
$consulta = $pdo->prepare($sql);
$consulta->execute([$usuario_id]);
$usuario = $consulta->fetch();

$edad_actual = $usuario["edad"] ?? "";
$sexo_actual = $usuario["sexo"] ?? "";
$escolaridad_actual = $usuario["escolaridad"] ?? "";

$sql = "SELECT id, nombre_app FROM aplicaciones ORDER BY nombre_app ASC";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$aplicaciones = $consulta->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Encuesta de Uso de Apps</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav>
        <a href="dashboard.php">Volver al Inicio</a> | 
        <a href="logout.php">Cerrar sesion</a>
    </nav>
    <h2>Cuestionario de Uso de Aplicaciones</h2>
    <p>Hola, <strong><?= htmlspecialchars($_SESSION["nombre_completo"]) ?></strong>. Completa tus datos y las horas que usaste cada aplicacion hoy.</p>

    <?php if ($error !== ""): ?>
        <p style="color: red;"><strong><?= $error ?></strong></p>
    <?php endif; ?>

    <?php if ($mensaje !== ""): ?>
        <p style="color: green;"><strong><?= $mensaje ?></strong></p>
    <?php endif; ?>

    <form method="POST" action="encuesta.php">
        <div>
            <label for="edad"><strong>Tu edad:</strong></label>
            <input type="number" id="edad" name="edad" min="5" max="90" value="<?= htmlspecialchars($edad_actual) ?>" required>
        </div>
        <br>

        <div>
            <label for="sexo"><strong>Sexo:</strong></label>
            <select id="sexo" name="sexo" required>
                <option value="" disabled <?= $sexo_actual === "" ? "selected" : "" ?>>-- Selecciona tu sexo --</option>
                <?php foreach ($opciones_sexo as $opcion): ?>
                    <option value="<?= $opcion ?>" <?= $sexo_actual === $opcion ? "selected" : "" ?>>
                        <?= $opcion ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <br>

        <div>
            <label for="escolaridad"><strong>Escolaridad:</strong></label>
            <select id="escolaridad" name="escolaridad" required>
                <option value="" disabled <?= $escolaridad_actual === "" ? "selected" : "" ?>>-- Selecciona tu escolaridad --</option>
                <?php foreach ($opciones_escolaridad as $nivel): ?>
                    <option value="<?= $nivel ?>" <?= $escolaridad_actual === $nivel ? "selected" : "" ?>>
                        <?= $nivel ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <br>

        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Aplicacion</th>
                    <th>Horas de uso en aplicaciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($aplicaciones as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app["nombre_app"]) ?></td>
                    <td>
                        <input type="number" step="0.5" min="0" max="24" name="horas[<?= $app["id"] ?>]" placeholder="0">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <br>
        <button type="submit">Enviar Respuestas</button>
    </form>
    <script src="charts.js"></script>
</body>
</html>