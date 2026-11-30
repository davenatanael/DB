<?php

/**
 * migrate_password_resets.php
 *
 * Migrasi data password_resets dari database lama (outclassco_marketing) ke skema baru (db_ybaik_new).
 *
 * Sumber : outclassco_marketing.password_resets
 * Target : db_ybaik_new.password_resets
 *
 * Atribut:
 *   - `email`, `token`, `created_at`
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
    echo "           MEMULAI MIGRASI DATA PASSWORD RESETS                     \n";
    echo "====================================================================\n\n";

    // 1. Buat tabel jika belum ada di database tujuan
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `$targetDb`.`password_resets` (
            `email` varchar(255) NOT NULL,
            `token` varchar(255) NOT NULL,
            `created_at` timestamp NULL DEFAULT NULL,
            KEY `password_resets_email_index` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Kosongkan tabel target
    $pdo->exec("TRUNCATE TABLE `$targetDb`.`password_resets`");
    echo "-> Tabel `password_resets` di $targetDb berhasil disiapkan dan dikosongkan.\n\n";

    // 3. Cek data di database sumber
    $totalSource = (int) $pdo->query("SELECT COUNT(*) FROM `$sourceDb`.`password_resets`")->fetchColumn();
    echo "-> Ditemukan $totalSource baris data pada `$sourceDb`.`password_resets`.\n";

    if ($totalSource === 0) {
        echo "Tidak ada data di tabel sumber yang perlu dimigrasikan.\n";
        exit;
    }

    // 4. Migrasi data
    echo "-> Memigrasikan data password_resets ke `$targetDb`...\n";
    $migrateSql = "
        INSERT INTO `$targetDb`.`password_resets` (`email`, `token`, `created_at`)
        SELECT `email`, `token`, `created_at`
        FROM `$sourceDb`.`password_resets`
    ";

    $affected = $pdo->exec($migrateSql);

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo "-> Berhasil memindahkan $affected baris ke `$targetDb`.`password_resets`.\n\n";

    // 5. Tampilkan sampel hasil migrasi
    echo "--- Sampel Hasil Migrasi (db_ybaik_new.password_resets) ---\n";
    $sampleStmt = $pdo->query("SELECT * FROM `$targetDb`.`password_resets` LIMIT 5");
    $rows = $sampleStmt->fetchAll();

    foreach ($rows as $row) {
        $tokenPreview = substr($row['token'], 0, 15) . '...';
        echo "Email: {$row['email']} | Token: {$tokenPreview} | Created At: {$row['created_at']}\n";
    }

    echo "\n====================================================================\n";
    echo "              RINGKASAN HASIL MIGRASI PASSWORD RESETS               \n";
    echo "====================================================================\n";
    echo " - Total data sumber : $totalSource baris\n";
    echo " - Berhasil dimigrasi: $affected baris\n";
    echo "====================================================================\n";
    echo "    MIGRASI DATA PASSWORD RESETS SELESAI DENGAN SUKSES!             \n";
    echo "====================================================================\n";

} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
    echo "Error migrasi password_resets: " . $e->getMessage() . "\n";
    exit(1);
}
