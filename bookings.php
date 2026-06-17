<?php
session_start();

// 1. 权限拦截
if (!isset($_SESSION['user'])) {
    header("Location: login-form.php");
    exit();
}

$current_role = $_SESSION['user']['role'] ?? 'user';
$current_user_id = $_SESSION['user']['id'] ?? 0; // 假设登录时把用户 ID 存进了 session
$admin_name = $_SESSION['user']['username'] ?? 'User';
$admin_email = $_SESSION['user']['email'] ?? 'user@cinema.com';

// ================= 2. 数据库直接连接 =================
$db = new PDO("mysql:host=localhost;dbname=cinema", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ================= 3. 处理用户预订和退订的提交动作 (POST) =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 动作 A：普通用户点击“预订”
    if (isset($_POST['action']) && $_POST['action'] === 'create_booking') {
        $schedule_id = $_POST['schedule_id'] ?? 0;
        if ($schedule_id > 0 && $current_user_id > 0) {
            $insert_sql = "INSERT INTO bookings (schedule_id, user_id) VALUES (:schedule_id, :user_id)";
            $stmt = $db->prepare($insert_sql);
            $stmt->execute(['schedule_id' => $schedule_id, 'user_id' => $current_user_id]);
        }
        header("Location: bookings.php");
        exit();
    }

    // 动作 B：点击“取消订单/退订”
    if (isset($_POST['action']) && $_POST['action'] === 'cancel_booking') {
        $booking_id = $_POST['booking_id'] ?? 0;
        if ($current_role === 'admin') {
            // 管理员可以删任何订单
            $delete_sql = "DELETE FROM bookings WHERE id = :booking_id";
            $stmt = $db->prepare($delete_sql);
            $stmt->execute(['booking_id' => $booking_id]);
        } else {
            // 普通用户只能删自己的订单
            $delete_sql = "DELETE FROM bookings WHERE id = :booking_id AND user_id = :user_id";
            $stmt = $db->prepare($delete_sql);
            $stmt->execute(['booking_id' => $booking_id, 'user_id' => $current_user_id]);
        }
        header("Location: bookings.php");
        exit();
    }
}

// ================= 4. 动态读取订单列表 (Admin 看全部，User 只看自己) =================
if ($current_role === 'admin') {
    $booking_sql = "SELECT b.id AS booking_id, u.username, u.email, m.title, h.number AS hall_name, h.hall_type, s.schedule_date, s.start_time
                    FROM bookings b
                    JOIN users u ON b.user_id = u.id
                    JOIN schedules s ON b.schedule_id = s.id
                    JOIN movies m ON s.movie_id = m.id
                    JOIN halls h ON s.hall_id = h.id
                    ORDER BY b.id DESC";
    $stmt = $db->query($booking_sql);
} else {
    $booking_sql = "SELECT b.id AS booking_id, u.username, u.email, m.title, h.number AS hall_name, h.hall_type, s.schedule_date, s.start_time
                    FROM bookings b
                    JOIN users u ON b.user_id = u.id
                    JOIN schedules s ON b.schedule_id = s.id
                    JOIN movies m ON s.movie_id = m.id
                    JOIN halls h ON s.hall_id = h.id
                    WHERE b.user_id = :user_id
                    ORDER BY b.id DESC";
    $stmt = $db->prepare($booking_sql);
    $stmt->execute(['user_id' => $current_user_id]);
}
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_bookings = count($bookings);

// ================= 5. 如果是 User 身份，额外读取“可选场次”供其预订 =================
$available_schedules = [];
if ($current_role !== 'admin') {
    $schedule_sql = "SELECT s.id AS schedule_id, s.schedule_date, s.start_time, m.title, h.number AS hall_name, h.hall_type 
                     FROM schedules s
                     JOIN movies m ON s.movie_id = m.id
                     JOIN halls h ON s.hall_id = h.id
                     ORDER BY s.schedule_date ASC, s.start_time ASC";
    $available_schedules = $db->query($schedule_sql)->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineManage Pro - Bookings</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans text-gray-800 flex h-screen overflow-hidden">

    <!-- 1. 遮罩层 -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-950/40 z-30 hidden md:hidden backdrop-blur-xs transition-opacity duration-300 opacity-0"></div>

    <!-- 2. 侧边栏导航 -->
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
                <?php if (($current_role ?? $_SESSION['user']['role'] ?? 'user') !== 'user'): ?>
                    <a href="schedules.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition"">
                        <i class="fa-solid fa-calendar-days w-5 text-center text-slate-400"></i>
                        <span>Schedules</span>
                    </a>
                <?php endif; ?>
                <a href="bookings.php" class="flex items-center space-x-3 bg-indigo-900 text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-ticket w-5 text-center text-amber-400"></i>
                    <span>Bookings</span>
                </a>
                <!-- Users 菜单权限拦截：user 身份直接不可见 -->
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
                <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($admin_name); ?></p>
                <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($admin_email); ?></p>
            </div>
            <a href="logout.php" class="shrink-0 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 rounded-lg transition">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </aside>

    <!-- 主内容区 -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        
        <!-- 顶栏 Header -->
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between shrink-0 relative z-20">
            <div class="flex items-center gap-4 min-w-0">
                <button id="openSidebarBtn" class="md:hidden text-gray-500 hover:text-indigo-600 p-2 cursor-pointer">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-gray-900 truncate">
                        <?= $current_role === 'admin' ? 'All System Bookings' : 'My Tickets & Reservations'; ?>
                    </h1>
                    <p class="text-xs text-gray-500 mt-0.5 hidden sm:block">
                        <?= $current_role === 'admin' ? 'Audit system transactions and client reservations.' : 'View your movie tickets and book upcoming shows.'; ?>
                    </p>
                </div>
            </div>
            <div class="shrink-0 ml-4">
                <span class="inline-flex items-center text-xs text-slate-600 bg-slate-100 font-semibold px-3 py-1.5 rounded-xl border border-slate-200/40">
                    Count: <?= $total_bookings; ?>
                </span>
            </div>
        </header>

        <main class="p-6 max-w-7xl w-full mx-auto space-y-6">

            <!-- 💡 功能新增：如果是普通用户登录，顶部展示“可选排片/直接预订”功能 -->
            <?php if ($current_role !== 'admin'): ?>
            <div class="bg-white rounded-xl border border-gray-100 shadow-xs p-5">
                <h2 class="text-sm font-bold text-gray-900 mb-3 flex items-center">
                    <i class="fa-solid fa-bolt text-amber-500 mr-2"></i>
                    <span>Quick Book a New Ticket</span>
                </h2>
                
                <?php if (empty($available_schedules)): ?>
                    <p class="text-xs text-gray-400 py-2">No available movie schedules right now.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        <?php foreach ($available_schedules as $sch): ?>
                            <div class="p-3 bg-slate-50 border border-gray-100 rounded-lg flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-gray-900 truncate"><?= htmlspecialchars($sch['title']); ?></p>
                                    <p class="text-gray-500 mt-0.5"><?= htmlspecialchars($sch['hall_name']); ?> (<?= htmlspecialchars($sch['hall_type']); ?>)</p>
                                    <p class="text-indigo-600 font-mono font-semibold mt-1"><?= htmlspecialchars($sch['schedule_date']); ?> @ <?= htmlspecialchars($sch['start_time']); ?></p>
                                </div>
                                <form method="POST" class="shrink-0">
                                    <input type="hidden" name="action" value="create_booking">
                                    <input type="hidden" name="schedule_id" value="<?= (int)$sch['schedule_id']; ?>">
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-3 py-1.5 rounded-md transition cursor-pointer">
                                        Book
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- 列表区 (当前用户的已有订单，或者管理员眼中的全部订单) -->
            <div class="bg-white rounded-xl border border-gray-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="font-bold text-gray-900 text-sm">
                        <?= $current_role === 'admin' ? 'Master Transaction Log' : 'Your Active Bookings'; ?>
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/70 text-gray-500 text-xs font-bold uppercase tracking-wider border-b border-gray-100">
                                <th class="py-3 px-5">Ticket ID</th>
                                <?php if ($current_role === 'admin'): ?>
                                    <th class="py-3 px-5">Customer (User)</th>
                                <?php endif; ?>
                                <th class="py-3 px-5">Movie & Hall Slot</th>
                                <th class="py-3 px-5">Showtime</th>
                                <th class="py-3 px-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-gray-100">
                            <?php if (empty($bookings)): ?>
                                <tr>
                                    <td colspan="<?= $current_role === 'admin' ? 5 : 4; ?>" class="py-8 text-center text-gray-400 text-sm">No ticket bookings found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($bookings as $row): ?>
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <!-- 订单 ID -->
                                        <td class="py-3.5 px-5 font-mono text-xs font-semibold text-gray-500">#BK-<?= htmlspecialchars($row['booking_id']); ?></td>
                                        
                                        <!-- 管理员才会显示客户是谁 -->
                                        <?php if ($current_role === 'admin'): ?>
                                        <td class="py-3.5 px-5">
                                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($row['username']); ?></div>
                                            <p class="text-[11px] text-gray-400 font-normal mt-0.5"><?= htmlspecialchars($row['email']); ?></p>
                                        </td>
                                        <?php endif; ?>
                                        
                                        <!-- 电影与影厅 -->
                                        <td class="py-3.5 px-5">
                                            <div class="font-semibold text-gray-800"><?= htmlspecialchars($row['title']); ?></div>
                                            <div class="text-xs text-slate-400 mt-0.5 inline-flex items-center bg-slate-50 px-1.5 py-0.5 rounded border border-gray-200/60 text-[10px] uppercase font-semibold font-mono">
                                                <?= htmlspecialchars($row['hall_name']); ?> (<?= htmlspecialchars($row['hall_type']); ?>)
                                            </div>
                                        </td>
                                        
                                        <!-- 放映时间 -->
                                        <td class="py-3.5 px-5">
                                            <div class="text-gray-600 text-xs font-medium"><?= htmlspecialchars($row['schedule_date']); ?></div>
                                            <div class="font-mono text-indigo-600 font-bold text-xs mt-0.5"><?= htmlspecialchars($row['start_time']); ?></div>
                                        </td>
                                        
                                        <!-- 操作（改造成了真正可提交退订的表单按钮） -->
                                        <td class="py-3.5 px-5 text-right">
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this reservation?');" class="inline">
                                                <input type="hidden" name="action" value="cancel_booking">
                                                <input type="hidden" name="booking_id" value="<?= (int)$row['booking_id']; ?>">
                                                <button type="submit" class="inline-flex items-center space-x-1 text-rose-600 hover:text-rose-900 font-semibold text-xs transition cursor-pointer bg-none border-none p-0">
                                                    <i class="fa-solid fa-trash-can text-[10px]"></i>
                                                    <span>Cancel Ticket</span>
                                                </button>
                                            </form>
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