<?php
require_once 'db.php';

$analytics_api = getenv('ANALYTICS_API_URL') ?: 'http://localhost:5000';

$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'list':
        listarVideojuegos();
        break;
    case 'videojuego':
        if ($method === 'GET' && isset($_GET['id'])) {
            mostrarVideojuego((int)$_GET['id']);
        } elseif ($method === 'POST' && isset($_POST['titulo'])) {
            crearVideojuego();
        } else {
            formularioCrearVideojuego();
        }
        break;
    case 'resena':
        if ($method === 'POST' && isset($_POST['id_videojuego'])) {
            crearResena();
        } else {
            formularioCrearResena();
        }
        break;
    case 'estadisticas':
        if (isset($_GET['id_videojuego'])) {
            mostrarEstadisticas((int)$_GET['id_videojuego']);
        } else {
            echo "Falta id_videojuego";
        }
        break;
    default:
        http_response_code(404);
        echo "Página no encontrada";
}

// ---------- FUNCIONES ----------

function listarVideojuegos() {
    global $pdo;
    $stmt = $pdo->query("SELECT id, titulo, genero, plataforma, anio_lanzamiento FROM videojuegos ORDER BY titulo");
    $juegos = $stmt->fetchAll();
    echo "<h1>GameHub - Videojuegos</h1>";
    echo "<a href='index.php?action=videojuego'>Agregar videojuego</a> | ";
    echo "<a href='index.php?action=resena'>Agregar reseña</a><hr>";
    foreach ($juegos as $j) {
        echo "<p><a href='index.php?action=videojuego&id={$j['id']}'>{$j['titulo']}</a> ({$j['genero']}, {$j['plataforma']} - {$j['anio_lanzamiento']})</p>";
    }
}

function formularioCrearVideojuego() {
    echo '<h1>Nuevo Videojuego</h1>
    <form method="POST" action="index.php?action=videojuego">
        Título: <input name="titulo" required><br>
        Género: <input name="genero"><br>
        Plataforma: <input name="plataforma"><br>
        Año lanzamiento: <input type="number" name="anio_lanzamiento" min="1950" max="2030"><br>
        <button>Guardar</button>
    </form>
    <p><a href="index.php?action=list">Volver</a></p>';
}

function crearVideojuego() {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO videojuegos (titulo, genero, plataforma, anio_lanzamiento) VALUES (?, ?, ?, ?)");
    $anio = !empty($_POST['anio_lanzamiento']) ? (int)$_POST['anio_lanzamiento'] : null;
    $stmt->execute([$_POST['titulo'], $_POST['genero'] ?? '', $_POST['plataforma'] ?? '', $anio]);
    header('Location: index.php?action=list');
    exit;
}

function mostrarVideojuego($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM videojuegos WHERE id = ?");
    $stmt->execute([$id]);
    $juego = $stmt->fetch();
    if (!$juego) {
        echo "No encontrado";
        return;
    }

    echo "<h1>{$juego['titulo']}</h1>";
    echo "<p>Género: {$juego['genero']} | Plataforma: {$juego['plataforma']} | Año: {$juego['anio_lanzamiento']}</p>";

    $stmt2 = $pdo->prepare("SELECT * FROM resenas WHERE id_videojuego = ? ORDER BY fecha DESC");
    $stmt2->execute([$id]);
    $resenas = $stmt2->fetchAll();

    echo "<h2>Reseñas</h2>";
    if ($resenas) {
        foreach ($resenas as $r) {
            echo "<p><strong>{$r['comentario']}</strong> - Calificación: {$r['calificacion']}/10 <small>({$r['fecha']})</small></p>";
        }
    } else {
        echo "<p>Sin reseñas aún.</p>";
    }

    echo '<p><a href="index.php?action=resena&id_videojuego='.$id.'">Agregar reseña</a></p>';
    echo '<p><a href="index.php?action=estadisticas&id_videojuego='.$id.'">Ver estadísticas</a></p>';
    echo '<p><a href="index.php?action=list">Volver</a></p>';
}

function formularioCrearResena() {
    $id_sel = $_GET['id_videojuego'] ?? '';
    global $pdo;
    $juegos = $pdo->query("SELECT id, titulo FROM videojuegos ORDER BY titulo")->fetchAll();
    echo '<h1>Nueva Reseña</h1>
    <form method="POST" action="index.php?action=resena">
        Videojuego: <select name="id_videojuego">';
    foreach ($juegos as $j) {
        $sel = ($j['id'] == $id_sel) ? 'selected' : '';
        echo "<option value='{$j['id']}' $sel>{$j['titulo']}</option>";
    }
    echo '</select><br>
        Comentario: <textarea name="comentario"></textarea><br>
        Calificación (1-10): <input type="number" name="calificacion" min="1" max="10" required><br>
        <button>Guardar</button>
    </form>
    <p><a href="index.php?action=list">Volver</a></p>';
}

function crearResena() {
    global $pdo, $analytics_api;
    $id_videojuego = (int)$_POST['id_videojuego'];
    $calificacion  = (int)$_POST['calificacion'];
    $comentario    = $_POST['comentario'] ?? '';

    try {
        $stmt = $pdo->prepare("INSERT INTO resenas (id_videojuego, comentario, calificacion) VALUES (?, ?, ?)");
        $stmt->execute([$id_videojuego, $comentario, $calificacion]);
    } catch (PDOException $e) {
        die("Error al guardar reseña: " . $e->getMessage());
    }

    // Enviar al servicio Flask
    $data = json_encode([
        'videojuego_id' => $id_videojuego,
        'usuario'       => 'anonimo',
        'comentario'    => $comentario,
        'calificacion'  => $calificacion
    ]);
    $ch = curl_init($analytics_api . '/api/reviews');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);

    header('Location: index.php?action=videojuego&id=' . $id_videojuego);
    exit;
}

function mostrarEstadisticas($id_videojuego) {
    global $analytics_api;
    $url = $analytics_api . '/api/stats?videojuego_id=' . $id_videojuego;
    $response = @file_get_contents($url);
    if (!$response) {
        echo "<p>No se pudieron obtener estadísticas del servicio de analítica.</p>";
        return;
    }
    $stats = json_decode($response, true);
    echo "<h1>Estadísticas del juego #$id_videojuego</h1>";
    if (isset($stats['error'])) {
        echo "<p>Error: {$stats['error']}</p>";
    } else {
        echo "<p>Total reseñas: {$stats['total_reviews']}</p>";
        echo "<p>Calificación promedio: " . number_format($stats['average_rating'], 1) . "/10</p>";
    }
    echo '<p><a href="index.php?action=videojuego&id='.$id_videojuego.'">Volver al juego</a></p>';
}
