<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once __DIR__ . '/../models/EmployeeModel.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $model = new EmployeeModel();

    if ($method === 'GET') {
        if ($action === 'list') {
            echo json_encode($model->getAllEmployees());
            exit;
        }

        if ($action === 'retirement') {
            echo json_encode($model->getRetirementView());
            exit;
        }

        if ($action === 'availability') {
            $rqccName = $_GET['rqcc_name'] ?? '';
            if (!$rqccName) {
                http_response_code(400);
                echo json_encode(['error' => 'rqcc_name is required']);
                exit;
            }
            echo json_encode($model->findQualifiedAvailability($rqccName));
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown GET action']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error'   => 'Server error',
        'message' => $e->getMessage()
    ]);
}
