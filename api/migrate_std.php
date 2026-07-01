<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['admin', 'center']);

try {
    // Balvatika, KG
    $pdo->exec("UPDATE forms SET standard = 'Balvatika' WHERE LOWER(TRIM(standard)) REGEXP 'bal'");
    $pdo->exec("UPDATE forms SET standard = 'Junior KG' WHERE LOWER(TRIM(standard)) REGEXP 'jr|lkg|junior' AND standard != 'Junior KG'");
    $pdo->exec("UPDATE forms SET standard = 'Senior KG' WHERE LOWER(TRIM(standard)) REGEXP 'sr|ukg|senior' AND standard != 'Senior KG'");
    
    // Sem 1 to 8 (Do College First)
    for ($i = 1; $i <= 8; $i++) {
        $pdo->exec("UPDATE forms SET standard = 'Sem $i' WHERE standard != 'Sem $i' AND LOWER(TRIM(standard)) REGEXP '(^|[^0-9])0*$i.*(sem|sam|yr|year|bcom|bsc|ba|bba|college|clg).*|.*(sem|sam|yr|year|bcom|bsc|ba|bba|college|clg).*0*$i([^0-9]|$)'");
    }

    // Std 1 to 12
    for ($i = 1; $i <= 12; $i++) {
        $pdo->exec("UPDATE forms SET standard = 'Std $i' WHERE standard != 'Std $i' AND LOWER(TRIM(standard)) REGEXP '^0*$i(st|nd|rd|th)?$|^std.*0*$i([^0-9]|$)|([^0-9]|$)0*$i.*std.*'");
    }

    echo "<h3>Migration completed successfully.</h3><p>You can now delete this file.</p>";
} catch (Exception $e) {
    echo "<h3>Error:</h3> <p>" . $e->getMessage() . "</p>";
}
