<?php
require_once 'config.php';

$page_title = 'หน้าหลัก - ระบบบริหารจัดการครุภัณฑ์';
$current_page = 'dashboard';

$total_assets_result = $conn->query("SELECT COUNT(*) as count FROM assets");
$total_assets = $total_assets_result->fetch_assoc()['count'];

$available_assets_result = $conn->query("SELECT COUNT(*) as count FROM assets WHERE status = 'available' AND quantity > 0");
$available_assets = $available_assets_result->fetch_assoc()['count'];

$total_value_result = $conn->query("SELECT SUM(unit_price * quantity) as total FROM assets");
$total_value = $total_value_result->fetch_assoc()['total'] ?? 0;

$recent_transactions_result = $conn->query("
    SELECT 
        t.id,
        a.asset_code,
        a.asset_name,
        u.fullname,
        t.transaction_type,
        t.quantity,
        t.transaction_date
    FROM transactions t
    JOIN assets a ON t.asset_id = a.id
    JOIN users u ON t.user_id = u.id
    ORDER BY t.transaction_date DESC
    LIMIT 6
");
$recent_transactions = queryToArray($recent_transactions_result);

$selected_category = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int) $_GET['category_id'] : null;

$sql = "SELECT 
        a.id,
        a.asset_code,
        a.asset_name,
        c.category_name,
        a.quantity,
        a.status,
        a.location,
        a.unit_price,
        a.purchase_date
    FROM assets a
    LEFT JOIN categories c ON a.category_id = c.id";
if ($selected_category) {
    $sql .= " WHERE a.category_id = " . $selected_category;
}
$sql .= " ORDER BY a.asset_code";

$assets_result = $conn->query($sql);
$all_assets = queryToArray($assets_result);

if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    $stat_total = count($all_assets);
    $stat_available = 0;
    $stat_unavailable = 0;
    $stat_total_value = 0;
    foreach ($all_assets as $a) {
        if ((($a['status'] ?? '') === 'available') && (int) ($a['quantity'] ?? 0) > 0) {
            $stat_available++;
        }
        if ((($a['status'] ?? '') === 'unavailable') || ((int) ($a['quantity'] ?? 0) === 0)) {
            $stat_unavailable++;
        }
        $stat_total_value += ((float) ($a['unit_price'] ?? 0)) * ((int) ($a['quantity'] ?? 0));
    }

    ob_start();
    ?>
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="stat-card blue">
                <div class="stat-icon text-primary"><i class="fas fa-cube"></i></div>
                <div class="stat-value"><?php echo $stat_total; ?></div>
                <div class="stat-label">รวมครุภัณฑ์</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card green">
                <div class="stat-icon text-success"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><?php echo $stat_available; ?></div>
                <div class="stat-label">พร้อมใช้งาน</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card purple">
                <div class="stat-icon" style="color: #764ba2;"><i class="fas fa-circle-xmark"></i></div>
                <div class="stat-value"><?php echo $stat_unavailable; ?></div>
                <div class="stat-label">ไม่พร้อมใช้งาน</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card orange">
                <div class="stat-icon text-warning"><i class="fas fa-money-bill"></i></div>
                <div class="stat-value"><?php echo number_format($stat_total_value, 0); ?></div>
                <div class="stat-label">มูลค่ารวม (บาท)</div>
            </div>
        </div>
    </div>
    <?php
    $stats_html = ob_get_clean();

    ob_start();
    ?>
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list"></i> รายการครุภัณฑ์ทั้งหมด
        </div>
        <div class="card-body">
            <?php if (count($all_assets) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>รหัสครุภัณฑ์</th>
                                <th>ครุภัณฑ์</th>
                                <th>หมวดหมู่</th>
                                <th class="text-center">จำนวน</th>
                                <th class="text-end">ราคา (บาท)</th>
                                <th class="text-center">สถานะ</th>
                                <th>ที่ตั้ง</th>
                                <th>วันที่ซื้อ</th>
                                <th style="width:120px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_assets as $asset): ?>
                                <tr>
                                    <td><code><?php echo htmlspecialchars($asset['asset_code']); ?></code></td>
                                    <td><?php echo htmlspecialchars($asset['asset_name']); ?></td>
                                    <td><span
                                            class="badge bg-info"><?php echo htmlspecialchars($asset['category_name'] ?? 'ไม่ระบุ'); ?></span>
                                    </td>
                                    <td class="text-center"><strong><?php echo $asset['quantity']; ?></strong></td>
                                    <td class="text-end"><?php echo formatCurrency($asset['unit_price']); ?></td>
                                    <td class="text-center"><?php echo getStatusBadge($asset['status'], $asset['quantity']); ?></td>
                                    <td><?php echo htmlspecialchars($asset['location']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($asset['purchase_date'])); ?></td>
                                    <td>
                                        <a href="edit_asset.php?id=<?php echo $asset['id']; ?>"
                                            class="btn btn-sm btn-outline-primary" title="แก้ไข">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete_asset.php?id=<?php echo $asset['id']; ?>"
                                            class="btn btn-sm btn-outline-danger" title="ลบ">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-box"></i>
                    <p>ไม่มีข้อมูลครุภัณฑ์</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    $assets_html = ob_get_clean();

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'stats' => [
            'total' => $stat_total,
            'available' => $stat_available,
            'unavailable' => $stat_unavailable,
            'value' => $stat_total_value
        ],
        'stats_html' => $stats_html,
        'assets_html' => $assets_html
    ]);
    exit;
}

$available_assets = 0;
foreach ($all_assets as $a) {
    if (($a['status'] ?? '') === 'available' && (int) ($a['quantity'] ?? 0) > 0) {
        $available_assets++;
    }
}

$categories_result = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name");
$categories = queryToArray($categories_result);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #6c757d;
            --success-color: #198754;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #0dcaf0;
        }

        * {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        html,
        body {
            height: 100%;
            background-color: #f8f9fa;
        }

        .navbar {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.3rem;
            letter-spacing: 0.5px;
        }

        .header-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
        }

        .header-section h1 {
            font-weight: 700;
            margin-bottom: 10px;
        }

        .header-section p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .stat-card.blue {
            border-left-color: #0d6efd;
        }

        .stat-card.green {
            border-left-color: #198754;
        }

        .stat-card.purple {
            border-left-color: #764ba2;
        }

        .stat-card.orange {
            border-left-color: #fd7e14;
        }

        .stat-card .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-card .stat-label {
            color: #6c757d;
            font-size: 0.95rem;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 20px;
            font-weight: 600;
            border-radius: 10px 10px 0 0;
        }

        .card-body {
            padding: 20px;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #495057;
            padding: 15px;
        }

        .table tbody td {
            padding: 12px 15px;
            vertical-align: middle;
        }

        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
        }

        .btn {
            border-radius: 6px;
            font-weight: 500;
            padding: 8px 16px;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.85rem;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 25px;
            color: #212529;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary-color);
            display: inline-block;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }

        .no-data i {
            font-size: 3rem;
            opacity: 0.3;
            margin-bottom: 15px;
        }

        .list-group .list-group-item-action.active {
            background: linear-gradient(90deg, #764ba2, #667eea);
            color: #fff;
            border-left: 4px solid #764ba2;
        }

        footer {
            background-color: #212529;
            color: white;
            padding: 30px 0;
            margin-top: 50px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .header-section {
                padding: 25px 0;
            }

            .header-section h1 {
                font-size: 1.8rem;
            }

            .stat-card {
                margin-bottom: 15px;
            }

            .stat-card .stat-value {
                font-size: 1.5rem;
            }

            .stat-card .stat-icon {
                font-size: 2rem;
            }

            .table {
                font-size: 0.9rem;
            }

            .btn-sm {
                padding: 3px 8px;
                font-size: 0.8rem;
            }
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cube"></i> <?php echo SITE_TITLE; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-home"></i> หน้าหลัก
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#assets-list">
                            <i class="fas fa-list"></i> รายการครุภัณฑ์
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#transactions">
                            <i class="fas fa-exchange-alt"></i> ประวัติการเข้า-ออก
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-user"></i> ล็อกอิน
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="header-section">
        <div class="container-fluid px-4">
            <h1><i class="fas fa-chart-bar"></i> แดชบอร์ด</h1>
            <p>ข้อมูลสรุประบบบริหารจัดการครุภัณฑ์</p>
        </div>
    </div>
    <div class="container-fluid px-4">
        <div id="stat-cards">
            <div class="row mb-4">
                <div class="col-md-6 col-lg-3">
                    <div class="stat-card blue">
                        <div class="stat-icon text-primary">
                            <i class="fas fa-cube"></i>
                        </div>
                        <div class="stat-value"><span id="stat-total"><?php echo $total_assets; ?></span></div>
                        <div class="stat-label">รวมครุภัณฑ์</div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="stat-card green">
                        <div class="stat-icon text-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-value"><span id="stat-available"><?php echo $available_assets; ?></span></div>
                        <div class="stat-label">พร้อมใช้งาน</div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="stat-card purple">
                        <div class="stat-icon" style="color: #764ba2;">
                            <i class="fas fa-circle-xmark"></i>
                        </div>
                        <div class="stat-value"><span id="stat-unavailable"><?php echo $unavailable_assets; ?></span>
                        </div>
                        <div class="stat-label">ไม่พร้อมใช้งาน</div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="stat-card orange">
                        <div class="stat-icon text-warning">
                            <i class="fas fa-money-bill"></i>
                        </div>
                        <div class="stat-value"><span
                                id="stat-value"><?php echo number_format($total_value, 0); ?></span></div>
                        <div class="stat-label">มูลค่ารวม (บาท)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-6" id="transactions">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-history"></i> ประวัติการเข้า-ออกล่าสุด (6 รายการ)
                    </div>
                    <div class="card-body">
                        <?php if (count($recent_transactions) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>รหัส</th>
                                            <th>ชื่อครุภัณฑ์</th>
                                            <th>ประเภท</th>
                                            <th>จำนวน</th>
                                            <th>วันที่</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_transactions as $trans): ?>
                                            <tr>
                                                <td>
                                                    <code><?php echo htmlspecialchars($trans['asset_code']); ?></code>
                                                </td>
                                                <td>
                                                    <small><?php echo htmlspecialchars($trans['asset_name']); ?></small>
                                                </td>
                                                <td>
                                                    <?php
                                                    if ($trans['transaction_type'] === 'check_in') {
                                                        echo '<span class="badge bg-success">📥 รับเข้า</span>';
                                                    } else {
                                                        echo '<span class="badge bg-warning">📤 เบิกออก</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo $trans['quantity']; ?></strong>
                                                </td>
                                                <td>
                                                    <small><?php echo date('d/m/Y H:i', strtotime($trans['transaction_date'])); ?></small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="no-data">
                                <i class="fas fa-inbox"></i>
                                <p>ไม่มีประวัติการเข้า-ออก</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-folder"></i> หมวดหมู่ครุภัณฑ์
                    </div>
                    <div class="card-body">
                        <?php if (count($categories) > 0): ?>
                            <div class="list-group">
                                <a href="index.php"
                                    class="list-group-item list-group-item-action <?php echo $selected_category ? '' : 'active'; ?> d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1">ทั้งหมด</h6>
                                        <small class="text-muted"><?php echo $total_assets; ?> รายการ</small>
                                    </div>
                                    <span class="badge bg-secondary rounded-pill"><?php echo $total_assets; ?></span>
                                </a>
                                <?php foreach ($categories as $cat): ?>
                                    <?php
                                    $cat_count_result = $conn->query("SELECT COUNT(*) as count FROM assets WHERE category_id = " . (int) $cat['id']);
                                    $cat_count = $cat_count_result->fetch_assoc()['count'];
                                    $active = ($selected_category && $selected_category === (int) $cat['id']) ? 'active' : '';
                                    ?>
                                    <a href="?category_id=<?php echo (int) $cat['id']; ?>"
                                        class="list-group-item list-group-item-action <?php echo $active; ?> d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($cat['category_name']); ?></h6>
                                            <small class="text-muted"><?php echo $cat_count; ?> รายการ</small>
                                        </div>
                                        <span class="badge bg-primary rounded-pill"><?php echo $cat_count; ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="no-data">
                                <i class="fas fa-folder-open"></i>
                                <p>ไม่มีหมวดหมู่</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4" id="assets-list">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-list"></i> รายการครุภัณฑ์ทั้งหมด
                    </div>
                    <div class="card-body">
                        <?php if (count($all_assets) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>รหัสครุภัณฑ์</th>
                                            <th>ชื่อ</th>
                                            <th>หมวดหมู่</th>
                                            <th>จำนวน</th>
                                            <th>ราคา (บาท)</th>
                                            <th>สถานะ</th>
                                            <th>ที่ตั้ง</th>
                                            <th>วันที่ซื้อ</th>
                                            <th style="width:120px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($all_assets as $asset): ?>
                                            <tr>
                                                <td>
                                                    <code><?php echo htmlspecialchars($asset['asset_code']); ?></code>
                                                </td>
                                                <td><?php echo htmlspecialchars($asset['asset_name']); ?></td>
                                                <td>
                                                    <span
                                                        class="badge bg-info"><?php echo htmlspecialchars($asset['category_name'] ?? 'ไม่ระบุ'); ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <strong><?php echo $asset['quantity']; ?></strong>
                                                </td>
                                                <td class="text-end"><?php echo formatCurrency($asset['unit_price']); ?></td>
                                                <td class="text-center">
                                                    <?php echo getStatusBadge($asset['status'], $asset['quantity']); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($asset['location']); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($asset['purchase_date'])); ?></td>
                                                <td>
                                                    <a href="edit_asset.php?id=<?php echo $asset['id']; ?>"
                                                        class="btn btn-sm btn-outline-primary" title="แก้ไข">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="delete_asset.php?id=<?php echo $asset['id']; ?>"
                                                        class="btn btn-sm btn-outline-danger" title="ลบ">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="no-data">
                                <i class="fas fa-box"></i>
                                <p>ไม่มีข้อมูลครุภัณฑ์</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="container-fluid">
            <p>&copy; 2026 <?php echo SITE_TITLE; ?> | สำหรับกลุ่มโปรแกรมวิชาคอมพิวเตอร์</p>
            <p style="font-size: 0.9rem; margin-top: 10px;">
                <i class="fas fa-code"></i> Powered by PHP & MySQL | ออกแบบด้วย Bootstrap 5
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function () {
                this.style.transform = 'translateY(-5px)';
            });
            card.addEventListener('mouseleave', function () {
                this.style.transform = 'translateY(0)';
            });
        });


        document.querySelectorAll('.list-group a.list-group-item-action').forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const href = this.getAttribute('href');
                fetch(href + (href.indexOf('?') === -1 ? '?' : '&') + 'ajax=1')
                    .then(res => res.json())
                    .then(data => {
                        const statsContainer = document.getElementById('stat-cards');
                        const assetsContainer = document.getElementById('assets-list');
                        if (statsContainer && data.stats_html) statsContainer.innerHTML = data.stats_html;
                        if (assetsContainer && data.assets_html) assetsContainer.innerHTML = data.assets_html;
                        if (data.stats) {
                            const fmt = n => (new Intl.NumberFormat('en-US').format(n));
                            const elTotal = document.getElementById('stat-total'); if (elTotal) elTotal.textContent = fmt(data.stats.total);
                            const elAvail = document.getElementById('stat-available'); if (elAvail) elAvail.textContent = fmt(data.stats.available);
                            const elUnavail = document.getElementById('stat-unavailable'); if (elUnavail) elUnavail.textContent = fmt(data.stats.unavailable);
                            const elValue = document.getElementById('stat-value'); if (elValue) elValue.textContent = fmt(data.stats.value);
                        }
                        document.querySelectorAll('.list-group a.list-group-item-action').forEach(a => a.classList.remove('active'));
                        this.classList.add('active');
                        if (href && history.pushState) {
                            history.pushState(null, '', href);
                        }
                    })
                    .catch(err => console.error('Load assets failed', err));
            });
        });
    </script>
</body>

</html>