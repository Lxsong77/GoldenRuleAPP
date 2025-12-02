<?php

require_once __DIR__ . '/Database.php';

class EmployeeModel
{
    private $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    /** BASIC LIST (used by frontend) */
    public function getAllEmployees(): array
    {
        $rows = [];
        $sql = "SELECT EmployeeID, EmployeeName, JobTitle, Email, Phone 
                FROM EMPLOYEE 
                ORDER BY EmployeeID";

        $res = $this->conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
        } else {
            throw new Exception("Query failed: " . $this->conn->error);
        }
        return $rows;
    }

    /** View_EmployeeRetirement */
    public function getRetirementView(): array
    {
        $rows = [];
        $sql = "SELECT * FROM View_EmployeeRetirement ORDER BY EmployeeID";

        $res = $this->conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
        } else {
            throw new Exception("Retirement view query failed: " . $this->conn->error);
        }
        return $rows;
    }

    /** sp_FindQualifiedEmployeeAvailability */
    public function findQualifiedAvailability(string $rqccName): array
    {
        $rows = [];

        $stmt = $this->conn->prepare("CALL sp_FindQualifiedEmployeeAvailability(?)");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param('s', $rqccName);

        if (!$stmt->execute()) {
            $err = $stmt->error ?: $this->conn->error;
            $stmt->close();
            throw new Exception("Procedure error: " . $err);
        }

        $res = $stmt->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
        }

        $stmt->close();
        while ($this->conn->more_results() && $this->conn->next_result()) { }

        return $rows;
    }

    public function getEmployeeById(int $id): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT EmployeeID, EmployeeName, JobTitle, Gender, DateOfBirth,
                   Email, Phone, HireDate
            FROM EMPLOYEE
            WHERE EmployeeID = ?
        ");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }
}
