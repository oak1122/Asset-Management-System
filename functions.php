<?php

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