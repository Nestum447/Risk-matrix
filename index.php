<?php
require 'db.php';

$todosRiesgos = $pdo->query("SELECT * FROM riesgos ORDER BY (probabilidad * impacto) DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Matriz 5x5: conteo por celda [probabilidad][impacto]
$matriz = [];
for ($p = 1; $p <= 5; $p++) {
    for ($i = 1; $i <= 5; $i++) {
        $matriz[$p][$i] = 0;
    }
}

$countCritico = 0;
$countAlto = 0;
$countModerado = 0;
$countBajo = 0;

foreach ($todosRiesgos as $r) {
    $p = intval($r['probabilidad']);
    $i = intval($r['impacto']);
    $score = $p * $i;
    $matriz[$p][$i]++;

    if ($score >= 15) $countCritico++;
    elseif ($score >= 10) $countAlto++;
    elseif ($score >= 5) $countModerado++;
    else $countBajo++;
}

// Filtros por clic en celda o nivel
$filtroP = isset($_GET['p']) ? intval($_GET['p']) : null;
$filtroI = isset($_GET['i']) ? intval($_GET['i']) : null;
$filtroNivel = $_GET['nivel'] ?? 'Todos';

$riesgosFiltrados = array_filter($todosRiesgos, function ($r) use ($filtroP, $filtroI, $filtroNivel) {
    $p = intval($r['probabilidad']);
    $i = intval($r['impacto']);
    $score = $p * $i;

    if ($filtroP !== null && $filtroI !== null) {
        return ($p === $filtroP && $i === $filtroI);
    }
    if ($filtroNivel === 'Critico') return $score >= 15;
    if ($filtroNivel === 'Alto') return ($score >= 10 && $score < 15);
    if ($filtroNivel === 'Moderado') return ($score >= 5 && $score < 10);
    if ($filtroNivel === 'Bajo') return $score < 5;
    return true;
});

function claseCelda($score) {
    if ($score >= 15) return 'cell-critico';
    if ($score >= 10) return 'cell-alto';
    if ($score >= 5) return 'cell-moderado';
    return 'cell-bajo';
}

function etiquetaNivel($score) {
    if ($score >= 15) return ['Crítico', 'badge-critico'];
    if ($score >= 10) return ['Alto', 'badge-alto'];
    if ($score >= 5) return ['Moderado', 'badge-moderado'];
    return ['Bajo', 'badge-bajo'];
}

$labelsProb = [5 => '5 - Casi Seguro', 4 => '4 - Probable', 3 => '3 - Posible', 2 => '2 - Improbable', 1 => '1 - Raro'];
$labelsImp = [1 => '1 - Insignificante', 2 => '2 - Menor', 3 => '3 - Moderado', 4 => '4 - Mayor', 5 => '5 - Catastrófico'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matriz de Riesgos y Control Interno (Mapa de Calor 5x5)</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 20px; }
        .container { max-width: 1260px; margin: 0 auto; }
        h1 { margin-bottom: 4px; color: #0f172a; }
        .subtitle { color: #64748b; margin-bottom: 22px; }
        .grid-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 22px; }
        .card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(15,23,42,0.06); }
        .kpi-title { font-size: 0.78rem; color: #64748b; text-transform: uppercase; font-weight: 700; letter-spacing: 0.03em; }
        .kpi-value { font-size: 1.75rem; font-weight: 800; margin-top: 6px; }
        .grid-top { display: grid; grid-template-columns: 1.35fr 1fr; gap: 20px; margin-bottom: 22px; }
        @media (max-width: 960px) { .grid-top { grid-template-columns: 1fr; } }

        /* Heatmap 5x5 */
        .heatmap-wrapper { overflow-x: auto; }
        .heatmap-table { width: 100%; border-collapse: separate; border-spacing: 6px; table-layout: fixed; }
        .heatmap-axis-y { width: 130px; font-size: 0.78rem; font-weight: 700; color: #475569; text-align: right; padding-right: 8px; }
        .heatmap-axis-x { font-size: 0.76rem; font-weight: 700; color: #475569; text-align: center; padding-top: 6px; }
        .hm-cell { height: 64px; border-radius: 8px; text-align: center; vertical-align: middle; position: relative; transition: transform 0.12s ease, box-shadow 0.12s ease; }
        .hm-cell a { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; height: 100%; text-decoration: none; color: inherit; }
        .hm-cell:hover { transform: scale(1.04); box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 2; }
        .hm-cell.selected { outline: 3px solid #0f172a; transform: scale(1.04); }
        .cell-bajo { background: #dcfce7; color: #14532d; }
        .cell-moderado { background: #fef08a; color: #713f12; }
        .cell-alto { background: #fdba74; color: #7c2d12; }
        .cell-critico { background: #fca5a5; color: #7f1d1d; }
        .cell-score { font-size: 0.7rem; opacity: 0.75; font-weight: 700; position: absolute; top: 5px; left: 7px; }
        .cell-count { font-size: 1.25rem; font-weight: 800; }
        .cell-count-zero { font-size: 0.9rem; opacity: 0.35; font-weight: 600; }

        /* Forms */
        label { display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 4px; margin-top: 8px; }
        input, select, button, .btn-link { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.88rem; text-decoration: none; display: inline-block; text-align: center; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        button, .btn-primary { background: #2563eb; color: #fff; border: none; font-weight: 600; cursor: pointer; margin-top: 10px; }
        button:hover, .btn-primary:hover { background: #1d4ed8; }
        .btn-outline { background: #fff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; }
        .btn-outline:hover { background: #f8fafc; }
        .btn-success { background: #16a34a; color: #fff; border: none; font-weight: 600; }
        .btn-success:hover { background: #15803d; }
        .btn-danger { background: #fee2e2; color: #b91c1c; border: none; font-weight: 600; }
        .btn-danger:hover { background: #fecaca; }

        /* Data Table */
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 0.88rem; }
        table.data-table th, table.data-table td { padding: 11px 10px; text-align: left; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.data-table th { background: #f8fafc; font-weight: 700; color: #475569; }
        .badge { padding: 4px 9px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; display: inline-block; }
        .badge-critico { background: #fee2e2; color: #b91c1c; }
        .badge-alto { background: #ffedd5; color: #c2410c; }
        .badge-moderado { background: #fef9c3; color: #a16207; }
        .badge-bajo { background: #dcfce7; color: #15803d; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .pill-filters { display: flex; gap: 6px; flex-wrap: wrap; }
        .pill { padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.82rem; font-weight: 600; background: #f1f5f9; color: #475569; }
        .pill.active { background: #0f172a; color: #fff; }
    </style>
</head>
<body>
<div class="container">
    <h1>Matriz de Riesgos y Control Interno (Mapa de Calor 5x5)</h1>
    <p class="subtitle">Evaluación visual de Probabilidad vs. Impacto, controles mitigantes y auditoría operativa</p>

    <div class="grid-kpi">
        <div class="card">
            <div class="kpi-title">Riesgos Críticos (15 - 25)</div>
            <div class="kpi-value" style="color:#dc2626;"><?= $countCritico ?></div>
        </div>
        <div class="card">
            <div class="kpi-title">Riesgos Altos (10 - 14)</div>
            <div class="kpi-value" style="color:#ea580c;"><?= $countAlto ?></div>
        </div>
        <div class="card">
            <div class="kpi-title">Riesgos Moderados (5 - 9)</div>
            <div class="kpi-value" style="color:#ca8a04;"><?= $countModerado ?></div>
        </div>
        <div class="card">
            <div class="kpi-title">Riesgos Bajos (1 - 4)</div>
            <div class="kpi-value" style="color:#16a34a;"><?= $countBajo ?></div>
        </div>
    </div>

    <div class="grid-top">
        <!-- Heatmap Interactivo -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h3 style="margin:0;">Mapa de Calor Interactivo (Haz clic en una celda)</h3>
                <?php if ($filtroP !== null || $filtroNivel !== 'Todos'): ?>
                    <a href="index.php" style="font-size:0.82rem; color:#2563eb; font-weight:600; text-decoration:none;">Mostrar todos</a>
                <?php endif; ?>
            </div>
            <div class="heatmap-wrapper">
                <table class="heatmap-table">
                    <tbody>
                        <?php for ($p = 5; $p >= 1; $p--): ?>
                        <tr>
                            <td class="heatmap-axis-y"><?= $labelsProb[$p] ?></td>
                            <?php for ($i = 1; $i <= 5; $i++): 
                                $score = $p * $i;
                                $cant = $matriz[$p][$i];
                                $isSelected = ($filtroP === $p && $filtroI === $i) ? 'selected' : '';
                            ?>
                            <td class="hm-cell <?= claseCelda($score) ?> <?= $isSelected ?>" title="Probabilidad <?= $p ?> x Impacto <?= $i ?> = Nivel <?= $score ?>">
                                <a href="?p=<?= $p ?>&i=<?= $i ?>">
                                    <span class="cell-score"><?= $score ?></span>
                                    <?php if ($cant > 0): ?>
                                        <span class="cell-count"><?= $cant ?></span>
                                    <?php else: ?>
                                        <span class="cell-count-zero">0</span>
                                    <?php endif; ?>
                                </a>
                            </td>
                            <?php endfor; ?>
                        </tr>
                        <?php endfor; ?>
                        <tr>
                            <td></td>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <td class="heatmap-axis-x"><?= $labelsImp[$i] ?></td>
                            <?php endfor; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p style="font-size:0.78rem; color:#64748b; margin:12px 0 0 0; text-align:center;">
                Eje Vertical: <strong>Probabilidad (1-5)</strong> &nbsp;|&nbsp; Eje Horizontal: <strong>Impacto (1-5)</strong> &nbsp;|&nbsp; Número superior izquierdo: <strong>Puntaje Inherente</strong>
            </p>
        </div>

        <!-- Panel de Carga -->
        <div class="card">
            <h3 style="margin-top:0;">Ingesta de Matriz de Riesgos</h3>
            <form action="acciones.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="subir_csv">
                <label>Importar matriz desde CSV</label>
                <input type="file" name="archivo_csv" accept=".csv" required>
                <button type="submit">Subir CSV</button>
            </form>
            <p style="font-size:0.76rem; color:#64748b; margin-top:6px;">
                Columnas: <code>Codigo, Proceso, Riesgo, Probabilidad, Impacto, Control_Existente, Responsable</code><br>
                <a href="ejemplo_riesgos.csv" download>Descargar CSV de ejemplo</a>
            </p>

            <hr style="border:0; border-top:1px solid #e2e8f0; margin:14px 0;">

            <form action="acciones.php" method="POST">
                <input type="hidden" name="accion" value="agregar_manual">
                <label>Registrar riesgo individual</label>
                <div class="row-2" style="margin-bottom:6px;">
                    <input type="text" name="codigo" placeholder="Código (ej. RSK-09)" required>
                    <input type="text" name="proceso" placeholder="Proceso (ej. Finanzas)" required>
                </div>
                <input type="text" name="riesgo" placeholder="Descripción del riesgo identificado" required style="margin-bottom:6px;">
                <div class="row-2" style="margin-bottom:6px;">
                    <select name="probabilidad" required>
                        <option value="">Probabilidad (1-5)</option>
                        <option value="1">1 - Raro</option>
                        <option value="2">2 - Improbable</option>
                        <option value="3">3 - Posible</option>
                        <option value="4">4 - Probable</option>
                        <option value="5">5 - Casi Seguro</option>
                    </select>
                    <select name="impacto" required>
                        <option value="">Impacto (1-5)</option>
                        <option value="1">1 - Insignificante</option>
                        <option value="2">2 - Menor</option>
                        <option value="3">3 - Moderado</option>
                        <option value="4">4 - Mayor</option>
                        <option value="5">5 - Catastrófico</option>
                    </select>
                </div>
                <input type="text" name="control_existente" placeholder="Control mitigante actual" required style="margin-bottom:6px;">
                <input type="text" name="responsable" placeholder="Dueño del control / Responsable" required>
                <button type="submit" class="btn-outline">Agregar a Matriz</button>
            </form>
        </div>
    </div>

    <!-- Tabla de Riesgos y Controles -->
    <div class="card">
        <div class="toolbar">
            <div class="pill-filters">
                <a href="?nivel=Todos" class="pill <?= ($filtroNivel === 'Todos' && $filtroP === null) ? 'active' : '' ?>">Todos (<?= count($todosRiesgos) ?>)</a>
                <a href="?nivel=Critico" class="pill <?= $filtroNivel === 'Critico' ? 'active' : '' ?>">Críticos (<?= $countCritico ?>)</a>
                <a href="?nivel=Alto" class="pill <?= $filtroNivel === 'Alto' ? 'active' : '' ?>">Altos (<?= $countAlto ?>)</a>
                <a href="?nivel=Moderado" class="pill <?= $filtroNivel === 'Moderado' ? 'active' : '' ?>">Moderados (<?= $countModerado ?>)</a>
                <a href="?nivel=Bajo" class="pill <?= $filtroNivel === 'Bajo' ? 'active' : '' ?>">Bajos (<?= $countBajo ?>)</a>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="acciones.php?accion=exportar_csv" class="btn-link btn-success" style="width:auto;">⬇ Exportar Matriz (.CSV)</a>
                <form action="acciones.php" method="POST" style="margin:0;">
                    <input type="hidden" name="accion" value="restaurar_ejemplo">
                    <button type="submit" class="btn-outline" style="margin:0; width:auto;">Restaurar Ejemplo</button>
                </form>
                <form action="acciones.php" method="POST" style="margin:0;">
                    <input type="hidden" name="accion" value="limpiar">
                    <button type="submit" class="btn-danger" style="margin:0; width:auto;">Vaciar Matriz</button>
                </form>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Proceso</th>
                        <th>Riesgo Identificado</th>
                        <th style="text-align:center;">P × I</th>
                        <th>Nivel</th>
                        <th>Control Mitigante Existente</th>
                        <th>Responsable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riesgosFiltrados)): ?>
                        <tr><td colspan="7" style="text-align:center; color:#64748b;">No hay riesgos registrados en este cuadrante o filtro.</td></tr>
                    <?php else: ?>
                        <?php foreach ($riesgosFiltrados as $r): 
                            $score = intval($r['probabilidad']) * intval($r['impacto']);
                            [$textoNivel, $claseBadge] = etiquetaNivel($score);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['codigo']) ?></strong></td>
                            <td><?= htmlspecialchars($r['proceso']) ?></td>
                            <td><?= htmlspecialchars($r['riesgo']) ?></td>
                            <td style="text-align:center; white-space:nowrap;">
                                <?= $r['probabilidad'] ?> × <?= $r['impacto'] ?> = <strong><?= $score ?></strong>
                            </td>
                            <td><span class="badge <?= $claseBadge ?>"><?= $textoNivel ?></span></td>
                            <td><?= htmlspecialchars($r['control_existente']) ?></td>
                            <td><?= htmlspecialchars($r['responsable']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
