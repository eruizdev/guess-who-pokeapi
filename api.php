<?php
// ============================================
// api.php — MariaDB con mysqli (XAMPP)
// ============================================

$host   = "localhost";
$dbname = "pokeapi";
$user   = "root";
$pass   = "Localhost0";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    echo json_encode(["error" => "No se pudo conectar: " . $conn->connect_error]);
    exit;
}

$conn->set_charset("utf8");

// ============================================
// Función para registrar logs
// ============================================
function registrarLog($conn, $mensaje) {
    $carpeta = "logs";
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }
    $linea = date("Y-m-d H:i:s") . " | " . $mensaje . PHP_EOL;
    file_put_contents($carpeta . "/app.log", $linea, FILE_APPEND);

    $mensajeLimpio = $conn->real_escape_string($mensaje);
    $conn->query("INSERT INTO logs (mensaje) VALUES ('$mensajeLimpio')");
}

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");

$accion = $_GET["accion"] ?? $_POST["accion"] ?? "";

// ============================================
// ACCIÓN: Registrar nuevo usuario
// ============================================
if ($accion === "registro") {

    $nombre     = trim($_POST["nombre"]     ?? "");
    $contrasena = trim($_POST["contrasena"] ?? "");

    // Validaciones básicas
    if ($nombre === "") {
        echo json_encode(["error" => "El nombre no puede estar vacío"]);
        exit;
    }
    if (strlen($nombre) < 3) {
        echo json_encode(["error" => "El nombre debe tener al menos 3 caracteres"]);
        exit;
    }
    if ($contrasena === "") {
        echo json_encode(["error" => "La contraseña no puede estar vacía"]);
        exit;
    }
    if (strlen($contrasena) < 4) {
        echo json_encode(["error" => "La contraseña debe tener al menos 4 caracteres"]);
        exit;
    }

    // Verificar si el nombre ya existe
    $nombreLimpio = $conn->real_escape_string($nombre);
    $check = $conn->query("SELECT id FROM usuarios WHERE nombre = '$nombreLimpio'");
    if ($check->num_rows > 0) {
        echo json_encode(["error" => "Ese nombre de jugador ya existe"]);
        exit;
    }

    // Guardar la contraseña encriptada (password_hash es lo básico en PHP)
    $hash = password_hash($contrasena, PASSWORD_DEFAULT);
    $hashLimpio = $conn->real_escape_string($hash);

    $ok = $conn->query("INSERT INTO usuarios (nombre, contrasena) VALUES ('$nombreLimpio', '$hashLimpio')");

    if ($ok) {
        // Devolver el id y nombre del nuevo usuario
        $res  = $conn->query("SELECT id, nombre FROM usuarios WHERE nombre = '$nombreLimpio'");
        $fila = $res->fetch_assoc();
        registrarLog($conn, "Nuevo usuario registrado: $nombre");
        echo json_encode(["ok" => true, "usuario" => $fila]);
    } else {
        echo json_encode(["error" => "No se pudo registrar el usuario"]);
    }
}

// ============================================
// ACCIÓN: Login de usuario
// ============================================
else if ($accion === "login") {

    $nombre     = trim($_POST["nombre"]     ?? "");
    $contrasena = trim($_POST["contrasena"] ?? "");

    // Validaciones básicas
    if ($nombre === "" || $contrasena === "") {
        echo json_encode(["error" => "Debes escribir usuario y contraseña"]);
        exit;
    }

    // Buscar el usuario en la BD
    $nombreLimpio = $conn->real_escape_string($nombre);
    $res  = $conn->query("SELECT id, nombre, contrasena FROM usuarios WHERE nombre = '$nombreLimpio'");

    if ($res->num_rows === 0) {
        echo json_encode(["error" => "Usuario no encontrado"]);
        exit;
    }

    $fila = $res->fetch_assoc();

    // Verificar contraseña
    if (!password_verify($contrasena, $fila["contrasena"])) {
        echo json_encode(["error" => "Contraseña incorrecta"]);
        exit;
    }

    registrarLog($conn, "Login exitoso: " . $fila["nombre"]);
    echo json_encode(["ok" => true, "usuario" => ["id" => $fila["id"], "nombre" => $fila["nombre"]]]);
}

// ============================================
// ACCIÓN: Obtener lista de usuarios
// ============================================
else if ($accion === "usuarios") {

    $resultado = $conn->query("SELECT id, nombre FROM usuarios ORDER BY nombre");
    $usuarios  = [];
    while ($fila = $resultado->fetch_assoc()) {
        $usuarios[] = $fila;
    }
    echo json_encode($usuarios);
}

// ============================================
// ACCIÓN: Guardar puntaje
// ============================================
else if ($accion === "guardar_puntaje") {

    $usuario_id = (int) ($_POST["usuario_id"] ?? 0);
    $puntaje    = (int) ($_POST["puntaje"]    ?? 0);

    if ($usuario_id <= 0) {
        echo json_encode(["error" => "Usuario no válido"]);
        exit;
    }
    if ($puntaje < 0) {
        echo json_encode(["error" => "El puntaje no puede ser negativo"]);
        exit;
    }

    $ok = $conn->query("INSERT INTO puntajes (usuario_id, puntaje) VALUES ($usuario_id, $puntaje)");

    if ($ok) {
        $res    = $conn->query("SELECT nombre FROM usuarios WHERE id = $usuario_id");
        $fila   = $res->fetch_assoc();
        $nombre = $fila["nombre"];
        registrarLog($conn, "Usuario: $nombre | Puntaje insertado: $puntaje");
        echo json_encode(["ok" => true, "mensaje" => "Puntaje guardado correctamente"]);
    } else {
        echo json_encode(["error" => "No se pudo guardar el puntaje"]);
    }
}

// ============================================
// ACCIÓN: Historial de UNA persona
// ============================================
else if ($accion === "por_usuario") {

    $usuario_id = (int) ($_GET["usuario_id"] ?? 0);

    if ($usuario_id <= 0) {
        echo json_encode(["error" => "Debes indicar un usuario"]);
        exit;
    }

    $sql = "
        SELECT u.nombre, p.puntaje, p.fecha
        FROM puntajes p
        JOIN usuarios u ON u.id = p.usuario_id
        WHERE p.usuario_id = $usuario_id
        ORDER BY p.fecha DESC
    ";

    $resultado = $conn->query($sql);
    $registros = [];
    while ($fila = $resultado->fetch_assoc()) {
        $registros[] = $fila;
    }

    registrarLog($conn, "Consulta de historial para usuario_id: $usuario_id");
    echo json_encode($registros);
}

// ============================================
// ACCIÓN: Reporte agrupado (semana, mes, todo)
// ============================================
else if ($accion === "reporte") {

    $periodo = $_GET["periodo"] ?? "todo";

    if ($periodo === "semana") {
        $filtro = "WHERE p.fecha >= NOW() - INTERVAL 7 DAY";
    } else if ($periodo === "mes") {
        $filtro = "WHERE p.fecha >= NOW() - INTERVAL 30 DAY";
    } else {
        $filtro = "";
    }

    $sql = "
        SELECT u.nombre,
               COUNT(p.id)              AS partidas,
               SUM(p.puntaje)           AS total,
               MAX(p.puntaje)           AS mejor,
               ROUND(AVG(p.puntaje), 1) AS promedio
        FROM puntajes p
        JOIN usuarios u ON u.id = p.usuario_id
        $filtro
        GROUP BY u.nombre
        ORDER BY total DESC
    ";

    $resultado = $conn->query($sql);
    $registros = [];
    while ($fila = $resultado->fetch_assoc()) {
        $registros[] = $fila;
    }

    registrarLog($conn, "Reporte consultado: periodo=$periodo");
    echo json_encode($registros);
}

else {
    echo json_encode(["error" => "Acción no válida"]);
}

$conn->close();
?>
