<?php
/**
 * Savings API Endpoint
 * Handles savings account operations
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/db_connect.php';
require_once '../config/ApiResponse.php';

$request_method = $_SERVER['REQUEST_METHOD'];
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_parts = explode('/', $request_uri);
$savings_id = end($request_parts) !== 'savings' && is_numeric(end($request_parts)) ? end($request_parts) : null;

try {
    switch ($request_method) {
        case 'GET':
            if ($savings_id) {
                // Get single savings account with transactions
                $query = "SELECT s.* FROM savings s WHERE s.id = ?";
                
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param('i', $savings_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 0) {
                    ApiResponse::notFound('Savings account not found');
                }
                
                $savings = $result->fetch_assoc();
                
                // Get transactions
                $trans_query = "SELECT * FROM transactions WHERE savings_id = ? ORDER BY created_at DESC";
                $trans_stmt = $mysqli->prepare($trans_query);
                $trans_stmt->bind_param('i', $savings_id);
                $trans_stmt->execute();
                $trans_result = $trans_stmt->get_result();
                $savings['transactions'] = $trans_result->fetch_all(MYSQLI_ASSOC);
                
                ApiResponse::success($savings, 'Savings account retrieved successfully');
            } else {
                // Get all savings accounts
                $member_id = $_GET['member_id'] ?? null;
                
                if ($member_id) {
                    $query = "SELECT * FROM savings WHERE member_id = ? ORDER BY created_at DESC";
                    $stmt = $mysqli->prepare($query);
                    $stmt->bind_param('i', $member_id);
                    $stmt->execute();
                } else {
                    $query = "SELECT * FROM savings ORDER BY created_at DESC";
                    $stmt = $mysqli->prepare($query);
                    $stmt->execute();
                }
                
                $result = $stmt->get_result();
                $savings_accounts = $result->fetch_all(MYSQLI_ASSOC);
                
                ApiResponse::success($savings_accounts, 'Savings accounts retrieved successfully');
            }
            break;

        case 'POST':
            // Create new savings account
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate input
            if (!isset($input['member_id']) || !isset($input['account_number'])) {
                ApiResponse::validationError(
                    ['member_id' => 'required', 'account_number' => 'required'],
                    'Missing required fields'
                );
            }
            
            $member_id = $input['member_id'];
            $account_number = $input['account_number'];
            $opening_date = $input['opening_date'] ?? date('Y-m-d');
            $interest_rate = $input['interest_rate'] ?? 0.00;
            $balance = $input['balance'] ?? 0.00;
            
            $query = "INSERT INTO savings (member_id, account_number, balance, interest_rate, opening_date) 
                     VALUES (?, ?, ?, ?, ?)";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param('issds', $member_id, $account_number, $balance, $interest_rate, $opening_date);
            
            if ($stmt->execute()) {
                $new_savings_id = $mysqli->insert_id;
                ApiResponse::success(
                    ['id' => $new_savings_id],
                    'Savings account created successfully',
                    201
                );
            } else {
                ApiResponse::databaseError('Failed to create savings account');
            }
            break;

        case 'PUT':
            // Update savings account
            if (!$savings_id) {
                ApiResponse::error('Savings ID required for update', 400);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $updates = [];
            $types = '';
            $values = [];
            
            if (isset($input['balance'])) {
                $updates[] = 'balance = ?';
                $types .= 'd';
                $values[] = $input['balance'];
            }
            if (isset($input['interest_rate'])) {
                $updates[] = 'interest_rate = ?';
                $types .= 'd';
                $values[] = $input['interest_rate'];
            }
            if (isset($input['status'])) {
                $updates[] = 'status = ?';
                $types .= 's';
                $values[] = $input['status'];
            }
            
            if (empty($updates)) {
                ApiResponse::error('No fields to update', 400);
            }
            
            $values[] = $savings_id;
            $types .= 'i';
            
            $query = "UPDATE savings SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param($types, ...$values);
            
            if ($stmt->execute()) {
                ApiResponse::success(null, 'Savings account updated successfully');
            } else {
                ApiResponse::databaseError('Failed to update savings account');
            }
            break;

        default:
            ApiResponse::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    ApiResponse::databaseError('An error occurred: ' . $e->getMessage());
}
?>
