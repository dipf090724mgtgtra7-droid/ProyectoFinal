<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$usuario_id = $_SESSION['user_id'];
$mensaje = "";
$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $edad = intval($_POST['edad']);
    $horas = $_POST['horas'] ?? [];
    $fecha = date('Y-m-d');
    $guardados = 0;

    if ($edad > 0) {
        mysqli_query($conexion, "UPDATE usuarios SET edad = $edad WHERE id = $usuario_id");
        foreach ($horas as $app_id => $cantidad) {
            $app_id = intval($app_id);
            $cantidad = floatval($cantidad);

            if ($cantidad > 0) {
                $sql = "INSERT INTO registro_uso (usuario_id, app_id, horas_uso, fecha) 
                        VALUES ($usuario_id, $app_id, $cantidad, '$fecha')";
                mysqli_query($conexion, $sql);
                $guardados++;
            }
        }
        if ($guardados > 0) {
            $mensaje = "¡Encuesta guardada! Se registraron $guardados aplicaciones.";
        } else {
            $error = "Ingresa horas mayores a 0 en al menos una aplicación.";
        }
    } else {
        $error = "Ingresa una edad válida.";
    }
}
$resUsuario = mysqli_query($conexion, "SELECT edad FROM usuarios WHERE id = $usuario_id");
$usuario = mysqli_fetch_assoc($resUsuario);
$edad_actual = $usuario['edad'] ?? '';
$aplicaciones = mysqli_query($conexion, "SELECT id, nombre_app FROM aplicaciones ORDER BY nombre_app ASC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Encuesta de Uso de Apps</title>
</head>
<body>

    <nav>
        <a href="dashboard.php">Volver al Dashboard</a> | 
        <a href="logout.php">Cerrar sesión</a>
    </nav>

    <h2>Cuestionario de Uso de Aplicaciones</h2>
    <p>Hola, <strong><?= htmlspecialchars($_SESSION['nombre_completo']) ?></strong>. Indica tu edad y las horas de uso hoy.</p>

    <?php if ($error) echo "<p style='color:red;'><strong>$error</strong></p>"; ?>
    <?php if ($mensaje) echo "<p style='color:green;'><strong>$mensaje</strong></p>"; ?>

    <form method="POST">
        <label><strong>Tu edad:</strong></label>
        <input type="number" name="edad" min="5" max="120" value="<?= $edad_actual ?>" required>
        <br><br>
        <table border="1" cellpadding="8" cellspacing="0">
            <tr>
                <th>Aplicación</th>
                <th>Horas de uso (ej. 1.5)</th>
            </tr>
            <?php while ($app = mysqli_fetch_assoc($aplicaciones)): ?>
            <tr>
                <td><?= htmlspecialchars($app['nombre_app']) ?></td>
                <td>
                    <input type="number" step="0.1" min="0" max="24" name="horas[<?= $app['id'] ?>]" placeholder="0">
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        <br>
        <button type="submit">Enviar Respuestas</button>
    </form>

</body>
</html>
