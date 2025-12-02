<?php

require_once __DIR__ . '/Database.php';

class ReportModel
{
    private $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    /** sp_CalculateAnnualCompanyIncome */
    public function getAnnualIncome(int $year): float
    {
        $stmt = $this->conn->prepare("CALL sp_CalculateAnnualCompanyIncome(?)");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param('i', $year);
        if (!$stmt->execute()) {
            $err = $stmt->error ?: $this->conn->error;
            $stmt->close();
            throw new Exception("Procedure error: " . $err);
        }

        $res = $stmt->get_result();
        $total = 0.0;
        if ($res) {
            $row = $res->fetch_assoc();
            $total = (float) ($row['TotalIncome'] ?? 0);
            $res->free();
        }
        $stmt->close();
        while ($this->conn->more_results() && $this->conn->next_result()) { }

        return $total;
    }

    /** View_ProjectContractor_Costs */
    public function getProjectContractorCosts(): array
    {
        $rows = [];
        $res = $this->conn->query("
            SELECT ProjectNumber, TeamName, FinishDate, HireDate,
                   DurationInMonths, TotalTeamCost
            FROM View_ProjectContractor_Costs
            ORDER BY ProjectNumber, TeamName
        ");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
        }
        return $rows;
    }
}
