<?php
session_start();
require_once "../conexion.php";

if(!isset($_SESSION['id_usuario'])){
    header("Location: ../login.php");
    exit();
}

$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Estudiante';
$user_id = $_SESSION['id_usuario'];

$query = "SELECT r.puntaje, r.fecha, c.titulo 
          FROM resultados r 
          INNER JOIN cursos c ON r.curso_id = c.id_curso 
          WHERE r.usuario_id = ? 
          ORDER BY r.fecha DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$resultados = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Resultados | RiAlto</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{
            --white:#ffffff;
            --gray-50:#f9fafb;
            --gray-100:#f3f4f6;
            --gray-200:#e5e7eb;
            --gray-300:#d1d5db;
            --gray-400:#9ca3af;
            --gray-500:#6b7280;
            --gray-600:#4b5563;
            --gray-700:#374151;
            --gray-800:#1f2937;
            --gray-900:#111827;
            --black:#000000;
        }
        
        body {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            font-family: 'Inter', sans-serif;
            color: var(--gray-900);
            min-height: 100vh;
        }

        /* TOPBAR */
        .topbar {
            height: 72px;
            background: var(--white);
            border-bottom: 4px solid var(--black);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 48px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.15);
        }
        .topbar-logo {
            font-weight: 900;
            font-size: 1.3rem;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--black);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: transform 0.2s ease;
        }
        .topbar-logo:hover {
            transform: translateX(-5px);
        }
        .topbar-logo i {
            font-size: 1.5rem;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: var(--black);
            border: 3px solid var(--black);
            color: var(--white);
            font-size: .75rem;
            font-weight: 800;
            text-decoration: none;
            text-transform: uppercase;
            transition: all 0.3s ease;
            box-shadow: 4px 4px 0 0 var(--gray-300);
        }
        .btn-back:hover {
            transform: translate(2px, 2px);
            box-shadow: 2px 2px 0 0 var(--gray-300);
        }

        /* HERO */
        .hero { 
            padding: 100px 48px 60px; 
            max-width: 1200px; 
            margin: 0 auto; 
        }
        .hero-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--black);
            color: var(--white);
            font-size: .7rem;
            font-weight: 900;
            padding: 10px 20px;
            margin-bottom: 28px;
            text-transform: uppercase;
            letter-spacing: .1em;
            box-shadow: 5px 5px 0 0 var(--gray-300);
            animation: fadeInDown 0.6s ease-out;
        }
        .hero h1 { 
            font-size: 4rem; 
            font-weight: 900; 
            color: var(--black); 
            line-height: 1.1;
            margin-bottom: 16px;
            animation: fadeInUp 0.8s ease-out;
        }
        .hero h1 span { 
            display: block; 
            color: var(--gray-400); 
            font-size: 2.8rem; 
            margin-top: 8px;
        }
        .hero p {
            font-size: 1rem;
            color: var(--gray-600);
            font-weight: 500;
            margin-top: 20px;
            animation: fadeIn 1s ease-out;
        }

        /* DATA TABLE CUSTOM STYLES */
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 0 48px 100px; 
        }
        .card { 
            background: var(--white); 
            border: 4px solid var(--black); 
            padding: 40px;
            position: relative;
            box-shadow: 12px 12px 0 0 var(--black);
            animation: fadeInUp 0.8s ease-out;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: var(--gray-50);
            border: 3px solid var(--black);
            padding: 24px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--black);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--black);
            display: block;
        }
        .stat-label {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--gray-600);
            letter-spacing: .1em;
            margin-top: 8px;
        }

        /* Ajustes para los botones de descarga */
        .dt-buttons { 
            margin-bottom: 30px; 
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .dt-button {
            background: var(--black) !important;
            color: var(--white) !important;
            border: 3px solid var(--black) !important;
            border-radius: 0 !important;
            font-size: 0.7rem !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            padding: 12px 20px !important;
            transition: all 0.3s ease !important;
            box-shadow: 4px 4px 0 0 var(--gray-300) !important;
            letter-spacing: .05em !important;
        }
        .dt-button:hover {
            background: var(--white) !important;
            color: var(--black) !important;
            transform: translate(2px, 2px) !important;
            box-shadow: 2px 2px 0 0 var(--gray-300) !important;
        }

        /* Ajuste del Buscador */
        .dataTables_filter {
            margin-bottom: 25px;
        }
        .dataTables_filter label {
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--black);
            letter-spacing: .05em;
        }
        .dataTables_filter input {
            border: 3px solid var(--black) !important;
            border-radius: 0 !important;
            padding: 12px 16px !important;
            margin-left: 12px !important;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }
        .dataTables_filter input:focus {
            outline: none;
            box-shadow: 4px 4px 0 0 var(--gray-300);
            transform: translate(-2px, -2px);
        }

        /* Tabla Visual */
        table.dataTable { 
            border-collapse: collapse !important; 
            border: 3px solid var(--black);
            width: 100% !important;
        }
        table.dataTable thead th { 
            background: var(--black) !important; 
            color: var(--white) !important;
            border-bottom: 4px solid var(--black) !important; 
            text-transform: uppercase;
            font-size: 0.75rem;
            font-weight: 900;
            padding: 18px 12px !important;
            letter-spacing: .1em;
        }
        table.dataTable tbody td {
            padding: 16px 12px !important;
            border-bottom: 2px solid var(--gray-200);
            font-weight: 500;
        }
        table.dataTable tbody tr {
            transition: all 0.2s ease;
        }
        table.dataTable tbody tr:hover {
            background: var(--gray-50);
            transform: scale(1.01);
        }

        .status-pill {
            font-size: .7rem;
            font-weight: 900;
            padding: 8px 16px;
            border: 3px solid var(--black);
            text-transform: uppercase;
            display: inline-block;
            letter-spacing: .05em;
            transition: all 0.2s ease;
        }
        .status-pill:hover {
            transform: scale(1.05);
        }
        .status-aprobado { 
            background: var(--black); 
            color: var(--white);
            box-shadow: 3px 3px 0 0 var(--gray-400);
        }
        .status-reprobado { 
            background: var(--white); 
            color: var(--black);
            box-shadow: 3px 3px 0 0 var(--gray-300);
        }

        .page-footer {
            border-top: 4px solid var(--black);
            padding: 50px 48px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--white);
            margin-top: 60px;
        }
        .page-footer > div:first-child {
            font-weight: 900;
            font-size: .9rem;
            letter-spacing: .15em;
        }
        .page-footer > div:last-child {
            font-size: .75rem;
            font-weight: 600;
            color: var(--gray-500);
        }

        /* Paginación mejorada */
        .dataTables_paginate .paginate_button {
            border: 2px solid var(--black) !important;
            background: var(--white) !important;
            color: var(--black) !important;
            font-weight: 700 !important;
            margin: 0 4px !important;
            padding: 8px 14px !important;
            transition: all 0.2s ease !important;
        }
        .dataTables_paginate .paginate_button:hover {
            background: var(--black) !important;
            color: var(--white) !important;
        }
        .dataTables_paginate .paginate_button.current {
            background: var(--black) !important;
            color: var(--white) !important;
            box-shadow: 3px 3px 0 0 var(--gray-400) !important;
        }

        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes fadeInUp {
            from { 
                opacity: 0;
                transform: translateY(30px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes fadeInDown {
            from { 
                opacity: 0;
                transform: translateY(-20px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .topbar {
                padding: 0 24px;
                flex-direction: column;
                height: auto;
                padding: 20px 24px;
            }
            .hero {
                padding: 60px 24px 40px;
            }
            .hero h1 {
                font-size: 2.5rem;
            }
            .hero h1 span {
                font-size: 1.8rem;
            }
            .container {
                padding: 0 24px 60px;
            }
            .card {
                padding: 24px;
                box-shadow: 8px 8px 0 0 var(--black);
            }
            .page-footer {
                flex-direction: column;
                gap: 16px;
                text-align: center;
                padding: 40px 24px;
            }
        }
    </style>
</head>
<body>

<header class="topbar">
    <a href="index.php" class="topbar-logo">
        <i class="bi bi-hexagon-fill"></i> Ri<span>Alto</span>
    </a>
    <a href="index.php" class="btn-back">
        <i class="bi bi-arrow-left"></i> Volver al Panel
    </a>
</header>

<section class="hero">
    <div class="hero-label"><i class="bi bi-shield-check"></i> Exportación de Datos</div>
    <h1>Historial de <span>Evaluaciones</span></h1>
    <p>Registro de desempeño para <strong><?php echo htmlspecialchars($nombre_usuario); ?></strong>.</p>
</section>

<div class="container">
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number" id="totalExamenes">0</span>
            <span class="stat-label">Total Exámenes</span>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="aprobados">0</span>
            <span class="stat-label">Acreditados</span>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="promedio">0</span>
            <span class="stat-label">Promedio General</span>
        </div>
    </div>

    <div class="card">
        <div style="margin-bottom: 32px;">
            <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--black); margin-bottom: 8px;">
                <i class="bi bi-clock-history"></i> Historial Completo
            </h3>
            <p style="color: var(--gray-600); font-size: 0.85rem;">
                Revisa cada examen, puntualmente. Haz clic en cualquier fila para ver los detalles y retroalimentación.
            </p>
        </div>

        <div style="display: grid; gap: 16px;">
            <?php 
            $totalPuntaje = 0;
            $totalExamenes = 0;
            $totalAprobados = 0;
            $conteoIntento = [];
            
            // Resetear resultados para iteración
            mysqli_data_seek($resultados, 0);
            
            while($r = $resultados->fetch_assoc()): 
                $esAprobado = ($r['puntaje'] >= 70);
                $totalPuntaje += $r['puntaje'];
                $totalExamenes++;
                if($esAprobado) $totalAprobados++;
                
                // Obtener el id_curso
                $q_curso = $conn->prepare("SELECT curso_id FROM resultados WHERE usuario_id = ? AND puntaje = ? AND fecha = ?");
                $q_curso->bind_param("ids", $user_id, $r['puntaje'], $r['fecha']);
                $q_curso->execute();
                $res_curso = $q_curso->get_result()->fetch_assoc();
                $curso_id = $res_curso['curso_id'] ?? 0;
                $q_curso->close();
                
                // Contar intentos por curso
                $curso_titulo = $r['titulo'];
                if (!isset($conteoIntento[$curso_titulo])) {
                    $conteoIntento[$curso_titulo] = 0;
                }
                $conteoIntento[$curso_titulo]++;
                $intentoNum = $conteoIntento[$curso_titulo];
            ?>
            <div style="
                background: #fff;
                border: 3px solid #e5e7eb;
                border-radius: 8px;
                padding: 24px;
                display: grid;
                grid-template-columns: 1fr auto;
                gap: 24px;
                align-items: center;
                transition: all 0.3s ease;
                position: relative;
                overflow: hidden;
            " onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 12px 24px rgba(0,0,0,0.12)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                
                <!-- Contenido Izquierdo -->
                <div>
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                        <h4 style="
                            font-size: 1.1rem;
                            font-weight: 800;
                            color: var(--black);
                            margin: 0;
                            flex: 1;
                        ">
                            <i class="bi bi-book"></i> <?php echo htmlspecialchars($r['titulo']); ?>
                        </h4>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 12px;">
                        <!-- Puntaje -->
                        <div>
                            <div style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--gray-600); letter-spacing: .05em; margin-bottom: 4px;">
                                Puntaje
                            </div>
                            <div style="font-size: 1.8rem; font-weight: 900; color: #000;">
                                <?php echo $r['puntaje']; ?><span style="font-size: 1rem;">%</span>
                            </div>
                        </div>

                        <!-- Estado -->
                        <div>
                            <div style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--gray-600); letter-spacing: .05em; margin-bottom: 4px;">
                                Estado
                            </div>
                            <div style="
                                display: inline-flex;
                                align-items: center;
                                gap: 6px;
                                font-weight: 700;
                                color: #000;
                                font-size: 0.9rem;
                            ">
                                <i class="bi bi-<?= $esAprobado ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
                                <?= $esAprobado ? 'Aprobado' : 'Reprobado' ?>
                            </div>
                        </div>

                        <!-- Fecha -->
                        <div>
                            <div style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--gray-600); letter-spacing: .05em; margin-bottom: 4px;">
                                Realizado
                            </div>
                            <div style="font-weight: 700; color: var(--gray-700); font-size: 0.9rem;">
                                <i class="bi bi-calendar3"></i> <?php echo date("d/m/Y", strtotime($r['fecha'])); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botón Revisar -->
                <div style="display: flex; flex-direction: column; gap: 8px; min-width: 160px;">
                    <a href="ver_curso.php?id=<?php echo $curso_id; ?>#feedback" style="
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 8px;
                        padding: 12px 20px;
                        background: <?= $esAprobado ? '#16a34a' : '#dc2626' ?>;
                        color: white;
                        border: none;
                        border-radius: 6px;
                        font-weight: 700;
                        font-size: 0.75rem;
                        text-transform: uppercase;
                        text-decoration: none;
                        transition: all 0.2s ease;
                        letter-spacing: .05em;
                    " onmouseover="this.style.opacity='0.8'; this.style.transform='scale(0.95)';" onmouseout="this.style.opacity='1'; this.style.transform='scale(1)';">
                        <i class="bi bi-eye"></i> Ver Detalles
                    </a>
                    <div style="
                        font-size: 0.65rem;
                        font-weight: 600;
                        color: var(--gray-600);
                        text-align: center;
                    ">
                        <?php 
                        $fecha_examen = new DateTime($r['fecha']);
                        $ahora = new DateTime();
                        $diferencia = $ahora->diff($fecha_examen);
                        
                        if ($diferencia->days == 0 && $diferencia->h < 1) {
                            echo "Hace poco";
                        } elseif ($diferencia->days == 0) {
                            echo "Hace " . $diferencia->h . "h";
                        } elseif ($diferencia->days == 1) {
                            echo "Ayer";
                        } elseif ($diferencia->days < 7) {
                            echo "Hace " . $diferencia->days . " días";
                        } else {
                            echo "Hace " . ceil($diferencia->days / 7) . " semanas";
                        }
                        ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>

            <!-- Si no hay exámenes -->
            <?php if ($totalExamenes == 0): ?>
            <div style="
                background: var(--gray-50);
                border: 3px dashed var(--gray-300);
                border-radius: 8px;
                padding: 60px 40px;
                text-align: center;
            ">
                <div style="font-size: 3rem; margin-bottom: 16px;">📋</div>
                <h4 style="font-size: 1.1rem; font-weight: 800; color: var(--black); margin-bottom: 8px;">
                    Aún no hay evaluaciones
                </h4>
                <p style="color: var(--gray-600); margin-bottom: 24px; font-size: 0.9rem;">
                    Completa exámenes en tus cursos para ver el historial aquí.
                </p>
                <a href="ver_cursos.php" style="
                    display: inline-block;
                    padding: 12px 28px;
                    background: var(--black);
                    color: white;
                    border: 3px solid var(--black);
                    border-radius: 6px;
                    text-decoration: none;
                    font-weight: 700;
                    font-size: 0.75rem;
                    text-transform: uppercase;
                    letter-spacing: .05em;
                    transition: all 0.2s ease;
                " onmouseover="this.style.transform='scale(0.95)';" onmouseout="this.style.transform='scale(1)';">
                    <i class="bi bi-file-earmark-text"></i> Ir a Mis Cursos
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="page-footer">
    <div>RIALTO CORP / EXPORT SYSTEM</div>
    <div>
        &copy; <?php echo date('Y'); ?> RiAlto — Sistema de gestión educativa.
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.0.js"></script>

<script>
$(document).ready(function() {
    // Calcular estadísticas desde PHP
    <?php 
    $promedio = $totalExamenes > 0 ? round($totalPuntaje / $totalExamenes) : 0;
    ?>
    
    // Animar números de las estadísticas
    animateValue("totalExamenes", 0, <?php echo $totalExamenes; ?>, 1000);
    animateValue("aprobados", 0, <?php echo $totalAprobados; ?>, 1200);
    animateValue("promedio", 0, <?php echo $promedio; ?>, 1400, "%");
    
    function animateValue(id, start, end, duration, suffix = "") {
        let obj = document.getElementById(id);
        let range = end - start;
        let increment = end > start ? 1 : -1;
        let stepTime = Math.abs(Math.floor(duration / range));
        let current = start;
        
        let timer = setInterval(function() {
            current += increment;
            obj.textContent = current + suffix;
            if (current == end) {
                clearInterval(timer);
            }
        }, stepTime);
    }
});
</script>

</body>
</html>