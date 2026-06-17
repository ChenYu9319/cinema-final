<?php
session_start();

// 1. 权限拦截：在当前会话中，只有 role 确实为 'admin' 的账号才能看到并访问此页
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

// ================= 2. 数据库连接与用户列表读取（无 try-catch） =================
$db = new PDO("mysql:host=localhost;dbname=cinema", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 严格读取你数据库中的显示字段，按 ID 降序排列
$stmt = $db->query("SELECT id, username, email, role FROM users ORDER BY id DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineManage Pro - User Management</title>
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
        <!-- 💡 直接读取 Session，完美呈现登录账号的实际信息 -->
        <div class="p-4 px-5 border-t border-indigo-900 bg-slate-950/40 flex items-center justify-between shrink-0">
            <div class="min-w-0 flex-1 pr-3">
                <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($_SESSION['user']['username'] ?? 'Admin'); ?></p>
                <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($_SESSION['user']['email'] ?? ''); ?></p>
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
                <h1 class="text-xl font-bold text-gray-900">User Accounts</h1>
                <p class="text-xs text-gray-500 mt-0.5">Manage theater administrators and registered system users.</p>
            </div>
            
            <a href="user-add.php" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl shadow-xs hover:shadow-md transition text-center shrink-0 flex items-center space-x-2 cursor-pointer">
                <i class="fa-solid fa-user-plus text-xs"></i>
                <span>Add New User</span>
            </a>
        </header>

        <!-- 核心内容展示区 -->
        <main class="p-6 max-w-7xl w-full mx-auto space-y-4">
            
            <!-- 操作成功反馈横幅 -->
            <?php if (isset($_GET['pwd_success'])): ?>
                <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-xs font-semibold p-4 rounded-xl flex items-center space-x-2.5 shadow-xs">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
                    <span>User password has been updated successfully!</span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['added'])): ?>
                <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-xs font-semibold p-4 rounded-xl flex items-center space-x-2.5 shadow-xs">
                    <i class="fa-solid fa-user-check text-emerald-500 text-sm"></i>
                    <span>New user account has been created successfully!</span>
                </div>
            <?php endif; ?>

            <!-- 数据表格容器 -->
            <div class="bg-white rounded-xl border border-gray-100 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/75 border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                                <th class="py-3.5 px-6">Username</th>
                                <th class="py-3.5 px-6">Email Address</th>
                                <th class="py-3.5 px-6">System Role</th>
                                <th class="py-3.5 px-6 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-sm">
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-gray-400 font-medium">
                                        <i class="fa-solid fa-users-slash text-2xl block mb-2 text-gray-300"></i>
                                        No user accounts found in the database.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr class="hover:bg-gray-50/50 transition">
                                        <td class="py-4 px-6 font-semibold text-gray-900">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-xs uppercase shrink-0">
                                                    <?= substr(htmlspecialchars($user['username']), 0, 2); ?>
                                                </div>
                                                <span class="truncate"><?= htmlspecialchars($user['username']); ?></span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6 text-gray-500 font-medium">
                                            <?= htmlspecialchars($user['email'] ?? '—'); ?>
                                        </td>
                                        <td class="py-4 px-6">
                                            <?php 
                                            $role = strtolower($user['role'] ?? 'user');
                                            if ($role === 'admin') {
                                                echo '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-100">Administrator</span>';
                                            } else {
                                                echo '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-50 text-gray-600 border border-gray-200">User</span>';
                                            }
                                            ?>
                                        </td>
                                        <td class="py-4 px-6 text-right space-x-1">
                                            <a href="user-edit-cdw.php?username=<?= urlencode($user['username']); ?>" 
                                               class="inline-flex items-center justify-center px-3 py-1.5 bg-white border border-gray-200 hover:border-indigo-600 hover:text-indigo-600 rounded-lg text-xs font-semibold text-gray-600 shadow-2xs transition">
                                                <i class="fa-solid fa-key mr-1.5 text-[10px]"></i>Password
                                            </a>
                                            <a href="user-delete.php?id=<?= $user['id']; ?>" 
                                               onclick="return confirm('Are you sure you want to completely delete this account?');"
                                               class="inline-flex items-center justify-center w-8 h-8 bg-white border border-gray-200 hover:bg-rose-50 hover:border-rose-200 text-gray-400 hover:text-rose-600 rounded-lg shadow-2xs transition">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </a>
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

</body>
</html>