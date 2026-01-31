<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Bangkok');

header('Content-Type: text/html; charset=utf-8');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'asset_management');

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die('❌ ข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล: ' . $conn->connect_error);
    }

    $conn->set_charset('utf8mb4');

} catch (Exception $e) {
    die('❌ ไม่สามารถเชื่อมต่อฐานข้อมูล: ' . $e->getMessage());
}

define('SITE_NAME', 'Asset Management System');
define('SITE_TITLE', 'ระบบบริหารจัดการครุภัณฑ์');
define('SITE_URL', 'http://localhost/asset-management/');
define('BASE_PATH', dirname(__FILE__) . '/');


function dd($data)
{
    echo '<pre style="background:#f5f5f5; padding:15px; border-radius:5px; font-family:monospace;">';
    var_dump($data);
    echo '</pre>';
}

function getStatusBadge($status, $quantity = null)
{
    if ($quantity !== null && (int) $quantity === 0) {
        return '<span class="badge bg-danger">ไม่พร้อมใช้งาน</span>';
    }

    $badges = [
        'available' => ['text' => 'พร้อมใช้งาน', 'class' => 'success'],
        'damaged' => ['text' => 'เสีย', 'class' => 'danger'],
        'lost' => ['text' => 'สูญหาย', 'class' => 'warning'],
        'maintenance' => ['text' => 'ซ่อมบำรุง', 'class' => 'info']
    ];

    $badge = $badges[$status] ?? ['text' => 'ไม่ทราบ', 'class' => 'secondary'];
    return '<span class="badge bg-' . $badge['class'] . '">' . $badge['text'] . '</span>';
}

function getTransactionType($type)
{
    return $type === 'check_in' ? '📥 รับเข้า' : '📤 เบิกออก';
}

function formatDateTime($datetime)
{
    $date = new DateTime($datetime);
    $thai_months = [
        1 => 'มกราคม',
        2 => 'กุมภาพันธ์',
        3 => 'มีนาคม',
        4 => 'เมษายน',
        5 => 'พฤษภาคม',
        6 => 'มิถุนายน',
        7 => 'กรกฎาคม',
        8 => 'สิงหาคม',
        9 => 'กันยายน',
        10 => 'ตุลาคม',
        11 => 'พฤศจิกายน',
        12 => 'ธันวาคม'
    ];

    $day = $date->format('d');
    $month = $thai_months[(int) $date->format('m')];
    $year = (int) $date->format('Y') + 543;
    $time = $date->format('H:i:s');

    return "$day $month $year เวลา $time น.";
}

function formatCurrency($number)
{
    return '฿ ' . number_format($number, 2, '.', ',');
}

function queryToArray($result)
{
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}

?>