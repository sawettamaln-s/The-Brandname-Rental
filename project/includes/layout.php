<?php
// ส่วนหัวและส่วนท้ายที่ทุกหน้าใช้ร่วมกัน
// หน้าลูกค้าเรียก page_start('ชื่อหน้า') หน้าแอดมินเรียก page_start('ชื่อหน้า', 'admin')
// หน้าแอดมินอยู่ในโฟลเดอร์ admin/ จึงต้องอ้างไฟล์ใน assets/ ด้วย ../

const SHOP_NAME = 'THE BRANDNAME RENTAL';

function page_base(string $area): string
{
    return $area === 'admin' ? '../' : '';
}

/** ลิงก์ไฟล์ใน assets/ ต่อท้ายด้วยเวลาที่แก้ไฟล์ล่าสุด เมื่ออัปโหลดไฟล์ใหม่ชื่อเดิม เบราว์เซอร์จะโหลดใหม่เองแทนการใช้ไฟล์เก่าที่จำไว้ */
function asset_url(string $path, string $area = 'shop'): string
{
    return page_base($area) . 'assets/' . $path . '?v=' . (int) @filemtime(APP_ROOT . '/assets/' . $path);
}

/** URL เต็มของหน้าแรกของเว็บ (ลงท้ายด้วย /) ใช้กับ og:image ที่ต้องเป็น URL เต็ม */
function site_root_url(string $area): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if ($area === 'admin') {
        $dir = str_replace('\\', '/', dirname($dir));
    }
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim($dir, '/') . '/';
}

/**
 * ส่วนหัว: โลโก้ชิดซ้าย เมนูชิดขวา
 * ฝั่งร้าน: เมนูหลัก ตะกร้า และเมนูบัญชีแบบกางลง · หลังร้าน: เมนูอยู่แถบซ้าย (admin-side) ส่วนหัวมีแค่ไปหน้าร้านกับออกจากระบบ
 * จอเล็กรวมทุกรายการไว้ในเมนู 3 ขีด ส่วนตะกร้ายังอยู่ที่ส่วนหัว
 *
 * @param string $active  ชื่อเมนูที่กำลังเปิด ใช้ไฮไลต์เมนู เช่น 'home', 'cart', 'orders'
 */
function page_start(string $title, string $area = 'shop', string $active = ''): void
{
    $base = page_base($area);
    $admin_in = $area === 'admin' && !empty($_SESSION['admin_id']);
    $customer_in = $area === 'shop' && !empty($_SESSION['customers_id']);
    $site = site_root_url($area);
    $share_title = SHOP_NAME . ' · เช่ากระเป๋าแบรนด์เนม';
    $share_text = 'เว็บร้านเช่ากระเป๋าแบรนด์เนม เลือกวันเช่า แนบสลิป ติดตามสถานะ พร้อมระบบหลังร้าน';
    $GLOBALS['admin_shell'] = $admin_in;
    ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?> · <?php echo SHOP_NAME; ?></title>
    <meta name="description" content="<?php echo e($share_text); ?>">
    <?php // การ์ดตอนแชร์ลิงก์ในแชตหรือโซเชียล (Open Graph) ต้องใช้ URL เต็ม ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo e($share_title); ?>">
    <meta property="og:description" content="<?php echo e($share_text); ?>">
    <meta property="og:image" content="<?php echo e($site); ?>assets/images/og-image.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo $base; ?>assets/images/favicon-32.png">
    <link rel="apple-touch-icon" href="<?php echo $base; ?>assets/images/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@300;400;500;600&family=Noto+Serif+Thai:wght@500;600&family=Playfair+Display:ital,wght@0,500;0,600;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset_url('css/style.css', $area)); ?>">
</head>
<body class="area-<?php echo e($area); ?>">
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php">
            <span class="brand-name">The Brandname</span>
            <span class="brand-sub">Rental<?php echo $area === 'admin' ? ' · Admin' : ''; ?></span>
        </a>
        <?php echo demo_badge($area); ?>
        <?php if ($area === 'shop'): ?>
            <nav class="nav" id="site-nav" aria-label="เมนูหลัก">
                <?php
                nav_link(['key' => 'home', 'label' => 'กระเป๋า', 'href' => 'index.php', 'icon' => 'store'], $active);
                if ($customer_in) {
                    nav_link(['key' => 'rentals', 'label' => 'การเช่าของฉัน', 'href' => 'rentals.php', 'icon' => 'bag'], $active);
                    foreach (account_menu() as $item) {
                        nav_link($item, $active, 'only-mobile');
                    }
                } else {
                    nav_link(['key' => 'login', 'label' => 'เข้าสู่ระบบ', 'href' => 'login.php', 'icon' => 'user'], $active, 'only-mobile');
                    nav_link(['key' => 'register', 'label' => 'สร้างบัญชี', 'href' => 'register.php', 'icon' => 'heart'], $active, 'only-mobile');
                }
                ?>
            </nav>
            <div class="header-tools">
                <?php if ($customer_in): ?>
                    <?php $count = cart_count(); ?>
                    <a class="icon-btn<?php echo $active === 'cart' ? ' active' : ''; ?>" href="cart.php" aria-label="ตะกร้า<?php echo $count ? ' ' . $count . ' ใบ' : ''; ?>">
                        <?php echo icon('cart'); ?><?php if ($count): ?><span class="icon-count"><?php echo $count; ?></span><?php endif; ?>
                    </a>
                    <?php account_dropdown($active); ?>
                <?php else: ?>
                    <a class="nav-link only-desktop<?php echo $active === 'login' ? ' active' : ''; ?>" href="login.php"><?php echo icon('user'); ?><span>เข้าสู่ระบบ</span></a>
                    <a class="nav-link nav-outline only-desktop<?php echo $active === 'register' ? ' active' : ''; ?>" href="register.php"><?php echo icon('heart'); ?><span>สร้างบัญชี</span></a>
                <?php endif; ?>
                <?php nav_toggle(false); ?>
            </div>
        <?php elseif ($admin_in): ?>
            <nav class="nav mobile-only-nav" id="site-nav" aria-label="เมนูหลังร้าน">
                <?php foreach (admin_menu() as $group => $items): ?>
                    <div class="nav-group"><?php echo e($group); ?></div>
                    <?php foreach ($items as $item) { nav_link($item, $active); } ?>
                <?php endforeach; ?>
                <div class="nav-group"></div>
                <?php nav_link(['key' => 'shop', 'label' => 'ไปหน้าร้าน', 'href' => '../index.php', 'icon' => 'store'], $active); ?>
                <?php nav_link(['key' => 'logout', 'label' => 'ออกจากระบบ', 'post' => 'logout.php', 'icon' => 'logout'], $active); ?>
            </nav>
            <div class="header-tools solo">
                <a class="nav-link only-desktop" href="../index.php"><?php echo icon('store'); ?><span>ไปหน้าร้าน</span></a>
                <form method="POST" action="logout.php" class="nav-form only-desktop">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="nav-link nav-outline"><?php echo icon('logout'); ?><span>ออกจากระบบ</span></button>
                </form>
                <?php nav_toggle(array_sum(admin_counts()) > 0); ?>
            </div>
        <?php else: ?>
            <div class="header-tools solo">
                <a class="nav-link" href="../index.php"><?php echo icon('store'); ?><span>กลับหน้าร้าน</span></a>
            </div>
        <?php endif; ?>
    </div>
</header>
<?php if ($area === 'shop') { reminder_banner(); } ?>
<?php if ($admin_in): ?>
<div class="admin-shell">
    <aside class="admin-side" aria-label="เมนูหลังร้าน">
        <?php foreach (admin_menu() as $group => $items): ?>
            <div class="side-group"><?php echo e($group); ?></div>
            <?php foreach ($items as $item): ?>
                <a class="side-link<?php echo $item['key'] === $active ? ' active' : ''; ?>" href="<?php echo e($item['href']); ?>"<?php echo $item['key'] === $active ? ' aria-current="page"' : ''; ?>>
                    <?php echo icon($item['icon']); ?><span><?php echo e($item['label']); ?></span>
                    <?php if (!empty($item['count'])): ?><span class="side-count"><?php echo (int) $item['count']; ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </aside>
<main class="page admin-main">
<?php else: ?>
<main class="container page">
<?php endif; ?>
    <?php
}

function page_end(): void
{
    ?>
</main>
<?php if (!empty($GLOBALS['admin_shell'])): ?>
</div>
<?php endif; ?>
<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <div class="brand-name">The Brandname Rental</div>
            <div class="footer-tag">เช่ากระเป๋าแบรนด์เนมรายวัน</div>
        </div>
        <div class="footer-note">
            © <?php echo date('Y'); ?> · โปรเจกต์วิชาฐานข้อมูล ร้านสมมติเพื่อการศึกษา ไม่ได้เปิดให้เช่าจริง<br>
            ภาพและชื่อแบรนด์เป็นของเจ้าของลิขสิทธิ์ ใช้ประกอบการเรียนเท่านั้น
        </div>
    </div>
</footer>
<script>
// เมนู 3 ขีดบนจอเล็ก: กดเพื่อเปิด/ปิดรายการเมนู
(function () {
    const header = document.querySelector('.site-header');
    const toggle = header.querySelector('.nav-toggle');
    if (!toggle) return;
    toggle.addEventListener('click', function () {
        const open = header.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'ปิดเมนู' : 'เปิดเมนู');
    });
})();

// เมนูบัญชีแบบกางลง: กดปุ่มเพื่อเปิด/ปิด กดที่อื่นหรือกด Esc เพื่อปิด
document.querySelectorAll('.dropdown').forEach(function (menu) {
    const button = menu.querySelector('.dropdown-toggle');
    function setOpen(open) {
        menu.classList.toggle('open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    button.addEventListener('click', function () { setOpen(!menu.classList.contains('open')); });
    document.addEventListener('click', function (event) { if (!menu.contains(event.target)) setOpen(false); });
    menu.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { setOpen(false); button.focus(); }
    });
});

// ช่องรหัสผ่าน: ปุ่มรูปตาสำหรับแสดง/ซ่อนรหัส ช่องที่มี data-reveal เริ่มแบบแสดงรหัส (บัญชีทดลองที่กรอกไว้ในโหมดเดโม)
document.querySelectorAll('.field input[type="password"]').forEach(function (input) {
    const wrap = document.createElement('div');
    wrap.className = 'password-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle';
    wrap.appendChild(button);
    function show(visible) {
        input.type = visible ? 'text' : 'password';
        button.innerHTML = visible ? <?php echo json_encode(icon('eye')); ?> : <?php echo json_encode(icon('eye-off')); ?>;
        button.setAttribute('aria-label', visible ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
    }
    button.addEventListener('click', function () { show(input.type === 'password'); });
    show(input.hasAttribute('data-reveal'));
});

// ตารางบนจอเล็กแสดงเป็นการ์ด: ใส่ชื่อคอลัมน์ให้แต่ละช่อง (data-label) และห่อเนื้อหาในช่องไว้ใน div เดียว
// CSS จะเปลี่ยนรูปแบบเฉพาะตารางที่มีคลาส is-cards ถ้า JavaScript ไม่ทำงาน ตารางยังเลื่อนซ้ายขวาได้ตามเดิม
document.querySelectorAll('table.table').forEach(function (table) {
    const labels = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());
    table.querySelectorAll('tbody tr, tfoot tr').forEach(function (row) {
        let col = 0;
        Array.from(row.children).forEach(function (cell) {
            if (row.parentElement.tagName === 'TBODY') {
                cell.dataset.label = labels[col] || '';
            }
            col += cell.colSpan || 1;
            const value = document.createElement('div');
            value.className = 'cell-value';
            while (cell.firstChild) value.appendChild(cell.firstChild);
            cell.appendChild(value);
        });
    });
    table.classList.add('is-cards');
});
</script>
</body>
</html>
    <?php
}

/** ลิงก์หนึ่งรายการในเมนูส่วนหัว รายการที่มี 'post' เป็นปุ่มในฟอร์ม POST (เช่น ออกจากระบบ) */
function nav_link(array $item, string $active, string $class = ''): void
{
    $class = trim('nav-link ' . $class);
    if (isset($item['post'])) {
        $form_class = str_contains($class, 'only-mobile') ? 'nav-form only-mobile' : 'nav-form';
        echo '<form method="POST" action="' . e($item['post']) . '" class="' . $form_class . '">' . csrf_field()
            . '<button type="submit" class="' . e($class) . '">' . icon($item['icon']) . '<span>' . e($item['label']) . '</span></button></form>';
        return;
    }
    $is_active = $item['key'] === $active;
    echo '<a class="' . e($class) . ($is_active ? ' active' : '') . '" href="' . e($item['href']) . '"' . ($is_active ? ' aria-current="page"' : '') . '>'
        . icon($item['icon']) . '<span>' . e($item['label']) . '</span>'
        . (!empty($item['count']) ? '<span class="nav-count">' . (int) $item['count'] . '</span>' : '')
        . '</a>';
}

/** ปุ่มเมนู 3 ขีด (แสดงเฉพาะจอเล็ก) $dot = มีงานค้างในเมนู */
function nav_toggle(bool $dot): void
{
    echo '<button type="button" class="nav-toggle' . ($dot ? ' has-badge' : '') . '" aria-expanded="false" aria-controls="site-nav" aria-label="เปิดเมนู">'
        . '<span></span><span></span><span></span></button>';
}

/** รายการในเมนูบัญชีของลูกค้า: จอคอมอยู่ในเมนูกางลง จอเล็กอยู่ในเมนู 3 ขีด */
function account_menu(): array
{
    return [
        ['key' => 'profile', 'label' => 'บัญชีของฉัน', 'href' => 'profile.php', 'icon' => 'user'],
        ['key' => 'member', 'label' => 'สมาชิก', 'href' => 'member.php', 'icon' => 'card'],
        ['key' => 'logout', 'label' => 'ออกจากระบบ', 'post' => 'logout.php', 'icon' => 'logout'],
    ];
}

/** ปุ่มชื่อลูกค้าที่มุมขวาบน กดแล้วกางเมนูบัญชี (จอคอม) */
function account_dropdown(string $active): void
{
    global $conn;
    $name = (string) ($_SESSION['customers_name'] ?? '');
    $first = trim(explode(' ', $name)[0] ?? '');
    $customer = $conn instanceof mysqli ? find_customer($conn, $_SESSION['customers_id']) : null;
    $member = $customer && is_member($customer);
    $initial = $first !== '' ? mb_strtoupper(mb_substr($first, 0, 1)) : '?';
    $is_active = in_array($active, ['profile', 'member'], true);
    ?>
    <div class="dropdown only-desktop">
        <button type="button" class="dropdown-toggle account-btn<?php echo $is_active ? ' active' : ''; ?>" aria-expanded="false" aria-haspopup="true">
            <span class="avatar"><?php echo e($initial); ?></span><span class="account-name">คุณ <?php echo e($first); ?></span>
            <svg class="icon chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="dropdown-menu">
            <div class="dropdown-head"><strong><?php echo e($name); ?></strong><span><?php echo $member ? 'สมาชิก' : 'ลูกค้าทั่วไป'; ?></span></div>
            <a href="profile.php"><?php echo icon('user'); ?>บัญชีของฉัน</a>
            <a href="member.php"><?php echo icon('card'); ?><?php echo $member ? 'สถานะสมาชิก' : 'สมัครสมาชิก'; ?></a>
            <div class="dropdown-sep"></div>
            <form method="POST" action="logout.php">
                <?php echo csrf_field(); ?>
                <button type="submit"><?php echo icon('logout'); ?>ออกจากระบบ</button>
            </form>
        </div>
    </div>
    <?php
}

/** เมนูหลังร้านแบ่งเป็นกลุ่ม พร้อมจำนวนงานค้าง (ไม่แสดงเมื่อเป็น 0) */
function admin_menu(): array
{
    $counts = admin_counts();
    return [
        'งานประจำวัน' => [
            ['key' => 'dashboard', 'label' => 'ภาพรวม', 'href' => 'index.php', 'icon' => 'grid'],
            ['key' => 'orders', 'label' => 'คำสั่งเช่า', 'href' => 'orders.php', 'icon' => 'truck', 'count' => $counts['orders']],
            ['key' => 'returns', 'label' => 'การคืน', 'href' => 'returns.php', 'icon' => 'box-heart', 'count' => $counts['returns']],
        ],
        'จัดการร้าน' => [
            ['key' => 'products', 'label' => 'สินค้า', 'href' => 'products.php', 'icon' => 'tag'],
            ['key' => 'members', 'label' => 'สมาชิก', 'href' => 'members.php', 'icon' => 'card', 'count' => $counts['members']],
            ['key' => 'employees', 'label' => 'พนักงาน', 'href' => 'employees.php', 'icon' => 'people'],
        ],
    ];
}

/**
 * จำนวนงานค้างของหลังร้าน นับครั้งเดียวต่อหน้า
 * คำสั่งเช่า = คำสั่งที่รอรับเรื่อง + กระเป๋าที่รอจัดส่ง · การคืน = รอรับของคืน + รอตรวจสภาพ · สมาชิก = คำขอที่รออนุมัติ
 */
function admin_counts(): array
{
    static $counts = null;
    global $conn;
    if ($counts === null) {
        $counts = ['orders' => 0, 'returns' => 0, 'members' => 0];
        if ($conn instanceof mysqli && !empty($_SESSION['admin_id'])) {
            $row = $conn->query("SELECT
                (SELECT COUNT(DISTINCT order_id) FROM rentals WHERE rental_status = 'Pending')
                    + (SELECT COUNT(*) FROM rentals WHERE rental_status IN ('Accepted', 'Preparing')) AS orders,
                (SELECT COUNT(*) FROM rentals WHERE rental_status IN ('Returning', 'Received')) AS returns,
                (SELECT COUNT(*) FROM membership_requests WHERE status = 'Pending') AS members")->fetch_assoc();
            $counts = array_map('intval', $row);
        }
    }
    return $counts;
}

/** แถบแจ้งเตือนวันคืนใต้ส่วนหัวของหน้าลูกค้า แสดงเมื่อมีกระเป๋าที่ครบกำหนดคืนพรุ่งนี้ วันนี้ หรือเกินกำหนด */
function reminder_banner(): void
{
    global $conn;
    if (empty($_SESSION['customers_id']) || !($conn instanceof mysqli)) {
        return;
    }
    $reminders = due_reminders($conn, $_SESSION['customers_id']);
    if (!$reminders) {
        return;
    }
    $urgent = (bool) array_filter($reminders, fn($r) => $r['urgent']);
    echo '<div class="reminder-bar' . ($urgent ? ' urgent' : '') . '"><div class="container">';
    echo icon('calendar') . ' <span>' . implode(' · ', array_map(fn($r) => e($r['text']), $reminders)) . '</span>';
    echo ' <a href="rentals.php#return-form">แจ้งส่งคืน</a>';
    echo '</div></div>';
}

/** กล่องข้อความแจ้งผลจาก flash() หรือข้อความที่ส่งเข้ามาโดยตรง */
function render_alert(?array $message): void
{
    if (!$message) {
        return;
    }
    $type = $message['type'] === 'error' ? 'error' : 'success';
    echo '<div class="alert alert-' . $type . '">' . e($message['text']) . '</div>';
}

function error_alert(string $text): void
{
    if ($text !== '') {
        render_alert(['text' => $text, 'type' => 'error']);
    }
}
