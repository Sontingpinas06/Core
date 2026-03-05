<?php
/**
 * Members API Endpoint
 * Handles member-related operations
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
$member_id = end($request_parts) !== 'members' && is_numeric(end($request_parts)) ? end($request_parts) : null;

try {
    switch ($request_method) {
        case 'GET':
            if ($member_id) {
                // Get single member
                $query = "SELECT m.*, u.username, u.email, u.full_name, u.phone 
                         FROM members m 
                         JOIN users u ON m.user_id = u.id 
                         WHERE m.id = ?";
                
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param('i', $member_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 0) {
                    ApiResponse::notFound('Member not found');
                }
                
                $member = $result->fetch_assoc();
                ApiResponse::success($member, 'Member retrieved successfully');
            } else {
                // Get all members
                $query = "SELECT m.*, u.username, u.email, u.full_name, u.phone 
                         FROM members m 
                         JOIN users u ON m.user_id = u.id 
                         ORDER BY m.created_at DESC";
                
                $result = $mysqli->query($query);
                $members = $result->fetch_all(MYSQLI_ASSOC);
                
                ApiResponse::success($members, 'Members retrieved successfully');
            }
            break;

        case 'POST':
            // Create new member
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate input
            if (!isset($input['user_id']) || !isset($input['member_code'])) {
                ApiResponse::validationError(
                    ['user_id' => 'required', 'member_code' => 'required'],
                    'Missing required fields'
                );
            }
            
            $user_id = $input['user_id'];
            $member_code = $input['member_code'];
            $date_joined = $input['date_joined'] ?? date('Y-m-d');
            $address = $input['address'] ?? null;
            $city = $input['city'] ?? null;
            $postal_code = $input['postal_code'] ?? null;
            $country = $input['country'] ?? null;
            
            $query = "INSERT INTO members (user_id, member_code, date_joined, address, city, postal_code, country) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param('issssss', $user_id, $member_code, $date_joined, $address, $city, $postal_code, $country);
            
            if ($stmt->execute()) {
                $new_member_id = $mysqli->insert_id;
                ApiResponse::success(
                    ['id' => $new_member_id],
                    'Member created successfully',
                    201
                );
            } else {
                ApiResponse::databaseError('Failed to create member');
            }
            break;

        case 'PUT':
            // Update member
            if (!$member_id) {
                ApiResponse::error('Member ID required for update', 400);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $updates = [];
            $types = '';
            $values = [];
            
            if (isset($input['address'])) {
                $updates[] = 'address = ?';
                $types .= 's';
                $values[] = $input['address'];
            }
            if (isset($input['city'])) {
                $updates[] = 'city = ?';
                $types .= 's';
                $values[] = $input['city'];
            }
            if (isset($input['postal_code'])) {
                $updates[] = 'postal_code = ?';
                $types .= 's';
                $values[] = $input['postal_code'];
            }
            if (isset($input['status'])) {
                $updates[] = 'status = ?';
                $types .= 's';
                $values[] = $input['status'];
            }
            
            if (empty($updates)) {
                ApiResponse::error('No fields to update', 400);
            }
            
            $values[] = $member_id;
            $types .= 'i';
            
            $query = "UPDATE members SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param($types, ...$values);
            
            if ($stmt->execute()) {
                ApiResponse::success(null, 'Member updated successfully');
            } else {
                ApiResponse::databaseError('Failed to update member');
            }
            break;

        case 'DELETE':
            // Delete member
            if (!$member_id) {
                ApiResponse::error('Member ID required for deletion', 400);
            }
            
            $query = "DELETE FROM members WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param('i', $member_id);
            
            if ($stmt->execute()) {
                ApiResponse::success(null, 'Member deleted successfully');
            } else {
                ApiResponse::databaseError('Failed to delete member');
            }
            break;

        default:
            ApiResponse::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    ApiResponse::databaseError('An error occurred: ' . $e->getMessage());
}
?>
