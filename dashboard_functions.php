<?php
function getDashboardStats($conn)
{
    $total_assets_result = $conn->query("SELECT COUNT(*) as count FROM assets");
    $total_assets = $total_assets_result->fetch_assoc()['count'];
    $available_assets_result = $conn->query("SELECT COUNT(*) as count FROM assets WHERE status = 'available' AND quantity > 0");
    $available_assets = $available_assets_result->fetch_assoc()['count'];
    $total_value_result = $conn->query("SELECT SUM(unit_price * quantity) as total FROM assets");
    $total_value = $total_value_result->fetch_assoc()['total'] ?? 0;
    return [
        'total_assets' => $total_assets,
        'available_assets' => $available_assets,
        'total_value' => $total_value
    ];
}

function getRecentTransactions($conn)
{
    $result = $conn->query("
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
    return queryToArray($result);
}

function getCategories($conn)
{
    $result = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name");
    return queryToArray($result);
}

function getAllAssets($conn, $selected_category = null)
{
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
        $sql .= " WHERE a.category_id = " . (int) $selected_category;
    }
    $sql .= " ORDER BY a.asset_code";
    $result = $conn->query($sql);
    return queryToArray($result);
}

function renderStatsHTML($all_assets)
{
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
                <div class="stat-value"><span id="stat-total"><?php echo $stat_total; ?></span></div>
                <div class="stat-label">รวมครุภัณฑ์</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card green">
                <div class="stat-icon text-success"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><span id="stat-available"><?php echo $stat_available; ?></span></div>
                <div class="stat-label">พร้อมใช้งาน</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card purple">
                <div class="stat-icon" style="color: #764ba2;"><i class="fas fa-circle-xmark"></i></div>
                <div class="stat-value"><span id="stat-unavailable"><?php echo $stat_unavailable; ?></span></div>
                <div class="stat-label">ไม่พร้อมใช้งาน</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card orange">
                <div class="stat-icon text-warning"><i class="fas fa-money-bill"></i></div>
                <div class="stat-value"><span id="stat-value"><?php echo number_format($stat_total_value, 0); ?></span>
                </div>
                <div class="stat-label">มูลค่ารวม (บาท)</div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function renderAssetsHTML($all_assets)
{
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
    return ob_get_clean();
}

function renderRecentTransactionsHTML($recent_transactions)
{
    ob_start();
    if (count($recent_transactions) > 0) {
        ?>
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
        <?php
    } else {
        ?>
        <div class="no-data">
            <i class="fas fa-inbox"></i>
            <p>ไม่มีประวัติการเข้า-ออก</p>
        </div>
        <?php
    }
    return ob_get_clean();
}

function renderCategoriesHTML($categories, $selected_category, $conn)
{
    ob_start();
    if (count($categories) > 0) {
        echo '<div class="list-group">';
        $total_assets = count(getAllAssets($conn, null));
        $active = $selected_category ? '' : 'active';
        echo '<a href="index.php" class="list-group-item list-group-item-action ' . $active . ' d-flex justify-content-between align-items-center">';
        echo '<div><h6 class="mb-1">ทั้งหมด</h6><small class="text-muted">' . $total_assets . ' รายการ</small></div>';
        echo '<span class="badge bg-secondary rounded-pill">' . $total_assets . '</span>';
        echo '</a>';
        foreach ($categories as $cat) {
            $cat_count_result = $conn->query("SELECT COUNT(*) as count FROM assets WHERE category_id = " . (int) $cat['id']);
            $cat_count = $cat_count_result->fetch_assoc()['count'];
            $active = ($selected_category && $selected_category === (int) $cat['id']) ? 'active' : '';
            echo '<a href="?category_id=' . (int) $cat['id'] . '" class="list-group-item list-group-item-action ' . $active . ' d-flex justify-content-between align-items-center">';
            echo '<div><h6 class="mb-1">' . htmlspecialchars($cat['category_name']) . '</h6><small class="text-muted">' . $cat_count . ' รายการ</small></div>';
            echo '<span class="badge bg-primary rounded-pill">' . $cat_count . '</span>';
            echo '</a>';
        }
        echo '</div>';
    } else {
        echo '<div class="no-data"><i class="fas fa-folder-open"></i><p>ไม่มีหมวดหมู่</p></div>';
    }
    return ob_get_clean();
}
?>