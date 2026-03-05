<?php
/**
 * Authentication API Endpoint
 * Handles user registration, login, and session management
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/db_connect.php';
require_once '../config/ApiResponse.php';

$request_method = $_SERVER['REQUEST_METHOD'];
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$action = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '.php');

try {
    switch ($action) {
        case 'register':
            if ($request_method !== 'POST') {
                ApiResponse::error('Method not allowed', 405);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate input
            if (!isset($input['username']) || !isset($input['email']) || !isset($input['password'])) {
                ApiResponse::validationError(
                    ['username' => 'required', 'email' => 'required', 'password' => 'required'],
                    'Missing required fields'
                );
            }
            
            $username = $input['username'];
            $email = $input['email'];
            $password = $input['password'];
            $full_name = $input['full_name'] ?? null;
            $phone = $input['phone'] ?? null;
            $role = $input['role'] ?? 'member';
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                ApiResponse::validationError(['email' => 'Invalid email format'], 'Email validation failed');
            }
            
            // Check if user exists
            $check_query = "SELECT id FROM users WHERE username = ? OR email = ?";
            $check_stmt = $mysqli->prepare($check_query);
            $check_stmt->bind_param('ss', $username, $email);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                ApiResponse::error('Username or email already exists', 400);
            }
            
            // Hash password
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            
            // Create user
            $insert_query = "INSERT INTO users (username, email, password_hash, full_name, phone, role) 
                           VALUES (?, ?, ?, ?, ?, ?)";
            
            $insert_stmt = $mysqli->prepare($insert_query);
            $insert_stmt->bind_param('ssssss', $username, $email, $password_hash, $full_name, $phone, $role);
            
            if ($insert_stmt->execute()) {
                $user_id = $mysqli->insert_id;
                ApiResponse::success(
                    ['id' => $user_id, 'username' => $username, 'email' => $email],
                    'User registered successfully',
                    201
                );
            } else {
                ApiResponse::databaseError('Failed to register user');
            }
            break;

        case 'login':
            if ($request_method !== 'POST') {
                ApiResponse::error('Method not allowed', 405);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['username']) || !isset($input['password'])) {
                ApiResponse::validationError(
                    ['username' => 'required', 'password' => 'required'],
                    'Missing required fields'
                );
            }
            
            $username = $input['username'];
            $password = $input['password'];
            
            // Get user
            $query = "SELECT id, username, email, password_hash, role, status FROM users 
                     WHERE username = ? OR email = ?";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param('ss', $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                ApiResponse::error('Invalid username or password', 401);
            }
            
            $user = $result->fetch_assoc();
            
            // Check status
            if ($user['status'] !== 'active') {
                ApiResponse::error('Account is not active', 403);
            }
            
            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                ApiResponse::error('Invalid username or password', 401);
            }
            
            // Update last login
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $update_stmt = $mysqli->prepare($update_query);
            $update_stmt->bind_param('i', $user['id']);
            $update_stmt->execute();
            
            // Start session
            session_start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            ApiResponse::success(
                [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ],
                'Login successful'
            );
            break;

        case 'logout':
            session_start();
            session_destroy();
            ApiResponse::success(null, 'Logout successful');
            break;

        case 'profile':
            if ($request_method !== 'GET') {
                ApiResponse::error('Method not allowed', 405);
            }
            
            session_start();
            if (!isset($_SESSION['user_id'])) {
                ApiResponse::unauthorized('Not logged in');
            }
            
            $user_id = $_SESSION['user_id'];
            $query = "SELECT id, username, email, full_name, phone, role, status, last_login FROM users WHERE id = ?";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                ApiResponse::notFound('User not found');
            }
            
            $user = $result->fetch_assoc();
            ApiResponse::success($user, 'Profile retrieved successfully');
            break;

        default:
            ApiResponse::error('Endpoint not found', 404);
    }
} catch (Exception $e) {
    ApiResponse::databaseError('An error occurred: ' . $e->getMessage());
}
?>
