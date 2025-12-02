<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once __DIR__ . '/../models/Database.php';

$conn   = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    /** 1) Run Monthly Payroll – sp_CalculateMonthlyPayroll */
    if ($method === 'POST' && $action === 'run_monthly') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($input['month'])) {
            http_response_code(400);
            echo json_encode(['error' => 'month (YYYY-MM) is required']);
            exit;
        }
        $p_month = $input['month'] . '-01';

        $stmt = $conn->prepare("CALL sp_CalculateMonthlyPayroll(?)");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param('s', $p_month);
        if (!$stmt->execute()) {
            $err = $stmt->error ?: $conn->error;
            $stmt->close();
            throw new Exception("Execute failed: " . $err);
        }
        $stmt->close();
        while ($conn->more_results() && $conn->next_result()) { }

        echo json_encode([
            'success' => true,
            'message' => "Payroll calculated for $p_month"
        ]);
        exit;
    }

    /** 2) Run December Bonus – sp_CalculateDecemberBonus */
    if ($method === 'POST' && $action === 'run_december_bonus') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        if (!isset($input['year'])) {
            http_response_code(400);
            echo json_encode(['error' => 'year is required']);
            exit;
        }
        $year = (int) $input['year'];

        $stmt = $conn->prepare("CALL sp_CalculateDecemberBonus(?)");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param('i', $year);
        if (!$stmt->execute()) {
            $err = $stmt->error ?: $conn->error;
            $stmt->close();
            throw new Exception("Execute failed: " . $err);
        }
        $stmt->close();
        while ($conn->more_results() && $conn->next_result()) { }

        echo json_encode([
            'success' => true,
            'message' => "December bonus calculated for $year"
        ]);
        exit;
    }

    /** 3) Employee Payroll Report – sp_GenerateEmployeePayrollReport */
    if ($method === 'GET' && $action === 'employee_report') {
        if (empty($_GET['employee_id']) || empty($_GET['month'])) {
            http_response_code(400);
            echo json_encode(['error' => 'employee_id and month (YYYY-MM) required']);
            exit;
        }
        $empId   = (int) $_GET['employee_id'];
        $p_month = $_GET['month'] . '-01';

        $stmt = $conn->prepare("CALL sp_GenerateEmployeePayrollReport(?, ?)");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param('is', $empId, $p_month);
        if (!$stmt->execute()) {
            $err = $stmt->error ?: $conn->error;
            $stmt->close();
            throw new Exception("Execute failed: " . $err);
        }

        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        if ($res) {
            $res->free();
        }
        $stmt->close();
        while ($conn->more_results() && $conn->next_result()) { }

        if ($row) {
            echo json_encode($row);
        } else {
            echo json_encode(['error' => 'No payroll record found for that employee and month']);
        }
        exit;
    }

        /** 4) NEW: List payroll rows for a month (from PAYROLL table) */
        if ($method === 'GET' && $action === 'list_month') {
            $month = $_GET['month'] ?? '';
            if (!$month) {
                http_response_code(400);
                echo json_encode(['error' => 'month (YYYY-MM) is required']);
                exit;
            }
            $p_month = $month . '-01';
    
            $stmt = $conn->prepare("
                SELECT EmployeeID, Month, PaymentStatus, TotalSalary
                FROM PAYROLL
                WHERE Month = ?
                ORDER BY EmployeeID
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param('s', $p_month);
            if (!$stmt->execute()) {
                $err = $stmt->error ?: $conn->error;
                $stmt->close();
                throw new Exception("Execute failed: " . $err);
            }
    
            $res  = $stmt->get_result();
            $rows = [];
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
                $res->free();
            }
            $stmt->close();
    
            echo json_encode($rows);
            exit;
        }
    
        // Fallback
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action or method']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'error'   => 'Server error',
            'message' => $e->getMessage()
        ]);
    }
    