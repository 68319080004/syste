<?php
// ============================================
// ไฟล์: login.php
// คำอธิบาย: หน้า Login
// ============================================


require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/models/User.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(string: $_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        $user = new User(db: $db);

        if ($user->login(username: $username, password: $password)) {
            // Redirect ตาม Role
            if ($_SESSION['role'] === 'owner' || $_SESSION['role'] === 'admin') {
                header(header: "Location: admin/dashboard.php");
                exit();
            } else {
                header(header: "Location: member/dashboard.php");
                exit();
            }
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - ระบบจัดการหอพัก</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card login-card">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-building" style="font-size: 3rem; color: #667eea;"></i>
                        <h3 class="mt-3">ระบบจัดการหอพัก</h3>
                        <p class="text-muted">เข้าสู่ระบบเพื่อใช้งาน</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">ชื่อผู้ใช้</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" name="username" placeholder="กรอกชื่อผู้ใช้" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">รหัสผ่าน</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" name="password" placeholder="กรอกรหัสผ่าน" required>
                            </div>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-box-arrow-in-right"></i> เข้าสู่ระบบ
                            </button>
                        </div>

                        <div class="text-center">
                            <a href="register.php" class="text-decoration-none">
                                <i class="bi bi-person-plus"></i> สมัครสมาชิก
                            </a>
                        </div>
                    </form>

                    <hr class="my-4">

                    <div class="text-center text-muted small">
                        <p class="mb-1"><strong>ข้อมูลทดสอบ:</strong></p>
                        <p class="mb-0">Owner: owner / admin123</p>
                        <p class="mb-0">Admin: admin / admin123</p>
                        <p class="mb-0">Member: member001 / member123</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
