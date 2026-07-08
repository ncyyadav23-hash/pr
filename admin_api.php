<?php
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied. Admin only.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? $_POST['type'] ?? null; // entity type
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

// Helper validators
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// For safety, require POST for mutating actions
if (in_array($action, ['create','update','delete']) && $method !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST for write operations.']);
    exit;
}

// Whitelisted entity table mapping and allowed columns for basic CRUD
$entities = [
    'users' => ['table' => 'users', 'cols' => ['name','email','password','role','force_password_change']],
    'flights' => ['table' => 'flights', 'cols' => ['airline','flight_code','route','departure_time','price','status']],
    'hotels' => ['table' => 'hotels', 'cols' => ['name','location','description','phone','website','image_path']],
    'buses' => ['table' => 'buses', 'cols' => ['name','route','duration','price','phone','link','image_path']],
    'rentals' => ['table' => 'rentals', 'cols' => ['name','category','location','price_per_day','phone','link','image_path']],
    'malls' => ['table' => 'malls', 'cols' => ['name','location','phone','website','image_path','description']],
    'travel_plans' => ['table' => 'travel_plans', 'cols' => ['user_id','title','destination','start_date','end_date','travelers','notes']],
    'service_bookings' => ['table' => 'service_bookings', 'cols' => ['user_id','service_category','service_name','full_name','email','phone','travel_date','message']],
    // Additional admin-managed sectors
    'packages' => ['table' => 'packages', 'cols' => ['name','duration','cost','destination','itinerary']],
    'customers' => ['table' => 'customers', 'cols' => ['name','email','phone','address']],
    'bookings' => ['table' => 'bookings', 'cols' => ['customer_id','package_id','date','status']],
    'payments' => ['table' => 'payments', 'cols' => ['booking_id','amount','method','status']],
    'cancellations' => ['table' => 'cancellations', 'cols' => ['booking_id','date','reason']],
    'images' => ['table' => 'images', 'cols' => ['title','emoji','resolution']],
    'ratings' => ['table' => 'ratings', 'cols' => ['itinerary_id','tier','message']],
];

// Ensure audit table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_logs (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        admin_user_id INT UNSIGNED NULL,
        action VARCHAR(32) NOT NULL,
        entity VARCHAR(80) NOT NULL,
        entity_id VARCHAR(80) NULL,
        payload JSON NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (PDOException $e) {
    // silent fail — not critical
}

if (!$type || !isset($entities[$type])) {
    echo json_encode(['error' => 'Invalid type parameter']);
    exit;
}

$spec = $entities[$type];
$table = $spec['table'];
$allowed = $spec['cols'];

// helper to read JSON body for PUT/POST
function getJsonBody() {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    if (!is_array($data)) {
        parse_str($body, $data);
    }
    return $data ?: [];
}

try {
    if ($action === 'list') {
        $stmt = $pdo->query("SELECT * FROM `{$table}` ORDER BY id DESC");
        $rows = $stmt->fetchAll();
        echo json_encode(['ok' => true, 'rows' => $rows]);
        exit;
    }

    if ($action === 'get') {
        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        if (!$id) { throw new Exception('Missing id'); }
        $stmt = $pdo->prepare("SELECT * FROM `{$table}` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        echo json_encode(['ok' => true, 'row' => $row]);
        exit;
    }

    if ($action === 'create') {
        $data = $method === 'POST' ? $_POST : getJsonBody();
        $fields = array_intersect_key($data, array_flip($allowed));
        if (empty($fields)) { throw new Exception('No valid fields to insert'); }
        // Basic field validation and normalization
        if (isset($fields['email']) && !is_valid_email($fields['email'])) throw new Exception('Invalid email format');
        // Hash passwords for users
        if ($type === 'users' && !empty($fields['password'])) {
            $fields['password'] = password_hash($fields['password'], PASSWORD_DEFAULT);
        }
        // Cast numeric fields where applicable
        foreach (['cost','price','amount'] as $ncol) {
            if (isset($fields[$ncol])) $fields[$ncol] = is_numeric($fields[$ncol]) ? 0+$fields[$ncol] : 0;
        }
        $cols = array_keys($fields);
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $colList = implode('`,`', $cols);
        $values = array_values($fields);
        $stmt = $pdo->prepare("INSERT INTO `{$table}` (`{$colList}`) VALUES ({$placeholders})");
        $stmt->execute($values);
        $insertId = $pdo->lastInsertId();
        // audit log
        try {
            $log = $pdo->prepare('INSERT INTO admin_logs (admin_user_id, action, entity, entity_id, payload) VALUES (?, ?, ?, ?, ?)');
            $log->execute([$_SESSION['user']['id'] ?? null, 'create', $type, $insertId, json_encode($fields)]);
        } catch (Exception $e) {}
        echo json_encode(['ok' => true, 'insert_id' => $insertId]);
        exit;
    }

    if ($action === 'update') {
        $data = $method === 'POST' ? $_POST : getJsonBody();
        $id = $data['id'] ?? null;
        if (!$id) { throw new Exception('Missing id for update'); }
        $fields = array_intersect_key($data, array_flip($allowed));
        if (empty($fields)) { throw new Exception('No valid fields to update'); }
        // Basic validation
        if (isset($fields['email']) && !is_valid_email($fields['email'])) throw new Exception('Invalid email format');
        if ($type === 'users' && isset($fields['password']) && $fields['password'] !== '') {
            $fields['password'] = password_hash($fields['password'], PASSWORD_DEFAULT);
        } else {
            // do not update password if empty string was passed
            unset($fields['password']);
        }
        foreach (['cost','price','amount'] as $ncol) {
            if (isset($fields[$ncol])) $fields[$ncol] = is_numeric($fields[$ncol]) ? 0+$fields[$ncol] : 0;
        }
        $cols = array_keys($fields);
        $assign = implode(',', array_map(fn($c) => "`$c` = ?", $cols));
        $values = array_values($fields);
        $values[] = $id;
        $stmt = $pdo->prepare("UPDATE `{$table}` SET {$assign} WHERE id = ?");
        $stmt->execute($values);
        try {
            $log = $pdo->prepare('INSERT INTO admin_logs (admin_user_id, action, entity, entity_id, payload) VALUES (?, ?, ?, ?, ?)');
            $log->execute([$_SESSION['user']['id'] ?? null, 'update', $type, $id, json_encode($fields)]);
        } catch (Exception $e) {}
        echo json_encode(['ok' => true, 'affected' => $stmt->rowCount()]);
        exit;
    }

    if ($action === 'delete') {
        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        if (!$id) { throw new Exception('Missing id for delete'); }
        // prevent deleting currently signed-in admin
        if ($type === 'users' && isset($_SESSION['user']['id']) && ((string)$_SESSION['user']['id'] === (string)$id)) {
            throw new Exception('Cannot delete the currently authenticated admin user');
        }
        // capture row for audit
        try {
            $r = $pdo->prepare("SELECT * FROM `{$table}` WHERE id = ?");
            $r->execute([$id]);
            $row = $r->fetch();
        } catch (Exception $e) { $row = null; }
        $stmt = $pdo->prepare("DELETE FROM `{$table}` WHERE id = ?");
        $stmt->execute([$id]);
        try {
            $log = $pdo->prepare('INSERT INTO admin_logs (admin_user_id, action, entity, entity_id, payload) VALUES (?, ?, ?, ?, ?)');
            $log->execute([$_SESSION['user']['id'] ?? null, 'delete', $type, $id, json_encode($row)]);
        } catch (Exception $e) {}
        echo json_encode(['ok' => true, 'deleted' => $stmt->rowCount()]);
        exit;
    }

    echo json_encode(['error' => 'Unknown action']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error', 'message' => $e->getMessage()]);
} catch (Exception $ex) {
    http_response_code(400);
    echo json_encode(['error' => $ex->getMessage()]);
}

?>
