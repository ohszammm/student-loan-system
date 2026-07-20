<?php
/**
 * Simple CRUD API for managing students AND their loans in a school database.
 *
 * Resource is chosen with ?resource=students (default) or ?resource=loans
 *
 * students:
 * - GET    -> all students
 * - POST   -> add a student
 * - PUT    -> update a student
 * - DELETE -> remove a student
 *
 * loans (NEW):
 * - GET    ?resource=loans&student_id=ID -> all loans for that student
 * - POST   ?resource=loans -> add a loan { student_id, amount, loan_type, status }
 * - PUT    ?resource=loans -> update a loan { id, amount, loan_type, status }
 * - DELETE ?resource=loans -> remove a loan { id }
 *
 * The API returns JSON responses and handles CORS for cross-origin requests.
 */
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

$host = "db";
$user = "root";
$pass = "rootpassword";
$dbname = "school_db";      

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass); // Create a new PDO instance for database connection
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Set error mode to exception for better error handling
} catch (PDOException $e) {
    // Handle connection error and return a JSON response with an error message
    echo json_with_code(["error" => "Connection failed: " . $e->getMessage()], 500);
    exit;
}

$method   = $_SERVER['REQUEST_METHOD']; // Get the HTTP request method
$resource = $_GET['resource'] ?? 'students'; // NEW: which table this request targets

if ($resource === 'loans') {
 handle_loans($pdo, $method);
} elseif ($resource === 'payments') {
 handle_payments($pdo, $method);
} else {
 handle_students($pdo, $method);
}

/**
 * Existing student CRUD, unchanged from the original app.
 */
function handle_students($pdo, $method) {
    switch ($method) {
        case 'GET':
            // READ: Get all students
            $stmt = $pdo->query("SELECT * FROM students ORDER BY id DESC");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            // CREATE: Add a new student
            $data = json_decode(file_get_contents("php://input"), true);
            if (!empty($data['name']) && !empty($data['email']) && !empty($data['course'])) {
                $stmt = $pdo->prepare("INSERT INTO students (name, email, course) VALUES (?, ?, ?)");
                $stmt->execute([
                    $data['name'],
                    $data['email'],
                    $data['course']
                ]);
                echo json_encode(["message" => "Student added successfully!"]);
            } else {
                echo json_with_code(["error" => "All fields are required"], 400);
            }
            break;

        case 'PUT':
            // UPDATE: Modify an existing student
            $data = json_decode(file_get_contents("php://input"), true);
            if (!empty($data['id']) && !empty($data['name']) && !empty($data['email']) && !empty($data['course'])) {
                $stmt = $pdo->prepare("UPDATE students SET name = ?, email = ?, course = ? WHERE id = ?");
                $stmt->execute([
                    $data['name'],
                    $data['email'],
                    $data['course'],
                    $data['id']
                ]);
                echo json_encode(["message" => "Student updated successfully!"]);
            } else {
                echo json_with_code(["error" => "Invalid data provided"], 400);
            }
            break;

        case 'DELETE':
            // DELETE: Remove a student (their loans go too, via ON DELETE CASCADE)
            $data = json_decode(file_get_contents("php://input"), true);
            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
                $stmt->execute([$data['id']]);
                echo json_encode(["message" => "Student deleted successfully!"]);
            } else {
                echo json_with_code(["error" => "ID required"], 400);
            }
            break;

        default:
            echo json_with_code(["error" => "Method not allowed"], 405);
            break;
    }
}

/**
 * NEW: Loan CRUD. A loan always belongs to exactly one student (student_id FK).
 */
function handle_loans($pdo, $method) {
    $allowed_types   = ['Tuition', 'Books', 'Living Expenses'];
    $allowed_statuses = ['Pending', 'Approved', 'Disbursed'];

    switch ($method) {
        case 'GET':
            // READ: Get all loans belonging ONLY to the requested student
            $student_id = $_GET['student_id'] ?? null;
            if (empty($student_id)) {
                echo json_with_code(["error" => "student_id is required"], 400);
                break;
            }
            $stmt = $pdo->prepare("SELECT * FROM loans WHERE student_id = ? ORDER BY id DESC");
            $stmt->execute([$student_id]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            // CREATE: Add a new loan for a student
            $data = json_decode(file_get_contents("php://input"), true);
            if (
                !empty($data['student_id']) &&
                isset($data['amount']) && is_numeric($data['amount']) &&
                !empty($data['loan_type']) && in_array($data['loan_type'], $allowed_types) &&
                !empty($data['status']) && in_array($data['status'], $allowed_statuses)
            ) {
                $stmt = $pdo->prepare("INSERT INTO loans (student_id, amount, loan_type, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $data['student_id'],
                    $data['amount'],
                    $data['loan_type'],
                    $data['status']
                ]);
                echo json_encode(["message" => "Loan added successfully!"]);
            } else {
                echo json_with_code(["error" => "Valid student_id, amount, loan_type, and status are required"], 400);
            }
            break;

        case 'PUT':
            // UPDATE: Modify an existing loan
            $data = json_decode(file_get_contents("php://input"), true);
            if (
                !empty($data['id']) &&
                isset($data['amount']) && is_numeric($data['amount']) &&
                !empty($data['loan_type']) && in_array($data['loan_type'], $allowed_types) &&
                !empty($data['status']) && in_array($data['status'], $allowed_statuses)
            ) {
                $stmt = $pdo->prepare("UPDATE loans SET amount = ?, loan_type = ?, status = ? WHERE id = ?");
                $stmt->execute([
                    $data['amount'],
                    $data['loan_type'],
                    $data['status'],
                    $data['id']
                ]);
                echo json_encode(["message" => "Loan updated successfully!"]);
            } else {
                echo json_with_code(["error" => "Invalid data provided"], 400);
            }
            break;

        case 'DELETE':
            // DELETE: Remove a loan
            $data = json_decode(file_get_contents("php://input"), true);
            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("DELETE FROM loans WHERE id = ?");
                $stmt->execute([$data['id']]);
                echo json_encode(["message" => "Loan deleted successfully!"]);
            } else {
                echo json_with_code(["error" => "ID required"], 400);
            }
            break;

        default:
            echo json_with_code(["error" => "Method not allowed"], 405);
            break;
    }
}

/**
 * Helper function to return JSON response with a specific HTTP status code.
 *
 * @param array $data The data to be returned as JSON.
 * @param int $code The HTTP status code to set for the response.
 * @return string JSON encoded data.
 */
function json_with_code($data, $code) {
    http_response_code($code);
    return json_encode($data);
}
/**
* NEW: Payment CRUD. A payment always belongs to exactly one loan (loan_id FK).
* GET ?resource=payments&loan_id=ID -> all payments + total_paid + remaining_balance
* POST ?resource=payments -> add { loan_id, payment_amount, payment_date,
payment_method }
* PUT ?resource=payments -> update { id, payment_amount, payment_date, payment_method
}
* DELETE ?resource=payments -> remove { id }
*/
function handle_payments($pdo, $method) {
 $allowed_methods = ['Cash', 'Bank Transfer', 'Online Payment'];
 switch ($method) {
 case 'GET':
 $loan_id = $_GET['loan_id'] ?? null;
 if (empty($loan_id)) {
 echo json_with_code(["error" => "loan_id is required"], 400);
 break;
 }
 // Get the original loan amount for balance calculation
 $loanStmt = $pdo->prepare("SELECT amount FROM loans WHERE id = ?");
 $loanStmt->execute([$loan_id]);
 $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);
 if (!$loan) {
 echo json_with_code(["error" => "Loan not found"], 404);
 break;
 }
 $stmt = $pdo->prepare(
 "SELECT * FROM payments WHERE loan_id = ? ORDER BY payment_date DESC"
 );
 $stmt->execute([$loan_id]);
 $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
 $totalPaid = 0;
 foreach ($payments as $p) {
 $totalPaid += (float)$p['payment_amount'];
 }
 $remainingBalance = (float)$loan['amount'] - $totalPaid;
 echo json_encode([
 "payments" => $payments,
 "total_paid" => round($totalPaid, 2),
 "remaining_balance" => round($remainingBalance, 2),
 "loan_amount" => (float)$loan['amount']
 ]);
 break;
 case 'POST':
 $data = json_decode(file_get_contents("php://input"), true);
 if (
 !empty($data['loan_id']) &&
 isset($data['payment_amount']) && is_numeric($data['payment_amount']) &&
 !empty($data['payment_date']) &&
 !empty($data['payment_method']) && in_array($data['payment_method'],
$allowed_methods)
 ) {
 $stmt = $pdo->prepare(
 "INSERT INTO payments (loan_id, payment_amount, payment_date,
payment_method)
 VALUES (?, ?, ?, ?)"
 );
 $stmt->execute([
 $data['loan_id'],
$data['payment_amount'],
$data['payment_date'],
$data['payment_method']
 ]);
 echo json_encode(["message" => "Payment added successfully!"]);
 } else {
 echo json_with_code(["error" =>
 "Valid loan_id, payment_amount, payment_date, and payment_method are
required"
 ], 400);
 }
 break;
 case 'PUT':
 $data = json_decode(file_get_contents("php://input"), true);
 if (
 !empty($data['id']) &&
 isset($data['payment_amount']) && is_numeric($data['payment_amount']) &&
 !empty($data['payment_date']) &&
 !empty($data['payment_method']) && in_array($data['payment_method'],
$allowed_methods)
 ) {
 $stmt = $pdo->prepare(
 "UPDATE payments
 SET payment_amount = ?, payment_date = ?, payment_method = ?
WHERE id = ?"
 );
 $stmt->execute([
 $data['payment_amount'],
$data['payment_date'],
$data['payment_method'],
$data['id']
 ]);
 echo json_encode(["message" => "Payment updated successfully!"]);
 } else {
 echo json_with_code(["error" => "Invalid data provided"], 400);
 }
 break;
 case 'DELETE':
 $data = json_decode(file_get_contents("php://input"), true);
 if (!empty($data['id'])) {
 $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
 $stmt->execute([$data['id']]);
 echo json_encode([ "message" => "Payment deleted successfully!"]);
 } else {
 echo json_with_code(["error" => "ID required"], 400);
 }
 break;
 default:
 echo json_with_code(["error" => "Method not allowed"], 405);
 break;
 }
}
?>
