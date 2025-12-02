<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once __DIR__ . '/../models/ReportModel.php';

$model  = new ReportModel();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        if ($action === 'annual_income') {
            $year = isset($_GET['year']) ? (int) $_GET['year'] : 0;
            if ($year <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Valid year is required']);
                exit;
            }
            $total = $model->getAnnualIncome($year);
            echo json_encode([
                'year'         => $year,
                'total_income' => $total
            ]);
            exit;
        }

        if ($action === 'project_costs') {
            echo json_encode($model->getProjectContractorCosts());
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
