<?php
session_start();
require_once "../conexion.php";

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

$usuario_id = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Usuario';

$cursos_asignados = [];
$stmt = $conn->prepare("SELECT c.id_curso, c.titulo, c.descripcion FROM cursos c JOIN curso_estudiantes ce ON c.id_curso = ce.curso_id WHERE ce.id_usuario = ? ORDER BY c.titulo ASC");
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { $cursos_asignados[] = $row; }
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Cursos | RiAlto</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #ffffff;
            --glass: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.08);
            --text-main: #ffffff;
            --text-muted: rgba(255, 255, 255, 0.5);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #000;
            color: var(--text-main);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Efectos de fondo */
        .bg-effects { position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
        .grid-pattern {
            position: absolute; inset: 0;
            background-image: linear-gradient(to right, rgba(255,255,255,0.02) 1px, transparent 1px),
                              linear-gradient(to bottom, rgba(255,255,255,0.02) 1px, transparent 1px);
            background-size: 60px 60px;
        }
        .spotlight { position: absolute; border-radius: 50%; filter: blur(120px); opacity: 0.1; }
        .spotlight-1 { top: -10%; right: -5%; width: 600px; height: 600px; background: #fff; }

        /* --- NUEVA NAVBAR --- */
        .navbar {
            position: sticky; top: 0; z-index: 100;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
        }
        .navbar-container {
            max-width: 1400px; margin: 0 auto;
            padding: 1.2rem 2rem;
            display: flex; align-items: center; justify-content: space-between;
        }

        /* Estilos del Logo */
        .navbar-brand {
            display: flex; align-items: center; gap: 0.8rem;
            text-decoration: none; color: inherit;
        }
        .logo-symbol {
            width: 38px; height: 38px;
            background: var(--text-main);
            border-radius: 9px; /* Bordes sutilmente redondeados */
        }
        .logo-text h1 {
            font-size: 1.5rem;
            font-weight: 800; /* Peso grueso pero limpio */
            letter-spacing: -0.05em; /* Ajuste entre letras para un look premium */
            color: var(--text-main);
            margin: 0; line-height: 1;
        }

        /* Estilos de los Botones de Navegación */
        .nav-buttons { display: flex; gap: 0.75rem; }
        .nav-btn {
            padding: 0.6rem 1.2rem; background: var(--glass);
            border: 1px solid var(--border); border-radius: 50px;
            color: #fff; text-decoration: none; font-size: 0.85rem; font-weight: 600;
            display: flex; align-items: center; gap: 0.5rem; transition: all 0.3s;
        }
        .nav-btn:hover { background: rgba(255,255,255,0.1); border-color: rgba(255, 255, 255, 0.2); transform: translateY(-1px); }
        /* --- FIN NUEVA NAVBAR --- */

        /* Main Content */
        .container { max-width: 1400px; margin: 0 auto; padding: 4rem 2rem; position: relative; z-index: 1; }
        
        .page-header { margin-bottom: 3.5rem; }
        .page-header h1 { font-size: 3rem; font-weight: 800; letter-spacing: -2px; margin-bottom: 0.5rem; }
        .page-header p { color: var(--text-muted); font-size: 1.1rem; }

        /* Grid & Cards */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .card {
            background: var(--glass);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 2rem;
            display: flex; flex-direction: column;
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            position: relative; overflow: hidden;
            text-decoration: none; color: inherit;
        }

        .card:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }

        .card-header {
            display: flex; justify-content: space-between; 
            align-items: flex-start; margin-bottom: 1.5rem;
        }

        .card h3 { font-size: 1.4rem; font-weight: 700; line-height: 1.2; color: #fff; flex: 1; }
        
        .course-icon {
            width: 45px; height: 45px; background: rgba(255,255,255,0.05);
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            color: rgba(255,255,255,0.8);
        }

        .card p {
            color: var(--text-muted); font-size: 0.95rem; line-height: 1.6;
            margin-bottom: 2rem; display: -webkit-box; -webkit-line-clamp: 3;
            -webkit-box-orient: vertical; overflow: hidden; flex-grow: 1;
        }

        .card-footer {
            margin-top: auto; padding-top: 1.5rem;
            border-top: 1px solid var(--border);
            display: flex; justify-content: flex-end;
        }

        .card-icon-btn {
            background: #fff; color: #000; padding: 0.7rem 1.2rem;
            border-radius: 50px; font-size: 0.85rem; font-weight: 700;
            display: inline-flex; align-items: center; gap: 0.5rem;
            text-decoration: none; transition: 0.3s;
        }

        .card-icon-btn:hover { transform: scale(1.05); background: #f0f0f0; }

        /* No Cursos State */
        .no-cursos {
            text-align: center; padding: 5rem 2rem;
            border: 2px dashed var(--border); border-radius: 32px;
        }

        .icon-md { width: 24px; height: 24px; stroke-width: 2; }
        .icon-sm { width: 18px; height: 18px; stroke-width: 2.5; }

        @media (max-width: 768px) {
            .navbar-container { flex-direction: column; gap: 1rem; padding: 1rem; }
            .grid { grid-template-columns: 1fr; }
            .page-header h1 { font-size: 2.2rem; }
        }
    </style>
</head>
<body>
    <div class="bg-effects">
        <div class="grid-pattern"></div>
        <div class="spotlight spotlight-1"></div>
    </div>

    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <div class="logo-symbol"></div> <div class="logo-text"><h1>RIALTO</h1></div> </a>
            <div class="nav-buttons">
                <a href="index.php" class="nav-btn">Panel</a>
                <a href="mis_resultados.php" class="nav-btn">Resultados</a>
            </div>
        </div>
    </nav>
    <div class="container">
        <div class="page-header">
            <h1>Cursos Asignados</h1>
            <p>Gestiona tu aprendizaje y revisa tus materiales de estudio.</p>
        </div>

        <?php if (empty($cursos_asignados)): ?>
            <div class="no-cursos">
                <h2>No hay cursos asignados</h2>
                <p>Parece que aún no tienes material disponible.</p>
                <br>
                <a href="index.php" class="card-icon-btn">Volver al inicio</a>
            </div>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($cursos_asignados as $c): ?>
                    <div class="card" onclick="location.href='ver_curso.php?id=<?= $c['id_curso'] ?>'" style="cursor: pointer;">
                        <div class="card-header">
                            <h3><?= htmlspecialchars($c['titulo']) ?></h3>
                            <div class="course-icon">
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                </svg>
                            </div>
                        </div>
                        
                        <p><?= htmlspecialchars($c['descripcion'] ?: 'Sin descripción disponible para este curso.') ?></p>
                        
                        <div class="card-footer">
                            <a href="ver_diapositivas.php?curso=<?= $c['id_curso'] ?>" 
                               class="card-icon-btn" 
                               onclick="event.stopPropagation();">
                                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"></path>
                                </svg>
                                Diapositivas
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>