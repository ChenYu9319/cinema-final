<?php
session_start();

// 权限检查
if (!isset($_SESSION['user'])) {
    header("Location: login-form.php");
    exit();
}

$db = new PDO("mysql:host=localhost;dbname=cinema", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT); // 设置为 SILENT 以便手动处理错误

$id = $_GET['id'] ?? null;
if (!$id) { header("Location: movies.php"); exit; }

// ================= 处理更新 =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_movie'])) {
    $sql = "UPDATE movies SET title = ?, description = ?, director_name = ?, release_date = ?, end_date = ?, duration = ? WHERE id = ?";
    $stmt = $db->prepare($sql);
    
    if ($stmt->execute([$_POST['title'], $_POST['description'], $_POST['director_name'], $_POST['release_date'], $_POST['end_date'], $_POST['duration'], $id])) {
        header("Location: movies.php");
        exit;
    } else {
        $err = $stmt->errorInfo();
        echo "<script>alert('Update failed: " . addslashes($err[2]) . "');</script>";
    }
}

// ================= 处理删除 =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_movie'])) {
    $stmt = $db->prepare("DELETE FROM movies WHERE id = ?");
    
    if ($stmt->execute([$id])) {
        header("Location: movies.php");
        exit;
    } else {
        $err = $stmt->errorInfo();
        echo "<script>alert('Delete failed: " . addslashes($err[2]) . "');</script>";
    }
}

// ================= 读取数据 =================
$stmt = $db->prepare("SELECT * FROM movies WHERE id = ?");
$stmt->execute([$id]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$movie) { header("Location: movies.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Movie - CineManage Pro</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans text-gray-800 flex h-screen overflow-hidden">

    <!-- 移动端遮罩层 -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-950/40 z-30 hidden md:hidden backdrop-blur-xs transition-opacity duration-300 opacity-0"></div>

    <!-- 侧边栏导航（已同步 movies.php 样式与结构） -->
    <aside id="sidebar" class="w-64 bg-indigo-950 text-slate-300 flex flex-col justify-between fixed md:relative inset-y-0 left-0 z-40 transform -translate-x-full md:translate-x-0 shrink-0 transition-transform duration-300 ease-in-out border-r border-indigo-900/30">
        <div>
            <div class="p-5 flex items-center justify-between bg-slate-950 border-b border-indigo-900">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-film text-2xl text-amber-400"></i>
                    <span class="text-xl font-bold tracking-wider text-white">CineManage</span>
                </div>
                <button id="closeSidebarBtn" class="md:hidden text-slate-400 hover:text-white p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <nav class="p-4 space-y-1.5">
                <a href="dashboard.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-chart-pie w-5 text-center text-slate-400"></i>
                    <span>Dashboard</span>
                </a>
                <a href="movies.php" class="flex items-center space-x-3 bg-indigo-900 text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-video w-5 text-center text-amber-400"></i>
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
                <?php if (($_SESSION['user']['role'] ?? '') !== 'user'): ?>
                <a href="users.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-users w-5 text-center text-slate-400"></i>
                    <span>Users</span>
                </a>
                <?php endif; ?>
            </nav>
        </div>
        
        <div class="p-4 px-5 border-t border-indigo-900 bg-slate-950/40 flex items-center justify-between shrink-0">
            <div class="min-w-0 flex-1 pr-3">
                <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($_SESSION['user']['username'] ?? 'Admin'); ?></p>
                <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($_SESSION['user']['email'] ?? 'admin@cinema.com'); ?></p>
            </div>
            <a href="logout.php" class="shrink-0 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 rounded-lg transition" title="Log Out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </aside>

    <!-- 主内容区 -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center space-x-3 min-w-0">
                <!-- 补齐了移动端打开侧边栏按钮 -->
                <button id="openSidebarBtn" class="md:hidden p-2 -ml-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition cursor-pointer shrink-0">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-gray-900 truncate">Edit: <?= htmlspecialchars($movie['title']) ?></h1>
                </div>
            </div>
            <div class="space-x-3 shrink-0">
                <a href="movies.php" class="text-gray-500 hover:text-gray-900 text-sm font-semibold transition">Cancel</a>
                <button type="submit" form="edit-movie-form" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl cursor-pointer transition">Save Changes</button>
            </div>
        </header>

        <main class="p-6 max-w-5xl w-full mx-auto">
            <form id="edit-movie-form" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <input type="hidden" name="update_movie" value="1">
                <div class="md:col-span-2 bg-white p-6 rounded-xl border border-gray-100 shadow-xs space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Title</label>
                        <input type="text" name="title" required value="<?= htmlspecialchars($movie['title']) ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-100 outline-hidden">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Director</label>
                        <input type="text" name="director_name" required value="<?= htmlspecialchars($movie['director_name']) ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-100 outline-hidden">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Duration (mins)</label>
                            <input type="number" name="duration" required value="<?= htmlspecialchars($movie['duration']) ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-100 outline-hidden">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Start Date</label>
                            <input type="date" name="release_date" required value="<?= htmlspecialchars($movie['release_date']) ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-100 outline-hidden">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase mb-1">End Date</label>
                            <input type="date" name="end_date" required value="<?= htmlspecialchars($movie['end_date']) ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-100 outline-hidden">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Description</label>
                        <textarea name="description" rows="4" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-100 outline-hidden"><?= htmlspecialchars($movie['description']) ?></textarea>
                    </div>
                </div>
                
                <div class="space-y-6">
                    <div class="bg-white p-6 rounded-xl border border-rose-100 shadow-xs">
                        <h3 class="text-sm font-bold text-rose-600 mb-2">Danger Zone</h3>
                        <p class="text-xs text-gray-400 mb-4">Once deleted, this movie record cannot be recovered.</p>
                        <button type="submit" form="delete-movie-form" class="w-full px-4 py-2.5 border border-rose-200 text-rose-600 hover:bg-rose-50 rounded-xl text-sm font-semibold cursor-pointer transition">Delete Movie</button>
                    </div>
                </div>
            </form>
            
            <!-- 独立的删除表单 -->
            <form id="delete-movie-form" method="POST" onsubmit="return confirm('Confirm deletion?');">
                <input type="hidden" name="delete_movie" value="1">
            </form>
        </main>
    </div>

    <!-- 移动端菜单控制 JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const openBtn = document.getElementById('openSidebarBtn');
            const closeBtn = document.getElementById('closeSidebarBtn');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            function toggleSidebar(isOpen) {
                if (isOpen) {
                    sidebar.classList.remove('-translate-x-full');
                    overlay.classList.remove('hidden');
                    setTimeout(() => overlay.classList.add('opacity-100'), 20);
                } else {
                    sidebar.classList.add('-translate-x-full');
                    overlay.classList.remove('opacity-100');
                    setTimeout(() => overlay.classList.add('hidden'), 300);
                }
            }

            openBtn?.addEventListener('click', () => toggleSidebar(true));
            closeBtn?.addEventListener('click', () => toggleSidebar(false));
            overlay?.addEventListener('click', () => toggleSidebar(false));
        });
    </script>
</body>
</html>