<?php
declare(strict_types=1);

// Script: database/migrations/run_all_migrations.php
// Objetivo: Ejecutar migraciones en orden secuencial para asegurar integridad referencial.

$dbHost = 'localhost';
$dbName = 'estetica_carolinamora';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $migrations = [
        __DIR__ . '/2026_12_06_01_create_clinical_history_table.sql',
        __DIR__ . '/2026_12_06_02_create_invoice_item_table.sql',
        __DIR__ . '/2026_12_06_03_create_appointment_product_table.sql',
        __DIR__ . '/2026_12_06_04_create_appointment_service_extra_table.sql'
    ];

    echo "Iniciando migración...\n";
    foreach ($migrations as $migration) {
        if (!file_exists($migration)) {
            echo "Error: Archivo no encontrado $migration\n";
            continue;
        }
        $sql = file_get_contents($migration);
        $pdo->exec($sql);
        echo "Migración ejecutada con éxito: " . basename($migration) . "\n";
    }
    echo "Todas las migraciones se han aplicado correctamente.\n";

} catch (PDOException $e) {
    echo "Error de migración: " . $e->getMessage() . "\n";
    exit(1);
}
