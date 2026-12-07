<?php
session_start();
require_once "conexion.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$mensaje = "";
$error = "";
$app_editar = null;

if (isset($_GET["eliminar"])) {
    $id_eliminar = intval($_GET["eliminar"]);
    try {
        $sql = "DELETE FROM aplicaciones WHERE id = ?";
        $consulta = $pdo->prepare($sql);
        $consulta->execute([$id_eliminar]);
        $mensaje = "Aplicación eliminada correctamente.";
    } catch (PDOException $e) {
        $error = "No se pudo eliminar la aplicación.";
    }
}

if (isset($_GET["editar"])) {
    $id_editar = intval($_GET["editar"]);
    $sql = "SELECT * FROM aplicaciones WHERE id = ?";
    $consulta = $pdo->prepare($sql);
    $consulta->execute([$id_editar]);
    $app_editar = $consulta->fetch();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre_app = trim($_POST["nombre_app"] ?? "");
    $es_productiva = intval($_POST["es_productiva"] ?? 0);
    $id_app = intval($_POST["id_app"] ?? 0);

    if ($nombre_app === "") {
        $error = "Por favor, ingresa el nombre de la aplicación.";
    } else {
        try {
            if ($id_app > 0) {
                $sql = "UPDATE aplicaciones SET nombre_app = ?, es_productiva = ? WHERE id = ?";
                $consulta = $pdo->prepare($sql);
                $consulta->execute([$nombre_app, $es_productiva, $id_app]);
                $mensaje = "Aplicación modificada correctamente.";
            } else {
                $sql = "INSERT INTO aplicaciones (nombre_app, es_productiva) VALUES (?, ?)";
                $consulta = $pdo->prepare($sql);
                $consulta->execute([$nombre_app, $es_productiva]);
                $mensaje = "Aplicación agregada correctamente.";
            }
        } catch (PDOException $e) {
            $error = "No fue posible guardar la aplicación.";
        }
    }
}

$sql = "SELECT id, nombre_app, es_productiva FROM aplicaciones ORDER BY nombre_app ASC";
$consulta = $pdo->prepare($sql);
$consulta->execute();
$aplicaciones = $consulta->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Apps</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <nav>
        <a href="dashboard.php">Volver al Inicio</a> |
        <a href="logout.php">Cerrar sesión</a>
    </nav>

    <h2>Gestión de Aplicaciones</h2>
    <p>Hola, <strong><?= htmlspecialchars($_SESSION["nombre_completo"]) ?></strong>.</p>

    <?php if ($error !== ""): ?>
        <p style="color: red;"><strong><?= $error ?></strong></p>
    <?php endif; ?>

    <?php if ($mensaje !== ""): ?>
        <p style="color: green;"><strong><?= $mensaje ?></strong></p>
    <?php endif; ?>

    <form method="POST" action="apps.php">
        <input type="hidden" name="id_app" value="<?= $app_editar["id"] ?? 0 ?>">

        <div>
            <label for="nombre_app"><strong>Nombre de la App:</strong></label>
            <input type="text" id="nombre_app" name="nombre_app" value="<?= htmlspecialchars($app_editar["nombre_app"] ?? "") ?>" required>
        </div>
        <br>

        <div>
            <label for="es_productiva"><strong>Tipo:</strong></label>
            <select id="es_productiva" name="es_productiva">
                <option value="1" <?= ($app_editar["es_productiva"] ?? 1) == 1 ? "selected" : "" ?>>Productiva</option>
                <option value="0" <?= ($app_editar["es_productiva"] ?? 1) == 0 ? "selected" : "" ?>>No productiva</option>
            </select>
        </div>
        <br>

        <button type="submit"><?= $app_editar ? "Guardar Cambios" : "Agregar App" ?></button>
        <?php if ($app_editar): ?>
            <a href="apps.php">Cancelar</a>
        <?php endif; ?>
    </form>

    <br>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Aplicación</th>
                <th>Tipo</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($aplicaciones as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app["nombre_app"]) ?></td>
                    <td><?= $app["es_productiva"] == 1 ? "Productiva" : "No productiva" ?></td>
                    <td>
                        <a href="apps.php?editar=<?= $app["id"] ?>">Editar</a> |
                        <a href="apps.php?eliminar=<?= $app["id"] ?>">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <script src="charts.js"></script>
</body>
</html>
