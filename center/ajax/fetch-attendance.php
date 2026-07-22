<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'center') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

try {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(1, (int)($_GET['limit'] ?? 50));
    $offset = ($page - 1) * $limit;
    $search = trim($_GET['search'] ?? '');

    $whereClause = "";
    $params = [$center_id, $center_id];
    
    if ($search !== '') {
        $whereClause = " WHERE child_name LIKE ? OR mandal_name LIKE ? OR child_smvs_id LIKE ? OR mother_smvs_id LIKE ? OR father_smvs_id LIKE ?";
        $searchTerm = "%$search%";
        $params = array_merge($params, array_fill(0, 5, $searchTerm));
    }
    
    $baseQuery = "
        SELECT f.id as record_id, 'form' as source, f.mandal_name, v.full_name as volunteer_name, f.applicant_name as child_name, f.mother_name, f.father_name, f.child_member_id as child_smvs_id, f.mother_member_id as mother_smvs_id, f.father_member_id as father_smvs_id, f.status, f.standard as std, f.token_number as token, f.standard, f.token_number
        FROM forms f
        LEFT JOIN volunteers v ON f.volunteer_id = v.id
        WHERE f.status = 'approved' AND f.center_id = ?
        UNION
        SELECT ga.id as record_id, 'manual' as source, ga.mandal_name, v.full_name as volunteer_name, ga.child_name, ga.mother_name, ga.father_name, ga.child_smvs_id, ga.mother_smvs_id, ga.father_smvs_id, 'approved' as status, '' as std, '' as token, '' as standard, '' as token_number
        FROM global_attendance ga
        LEFT JOIN volunteers v ON ga.volunteer_id = v.id
        WHERE ga.center_id = ?
    ";

    $countQuery = "SELECT COUNT(*) FROM ($baseQuery) AS combined_table $whereClause";
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $total_records = $countStmt->fetchColumn();

    $dataQuery = "SELECT * FROM ($baseQuery) AS combined_table $whereClause ORDER BY mandal_name ASC, record_id DESC LIMIT $limit OFFSET $offset";
    $dataStmt = $pdo->prepare($dataQuery);
    $dataStmt->execute($params);
    $records = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total_pages = ceil($total_records / $limit);
    
    $formatted_records = [];
    foreach ($records as $record) {
        $record['id'] = $record['record_id'];
        $formatted_records[] = $record;
    }
    
    echo json_encode([
        'success' => true, 
        'records' => $formatted_records,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => $total_records,
            'limit' => $limit
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
