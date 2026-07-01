<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['admin', 'center']);

try {
    // Balvatika, KG
    $pdo->exec("UPDATE forms SET standard = 'Balvatika' WHERE LOWER(standard) LIKE '%balvatika%' OR LOWER(standard) LIKE '%bal%'");
    $pdo->exec("UPDATE forms SET standard = 'Junior KG' WHERE LOWER(standard) IN ('jr kg', 'jr. kg', 'junior kg', 'lkg', 'jr.kg')");
    $pdo->exec("UPDATE forms SET standard = 'Senior KG' WHERE LOWER(standard) IN ('sr kg', 'sr. kg', 'senior kg', 'ukg', 'sr.kg')");
    
    // Std 1 to 12
    for ($i = 1; $i <= 12; $i++) {
        $pdo->exec("UPDATE forms SET standard = 'Std $i' WHERE standard = '$i' OR LOWER(standard) = '{$i}th' OR LOWER(standard) = '{$i}st' OR LOWER(standard) = '{$i}nd' OR LOWER(standard) = '{$i}rd' OR LOWER(standard) = 'std $i' OR LOWER(standard) = 'std-$i'");
    }

    // Sem 1 to 8
    for ($i = 1; $i <= 8; $i++) {
        $pdo->exec("UPDATE forms SET standard = 'Sem $i' WHERE LOWER(standard) = '$i sem' OR LOWER(standard) = 'sem $i' OR LOWER(standard) = 'semester $i' OR LOWER(standard) = '{$i}st sem' OR LOWER(standard) = '{$i}nd sem' OR LOWER(standard) = '{$i}rd sem' OR LOWER(standard) = '{$i}th sem'");
    }

    echo "<h3>Migration completed successfully.</h3><p>You can now delete this file.</p>";
} catch (Exception $e) {
    echo "<h3>Error:</h3> <p>" . $e->getMessage() . "</p>";
}
