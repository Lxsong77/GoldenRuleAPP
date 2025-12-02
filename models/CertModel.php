<?php

require_once __DIR__ . '/Database.php';

class CertModel
{
    private $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    /** List all RQCC definitions */
    public function getAllRQCC(): array
    {
        $rows = [];
        $res = $this->conn->query("
            SELECT RQCCName, Description, Level, Major, MonthlyAllowance
            FROM RQCC
            ORDER BY RQCCName
        ");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
        }
        return $rows;
    }

    /** View_EmployeeRQCC: everyone with expiring RQCC within N days */
    public function getExpiringWithinDays(int $days = 90): array
    {
        $rows = [];
        $sql = "
            SELECT EmployeeID, EmployeeName, RQCCName, ExpireDate, DaysBeforeExpire
            FROM View_EmployeeRQCC
            WHERE DaysBeforeExpire BETWEEN 0 AND ?
            ORDER BY DaysBeforeExpire ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $days);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
        }
        $stmt->close();
        return $rows;
    }

    /** View_EmployeeCertificate: who owns which certificate */
    public function getEmployeeCertificates(): array
    {
        $rows = [];
        $res = $this->conn->query("
            SELECT * FROM View_EmployeeCertificate
            ORDER BY EmployeeID, CertificateName
        ");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
        }
        return $rows;
    }

    /** Assign certificate => uses EMPLOYEE_CERTIFICATE table */
    public function assignCertificateToEmployee(string $certName, int $employeeId): bool
    {
        $stmt = $this->conn->prepare("
            INSERT INTO EMPLOYEE_CERTIFICATE (CertificateName, EmployeeID)
            VALUES (?, ?)
        ");
        $stmt->bind_param('si', $certName, $employeeId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
