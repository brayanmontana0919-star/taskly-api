
<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

require "conexion.php";

$datos = json_decode(file_get_contents("php://input"), true) ?? [];
$accion = $_GET["accion"] ?? $datos["accion"] ?? "";

switch ($accion) {

    case "registro":
        $nombre = $datos["nombre"] ?? "";
        $correo = $datos["correo"] ?? "";
        $clave = $datos["contrasena"] ?? "";

        if (!$nombre || !$correo || !$clave) {
            echo json_encode(["error" => "Completa los campos"]);
            break;
        }

        $hash = password_hash($clave, PASSWORD_DEFAULT);
        $stmt = $conexion->prepare(
            "INSERT INTO usuarios (nombre, correo, contrasena) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("sss", $nombre, $correo, $hash);

        echo json_encode(["success" => $stmt->execute()]);
        break;

    case "login":
        $correo = $datos["correo"] ?? "";
        $clave = $datos["contrasena"] ?? "";

        $stmt = $conexion->prepare(
            "SELECT id, nombre, contrasena FROM usuarios WHERE correo = ?"
        );
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();

        if ($usuario && password_verify($clave, $usuario["contrasena"])) {
            echo json_encode([
                "success" => true,
                "usuario_id" => $usuario["id"],
                "nombre" => $usuario["nombre"]
            ]);
        } else {
            echo json_encode(["success" => false, "error" => "Datos incorrectos"]);
        }
        break;

    case "listar":
        $id = intval($_GET["usuario_id"] ?? 0);
        $stmt = $conexion->prepare(
            "SELECT id, titulo, completada FROM tareas WHERE usuario_id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $tareas = [];
        while ($fila = $resultado->fetch_assoc()) {
            $tareas[] = $fila;
        }

        echo json_encode($tareas);
        break;

    case "agregar":
        $id = intval($datos["usuario_id"] ?? 0);
        $titulo = trim($datos["titulo"] ?? "");

        $stmt = $conexion->prepare(
            "INSERT INTO tareas (usuario_id, titulo) VALUES (?, ?)"
        );
        $stmt->bind_param("is", $id, $titulo);

        echo json_encode(["success" => $stmt->execute()]);
        break;

    case "actualizar":
        $id = intval($datos["id"] ?? 0);
        $estado = intval($datos["completada"] ?? 0);

        $stmt = $conexion->prepare(
            "UPDATE tareas SET completada = ? WHERE id = ?"
        );
        $stmt->bind_param("ii", $estado, $id);

        echo json_encode(["success" => $stmt->execute()]);
        break;

    case "eliminar":
        $id = intval($datos["id"] ?? 0);

        $stmt = $conexion->prepare("DELETE FROM tareas WHERE id = ?");
        $stmt->bind_param("i", $id);

        echo json_encode(["success" => $stmt->execute()]);
        break;

    default:
        echo json_encode(["error" => "Acción no válida"]);
}
?>
