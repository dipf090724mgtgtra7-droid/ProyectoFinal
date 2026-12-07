<?php
session_start();
require 'conexion.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol = $_POST['rol'] ?? 'usuario';

    if (!empty($nombre_completo) && !empty($usuario) && !empty($correo) && !empty($password)) {
       
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre_completo, usuario, correo, password_hash, rol) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nombre_completo, $usuario, $correo, $password_hash, $rol]);
            $mensaje = "Usuario registrado correctamente. Ya puedes iniciar sesión.";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "El nombre de usuario o el correo ya están registrados.";
            } else {
                $error = "Error al registrar: " . $e->getMessage();
            }
        }
    } else {
        $error = "Todos los campos son obligatorios.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Usuario - Sistema de Encuestas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="box">
        <h2>Crear Usuario</h2>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($mensaje): ?>
            <div class="exito"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <form method="POST" action="registro.php">
            <input type="text" name="nombre_completo" placeholder="Nombre completo" required>
            <input type="text" name="usuario" placeholder="Nombre de usuario" required>
            <input type="email" name="correo" placeholder="Correo electrónico" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <select name="rol">
                <option value="usuario">Usuario</option>
                <option value="administrador">Administrador</option>
            </select>
            <button type="submit">Registrar</button>
        </form>

        <a href="index.php" class="link">Volver al inicio de sesión</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="dashboard.php" class="link">Volver al Dashboard</a>
        <?php endif; ?>
    </div>
    <script src="charts.js"></script>
</body>
</html>
