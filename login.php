<?php
session_start();

// 1. 如果已经登录，直接进后台主页
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

// 2. 严格判定是否为表单 POST 提交且参数齐全
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // 干净连接数据库（不带 try-catch，让系统级配置去接管异常）
    $db = new PDO("mysql:host=localhost;dbname=cinema", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 预处理查询单条数据
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC); // 直接拿一维数组，查不到则返回 false

    // 💡 修复：补齐 60 位标准 Bcrypt 伪哈希，让时间差防御真正生效
    $dummy_hash = '$2y$10$abcdefghijklmnopqrstuvwxyzA1B2C3D4E5F6G7H8I9J0K1L2M3N';
    $db_password = $user ? $user['password'] : $dummy_hash;

    // 3. 验证密码与用户存在性
    if (password_verify($password, $db_password) && $user) {
        
        // 防御会话固定漏洞
        session_regenerate_id(true);

        // 擦除敏感数据，保护 Session 内存安全
        unset($user['password']); 
        $_SESSION['user'] = $user;

        header("Location: dashboard.php");
        exit();
    }

    // 统一失败出口（无论是密码错还是用户不存在，表现完全一致）
    header("Location: login-form.php?error=1");
    exit();
}

// 非 POST 非法访问，直接退回
header("Location: login-form.php");
exit();
?>