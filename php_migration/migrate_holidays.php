<?php

/**
 * migrate_holidays.php
 *
 * Migrasi data holidays dari database lama (outclassco_marketing) ke skema baru (db_ybaik_new).
 *
 * Sumber : outclassco_marketing.holidays
 * Target : db_ybaik_new.holidays
 *
 * Skema Target (sinkron dengan Laravel migration 2026_11_18_000001_create_holidays_table.php):
 *   - `id` (bigint unsigned PK AUTO_INCREMENT)
 *   - `holiday_date` (date)
 *   - `description` (varchar(255) nullable)
 *   - `created_at` (timestamp nullable)
 *   - `updated_at` (timestamp nullable)
 *   - `deleted_at` (timestamp nullable, soft deletes)
 */

$host = '127.0.0.1';
$user = 'root';
$pass = '';

$sourceDb = 'outclassco_marketing';
$targetDb = 'db_ybaik_new';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("SET sql_mode = ''");

    echo "====================================================================\n";
    echo "              MEMULAI MIGRASI DATA HOLIDAYS                         \n";
    echo "====================================================================\n\n";

    // 1. Pastikan tabel target sudah ada di database tujuan (db_ybaik_new)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `$targetDb`.`holidays` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            `holiday_date` date NOT NULL,
            `description` varchar(255) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `deleted_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Kosongkan tabel target
    $pdo->exec("TRUNCATE TABLE `$targetDb`.`holidays`");
    echo "-> Tabel `holidays` di $targetDb berhasil disiapkan dan dikosongkan.\n\n";

    // 3. Cek data di tabel sumber
    $sourceExists = (bool) $pdo->query("
        SELECT COUNT(*) 
        FROM information_schema.tables 
        WHERE table_schema = '$sourceDb' AND table_name = 'holidays'
    ")->fetchColumn();

    if (!$sourceExists) {
        echo "Tabel `holidays` tidak ditemukan di database sumber `$sourceDb`.\n";
        echo "Struktur tabel di `$targetDb` sudah siap digunakan.\n";
        exit;
    }

    $totalSource = (int) $pdo->query("SELECT COUNT(*) FROM `$sourceDb`.`holidays`")->fetchColumn();
    echo "-> Ditemukan $totalSource baris data pada `$sourceDb`.`holidays`.\n";

    if ($totalSource === 0) {
        echo "-> Tidak ada data di tabel sumber yang perlu dimigrasikan (tabel sumber kosong).\n";
        echo "   Tabel `$targetDb`.`holidays` sudah siap digunakan dengan aman.\n";
        echo "\n====================================================================\n";
        echo "       MIGRASI STRUKTUR DATA HOLIDAYS SELESAI DENGAN SUKSES!        \n";
        echo "====================================================================\n";
        exit;
    }

    // 4. Migrasi data
    echo "-> Memigrasikan data holidays ke `$targetDb`...\n";
    $migrateSql = "
        INSERT INTO `$targetDb`.`holidays` (
            `id`,
            `holiday_date`,
            `description`,
            `created_at`,
            `updated_at`
        )
        SELECT 
            `id`,
            `holiday_date`,
            `description`,
            `created_at`,
            `updated_at`
        FROM `$sourceDb`.`holidays`
    ";

    $affected = $pdo->exec($migrateSql);

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo "-> Berhasil memindahkan $affected baris ke `$targetDb`.`holidays`.\n\n";

    // 5. Tampilkan sampel hasil migrasi
    echo "--- Sampel Hasil Migrasi (db_ybaik_new.holidays) ---\n";
    $sampleStmt = $pdo->query("SELECT * FROM `$targetDb`.`holidays` LIMIT 5");
    $rows = $sampleStmt->fetchAll();

    foreach ($rows as $row) {
        echo "ID: {$row['id']} | Tanggal: {$row['holiday_date']} | Deskripsi: {$row['description']}\n";
    }

    echo "\n====================================================================\n";
    echo "                RINGKASAN HASIL MIGRASI HOLIDAYS                    \n";
    echo "====================================================================\n";
    echo " - Total data sumber : $totalSource baris\n";
    echo " - Berhasil dimigrasi: $affected baris\n";
    echo "====================================================================\n";
    echo "       MIGRASI DATA HOLIDAYS SELESAI DENGAN SUKSES!                 \n";
    echo "====================================================================\n";

} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
    echo "Error migrasi holidays: " . $e->getMessage() . "\n";
    exit(1);
}
