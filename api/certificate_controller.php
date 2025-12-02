<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once __DIR__ . '/../models/CertModel.php';

$model  = new CertModel();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        if ($action === 'rqcc_list') {
            echo json_encode($model->getAllRQCC());
            exit;
        }

        if ($action === 'expiring') {
            $days = isset($_GET['days']) ? (int) $_GET['days'] : 90;
            echo json_encode($model->getExpiringWithinDays($days));
            exit;
        }

        if ($action === 'employee_certs') {
            echo json_encode($model->getEmployeeCertificates());
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown GET action']);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        if ($action === 'assign') {
            if (empty($input['CertificateName']) || empty($input['EmployeeID'])) {
                http_response_code(400);
                echo json_encode(['error' => 'CertificateName and EmployeeID are required']);
                exit;
            }
            $ok = $model->assignCertificateToEmployee(
                $input['CertificateName'],
                (int) $input['EmployeeID']
            );
            echo json_encode(['success' => $ok]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown POST action']);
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
