<?php
/**
 * Transactions API Endpoint
 * Handles transaction recording and retrieval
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
$transaction_id = end($request_parts) !== 'transactions' && is_numeric(end($request_parts)) ? end($request_parts) : null;

try {
    switch ($request_method) {
        case 'GET':
            if ($transaction_id) {
                // Get single transaction
                $query = "SELECT * FROM transactions WHERE id = ?";
                
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param('i', $transaction_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 0) {
                    ApiResponse::notFound('Transaction not found');
                }
                
                $transaction = $result->fetch_assoc();
                ApiResponse::success($transaction, 'Transaction retrieved successfully');
            } else {
                // Get all transactions with filters
                $savings_id = $_GET['savings_id'] ?? null;
                $transaction_type = $_GET['transaction_type'] ?? null;
                $start_date = $_GET['start_date'] ?? null;
                $end_date = $_GET['end_date'] ?? null;
                
                $query = "SELECT * FROM transactions WHERE 1=1";
                
                $types = '';
                $values = [];
                
                if ($savings_id) {
                    $query .= " AND savings_id = ?";
                    $types .= 'i';
                    $values[] = $savings_id;
                }
                
                if ($transaction_type) {
                    $query .= " AND transaction_type = ?";
                    $types .= 's';
                    $values[] = $transaction_type;
                }
                
                if ($start_date) {
                    $query .= " AND DATE(created_at) >= ?";
                    $types .= 's';
                    $values[] = $start_date;
                }
                
                if ($end_date) {
                    $query .= " AND DATE(created_at) <= ?";
                    $types .= 's';
                    $values[] = $end_date;
                }
                
                $query .= " ORDER BY created_at DESC";
                
                $stmt = $mysqli->prepare($query);
                if (!empty($values)) {
                    $stmt->bind_param($types, ...$values);
                }
                $stmt->execute();
                $result = $stmt->get_result();
                $transactions = $result->fetch_all(MYSQLI_ASSOC);
                
                ApiResponse::success($transactions, 'Transactions retrieved successfully');
            }
            break;

        case 'POST':
            // Create new transaction
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['savings_id']) || !isset($input['amount']) || !isset($input['transaction_type'])) {
                ApiResponse::validationError(
                    ['savings_id' => 'required', 'amount' => 'required', 'transaction_type' => 'required'],
                    'Missing required fields'
                );
            }
            
            $savings_id = $input['savings_id'];
            $amount = $input['amount'];
            $transaction_type = $input['transaction_type'];
            $description = $input['description'] ?? null;
            $reference_number = $input['reference_number'] ?? null;
            
            // Get current balance
            $balance_query = "SELECT balance FROM savings WHERE id = ?";
            $balance_stmt = $mysqli->prepare($balance_query);
            $balance_stmt->bind_param('i', $savings_id);
            $balance_stmt->execute();
            $balance_result = $balance_stmt->get_result();
            
            if ($balance_result->num_rows === 0) {
                ApiResponse::notFound('Savings account not found');
            }
            
            $row = $balance_result->fetch_assoc();
            $current_balance = $row['balance'];
            
            // Calculate new balance
            if ($transaction_type === 'deposit' || $transaction_type === 'interest') {
                $new_balance = $current_balance + $amount;
            } else if ($transaction_type === 'withdrawal' || $transaction_type === 'fee') {
                $new_balance = $current_balance - $amount;
                
                // Check if withdrawal is possible
                if ($new_balance < 0) {
                    ApiResponse::error('Insufficient balance for this transaction', 400);
                }
            } else {
                ApiResponse::error('Invalid transaction type', 400);
            }
            
            // Start transaction
            $mysqli->begin_transaction();
            
            try {
                // Record transaction
                $trans_query = "INSERT INTO transactions 
                               (savings_id, transaction_type, amount, balance_after, description, reference_number) 
                               VALUES (?, ?, ?, ?, ?, ?)";
                
                $trans_stmt = $mysqli->prepare($trans_query);
                $trans_stmt->bind_param('issdsss', $savings_id, $transaction_type, $amount, $new_balance, $description, $reference_number);
                
                if (!$trans_stmt->execute()) {
                    throw new Exception('Failed to record transaction');
                }
                
                // Update account balance
                $update_query = "UPDATE savings SET balance = ? WHERE id = ?";
                $update_stmt = $mysqli->prepare($update_query);
                $update_stmt->bind_param('di', $new_balance, $savings_id);
                
                if (!$update_stmt->execute()) {
                    throw new Exception('Failed to update balance');
                }
                
                $mysqli->commit();
                
                ApiResponse::success(
                    ['id' => $mysqli->insert_id, 'new_balance' => $new_balance],
                    'Transaction recorded successfully',
                    201
                );
            } catch (Exception $e) {
                $mysqli->rollback();
                ApiResponse::databaseError($e->getMessage());
            }
            break;

        default:
            ApiResponse::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    ApiResponse::databaseError('An error occurred: ' . $e->getMessage());
}
?>
