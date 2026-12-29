<?php
$dbFile = __DIR__ . '/matriz_riesgos.sqlite';
$esNueva = !file_exists($dbFile);

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE TABLE IF NOT EXISTS riesgos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        codigo TEXT NOT NULL,
        proceso TEXT NOT NULL,
        riesgo TEXT NOT NULL,
        probabilidad INTEGER NOT NULL,
        impacto INTEGER NOT NULL,
        control_existente TEXT NOT NULL,
        responsable TEXT NOT NULL
    )");

    if ($esNueva) {
        $datosEjemplo = [
            ['RSK-01', 'Compras y Abastecimiento', 'Dependencia de proveedor único para insumos críticos', 4, 5, 'Contratos marco anuales sin segunda fuente homologada', 'Jefe de Compras'],
            ['RSK-02', 'Logística y Bodega', 'Diferencias entre inventario físico y registro ERP', 4, 4, 'Conteos cíclicos mensuales en artículos Clase A', 'Supervisor Almacén'],
            ['RSK-03', 'Finanzas y Tesorería', 'Pagos duplicados por recepción manual de facturas', 3, 4, 'Validación cruzada de orden de compra y recepción', 'Analista Cuentas por Pagar'],
            ['RSK-04', 'Producción', 'Paro no programado de línea por falla eléctrica', 2, 5, 'Mantenimiento preventivo trimestral y planta auxiliar', 'Jefe Mantenimiento'],
            ['RSK-05', 'Auditoría y Cumplimiento', 'Accesos excesivos de usuarios en módulos financieros', 3, 3, 'Revisión semestral de perfiles y permisos', 'Auditor Interno'],
            ['RSK-06', 'Transporte y Distribución', 'Retrasos en entregas por congestión en ruta norte', 5, 3, 'Monitoreo GPS y ventanas horarias flexibles', 'Coordinador Tráfico'],
            ['RSK-07', 'Administración', 'Pérdida de documentación física de soporte', 2, 2, 'Digitalización semanal en repositorio compartido', 'Asistente Administrativo'],
            ['RSK-08', 'Control de Calidad', 'Lote defectuoso liberado sin inspección final', 1, 5, 'Checklist obligatorio bloqueante en sistema', 'Inspector Calidad']
        ];

        $stmt = $pdo->prepare("INSERT INTO riesgos (codigo, proceso, riesgo, probabilidad, impacto, control_existente, responsable) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($datosEjemplo as $fila) {
            $stmt->execute($fila);
        }
    }
} catch (PDOException $e) {
    die("Error de conexión SQLite: " . $e->getMessage());
}
