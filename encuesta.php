<?php
session_start();
require 'conexion.php';

// Verificar que el usuario haya iniciado sesión
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$mensaje = '';
$error = '';
$usuario_id = $_SESSION['user_id'];

// Obtener la edad actual del usuario (si ya la tiene guardada)
$stmtUser = $pdo->prepare("SELECT edad FROM usuarios WHERE id = ?");
$stmtUser->execute([$usuario_id]);
$datosUsuario = $stmtUser->fetch();
$edad_actual = $datosUsuario['edad'] ?? '';

// Obtener la lista de aplicaciones registradas en la base de datos
$stmtApps = $pdo->query("SELECT id, nombre_app FROM aplicaciones ORDER BY nombre_app ASC");
$aplicaciones = $stmtApps->fetchAll();

// Procesar el formulario cuando el usuario lo envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $edad = intval($_POST['edad'] ?? 0);
    $horas = $_POST['horas'] ?? []; // Arreglo con formato [app_id => cantidad_horas]
    $fecha_hoy = date('Y-m-d');

    if ($edad > 0) {
        try {
            $pdo->beginTransaction();

            // 1. Actualizar la edad del usuario
            $stmtUpdateEdad = $pdo->prepare("UPDATE usuarios SET edad = ? WHERE id = ?");
            $stmtUpdateEdad->execute([$edad, $usuario_id]);
            $edad_actual = $edad;

            // 2. Guardar las horas de cada aplicación donde se ingresó un valor mayor a 0
            $stmtInsertUso = $pdo->prepare("INSERT INTO registro_uso (usuario_id, app_id, horas_uso, fecha) VALUES (?, ?, ?, ?)");
            $registros_guardados = 0;

            foreach ($horas as $app_id => $cantidad) {
                $cantidad_float = floatval($cantidad);
                if ($cantidad_float > 0) {
                    $stmtInsertUso->execute([$usuario_id, $app_id, $cantidad_float, $fecha_hoy]);
                    $registros_guardados++;
                }
            }

            $pdo->commit();

            if ($registros_guardados > 0) {
                $mensaje = "¡Encuesta guardada correctamente! Se registraron $registros_guardados aplicaciones.";
            } else {
                $error = "Debes ingresar horas mayores a 0 en al menos una aplicación.";
            }

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error al guardar la encuesta: " . $e->getMessage();
        }
    } else {
        $error = "Por favor, ingresa una edad válida.";
    }
}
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
    <p>Hola, <strong><?= htmlspecialchars($_SESSION['nombre_completo']) ?></strong>. Indica tu edad y las horas que usaste cada aplicación hoy.</p>

    <?php if ($error): ?>
        <p style="color: red;"><strong><?= htmlspecialchars($error) ?></strong></p>
    <?php endif; ?>

    <?php if ($mensaje): ?>
        <p style="color: green;"><strong><?= htmlspecialchars($mensaje) ?></strong></p>
    <?php endif; ?>

    <form method="POST" action="encuesta.php">
        <div>
            <label for="edad"><strong>Tu edad:</strong></label>
            <input type="number" id="edad" name="edad" min="5" max="120" value="<?= htmlspecialchars($edad_actual) ?>" required>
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
                        <td><?= htmlspecialchars($app['nombre_app']) ?></td>
                        <td>
                            <input type="number" step="0.1" min="0" max="24" name="horas[<?= $app['id'] ?>]" placeholder="0">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <br>
        <button type="submit">Enviar Respuestas</button>
    </form>

</body>
</html>
