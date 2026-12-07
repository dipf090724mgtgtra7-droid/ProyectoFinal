<?php
session_start();
require 'conexion.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_ingresado = trim($_POST['usuario'] ?? '');
    $password_ingresada = $_POST['password'] ?? '';

    if (!empty($usuario_ingresado) && !empty($password_ingresada)) {
        $stmt = $pdo->prepare("SELECT id, nombre_completo, usuario, correo, password_hash, rol FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario_ingresado]);
        $user = $stmt->fetch();

        if ($user && password_verify($password_ingresada, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nombre_completo'] = $user['nombre_completo'];
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['correo'] = $user['correo'];
            $_SESSION['rol'] = $user['rol'];

            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Usuario o contraseña incorrectos.";
        }
    } else {
        $error = "Por favor, completa todos los campos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar Sesion - Sistema de Encuestas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-box">
        <h2>Iniciar Sesion</h2>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="index.php">
            <input type="text" name="usuario" placeholder="Usuario" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Entrar</button>
        </form>

        
        <a href="registro.php" class="btn-registro">Registrar usuario</a>
    </div>
    <script src="charts.js"></script>
</body>
</html>

