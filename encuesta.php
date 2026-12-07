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
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $edad = intval($_POST["edad"] ?? 0);
    $horas = $_POST["horas"] ?? [];
    $fecha = date("Y-m-d");

    if ($edad <= 0) {
        $error = "Por favor, ingresa una edad valida.";
    } else {
        try {
            $sql = "UPDATE usuarios SET edad = ? WHERE id = ?";
            $consulta = $pdo->prepare($sql);
            $consulta->execute([$edad, $usuario_id]);

            $sql = "INSERT INTO registro_uso (usuario_id, app_id, horas_uso, fecha) VALUES (?, ?, ?, ?)";
            $consulta = $pdo->prepare($sql);
            $guardados = 0;

            foreach ($horas as $app_id => $cantidad) {
                $cantidad = floatval($cantidad);
                if ($cantidad > 0) {
                    $consulta->execute([$usuario_id, $app_id, $cantidad, $fecha]);
                    $guardados++;
                }
            }
            if ($guardados > 0) {
                $mensaje = "Encuesta guardada correctamente. Se registraron $guardados aplicaciones.";
            } else {
                $error = "Debes ingresar horas mayores a 0 en al menos una aplicacion.";
            }
        } catch (PDOException $e) {
            $error = "No fue posible guardar la encuesta.";
        }
    }
}
$sql = "SELECT edad FROM usuarios WHERE id = ?";
$consulta = $pdo->prepare($sql);
$consulta->execute([$usuario_id]);
$usuario = $consulta->fetch();
$edad_actual = $usuario["edad"] ?? "";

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
        <a href="dashboard.php">Volver al Inicio</a><br> | 
        <a href="logout.php">Cerrar sesion</a>
    </nav>
    <h2>Cuestionario de Uso de Aplicaciones</h2>
    <p>Hola, <strong><?= htmlspecialchars($_SESSION["nombre_completo"]) ?></strong>. Indica tu edad y las horas que usaste cada aplicacion hoy.</p>

    <?php if ($error !== ""): ?>
        <p style="color: red;"><strong><?= $error ?></strong></p>
    <?php endif; ?>

    <?php if ($mensaje !== ""): ?>
        <p style="color: green;"><strong><?= $mensaje ?></strong></p>
    <?php endif; ?>

    <form method="POST" action="encuesta.php">
        <div>
            <label for="edad"><strong>Tu edad:</strong></label>
            <input type="number" id="edad" name="edad" min="5" max="120" value="<?= $edad_actual ?>" required>
        </div>
        <br>

        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Aplicacion</th>
                    <th>Horas de uso (ej. 1.5)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($aplicaciones as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app["nombre_app"]) ?></td>
                    <td>
                        <input type="number" step="0.1" min="0" max="24" name="horas[<?= $app["id"] ?>]" placeholder="0">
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