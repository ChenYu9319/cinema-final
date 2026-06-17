<?php
session_start();

// 1. 权限检查
if (!isset($_SESSION['user'])) {
    header("Location: login-form.php");
    exit();
}

// 定义未声明的变量 $current_role，避免下方导航栏和页面判断报错
$current_role = $_SESSION['user']['role'] ?? 'user';

// 2. 数据库连接 (使用 SILENT 模式手动处理错误)
$db = new PDO("mysql:host=localhost;dbname=cinema", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// 3. 处理表单新增影厅提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['number'])) {
    // ⚡ 安全拦截：如果是 user 角色，禁止通过 POST 接口注入数据
    if ($current_role === 'user') {
        header("HTTP/1.1 403 Forbidden");
        echo "Access denied.";
        exit();
    }

    $sql = "INSERT INTO halls (number, seat_capacity, hall_type) VALUES (?, ?, ?)";
    $stmt = $db->prepare($sql);
    
    if ($stmt->execute([$_POST['number'], $_POST['seat_capacity'], $_POST['hall_type']])) {
        // 创建成功，刷新当前页防止表单重复提交
        header("Location: halls.php");
        exit();
    } else {
        $err = $stmt->errorInfo();
        echo "<script>alert('Failed to add hall: " . addslashes($err[2]) . "');</script>";
    }
}

// 4. 读取所有影厅数据
$stmt = $db->query("SELECT id, number, seat_capacity, hall_type FROM halls ORDER BY id DESC");
$halls = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineManage Pro - Halls</title>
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
                <a href="halls.php" class="flex items-center space-x-3 bg-indigo-900 text-white px-4 py-2.5 rounded-lg font-medium transition">
                    <i class="fa-solid fa-door-open w-5 text-center text-amber-400"></i>
                    <span>Halls</span>
                </a>
                <?php if (($current_role ?? $_SESSION['user']['role'] ?? 'user') !== 'user'): ?>
                    <a href="schedules.php" class="flex items-center space-x-3 hover:bg-indigo-900/50 hover:text-white px-4 py-2.5 rounded-lg font-medium transition"">
                        <i class="fa-solid fa-calendar-days w-5 text-center text-slate-400"></i>
                        <span>Schedules</span>
                    </a>
                <?php endif; ?>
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

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex flex-wrap sm:flex-nowrap justify-between items-center gap-4 shrink-0 z-20">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Theater Halls</h1>
            </div>
            <div class="flex items-center gap-3">
                <button id="openSidebarBtn" class="md:hidden text-gray-500 hover:text-indigo-600 p-2">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <?php if ($current_role !== 'user'): ?>
                <button id="openModalBtn" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-plus mr-1"></i> Add New Hall
                </button>
                <?php endif; ?>
            </div>
        </header>

        <main class="p-6 max-w-7xl w-full mx-auto overflow-y-auto">
            <div class="bg-white rounded-xl border border-gray-100 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/70 text-gray-500 text-xs font-bold uppercase tracking-wider border-b border-gray-100">
                                <th class="py-3 px-5">Hall Number</th>
                                <th class="py-3 px-5">Seat Capacity</th>
                                <th class="py-3 px-5">Hall Type</th>
                                <th class="py-3 px-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-gray-100">
                            
                            <?php if (empty($halls)): ?>
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-gray-400 bg-gray-50/30">No theater halls found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($halls as $hall): ?>
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-3.5 px-5 font-semibold text-gray-900">
                                            <i class="fa-solid fa-door-closed text-gray-400 mr-2.5"></i><?= htmlspecialchars($hall['number']) ?>
                                        </td>
                                        <td class="py-3.5 px-5 text-gray-600 font-medium"><?= htmlspecialchars($hall['seat_capacity']) ?> Seats</td>
                                        <td class="py-3.5 px-5">
                                            <?php
                                            $type_lower = strtolower($hall['hall_type']);
                                            if ($type_lower === 'standard') {
                                                $badge_color = "bg-blue-50 text-blue-700 border-blue-200/50";
                                            } elseif ($type_lower === 'imax') {
                                                $badge_color = "bg-amber-50 text-amber-700 border-amber-200/50";
                                            } else { // beanie
                                                $badge_color = "bg-purple-50 text-purple-700 border-purple-200/50";
                                            }
                                            ?>
                                            <span class="text-xs font-mono uppercase px-2 py-0.5 rounded-md border font-semibold <?= $badge_color ?>">
                                                <?= htmlspecialchars($hall['hall_type']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-5 text-right">
                                            <?php if ($current_role !== 'user'): ?>
                                            <a href="halls-configure.php?id=<?= $hall['id'] ?>" class="inline-flex items-center space-x-1 text-indigo-600 hover:text-indigo-900 font-semibold text-xs transition">
                                                <i class="fa-solid fa-gear text-[10px]"></i>
                                                <span>Configure</span>
                                            </a>
                                            <?php else: ?>
                                            <span class="text-gray-400 text-xs italic inline-flex items-center space-x-1">
                                                <i class="fa-solid fa-lock text-[10px]"></i>
                                                <span>Read-Only</span>
                                            </span>
                                            <?php endif; ?>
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

    <?php if ($current_role !== 'user'): ?>
    <div id="newHallModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 hidden transition-all duration-300">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xl max-w-md w-full m-4 overflow-hidden transform transition-all scale-95 opacity-0 duration-300" id="modalContainer">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Add New Auditorium</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Deploy a new theater hall into the system database.</p>
                </div>
                <button id="closeModalBtn" class="text-gray-400 hover:text-gray-600 p-1.5 hover:bg-gray-100 rounded-lg transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form action="halls.php" method="POST" class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-400 tracking-wider uppercase mb-1.5">Hall Number / Name</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none text-xs">
                            <i class="fa-solid fa-door-closed"></i>
                        </span>
                        <input type="text" name="number" required placeholder="e.g., Hall 1 or Premium Suite" 
                            class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-hidden focus:border-indigo-600 focus:bg-white focus:ring-4 focus:ring-indigo-100/50 transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-400 tracking-wider uppercase mb-1.5">Seat Capacity</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none text-xs">
                            <i class="fa-solid fa-chair"></i>
                        </span>
                        <input type="number" name="seat_capacity" required min="1" max="1000" placeholder="e.g., 150" 
                            class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-hidden focus:border-indigo-600 focus:bg-white focus:ring-4 focus:ring-indigo-100/50 transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-400 tracking-wider uppercase mb-1.5">Hall Type</label>
                    <select name="hall_type" class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-hidden focus:border-indigo-600 focus:bg-white focus:ring-4 focus:ring-indigo-100/50 transition">
                        <option value="standard">Standard</option>
                        <option value="imax">IMAX</option>
                        <option value="beanie">Beanie (VIP)</option>
                    </select>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end space-x-3">
                    <button type="button" id="cancelModalBtn" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-50 transition text-center cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow-xs hover:shadow-md transition cursor-pointer flex items-center space-x-1.5">
                        <i class="fa-solid fa-plus text-[10px]"></i>
                        <span>Create Hall</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const openSidebarBtn = document.getElementById('openSidebarBtn');
        const closeSidebarBtn = document.getElementById('closeSidebarBtn');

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

        if (openSidebarBtn) openSidebarBtn.addEventListener('click', () => toggleSidebar(true));
        if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', () => toggleSidebar(false));
        if (overlay) overlay.addEventListener('click', () => toggleSidebar(false));
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const openBtn = document.getElementById('openModalBtn');
            const closeBtn = document.getElementById('closeModalBtn');
            const cancelBtn = document.getElementById('cancelModalBtn');
            const modal = document.getElementById('newHallModal');
            const container = document.getElementById('modalContainer');

            function openModal() {
                if (!modal) return;
                modal.classList.remove('hidden');
                setTimeout(() => {
                    container.classList.remove('scale-95', 'opacity-0');
                    container.classList.add('scale-100', 'opacity-100');
                }, 20);
            }

            function closeModal() {
                if (!container) return;
                container.classList.remove('scale-100', 'opacity-100');
                container.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 300);
            }

            if (openBtn) openBtn.addEventListener('click', openModal);
            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeModal();
                    }
                });
            }
        });
    </script>
</body>
</html>