<?php
session_start();

// 1. 权限检查
if (!isset($_SESSION['user'])) {
    header("Location: login-form.php");
    exit();
}
$current_role = $_SESSION['user']['role'] ?? 'user';

// 2. 获取并验证 URL 传过来的影厅 ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: halls.php");
    exit();
}

// 3. 数据库连接 (SILENT 模式)
$db = new PDO("mysql:host=localhost;dbname=cinema", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// 4. 处理表单提交 (POST) —— 包含更新与删除逻辑
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 【新加逻辑】检查是否是删除操作
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $sql = "DELETE FROM halls WHERE id = ?";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$id])) {
            // 删除成功，直接跳回列表页
            header("Location: halls.php");
            exit();
        } else {
            $err = $stmt->errorInfo();
            echo "<script>alert('Failed to delete hall: " . addslashes($err[2]) . "');</script>";
        }
    } 
    
    // 原有的更新逻辑
    if (isset($_POST['number'])) {
        $sql = "UPDATE halls SET number = ?, seat_capacity = ?, hall_type = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$_POST['number'], $_POST['seat_capacity'], $_POST['hall_type'], $id])) {
            header("Location: halls.php");
            exit();
        } else {
            $err = $stmt->errorInfo();
            echo "<script>alert('Failed to update hall: " . addslashes($err[2]) . "');</script>";
        }
    }
}

// 5. 读取当前要编辑的影厅数据 (GET)
$stmt = $db->prepare("SELECT id, number, seat_capacity, hall_type FROM halls WHERE id = ?");
$stmt->execute([$id]);
$hall = $stmt->fetch(PDO::FETCH_ASSOC);

// 如果找不到该影厅，退回列表页
if (!$hall) {
    header("Location: halls.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineManage Pro - Configure Hall</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans text-gray-800 flex h-screen overflow-hidden">

    <!-- 移动端遮罩层 -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-950/40 z-30 hidden md:hidden backdrop-blur-xs transition-opacity duration-300 opacity-0"></div>

    <!-- 侧边栏 -->
    <aside id="sidebar" class="w-64 bg-indigo-950 text-slate-300 flex flex-col justify-between fixed md:relative inset-y-0 left-0 z-40 transform -translate-x-full md:translate-x-0 shrink-0 transition-transform duration-300 ease-in-out border-r border-indigo-900/30">
        <div>
            <div class="p-5 flex items-center justify-between bg-slate-950 border-b border-indigo-900">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-film text-2xl text-amber-400"></i>
                    <span class="text-xl font-bold tracking-wider text-white">CineManage</span>
                </div>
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
                <a href="halls.php" class="flex items-center space-x-3 bg-indigo-900 text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-door-open w-5 text-center text-amber-400"></i>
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
                <?php if ($current_role !== 'user'): ?>
                <a href="users.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-users w-5 text-center text-slate-400"></i>
                    <span>Users</span>
                </a>
                <?php endif; ?>
            </nav>
        </div>
        
        <div class="p-4 px-5 border-t border-indigo-900 bg-slate-950/40 flex items-center justify-between shrink-0">
            <div class="min-w-0 flex-1 pr-3">
                <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($_SESSION['user']['username'] ?? 'Alan Admin') ?></p>
                <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($_SESSION['user']['email'] ?? 'admin@cinema.com') ?></p>
            </div>
            <a href="index.php" class="shrink-0 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 rounded-lg transition" title="Log Out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </aside>

    <!-- 主体区域 -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between sticky top-0 z-10">
            <div class="flex items-center gap-4">
                <button id="menuBtn" class="md:hidden text-gray-500 hover:text-indigo-600 p-2">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div>
                    <div class="text-xs text-gray-400 mb-1">Halls / Configuration</div>
                    <h1 class="text-xl font-bold text-gray-900">Configure <?= htmlspecialchars($hall['number']) ?> (<?= htmlspecialchars(strtoupper($hall['hall_type'])) ?>)</h1>
                </div>
            </div>
            <a href="halls.php" class="text-sm text-gray-500 hover:text-indigo-600 font-medium">Cancel</a>
        </header>

        <main class="p-6 max-w-5xl mx-auto w-full grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- 表单区域 -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white p-6 rounded-xl border border-gray-100 shadow-xs">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center">
                        <i class="fa-solid fa-sliders mr-2 text-indigo-500"></i> Technical Settings
                    </h3>
                    
                    <form id="hallForm" action="halls-configure.php?id=<?= $id ?>" method="POST" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Hall Name / Number</label>
                                <input type="text" name="number" value="<?= htmlspecialchars($hall['number']) ?>" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-hidden bg-gray-50 focus:bg-white transition">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Total Capacity</label>
                                <input type="number" name="seat_capacity" value="<?= htmlspecialchars($hall['seat_capacity']) ?>" required min="1" max="1000" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-hidden bg-gray-50 focus:bg-white transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1.5">Hall Type</label>
                            <?php $current_type = strtolower($hall['hall_type']); ?>
                            <select name="hall_type" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 outline-hidden bg-gray-50 focus:bg-white transition">
                                <option value="standard" <?= $current_type === 'standard' ? 'selected' : '' ?>>Standard</option>
                                <option value="imax" <?= $current_type === 'imax' ? 'selected' : '' ?>>IMAX</option>
                                <option value="beanie" <?= $current_type === 'beanie' ? 'selected' : '' ?>>Beanie (VIP)</option>
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 右侧：状态面板 -->
            <div class="space-y-6">
                <div class="bg-indigo-900 p-6 rounded-xl text-white shadow-lg">
                    <h3 class="text-xs font-bold uppercase tracking-wider mb-4 opacity-70">Current Status</h3>
                    <div class="flex items-center space-x-2 mb-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-3xl font-black">Active</span>
                    </div>
                    <p class="text-xs text-indigo-200 mt-2">This hall is available for scheduling.</p>
                    
                    <!-- 按钮 1：更新配置 -->
                    <button type="submit" form="hallForm" class="mt-6 w-full py-2.5 bg-indigo-600 hover:bg-indigo-500 rounded-lg text-sm font-semibold transition cursor-pointer shadow-md">
                        Update Configuration
                    </button>
                    
                    <!-- 【新增】独立删除表单，带有 js 安全确认弹窗 -->
                    <form action="halls-configure.php?id=<?= $id ?>" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this hall? This will remove all associated configurations.');" class="mt-3">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-slate-100 font-semibold rounded-lg text-sm transition cursor-pointer shadow-md flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                            <span>Delete Hall</span>
                        </button>
                    </form>

                    <button type="button" onclick="location.href='halls.php'" class="mt-4 w-full text-center text-xs text-slate-400 hover:text-slate-200 transition">
                        Back to List
                    </button>
                </div>
            </div>
        </main>
    </div>

    <script>
        // 移动端侧边栏切换逻辑
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar(show) {
            if (show) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                setTimeout(() => overlay.classList.add('opacity-100'), 10);
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.remove('opacity-100');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }

        if (menuBtn) menuBtn.addEventListener('click', () => toggleSidebar(true));
        if (overlay) overlay.addEventListener('click', () => toggleSidebar(false));
    </script>
</body>
</html>