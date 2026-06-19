<?php
// --- 1. ลิงก์ข้อมูลจาก Cloud (Google Sheets) ---
$csv_url = "https://docs.google.com/spreadsheets/d/e/2PACX-1vQS7kug4_MVnhCpmOKAE7ap086Wa2M_DF-G_V5LMUoNiIN83oYdtZgwI9EaM0MNZBOSBF9UNuvzEp5R/pub?output=csv";

// --- 2. ฟังก์ชันคำนวณราคาขาย (Markup) ตามเกณฑ์ที่คุณกำหนด ---
function calculateMarkup($cost) {
    // ลบสัญลักษณ์พิเศษเพื่อให้เหลือแค่ตัวเลขทศนิยม
    $cost = floatval(preg_replace('/[^-0-9.]/', '', $cost));
    if ($cost <= 0) return 0;
    
    if ($cost <= 0.20) return 0.5;
    if ($cost <= 0.50) return 1.0;
    if ($cost <= 1.00) return 1.5;
    if ($cost <= 10.00) return 1.5 + (1.25 * ($cost - 1));
    if ($cost <= 100.00) return 13 + (1.20 * ($cost - 10));
    if ($cost <= 1000.00) return 126 + (1.15 * ($cost - 100));
    return 1161 + (1.1 * ($cost - 1000));
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$results = [];

// --- 3. การดึงข้อมูลจาก Google Sheets ---
if ($search !== '') {
    // ใช้ Context เพื่อตั้งค่า timeout ป้องกันการรอนานเกินไป
    $context = stream_context_create(['http' => ['timeout' => 5]]);
    if (($handle = fopen($csv_url, "r", false, $context)) !== FALSE) {
        // อ่านหัวตารางเพื่อระบุตำแหน่งคอลัมน์อัตโนมัติ
        $headers = fgetcsv($handle, 10000, ",");
        $col = ['id' => 1, 'name' => 2, 'unit' => 3, 'cost' => 4]; // Default

        if ($headers) {
            foreach ($headers as $index => $h) {
                $h = strtoupper(trim($h));
                if (strpos($h, '10') !== false || strpos($h, 'THAMC') !== false) $col['id'] = $index;
                if (strpos($h, 'NAME') !== false || strpos($h, 'รายการ') !== false) $col['name'] = $index;
                if (strpos($h, 'UOM') !== false) $col['unit'] = $index;
                if (strpos($h, 'UNITPRICE') !== false) $col['cost'] = $index;
            }
        }

        while (($data = fgetcsv($handle, 10000, ",")) !== FALSE) {
            $match = false;
            foreach ($data as $cell) {
                if (mb_stripos($cell, $search, 0, 'UTF-8') !== false) {
                    $match = true;
                    break;
                }
            }
            if ($match) {
                $results[] = [
                    'id'   => $data[$col['id']] ?? '-',
                    'name' => $data[$col['name']] ?? '-',
                    'unit' => $data[$col['unit']] ?? '-',
                    'cost' => $data[$col['cost']] ?? '0'
                ];
            }
        }
        fclose($handle);
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ITEM MASTER PRO - Cloud Search</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #1a3a5f; --accent: #3498db; --success: #27ae60; }
        body { font-family: 'Sarabun', sans-serif; background-color: #f4f7f9; }
        .navbar-pro { background: var(--primary); padding: 1.2rem 0; color: white; box-shadow: 0 2px 15px rgba(0,0,0,0.2); }
        .search-card { border: none; border-radius: 12px; box-shadow: 0 8px 30px rgba(0,0,0,0.1); margin-top: -35px; }
        .table-container { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .table thead { background-color: #2c3e50; color: white; }
        .item-code { font-family: monospace; background: #fff3e0; padding: 3px 8px; border-radius: 4px; color: #e65100; font-weight: bold; }
        .price-markup { color: var(--success); font-weight: 800; font-size: 1.3rem; }
        .unit-badge { background: #e8f4fd; color: #2980b9; padding: 4px 12px; border-radius: 20px; font-weight: 600; font-size: 0.85rem; border: 1px solid #d1e9f9; }
        .cloud-status { color: #2ecc71; font-size: 0.8rem; }
    </style>
</head>
<body>

<nav class="navbar-pro">
    <div class="container d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fa-solid fa-cloud me-2"></i> ITEM MASTER PRO <small style="font-size: 12px;">(Cloud Connect)</small></h4>
        <div class="cloud-status"><i class="fa-solid fa-circle-check"></i> Connected to Google Sheets</div>
    </div>
</nav>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="card search-card mb-4">
                <div class="card-body p-4">
                    <form method="GET">
                        <div class="input-group input-group-lg">
                            <input type="text" name="search" class="form-control border-2 shadow-none" 
                                   placeholder="ค้นหาชื่อเวชภัณฑ์ หรือรหัส THAMC..." value="<?= htmlspecialchars($search) ?>" autofocus>
                            <button class="btn btn-primary px-5 fw-bold" type="submit">ค้นหา</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($search !== ''): ?>
                <div class="table-container">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">THAMC Code</th>
                                    <th>ชื่อรายการเวชภัณฑ์</th>
                                    <th class="text-center">หน่วย (UOM)</th>
                                    <th class="text-end">ราคาทุน (UnitPrice)</th>
                                    <th class="text-end pe-4">ราคาขาย (Markup)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($results)): ?>
                                    <?php foreach ($results as $item): ?>
                                        <tr>
                                            <td class="ps-4"><span class="item-code"><?= $item['id'] ?></span></td>
                                            <td style="max-width: 450px;"><strong><?= $item['name'] ?></strong></td>
                                            <td class="text-center"><span class="unit-badge"><?= $item['unit'] ?></span></td>
                                            <td class="text-end text-muted"><?= number_format((float)preg_replace('/[^-0-9.]/', '', $item['cost']), 2) ?></td>
                                            <td class="text-end pe-4 price-markup"><?= number_format(calculateMarkup($item['cost']), 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-5">ไม่พบข้อมูลที่ตรงกับคำค้น "<?= htmlspecialchars($search) ?>"</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>