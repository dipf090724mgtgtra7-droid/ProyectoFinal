<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Encuestas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    
    <nav>
        <div>
            <a href="dashboard.php"><strong>Inicio</strong></a><br>
            <?php if ($_SESSION['rol'] === 'administrador'): ?>
                <a href="apps.php">Registrar Apps</a><br>
                <a href="reportes.php">Ver Reportes</a><br>
                <a href="encuesta.php">Responder Encuesta</a><br>
            <?php else: ?>
                <a href="encuesta.php">Responder Encuesta</a><br>
            <?php endif; ?>
        </div>
        <a href="logout.php" class="logout">Cerrar sesion</a>
    </nav>

    <div class="container">
      
        <div class="card">
            <h2>Bienvenido, <?= htmlspecialchars($_SESSION['nombre_completo']) ?></h2>
            <p><strong>Usuario:</strong> <?= htmlspecialchars($_SESSION['usuario']) ?></p>
            <p><strong>Correo:</strong> <?= htmlspecialchars($_SESSION['correo']) ?></p>
            <p><strong>Rol en el sistema:</strong> <?= ucfirst(htmlspecialchars($_SESSION['rol'])) ?></p>
        </div>

        <div class="card">
            <h3>Resumen del Sistema</h3>
            <?php if ($_SESSION['rol'] === 'administrador'): ?>
                <p>Tienes permisos de <strong>Administrador</strong>: puedes registrar nuevas aplicaciones para encuestas y consultar los reportes generales.</p>
            <?php else: ?>
                <p>Tienes permisos de <strong>Usuario</strong>: puedes participar en las encuestas disponibles.</p>
            <?php endif; ?>
        </div>
    </div>
    <script src="charts.js"></script>
</body>
</html>
