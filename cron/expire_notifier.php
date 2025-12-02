<?php
// cron/expire_notifier.php

require_once __DIR__ . '/../models/CertModel.php';
require_once __DIR__ . '/../models/EmployeeModel.php';

$certModel = new CertModel();
$empModel  = new EmployeeModel();

$days = 90;
$expiring = $certModel->getExpiringWithinDays($days);

if (empty($expiring)) {
    echo "No certificates expiring within $days days.\n";
    exit;
}

// In real life, you'd look up employee emails via EMPLOYEE table
// or reuse EmployeeModel.
foreach ($expiring as $row) {
    $emp = $empModel->getEmployeeById((int)$row['EmployeeID']);

    if (!$emp || empty($emp['Email'])) {
        continue;
    }

    $to      = $emp['Email'];
    $subject = "RQCC Expiration Notice ({$row['RQCCName']})";
    $body    = "Hi {$emp['EmployeeName']},\n\n"
             . "Your qualification {$row['RQCCName']} will expire on {$row['ExpireDate']} "
             . "(in {$row['DaysBeforeExpire']} days).\n"
             . "Please renew it in time.\n\n"
             . "Golden Rule System";
    $headers = "From: noreply@goldenrule.com";

    // You can configure sendmail/SMTP in php.ini; here we just call mail().
    // mail($to, $subject, $body, $headers);

    // For debugging:
    echo "Would send email to $to: $subject\n";
}
