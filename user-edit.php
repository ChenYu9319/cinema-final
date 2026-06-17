<?php
session_start();

// 1. 💡 核心安全升级：严格限制只有 admin 角色可以访问此页
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? 'user') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$admin_name = $_SESSION['user']['username'] ?? 'Admin';
$admin_email = $_SESSION['user']['email'] ?? 'admin@cinema.com';

// ================= 2. 数据库连接与更新逻辑 =================
$db = new PDO("mysql:host=localhost;dbname=cinema", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 💡 优化：同时支持 POST 和 GET 方式获取目标用户，防止刷新或链接跳转时丢失
$target_username = $_POST['orig_username'] ?? $_POST['username'] ?? $_GET['username'] ?? '';
$error = '';

if (empty($target_username)) {
    header("Location: users.php");
    exit();
}

// 处理表单提交的更新请求
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_update'])) {
    $new_username = trim($_POST['fullname']);
    $new_email = trim($_POST['email']);
    $new_role = $_POST['role']; // 此时接收到的是全小写：admin / staff / customer

    // 💡 优化：如果修改了用户名，先去数据库查一下新名字是否被别人占用了
    if ($new_username !== $target_username) {
        $check_stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->execute([$new_username]);
        if ($check_stmt->fetch()) {
            $error = "The username '{$new_username}' is already taken!";
        }
    }

    if (empty($error)) {
        // 执行更新
        $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, role = ? WHERE username = ?");
        $stmt->execute([$new_username, $new_email, $new_role, $target_username]);

        // 💡 优化：如果管理员修改的是“当前自己登录的账户”，立刻同步更新 Session，防止侧边栏信息脱节
        if ($target_username === $_SESSION['user']['username']) {
            $_SESSION['user']['username'] = $new_username;
            $_SESSION['user']['email'] = $new_email;
            $_SESSION['user']['role'] = $new_role;
        }

        // 更新成功，重定向回用户列表页
        header("Location: users.php?updated=1");
        exit();
    }
}

// ================= 3. 读取该用户的最新数据填充表单 =================
// 💡 注意：如果上面发生过重名错误，这里使用 $target_username 重新加载，使用户在前端仍能看到发生冲突前的数据
$stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$target_username]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    header("Location: users.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineManage Pro - Edit User</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans text-gray-800 flex h-screen overflow-hidden">

    <!-- 侧边栏导航 -->
    <aside class="w-64 bg-indigo-950 text-slate-300 flex flex-col justify-between hidden md:flex shrink-0">
        <div>
            <div class="p-5 flex items-center space-x-3 bg-slate-950 border-b border-indigo-900">
                <i class="fa-solid fa-film text-2xl text-amber-400"></i>
                <span class="text-xl font-bold tracking-wider text-white">CineManage</span>
            </div>
            <nav class="p-4 space-y-1.5">
                <a href="dashboard.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-chart-pie w-5 text-center text-slate-400"></i>
                    <span>Dashboard</span>
                </a>
                <a href="movies.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-video w-5 text-center text-slate-400"></i>
                    <span>Movies</span>
                </a>
                <a href="halls.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-door-open w-5 text-center text-slate-400"></i>
                    <span>Halls</span>
                </a>
                <a href="schedules.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-calendar-days w-5 text-center text-slate-400"></i>
                    <span>Schedules</span>
                </a>
                <a href="bookings.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-ticket w-5 text-center text-slate-400"></i>
                    <span>Bookings</span>
                </a>
                <a href="users.php" class="flex items-center space-x-3 bg-indigo-900 text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-users w-5 text-center text-amber-400"></i>
                    <span>Users</span>
                </a>
            </nav>
        </div>
        <div class="p-4 px-5 border-t border-indigo-900 bg-slate-950/40 flex items-center justify-between shrink-0">
            <div class="min-w-0 flex-1 pr-3">
                <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($admin_name); ?></p>
                <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($admin_email); ?></p>
            </div>
            <a href="logout.php" class="shrink-0 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 rounded-lg transition" title="Log Out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </aside>

    <!-- 主内容区 -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        
        <!-- 顶栏头部 -->
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shrink-0">
            <div>
                <div class="flex items-center space-x-2 text-xs text-gray-400 font-medium mb-1">
                    <a href="users.php" class="hover:text-indigo-600 transition">Users</a>
                    <span>/</span>
                    <span class="text-gray-600">Edit Profile</span>
                </div>
                <h1 class="text-xl font-bold text-gray-900">Edit User Profile</h1>
                <p class="text-xs text-gray-500 mt-0.5">Modify database preferences and systemic settings for this profile.</p>
            </div>
            
            <a href="users.php" class="border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold px-4 py-2.5 rounded-xl shadow-xs transition text-center shrink-0 flex items-center space-x-2">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Back to List</span>
            </a>
        </header>

        <!-- 表单区 -->
        <main class="p-6 max-w-3xl w-full mx-auto space-y-6">
            
            <!-- 💡 动态提示：当用户名冲突被占用时显示的红色警告条 -->
            <?php if(!empty($error)): ?>
                <div class="bg-rose-50 text-rose-600 p-3 rounded-xl text-xs font-bold border border-rose-100 flex items-center space-x-2 shadow-sm animate-pulse">
                    <i class="fa-solid fa-circle-exclamation text-sm"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl border border-gray-100 shadow-xs p-6">
                
                <form action="user-edit.php" method="POST" class="space-y-5">
                    
                    <!-- 隐藏域：保存未修改前的原用户名，确保 SQL 更新时定位准确 -->
                    <input type="hidden" name="orig_username" value="<?= htmlspecialchars($user_data['username']); ?>">
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 tracking-wider uppercase mb-2">Username / Full Name</label>
                            <input type="text" name="fullname" required value="<?= htmlspecialchars($user_data['username']); ?>" 
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:border-indigo-600 focus:bg-white focus:ring-4 focus:ring-indigo-100/50 transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 tracking-wider uppercase mb-2">Email Address</label>
                            <input type="email" name="email" required value="<?= htmlspecialchars($user_data['email'] ?? ''); ?>" 
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:border-indigo-600 focus:bg-white focus:ring-4 focus:ring-indigo-100/50 transition">
                        </div>
                    </div>

                    <!-- Role 选择：💡 核心修改：将 value 强制转换为全小写，确保与 users.php 的判定标准完全对接 -->
                    <div>
                        <label class="block text-xs font-bold text-gray-400 tracking-wider uppercase mb-2">Role Group</label>
                        <select name="role" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:border-indigo-600 focus:bg-white focus:ring-4 focus:ring-indigo-100/50 transition">
                            <option value="customer" <?= (strtolower($user_data['role'] ?? '') === 'customer') ? 'selected' : ''; ?>>Customer</option>
                            <option value="staff" <?= (strtolower($user_data['role'] ?? '') === 'staff') ? 'selected' : ''; ?>>Theater Staff</option>
                            <option value="admin" <?= (strtolower($user_data['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>System Administrator</option>
                        </select>
                    </div>

                    <!-- 操作与跳转控制 -->
                    <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <a href="user-edit-cdw.php?username=<?= urlencode($user_data['username']); ?>" class="text-xs font-bold text-amber-600 hover:text-amber-700 flex items-center space-x-1.5 transition">
                            <i class="fa-solid fa-key text-[10px]"></i>
                            <span>Need to change user password instead?</span>
                        </a>
                        <div class="flex items-center space-x-3 w-full sm:w-auto justify-end">
                            <a href="users.php" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-sm font-semibold hover:bg-gray-50 transition text-center">
                                Cancel
                            </a>
                            <button type="submit" name="submit_update" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold shadow-xs hover:shadow-md transition cursor-pointer">
                                Update Profile
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </main>
    </div>

</body>
</html>