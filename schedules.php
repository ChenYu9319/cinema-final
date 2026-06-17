<?php 
session_start(); 

// 🔒 安全拦截：若未登录则重定向至登录页
if (!isset($_SESSION['user'])) {
    header('Location: index.php'); 
    exit;
}

// ⚡ 核心修改点 1：如果是 user 角色，直接拦截并不允许查看此页面，重定向到 dashboard.php
$current_role = $_SESSION['user']['role'] ?? 'user';
if ($current_role === 'user') {
    header('Location: dashboard.php');
    exit;
}

// 🔌 建立数据库连接（切换为 SILENT 错误模式以对齐机制）
$dsn = "mysql:host=localhost;dbname=cinema;charset=utf8mb4";
$pdo = new PDO($dsn, 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// 🔍 获取并处理筛选条件（默认显示当天排片）
$filter_date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$filter_hall = isset($_GET['hall_id']) ? (int)$_GET['hall_id'] : 0;

// 📤 查询影厅列表（用于填充下拉菜单）
$halls = $pdo->query("SELECT id, number, hall_type FROM halls ORDER BY number ASC")->fetchAll(PDO::FETCH_ASSOC);

// 🗂️ 动态构建多表关联查询 SQL
$sql = "SELECT s.*, m.title, m.duration, h.number AS hall_number, h.hall_type 
        FROM schedules s
        LEFT JOIN movies m ON s.movie_id = m.id
        LEFT JOIN halls h ON s.hall_id = h.id
        WHERE 1=1";

$params = [];

// 使用纯 ? 占位符和扁平化数组传参
if (!empty($filter_date)) {
    $sql .= " AND s.schedule_date = ?";
    $params[] = $filter_date;
}

if ($filter_hall > 0) {
    $sql .= " AND s.hall_id = ?";
    $params[] = $filter_hall;
}

$sql .= " ORDER BY s.start_time ASC";

$stmt = $pdo->prepare($sql);
if (!$stmt->execute($params)) {
    $err = $stmt->errorInfo();
    echo "<script>alert('Database Query Error: " . addslashes($err[2]) . "');</script>";
}
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineManage Pro - Schedules</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans text-gray-800 flex h-screen overflow-hidden">

    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-950/40 z-30 hidden md:hidden backdrop-blur-xs transition-opacity duration-300 opacity-0"></div>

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
                <a href="movies.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-video w-5 text-center text-slate-400"></i>
                    <span>Movies</span>
                </a>
                <a href="halls.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-door-open w-5 text-center text-slate-400"></i>
                    <span>Halls</span>
                </a>
                
                <?php if ($current_role !== 'user'): ?>
                <a href="schedules.php" class="flex items-center space-x-3 bg-indigo-900 text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-calendar-days w-5 text-center text-amber-400"></i>
                    <span>Schedules</span>
                </a>
                <?php endif; ?>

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
                <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($_SESSION['user']['username'] ?? 'Admin') ?></p>
                <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($_SESSION['user']['email'] ?? 'admin@cinema.com') ?></p>
            </div>
            <a href="logout.php" class="shrink-0 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 rounded-lg transition" title="Log Out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col overflow-y-auto">
        
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shrink-0">
            <div class="min-w-0">
                <h1 class="text-xl font-bold text-gray-900">Showtime Schedules</h1>
                <p class="text-xs text-gray-500 mt-0.5">Deploy and manage movie screening slots across all theater halls.</p>
            </div>
            <div class="flex items-center gap-4 w-full sm:w-auto">
                <button id="openSidebarBtn" class="md:hidden p-2 -ml-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition cursor-pointer shrink-0">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <a href="schedules-add.php" class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl shadow-xs hover:shadow-md flex items-center justify-center space-x-2 transition cursor-pointer ml-auto">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Create New Slot</span>
                </a>
            </div>
        </header>

        <main class="p-6 max-w-7xl w-full mx-auto space-y-4">
            
            <form method="GET" action="schedules.php" class="bg-white p-4 rounded-xl border border-gray-100 shadow-2xs flex flex-col sm:flex-row gap-4 items-center justify-between">
                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                    <div class="relative w-full sm:w-44">
                        <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>" onchange="this.form.submit()" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs font-mono text-gray-600 bg-gray-50 focus:bg-white focus:outline-hidden focus:ring-4 focus:ring-indigo-100 transition">
                    </div>
                    <select name="hall_id" onchange="this.form.submit()" class="w-full sm:w-44 border border-gray-200 rounded-xl px-3 py-2 text-xs font-medium text-gray-600 bg-gray-50 focus:bg-white focus:outline-hidden focus:ring-4 focus:ring-indigo-100 transition cursor-pointer">
                        <option value="0">All Showrooms</option>
                        <?php foreach ($halls as $h): ?>
                            <option value="<?= $h['id'] ?>" <?= $filter_hall === (int)$h['id'] ? 'selected' : '' ?>>
                                Hall <?= htmlspecialchars($h['number']) ?> (<?= htmlspecialchars(strtoupper($h['hall_type'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="text-[11px] font-bold text-gray-400 uppercase tracking-widest">
                    <?= count($schedules) ?> Slots Found
                </div>
            </form>

            <div class="bg-white rounded-xl border border-gray-100 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/70 text-gray-500 text-[10px] font-black uppercase tracking-[0.1em] border-b border-gray-100">
                                <th class="py-4 px-5 w-20">ID</th>
                                <th class="py-4 px-5">Movie Details</th>
                                <th class="py-4 px-5">Theater & Hall</th>
                                <th class="py-4 px-5 text-center">Start Time</th>
                                <th class="py-4 px-5">Status</th>
                                <th class="py-4 px-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-gray-100">
                            
                            <?php if (empty($schedules)): ?>
                            <tr>
                                <td colspan="6" class="py-12 text-center text-gray-400 text-sm">
                                    <i class="fa-solid fa-calendar-xmark text-2xl mb-2 block opacity-50"></i>
                                    No movie slots scheduled for this criteria.
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($schedules as $row): 
                                    $current_time = time();
                                    $start_timestamp = strtotime($row['schedule_date'] . ' ' . $row['start_time']);
                                    $duration_minutes = isset($row['duration']) ? (int)$row['duration'] : 120;
                                    $end_timestamp = $start_timestamp + ($duration_minutes * 60);

                                    if ($current_time < $start_timestamp) {
                                        $status_text = 'Scheduled';
                                        $status_class = 'text-blue-700 bg-blue-50 border-blue-200/40';
                                        $dot_class = 'bg-blue-500';
                                    } elseif ($current_time >= $start_timestamp && $current_time <= $end_timestamp) {
                                        $status_text = 'Screening';
                                        $status_class = 'text-amber-700 bg-amber-50 border-amber-200/40';
                                        $dot_class = 'bg-amber-500 animate-pulse';
                                    } else {
                                        $status_text = 'Finished';
                                        $status_class = 'text-gray-500 bg-gray-100 border-gray-200';
                                        $dot_class = 'bg-gray-400';
                                    }
                                ?>
                                <tr class="hover:bg-slate-50/80 transition group">
                                    <td class="py-4 px-5 font-mono text-xs text-gray-400">#<?= htmlspecialchars($row['id']) ?></td>
                                    <td class="py-4 px-5">
                                        <div class="font-bold text-gray-900 group-hover:text-indigo-600 transition">
                                            <?= htmlspecialchars($row['title'] ?? 'Unknown Movie') ?>
                                        </div>
                                        <div class="text-[11px] text-gray-400 mt-1 flex items-center flex-wrap gap-2">
                                            <span class="flex items-center"><i class="fa-regular fa-clock mr-1"></i><?= htmlspecialchars($row['duration'] ?? 'N/A') ?> min</span>
                                            <span class="w-1 h-1 rounded-full bg-gray-300"></span>
                                            <span class="font-semibold text-emerald-600">$<?= number_format((float)($row['price'] ?? 0), 2) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-5">
                                        <div class="flex flex-col">
                                            <span class="text-gray-700 font-semibold">Hall <?= htmlspecialchars($row['hall_number'] ?? 'N/A') ?></span>
                                            <span class="text-[9px] font-black uppercase text-amber-600 bg-amber-50 border border-amber-200/50 px-1.5 py-0.5 rounded-sm self-start mt-1 tracking-tighter">
                                                <?= htmlspecialchars(strtoupper($row['hall_type'] ?? 'Standard')) ?> showroom
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-5 text-center">
                                        <div class="flex flex-col items-center">
                                            <span class="text-[11px] font-bold text-gray-400 font-mono"><?= htmlspecialchars($row['schedule_date']) ?></span>
                                            <div class="flex items-center gap-1.5 mt-1 font-mono font-bold text-indigo-600">
                                                <span><?= date('H:i', strtotime($row['start_time'])) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-5">
                                        <span class="inline-flex items-center space-x-1.5 text-[10px] font-bold uppercase <?= $status_class ?> border px-2 py-1 rounded-md">
                                            <span class="w-1.5 h-1.5 rounded-full <?= $dot_class ?>"></span>
                                            <span><?= $status_text ?></span>
                                        </span>
                                    </td>
                                    <td class="py-4 px-5 text-right">
                                        <div class="flex items-center justify-end space-x-3">
                                            <a href="schedules-edit.php?id=<?= $row['id'] ?>" class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition cursor-pointer" title="Edit">
                                                <i class="fa-solid fa-pen-to-square text-xs"></i>
                                            </a>
                                            <form method="POST" action="schedules-edit.php?id=<?= $row['id'] ?>" onsubmit="return confirm('Are you absolutely sure you want to delete this schedule slot? This action cannot be undone.');" class="inline">
                                                <input type="hidden" name="delete_schedule" value="1">
                                                <button type="submit" class="p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Delete">
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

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