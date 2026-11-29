<?php
require_once 'includes/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $email = input('email');
    $password = input('password', false);

    $stmt = $conn->prepare("SELECT customers_id, customers_firstname, customers_lastname, password FROM customers WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // แจ้งข้อความเดียวกันทั้งกรณีไม่มีอีเมลและรหัสผิด เพื่อไม่ให้เดาได้ว่าอีเมลไหนมีในระบบ
    if ($user && password_verify($password, $user['password'])) {
        start_login_session();
        $_SESSION["customers_id"] = $user["customers_id"];
        $_SESSION["customers_name"] = $user["customers_firstname"] . " " . $user["customers_lastname"];
        redirect("index.php");
    }
    $error = "อีเมลหรือรหัสผ่านไม่ถูกต้องค่ะ";
}

// หลังสร้างบัญชีกรอกอีเมลที่เพิ่งสมัครไว้ให้ ไม่อย่างนั้นในโหมดเดโมกรอกบัญชีทดลองไว้ให้
$registered_email = $_SESSION['registered_email'] ?? '';
unset($_SESSION['registered_email']);
$demo = $registered_email === '' ? demo_login_prefill('shop') : null;
$email_value = $registered_email !== '' ? $registered_email : ($demo['user'] ?? input('email'));

page_start('เข้าสู่ระบบ', 'shop', 'login');
?>
<div class="card auth-card">
    <div class="auth-kicker">Welcome back</div>
    <h1>เข้าสู่ระบบ</h1>
    <?php render_alert(take_flash()); ?>
    <?php error_alert($error); ?>
    <?php if ($demo): ?>
        <p class="auth-note">กรอกบัญชีทดลองไว้ให้แล้ว กดเข้าสู่ระบบได้เลยค่ะ</p>
    <?php endif; ?>
    <form method="POST" class="form-grid">
        <?php echo csrf_field(); ?>
        <div class="field">
            <label for="email">อีเมล</label>
            <input type="email" name="email" id="email" value="<?php echo e($email_value); ?>" required autofocus>
        </div>
        <div class="field">
            <label for="password">รหัสผ่าน</label>
            <input type="password" name="password" id="password" required<?php echo $demo ? ' value="' . e($demo['pass']) . '" data-reveal' : ''; ?>>
        </div>
        <button type="submit" class="btn btn-block">เข้าสู่ระบบ</button>
    </form>
    <p class="auth-switch">ยังไม่มีบัญชี? <a href="register.php">สร้างบัญชี</a></p>
</div>
<?php page_end(); ?>
