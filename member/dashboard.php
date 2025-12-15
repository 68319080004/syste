<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../models/Tenant.php';
require_once __DIR__ . '/../models/Invoice.php';

requireRole(roles: 'member');

$database = new Database();
$db = $database->getConnection();

$tenant = new Tenant(db: $db);
$invoice = new Invoice(db: $db);

// ดึงข้อมูลผู้เช่า
$tenantData = $tenant->getByUserId(user_id: $_SESSION['user_id']);

if (!$tenantData) {
    echo '<div class="alert alert-warning">ไม่พบข้อมูลห้องเช่าของคุณ กรุณาติดต่อผู้ดูแลระบบ</div>';
    exit();
}

// ดึงใบเสร็จของผู้เช่า
$invoices = $invoice->getByTenant(tenant_id: $tenantData['tenant_id']);

// ยอดค้างชำระ
$totalUnpaid = 0;
foreach ($invoices as $inv) {
    if ($inv['payment_status'] != 'paid') {
        $totalUnpaid += $inv['total_amount'];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าหลัก - ระบบจัดการหอพัก</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-building"></i> ระบบจัดการหอพัก
            </a>
            <div class="d-flex align-items-center">
                <span class="text-white me-3">
                    <i class="bi bi-person-circle"></i> <?php echo $_SESSION['full_name']; ?>
                </span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2><i class="bi bi-house"></i> ข้อมูลห้องเช่าของคุณ</h2>
        <hr>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> ข้อมูลห้อง</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">หมายเลขห้อง:</th>
                                <td><strong class="text-primary"><?php echo $tenantData['room_number']; ?></strong></td>
                            </tr>
                            <tr>
                                <th>ชื่อผู้เช่า:</th>
                                <td><?php echo $tenantData['full_name']; ?></td>
                            </tr>
                            <tr>
                                <th>เบอร์โทร:</th>
                                <td><?php echo $tenantData['phone']; ?></td>
                            </tr>
                            <tr>
                                <th>วันที่เข้าพัก:</th>
                                <td><?php echo formatThaiDate($tenantData['move_in_date']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header <?php echo $totalUnpaid > 0 ? 'bg-danger' : 'bg-success'; ?> text-white">
                        <h5 class="mb-0"><i class="bi bi-cash-stack"></i> สถานะการชำระเงิน</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($totalUnpaid > 0): ?>
                            <div class="alert alert-danger">
                                <h4 class="alert-heading">
                                    <i class="bi bi-exclamation-triangle"></i> ค้างชำระ
                                </h4>
                                <hr>
                                <h2 class="text-danger">฿<?php echo formatMoney($totalUnpaid); ?></h2>
                                <p class="mb-0">กรุณาชำระเงินภายในกำหนด</p>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <h4 class="alert-heading">
                                    <i class="bi bi-check-circle"></i> ชำระเรียบร้อย
                                </h4>
                                <p class="mb-0">ไม่มียอดค้างชำระ</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <h4><i class="bi bi-receipt"></i> ประวัติใบเสร็จ</h4>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>เดือน/ปี</th>
                        <th>ยอดเงิน</th>
                        <th>สถานะ</th>
                        <th>กำหนดชำระ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td><?php echo getThaiMonth(month: $inv['invoice_month']) . ' ' . toBuddhistYear(year: $inv['invoice_year']); ?></td>
                            <td>฿<?php echo formatMoney(amount: $inv['total_amount']); ?></td>
                            <td><?php echo getPaymentStatusBadge(status: $inv['payment_status']); ?></td>
                            <td><?php echo formatThaiDate(date: $inv['due_date']); ?></td>
                            <td>
                                <a href="invoice_view.php?id=<?php echo $inv['invoice_id']; ?>" 
                                   class="btn btn-sm btn-info" target="_blank">
                                    <i class="bi bi-eye"></i> ดู
                                </a>
                                <?php if ($inv['payment_status'] == 'pending'): ?>
                                    <a href="payment_upload.php?id=<?php echo $inv['invoice_id']; ?>" 
                                       class="btn btn-sm btn-success">
                                        <i class="bi bi-upload"></i> แจ้งชำระ
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>