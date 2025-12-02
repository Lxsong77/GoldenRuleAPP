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
    if ($method === 'GET') {
        if ($action === 'list') {
            $rows = [];
            $res = $conn->query("SELECT * FROM ATTENDANCE ORDER BY EmployeeID, Month");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
                $res->free();
            }
            echo json_encode($rows);
            exit;
        }

        if ($action === 'audit_log') {
            $rows = [];
            $res = $conn->query("SELECT * FROM Attendance_AuditLog ORDER BY ChangeTimestamp DESC");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
                $res->free();
            }
            echo json_encode($rows);
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown GET action']);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        if ($action === 'update') {
            // Update by composite key EmployeeID + Month
            if (!isset($input['EmployeeID'], $input['Month'], $input['AbsentDay'], $input['OverTime'])) {
                http_response_code(400);
                echo json_encode(['error' => 'EmployeeID, Month, AbsentDay, OverTime required']);
                exit;
            }

            $stmt = $conn->prepare("
                UPDATE ATTENDANCE
                SET AbsentDay = ?, OverTime = ?
                WHERE EmployeeID = ? AND Month = ?
            ");
            $stmt->bind_param(
                'iiis',
                $input['AbsentDay'],
                $input['OverTime'],
                $input['EmployeeID'],
                $input['Month']
            );
            $ok = $stmt->execute();
            $err = $stmt->error;
            $stmt->close();

            echo json_encode([
                'success' => $ok,
                'error'   => $err
            ]);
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
