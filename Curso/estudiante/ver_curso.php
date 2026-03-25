<?php
session_start();
require_once "../conexion.php"; 

if (!isset($_SESSION['id_usuario'])) { 
    header("Location: ../login.php"); 
    exit(); 
}

$id_curso = isset($_GET['id']) ? intval($_GET['id']) : 0;
$usuario = $_SESSION['id_usuario'];

// Obtener datos del curso
$stmt = $conn->prepare("SELECT * FROM cursos WHERE id_curso = ?");
$stmt->bind_param("i", $id_curso);
$stmt->execute();
$curso = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$curso) { 
    header("Location: ver_cursos.php"); 
    exit(); 
}

// Validar asignación
$stmt = $conn->prepare("SELECT 1 FROM curso_estudiantes WHERE id_usuario = ? AND curso_id = ? LIMIT 1");
$stmt->bind_param("ii", $usuario, $id_curso);
$stmt->execute();
$asignado = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$asignado) {
    header("Location: ver_cursos.php");
    exit();
}

// Gestión de Intentos
$intentos_max = intval($curso['intentos'] ?? 1);
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM resultados WHERE usuario_id = ? AND curso_id = ?");
$stmt->bind_param("ii", $usuario, $id_curso);
$stmt->execute();
$intentos_usados = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
$intentos_restantes = $intentos_max - $intentos_usados;
$sin_intentos = $intentos_restantes <= 0;

// Obtener Diapositivas
$diapositivas = [];
$stmt = $conn->prepare("SELECT DISTINCT d.* FROM diapositivas d LEFT JOIN curso_diapositivas cd ON d.id_diapositiva = cd.diapositiva_id WHERE d.curso_id = ? OR cd.curso_id = ? ORDER BY COALESCE(cd.orden, d.orden) ASC");
$stmt->bind_param("ii", $id_curso, $id_curso);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $diapositivas[] = $row; }
$stmt->close();

// Obtener Preguntas para la evaluación
$preguntas = [];
if (!$sin_intentos) {
    $stmt = $conn->prepare("SELECT * FROM preguntas WHERE curso_id = ?");
    $stmt->bind_param("i", $id_curso);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $preguntas[] = $row; }
    $stmt->close();
}

// Obtener Certificados del usuario para este curso
$certificados = [];
@$stmt = $conn->prepare("SELECT * FROM certificados WHERE usuario_id = ? AND curso_id = ? ORDER BY fecha DESC");
if ($stmt) {
    $stmt->bind_param("ii", $usuario, $id_curso);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        if (!isset($row['puntaje'])) $row['puntaje'] = 100;
        $certificados[] = $row;
    }
    $stmt->close();
}

// Si no hay certificados, verificar resultados aprobados (nota >= 70)
if (empty($certificados)) {
    $stmt_result = $conn->prepare("SELECT id_resultado, puntaje, fecha FROM resultados WHERE usuario_id = ? AND curso_id = ? AND puntaje >= 70 ORDER BY fecha DESC LIMIT 1");
    if ($stmt_result) {
        $stmt_result->bind_param("ii", $usuario, $id_curso);
        $stmt_result->execute();
        $res_result = $stmt_result->get_result();
        if ($res_result && $res_result->num_rows > 0) {
            $resultado = $res_result->fetch_assoc();
            $certificados[] = [
                'id_certificado' => 0,
                'puntaje' => isset($resultado['puntaje']) ? $resultado['puntaje'] : 0,
                'fecha' => $resultado['fecha'],
                'isPendiente' => true
            ];
        }
        $stmt_result->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($curso['titulo']) ?> | RiAlto</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --accent: #ffffff;
            --glass: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.08);
            --text-main: #ffffff;
            --text-muted: rgba(255, 255, 255, 0.5);
            --danger: #ef4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #000;
            color: var(--text-main);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* --- FONDO ANIMADO --- */
        .bg-effects { position: fixed; inset: 0; z-index: 0; pointer-events: none; }
        .grid-pattern {
            position: absolute; inset: 0;
            background-image: linear-gradient(to right, rgba(255,255,255,0.02) 1px, transparent 1px),
                              linear-gradient(to bottom, rgba(255,255,255,0.02) 1px, transparent 1px);
            background-size: 60px 60px;
        }
        .spotlight { position: absolute; border-radius: 50%; filter: blur(120px); opacity: 0.1; }
        .spotlight-1 { top: -10%; right: -5%; width: 600px; height: 600px; background: #fff; }
        .spotlight-2 { bottom: -10%; left: -5%; width: 500px; height: 500px; background: #fff; }

        /* --- NAVBAR RIALTO --- */
        .navbar {
            position: sticky; top: 0; z-index: 100;
            background: rgba(0, 0, 0, 0.85); backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
        }
        .navbar-container {
            max-width: 1400px; margin: 0 auto; padding: 1.2rem 2rem;
            display: flex; align-items: center; justify-content: space-between;
        }
        .navbar-brand { display: flex; align-items: center; gap: 0.8rem; text-decoration: none; color: inherit; }
        .logo-symbol { width: 38px; height: 38px; background: #fff; border-radius: 9px; }
        .logo-text h1 { font-size: 1.5rem; font-weight: 800; letter-spacing: -0.05em; margin: 0; }
        .nav-buttons { display: flex; gap: 0.75rem; }
        .nav-btn {
            padding: 0.6rem 1.2rem; background: var(--glass); border: 1px solid var(--border);
            border-radius: 50px; color: #fff; text-decoration: none; font-size: 0.85rem; font-weight: 600;
            display: flex; align-items: center; gap: 0.5rem; transition: 0.3s;
        }
        .nav-btn:hover { background: rgba(255,255,255,0.1); transform: translateY(-1px); }

        /* --- CONTENEDOR PRINCIPAL --- */
        .container { max-width: 1400px; margin: 0 auto; padding: 4rem 2rem; position: relative; z-index: 1; }

        /* HEADER DEL CURSO */
        .course-header { margin-bottom: 4rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 2rem; }
        .course-header h1 { font-size: 3.5rem; font-weight: 900; letter-spacing: -2px; margin-bottom: 1rem; flex-basis: 100%; }
        
        .meta-group { display: flex; gap: 1rem; flex-wrap: wrap; }
        .meta-badge {
            background: var(--glass); border: 1px solid var(--border);
            padding: 0.6rem 1.2rem; border-radius: 50px;
            font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; gap: 0.6rem;
        }

        /* SECCIONES Y TARJETAS */
        .section-title { font-size: 1.8rem; font-weight: 800; margin: 3rem 0 2rem; display: flex; align-items: center; gap: 1rem; }
        
        .slides-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem; }
        
        .slide-card {
            background: var(--glass); border: 1px solid var(--border);
            border-radius: 24px; padding: 2rem; text-decoration: none; color: inherit;
            display: flex; justify-content: space-between; align-items: center; transition: 0.4s;
        }
        .slide-card:hover {
            background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.2);
            transform: translateY(-5px);
        }
        .slide-info span { font-size: 0.7rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; }
        .slide-info h3 { font-size: 1.15rem; margin-top: 0.4rem; }

        .action-circle {
            width: 45px; height: 45px; background: #fff; color: #000;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; transition: 0.3s;
        }
        .slide-card:hover .action-circle { transform: scale(1.1); }

        /* EVALUACIÓN */
        .evaluation-trigger-box { text-align: center; padding: 5rem 0; }
        .btn-primary {
            background: #fff; color: #000; padding: 1.2rem 2.5rem;
            border-radius: 50px; font-weight: 800; font-size: 1.1rem;
            border: none; cursor: pointer; transition: 0.3s;
            display: inline-flex; align-items: center; gap: 0.8rem; text-decoration: none;
        }
        .btn-primary:hover { transform: scale(1.05); box-shadow: 0 0 30px rgba(255,255,255,0.2); }

        .question-card { background: var(--glass); border: 1px solid var(--border); border-radius: 24px; padding: 2.5rem; margin-bottom: 2rem; }
        .option-label {
            display: block; padding: 1.2rem 1.5rem; background: rgba(255,255,255,0.02);
            border: 1px solid var(--border); border-radius: 16px; margin-bottom: 1rem; cursor: pointer; transition: 0.3s;
        }
        input[type="radio"] { display: none; }
        input[type="radio"]:checked + .option-label { background: #fff; color: #000; font-weight: 600; }

        /* ESTADOS VACÍOS */
        .empty-state { text-align: center; padding: 6rem 2rem; border: 2px dashed var(--border); border-radius: 32px; }

        /* CERTIFICADOS SECTION */
        .cert-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem; }
        
        .cert-card {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.1) 0%, rgba(255, 165, 0, 0.08) 100%);
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-radius: 28px;
            padding: 2.5rem 2rem;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .cert-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at top-right, rgba(255, 215, 0, 0.15) 0%, transparent 70%);
            pointer-events: none;
        }
        
        .cert-card:hover {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.15) 0%, rgba(255, 165, 0, 0.12) 100%);
            border-color: rgba(255, 215, 0, 0.6);
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(255, 215, 0, 0.2);
        }
        
        .cert-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: #ffffff;
            transition: transform 0.4s;
            z-index: 1;
        }
        
        .cert-card:hover .cert-icon {
            transform: scale(1.15) rotate(-10deg);
        }
        
        .cert-title {
            font-size: 1.3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            z-index: 1;
        }
        
        .cert-date {
            font-size: 0.9rem;
            color: var(--text-muted);
            z-index: 1;
            margin-bottom: 1.5rem;
        }
        
        .cert-btn {
            background: linear-gradient(135deg, #ffffff 0%, #ffffff 100%);
            color: #000;
            padding: 0.9rem 1.8rem;
            border-radius: 50px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
            z-index: 1;
        }
        
        .cert-btn:hover {
            transform: scale(1.08);
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.4);
        }

        @media (max-width: 768px) {
            .course-header h1 { font-size: 2.2rem; }
            .slides-grid { grid-template-columns: 1fr; }
            .cert-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="bg-effects">
        <div class="grid-pattern"></div>
        <div class="spotlight spotlight-1"></div>
        <div class="spotlight spotlight-2"></div>
    </div>

    <nav class="navbar">
        <div class="navbar-container">
            <a href="ver_cursos.php" class="navbar-brand">
                <div class="logo-symbol"></div>
                <div class="logo-text"><h1>RIALTO</h1></div>
            </a>
            <div class="nav-buttons">
                <a href="ver_cursos.php" class="nav-btn"><i class="bi bi-arrow-left"></i> Volver</a>
                <a href="mis_resultados.php" class="nav-btn"><i class="bi bi-bar-chart"></i> Resultados</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <header class="course-header">
            <h1><?= htmlspecialchars($curso['titulo']) ?></h1>
            <div class="meta-group">
                <div class="meta-badge"><i class="bi bi-clock"></i> <?= htmlspecialchars($curso['tiempo'] ?: 'N/A') ?></div>
                <div class="meta-badge" style="<?= $sin_intentos ? 'color: var(--danger);' : '' ?>">
                    <i class="bi bi-arrow-repeat"></i> <?= $intentos_restantes ?> intentos restantes
                </div>
                <div class="meta-badge"><i class="bi bi-layers"></i> <?= count($diapositivas) ?> Diapositivas</div>
            </div>
            <a href="ver_diapositivas.php?curso=<?= $id_curso ?>" class="btn-primary" style="background: rgba(255,255,255,0.1); color: #fff; border: 1px solid var(--border);">
                <i class="bi bi-play-circle-fill"></i> Ver diapositivas
            </a>
        </header>

        <?php if ($sin_intentos): ?>
            <div style="text-align: center; padding: 4rem 2rem; border: 2px solid rgba(255, 215, 0, 0.2); border-radius: 28px; margin-bottom: 4rem; background: rgba(255, 215, 0, 0.03);">
                <i class="bi bi-exclamation-triangle-fill" style="font-size: 2.5rem; color: #ffffff; display: block; margin-bottom: 1rem;"></i>
                <h2 style="color: #ffffff; margin-bottom: 0.5rem;">Has Agotado tus Intentos</h2>
                <p style="color: var(--text-muted); margin-bottom: 1.5rem;">No puedes realizar más evaluaciones en este curso.</p>
                <a href="ver_cursos.php" class="btn-primary" style="background: rgba(255,215,0,0.15); border: 1px solid rgba(255,215,0,0.3); color: #fffffc;">
                    <i class="bi bi-arrow-left"></i> Explorar otros cursos
                </a>
            </div>
            
            <?php if (!empty($certificados)): ?>
                <h2 class="section-title" style="color: #ffffff;"><i class="bi bi-award"></i> Tus Certificados</h2>
                <div class="cert-grid">
                    <?php foreach ($certificados as $cert): ?>
                        <div class="cert-card" <?= !isset($cert['isPendiente']) || !$cert['isPendiente'] ? "onclick=\"window.location.href='certificado.php?id=".$cert['id_certificado']."'\" style=\"cursor:pointer;\"" : "" ?>>
                            <div class="cert-icon"><i class="bi bi-award-fill"></i></div>
                            <div class="cert-title">Certificado de Logro</div>
                            <div class="cert-date"><i class="bi bi-calendar-check"></i> <?= date('d/m/Y', strtotime($cert['fecha'])) ?></div>
                            <div style="font-size:0.85rem; margin:0.8rem 0; padding:0.6rem 1rem; background:rgba(255,215,0,0.15); border-radius:20px; color:#ffd700;">
                                Nota: <?= number_format(isset($cert['puntaje']) ? $cert['puntaje'] : 0, 1) ?>%
                            </div>
                            <?php if (isset($cert['isPendiente']) && $cert['isPendiente']): ?>
                                <button class="cert-btn" style="opacity:0.7;" disabled>
                                    <i class="bi bi-hourglass-split"></i> Generando...
                                </button>
                            <?php else: ?>
                                <a href="certificado.php?id=<?= $cert['id_certificado'] ?>" class="cert-btn">
                                    <i class="bi bi-file-earmark-pdf"></i> Ver Certificado
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            
            <?php if (!empty($diapositivas)): ?>
                <h2 class="section-title"><i class="bi bi-grid-3x3-gap"></i> Material de Estudio</h2>
                <div class="slides-grid">
                    <?php foreach ($diapositivas as $index => $d): ?>
                        <a href="ver_diapositivas.php?curso=<?= $id_curso ?>&slide=<?= $index ?>" class="slide-card">
                            <div class="slide-info">
                                <span>Diapositiva <?= $index + 1 ?></span>
                                <h3><?= htmlspecialchars($d['titulo'] ?: 'Sin título') ?></h3>
                            </div>
                            <div class="action-circle">
                                <i class="bi bi-chevron-right"></i>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($preguntas)): ?>
                <div class="empty-state" style="margin-top: 4rem;">
                    <i class="bi bi-chat-left-dots" style="font-size: 2.5rem; color: var(--text-muted);"></i>
                    <h3 style="margin-top: 1.5rem;">Sin evaluación activa</h3>
                    <p style="color: var(--text-muted);">Este curso es informativo y no tiene examen final por ahora.</p>
                </div>
            <?php else: ?>
                <div id="eval-trigger-section" class="evaluation-trigger-box">
                    <button class="btn-primary" onclick="document.getElementById('exam-form').style.display='block'; this.parentElement.style.display='none'; window.scrollTo({top: document.getElementById('exam-form').offsetTop - 100, behavior: 'smooth'});">
                        <i class="bi bi-lightning-charge-fill"></i> Iniciar Evaluación Final
                    </button>
                </div>

                <div id="exam-form" style="display: none; max-width: 900px; margin: 4rem auto 0;">
                    <h2 class="section-title"><i class="bi bi-pencil-square"></i> Evaluación del Curso</h2>
                    <form action="calificar.php" method="POST">
                        <input type="hidden" name="curso_id" value="<?= $id_curso ?>">
                        
                        <?php foreach ($preguntas as $idx => $p): 
                            $stmt_op = $conn->prepare("SELECT * FROM opciones WHERE pregunta_id = ?");
                            $stmt_op->bind_param("i", $p['id_pregunta']);
                            $stmt_op->execute();
                            $opciones = $stmt_op->get_result();
                            $stmt_op->close();
                        ?>
                            <div class="question-card">
                                <span style="font-size: 0.75rem; font-weight: 800; color: var(--text-muted);">PREGUNTA <?= $idx + 1 ?></span>
                                <h3 style="margin: 1rem 0 2rem;"><?= htmlspecialchars($p['pregunta']) ?></h3>
                                
                                <div class="options-container">
                                    <?php while ($o = $opciones->fetch_assoc()): ?>
                                        <label>
                                            <input type="radio" name="pregunta_<?= $p['id_pregunta'] ?>" value="<?= $o['id_opcion'] ?>" required>
                                            <span class="option-label"><?= htmlspecialchars($o['opcion']) ?></span>
                                        </label>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div style="text-align: center; padding-bottom: 5rem;">
                            <button type="submit" class="btn-primary">
                                Enviar y Calificar <i class="bi bi-send-fill" style="margin-left: 0.5rem;"></i>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>