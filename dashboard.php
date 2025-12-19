<?php
// ============================================
// ไฟล์: member/dashboard.php (แก้ไขแล้ว)
// คำอธิบาย: Dashboard สำหรับ Member
// ============================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../models/Tenant.php';
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/Room.php';

requireRole('member');

$database = new Database();
$db = $database->getConnection();

$tenant = new Tenant($db);
$invoice = new Invoice($db);
$room = new Room($db);

// ดึงข้อมูลผู้เช่า
$tenantData = $tenant->getByUserId($_SESSION['user_id']);

// ถ้ายังไม่มีข้อมูลห้อง ให้แสดงหน้าเลือกห้อง
$hasRoom = ($tenantData && $tenantData['room_id']);

// ดึงห้องว่างสำหรับเลือก
$availableRooms = [];
if (!$hasRoom) {
    $availableRooms = $room->getAll('available');
}

// ดึงใบเสร็จถ้ามีห้องแล้ว
$invoices = [];
$totalUnpaid = 0;
if ($hasRoom) {
    $invoices = $invoice->getByTenant($tenantData['tenant_id']);
    foreach ($invoices as $inv) {
        if ($inv['payment_status'] != 'paid') {
            $totalUnpaid += $inv['total_amount'];
        }
    }
}

// จัดการการเลือกห้อง (ถ้ายังไม่มีห้อง)
$message = '';
$messageType = '';

if (!$hasRoom && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['select_room'])) {
    $room_id = $_POST['room_id'];
    $move_in_date = $_POST['move_in_date'];
    $deposit_amount = $_POST['deposit_amount'] ?? 0;
    
    $db->beginTransaction();
    
    try {
        // สร้างข้อมูล Tenant ใหม่
        $tenantData = [
            'user_id' => $_SESSION['user_id'],
            'room_id' => $room_id,
            'full_name' => $_SESSION['full_name'],
            'phone' => $_SESSION['phone'] ?? '',
            'id_card' => '',
            'line_id' => '',
            'facebook' => '',
            'emergency_contact' => '',
            'emergency_phone' => '',
            'move_in_date' => $move_in_date,
            'deposit_amount' => $deposit_amount,
            'discount_amount' => 0
        ];
        
        $tenant_id = $tenant->create($tenantData);
        
        if (!$tenant_id) {
            throw new Exception('ไม่สามารถสร้างข้อมูลผู้เช่าได้');
        }
        
        // อัพเดทสถานะห้องเป็น occupied
        $roomData = $room->getById($room_id);
        $room->update($room_id, [
            'room_number' => $roomData['room_number'],
            'room_type' => $roomData['room_type'],
            'monthly_rent' => $roomData['monthly_rent'],
            'room_status' => 'occupied',
            'floor' => $roomData['floor'],
            'description' => $roomData['description']
        ]);
        
        $db->commit();
        
        $message = 'เลือกห้องสำเร็จ! กำลังโหลดข้อมูลใหม่...';
        $messageType = 'success';
        header("refresh:1;url=dashboard.php");
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $message = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        $messageType = 'danger';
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
    <style>
        .room-card {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            border-color: #0d6efd;
        }
        .room-card input[type="radio"] {
            display: none;
        }
        .room-card input[type="radio"]:checked + label {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }
    </style>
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
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!$hasRoom): ?>
            <!-- กรณียังไม่มีห้อง: ให้เลือกห้อง -->
            <div class="row justify-content-center">
                <div class="col-md-10">
                    <div class="card shadow">
                        <div class="card-header bg-warning text-dark">
                            <h4 class="mb-0">
                                <i class="bi bi-exclamation-triangle"></i> ยังไม่มีข้อมูลห้องเช่า
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <h5><i class="bi bi-info-circle"></i> กรุณาเลือกห้องพัก</h5>
                                <p class="mb-0">คุณยังไม่มีข้อมูลห้องเช่าในระบบ กรุณาเลือกห้องที่ต้องการเช่าด้านล่าง</p>
                            </div>

                            <?php if (count($availableRooms) > 0): ?>
                                <form method="POST" id="selectRoomForm">
                                    <div class="card mb-4">
                                        <div class="card-header bg-primary text-white">
                                            <h5 class="mb-0">
                                                <i class="bi bi-door-open"></i> เลือกห้องพัก
                                                <span class="badge bg-light text-dark ms-2">
                                                    มีห้องว่าง <?php echo count($availableRooms); ?> ห้อง
                                                </span>
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <?php foreach ($availableRooms as $r): ?>
                                                    <div class="col-md-4 mb-3">
                                                        <div class="room-card">
                                                            <input type="radio" name="room_id" 
                                                                   id="room_<?php echo $r['room_id']; ?>" 
                                                                   value="<?php echo $r['room_id']; ?>" required>
                                                            <label for="room_<?php echo $r['room_id']; ?>" 
                                                                   class="card h-100 mb-0">
                                                                <div class="card-body text-center">
                                                                    <i class="bi bi-house-door" style="font-size: 3rem;"></i>
                                                                    <h4 class="mt-2">ห้อง <?php echo $r['room_number']; ?></h4>
                                                                    <p class="mb-1">
                                                                        <span class="badge bg-primary">
                                                                            <?php echo $r['room_type']; ?>
                                                                        </span>
                                                                    </p>
                                                                    <p class="mb-1">ชั้น <?php echo $r['floor']; ?></p>
                                                                    <h5 class="text-success">
                                                                        ฿<?php echo number_format($r['monthly_rent']); ?>/เดือน
                                                                    </h5>
                                                                    <?php if ($r['description']): ?>
                                                                        <small class="text-muted">
                                                                            <?php echo $r['description']; ?>
                                                                        </small>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-4">
                                        <div class="card-header bg-info text-white">
                                            <h5 class="mb-0">
                                                <i class="bi bi-calendar"></i> ข้อมูลการเข้าพัก
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">
                                                        วันที่เข้าพัก <span class="text-danger">*</span>
                                                    </label>
                                                    <input type="date" class="form-control" 
                                                           name="move_in_date" 
                                                           value="<?php echo date('Y-m-d'); ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">
                                                        เงินประกัน (บาท)
                                                    </label>
                                                    <input type="number" step="0.01" class="form-control" 
                                                           name="deposit_amount" value="0" placeholder="0.00">
                                                    <small class="text-muted">
                                                        ถ้ามี กรุณาติดต่อเจ้าหน้าที่
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" name="select_room" class="btn btn-success btn-lg">
                                            <i class="bi bi-check-circle"></i> ยืนยันการเลือกห้อง
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-danger mt-3">
                                    <h5><i class="bi bi-x-circle"></i> ไม่มีห้องว่าง</h5>
                                    <p class="mb-0">
                                        ขออภัย ขณะนี้ไม่มีห้องว่างในระบบ 
                                        กรุณาติดต่อเจ้าหน้าที่เพื่อขอข้อมูลเพิ่มเติม
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- กรณีมีห้องแล้ว: แสดง Dashboard ปกติ -->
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
                                    <td>
                                        <strong class="text-primary fs-4">
                                            <?php echo $tenantData['room_number']; ?>
                                        </strong>
                                    </td>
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
                            <h5 class="mb-0">
                                <i class="bi bi-cash-stack"></i> สถานะการชำระเงิน
                            </h5>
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
            <?php if (count($invoices) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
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
                                    <td>
                                        <?php echo getThaiMonth($inv['invoice_month']) . ' ' . 
                                                   toBuddhistYear($inv['invoice_year']); ?>
                                    </td>
                                    <td class="fw-bold">฿<?php echo formatMoney($inv['total_amount']); ?></td>
                                    <td><?php echo getPaymentStatusBadge($inv['payment_status']); ?></td>
                                    <td><?php echo formatThaiDate($inv['due_date']); ?></td>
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
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> ยังไม่มีใบเสร็จในระบบ
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation สำหรับการเลือกห้อง
        <?php if (!$hasRoom): ?>
        document.getElementById('selectRoomForm')?.addEventListener('submit', function(e) {
            const roomSelected = document.querySelector('input[name="room_id"]:checked');
            if (!roomSelected) {
                e.preventDefault();
                alert('กรุณาเลือกห้องพัก');
                return false;
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>