<?php
/**
 * Communications API Endpoint
 * Handles communication and messaging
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
$communication_id = end($request_parts) !== 'communications' && is_numeric(end($request_parts)) ? end($request_parts) : null;

try {
    switch ($request_method) {
        case 'GET':
            if ($communication_id) {
                // Get single communication
                $query = "SELECT c.*, u.username as sender_name 
                         FROM communications c 
                         LEFT JOIN users u ON c.sender_id = u.id 
                         WHERE c.id = ?";
                
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param('i', $communication_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 0) {
                    ApiResponse::notFound('Communication not found');
                }
                
                $communication = $result->fetch_assoc();
                ApiResponse::success($communication, 'Communication retrieved successfully');
            } else {
                // Get all communications with filters
                $message_type = $_GET['message_type'] ?? null;
                $status = $_GET['status'] ?? null;
                
                $query = "SELECT c.*, u.username as sender_name 
                         FROM communications c 
                         LEFT JOIN users u ON c.sender_id = u.id 
                         WHERE 1=1";
                
                $conditions = [];
                $types = '';
                $values = [];
                
                if ($message_type) {
                    $query .= " AND c.message_type = ?";
                    $types .= 's';
                    $values[] = $message_type;
                }
                
                if ($status) {
                    $query .= " AND c.status = ?";
                    $types .= 's';
                    $values[] = $status;
                }
                
                $query .= " ORDER BY c.created_at DESC";
                
                $stmt = $mysqli->prepare($query);
                if (!empty($values)) {
                    $stmt->bind_param($types, ...$values);
                }
                $stmt->execute();
                $result = $stmt->get_result();
                $communications = $result->fetch_all(MYSQLI_ASSOC);
                
                ApiResponse::success($communications, 'Communications retrieved successfully');
            }
            break;

        case 'POST':
            // Create new communication
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['title']) || !isset($input['content'])) {
                ApiResponse::validationError(
                    ['title' => 'required', 'content' => 'required'],
                    'Missing required fields'
                );
            }
            
            $title = $input['title'];
            $content = $input['content'];
            $message_type = $input['message_type'] ?? 'announcement';
            $sender_id = $input['sender_id'] ?? null;
            $status = $input['status'] ?? 'draft';
            $recipient_type = $input['recipient_type'] ?? 'all';
            $recipient_ids = isset($input['recipient_ids']) ? json_encode($input['recipient_ids']) : null;
            
            $query = "INSERT INTO communications 
                     (title, content, message_type, sender_id, status, recipient_type, recipient_ids) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param('sssisss', $title, $content, $message_type, $sender_id, $status, $recipient_type, $recipient_ids);
            
            if ($stmt->execute()) {
                ApiResponse::success(
                    ['id' => $mysqli->insert_id],
                    'Communication created successfully',
                    201
                );
            } else {
                ApiResponse::databaseError('Failed to create communication');
            }
            break;

        case 'PUT':
            // Update communication
            if (!$communication_id) {
                ApiResponse::error('Communication ID required for update', 400);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $updates = [];
            $types = '';
            $values = [];
            
            if (isset($input['title'])) {
                $updates[] = 'title = ?';
                $types .= 's';
                $values[] = $input['title'];
            }
            if (isset($input['content'])) {
                $updates[] = 'content = ?';
                $types .= 's';
                $values[] = $input['content'];
            }
            if (isset($input['status'])) {
                $updates[] = 'status = ?';
                $types .= 's';
                $values[] = $input['status'];
            }
            if (isset($input['message_type'])) {
                $updates[] = 'message_type = ?';
                $types .= 's';
                $values[] = $input['message_type'];
            }
            
            if (empty($updates)) {
                ApiResponse::error('No fields to update', 400);
            }
            
            $values[] = $communication_id;
            $types .= 'i';
            
            $query = "UPDATE communications SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param($types, ...$values);
            
            if ($stmt->execute()) {
                ApiResponse::success(null, 'Communication updated successfully');
            } else {
                ApiResponse::databaseError('Failed to update communication');
            }
            break;

        default:
            ApiResponse::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    ApiResponse::databaseError('An error occurred: ' . $e->getMessage());
}
?>
