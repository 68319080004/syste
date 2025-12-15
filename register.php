<?php
// ============================================
// ไฟล์: register.php
// คำอธิบาย: หน้าสมัครสมาชิก
// ============================================
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - ระบบจัดการหอพัก</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 50px 0;
        }
        .register-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card register-card">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="bi bi-person-plus-fill" style="font-size: 3rem; color: #667eea;"></i>
                            <h3 class="mt-3">สมัครสมาชิก</h3>
                            <p class="text-muted">สร้างบัญชีผู้ใช้ใหม่</p>
                        </div>

                        <?php
                        require_once 'config/database.php';
                        require_once 'config/session.php';
                        require_once 'models/User.php';

                        $error = '';
                        $success = '';

                        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                            $username = trim($_POST['username']);
                            $password = $_POST['password'];
                            $confirm_password = $_POST['confirm_password'];
                            $full_name = trim($_POST['full_name']);
                            $phone = trim($_POST['phone']);
                            $line_id = trim($_POST['line_id']);
                            $facebook = trim($_POST['facebook']);

                            // Validation
                            if (empty($username) || empty($password) || empty($full_name) || empty($phone)) {
                                $error = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน';
                            } elseif (strlen($password) < 6) {
                                $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
                            } elseif ($password !== $confirm_password) {
                                $error = 'รหัสผ่านไม่ตรงกัน';
                            } else {
                                $database = new Database();
                                $db = $database->getConnection();
                                $user = new User(db: $db);

                                $user_id = $user->create($username, $password, $full_name, $phone, 'member');

                                if ($user_id) {
                                    $success = 'สมัครสมาชิกสำเร็จ! กำลังนำคุณไปยังหน้า Login...';
                                    header("refresh:2;url=login.php");
                                } else {
                                    $error = 'ชื่อผู้ใช้นี้ถูกใช้งานแล้ว';
                                }
                            }
                        }
                        ?>

                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">ชื่อผู้ใช้ <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="username" 
                                           placeholder="ใช้สำหรับเข้าสู่ระบบ" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">รหัสผ่าน <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="password" 
                                           placeholder="อย่างน้อย 6 ตัวอักษร" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ยืนยันรหัสผ่าน <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="confirm_password" 
                                           placeholder="กรอกรหัสผ่านอีกครั้ง" required>
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="full_name" 
                                           placeholder="กรอกชื่อ-นามสกุลจริง" required>
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">เบอร์โทรศัพท์ <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control" name="phone" 
                                           placeholder="08X-XXX-XXXX" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">LINE ID</label>
                                    <input type="text" class="form-control" name="line_id" 
                                           placeholder="@yourline">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Facebook</label>
                                    <input type="text" class="form-control" name="facebook" 
                                           placeholder="ชื่อ Facebook">
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-check-circle"></i> สมัครสมาชิก
                                </button>
                            </div>

                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none">
                                    <i class="bi bi-arrow-left"></i> กลับไปหน้า Login
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
