<?php
/**
 * API Index/Health Check Endpoint
 * Provides API information and health status
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config/db_connect.php';
require_once 'config/ApiResponse.php';

$api_info = [
    'name' => 'Microfinance System API',
    'version' => '1.0.0',
    'status' => 'active',
    'database' => [
        'status' => 'connected',
        'host' => DB_HOST,
        'database' => DB_NAME
    ],
    'endpoints' => [
        'authentication' => [
            'register' => 'POST /api/auth.php?action=register',
            'login' => 'POST /api/auth.php?action=login',
            'logout' => 'POST /api/auth.php?action=logout',
            'profile' => 'GET /api/auth.php?action=profile'
        ],
        'members' => [
            'list' => 'GET /api/members.php',
            'get' => 'GET /api/members.php/{id}',
            'create' => 'POST /api/members.php',
            'update' => 'PUT /api/members.php/{id}',
            'delete' => 'DELETE /api/members.php/{id}'
        ],
        'savings' => [
            'list' => 'GET /api/savings.php',
            'get' => 'GET /api/savings.php/{id}',
            'create' => 'POST /api/savings.php',
            'update' => 'PUT /api/savings.php/{id}'
        ],
        'transactions' => [
            'list' => 'GET /api/transactions.php',
            'get' => 'GET /api/transactions.php/{id}',
            'create' => 'POST /api/transactions.php'
        ],
        'communications' => [
            'list' => 'GET /api/communications.php',
            'get' => 'GET /api/communications.php/{id}',
            'create' => 'POST /api/communications.php',
            'update' => 'PUT /api/communications.php/{id}'
        ]
    ]
];

ApiResponse::success($api_info, 'API is operational');
?>
