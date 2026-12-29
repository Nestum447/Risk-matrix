<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'subir_csv' && isset($_FILES['archivo_csv']) && $_FILES['archivo_csv']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['archivo_csv']['tmp_name'];
        
        if (($handle = fopen($tmpName, 'r')) !== false) {
            $primeraLinea = fgets($handle);
            $delimitador = (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) ? ';' : ',';
            rewind($handle);

            fgetcsv($handle, 1000, $delimitador);

            $stmt = $pdo->prepare("INSERT INTO riesgos (codigo, proceso, riesgo, probabilidad, impacto, control_existente, responsable) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $pdo->beginTransaction();

            while (($data = fgetcsv($handle, 1000, $delimitador)) !== false) {
                if (count($data) >= 7 && !empty(trim($data[0]))) {
                    $codigo = trim($data[0]);
                    $proceso = trim($data[1]);
                    $riesgo = trim($data[2]);
                    $prob = max(1, min(5, intval($data[3])));
                    $imp = max(1, min(5, intval($data[4])));
                    $control = trim($data[5]);
                    $resp = trim($data[6]);

                    $stmt->execute([$codigo, $proceso, $riesgo, $prob, $imp, $control, $resp]);
                }
            }
            $pdo->commit();
            fclose($handle);
        }
    }

    if ($accion === 'agregar_manual') {
        $codigo = trim($_POST['codigo'] ?? '');
        $proceso = trim($_POST['proceso'] ?? '');
        $riesgo = trim($_POST['riesgo'] ?? '');
        $prob = max(1, min(5, intval($_POST['probabilidad'] ?? 1)));
        $imp = max(1, min(5, intval($_POST['impacto'] ?? 1)));
        $control = trim($_POST['control_existente'] ?? '');
        $resp = trim($_POST['responsable'] ?? '');

        if ($codigo && $proceso && $riesgo) {
            $stmt = $pdo->prepare("INSERT INTO riesgos (codigo, proceso, riesgo, probabilidad, impacto, control_existente, responsable) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$codigo, $proceso, $riesgo, $prob, $imp, $control, $resp]);
        }
    }

    if ($accion === 'limpiar') {
        $pdo->exec("DELETE FROM riesgos");
    }

    if ($accion === 'restaurar_ejemplo') {
        $pdo->exec("DELETE FROM riesgos");
        @unlink(__DIR__ . '/matriz_riesgos.sqlite');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['accion'] ?? '') === 'exportar_csv') {
    $rows = $pdo->query("SELECT * FROM riesgos ORDER BY (probabilidad * impacto) DESC")->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=matriz_riesgos_evaluada.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Codigo', 'Proceso', 'Riesgo', 'Probabilidad', 'Impacto', 'Score_Riesgo', 'Nivel', 'Control_Existente', 'Responsable']);

    foreach ($rows as $r) {
        $score = $r['probabilidad'] * $r['impacto'];
        $nivel = $score >= 15 ? 'Crítico' : ($score >= 10 ? 'Alto' : ($score >= 5 ? 'Moderado' : 'Bajo'));
        fputcsv($out, [
            $r['codigo'],
            $r['proceso'],
            $r['riesgo'],
            $r['probabilidad'],
            $r['impacto'],
            $score,
            $nivel,
            $r['control_existente'],
            $r['responsable']
        ]);
    }
    fclose($out);
    exit;
}

header("Location: index.php");
exit;
