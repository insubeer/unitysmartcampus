<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
require_once 'config/Database.php';

AuthMiddleware::checkRole(['super_admin']);

$page_title = "Manage Admins & Lecturers";
require_once 'views/layouts/header.php';

$db = new Database();
$conn = $db->conn;

$users = $conn->query("SELECT * FROM users WHERE role IN ('admin', 'lecturer') ORDER BY role, name")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">User Management</h2>
        <p class="text-sm text-gray-500">Manage administrator and lecturer accounts.</p>
    </div>
    <button onclick="openAddModal()" class="px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2">
        <i class="fa-solid fa-plus"></i> Add User
    </button>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-200/50 dark:border-white/[0.05]">
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest pl-8">User Info</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Username</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Role</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Joined</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center pr-8">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                <?php foreach($users as $u): ?>
                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                    <td class="p-4 pl-8">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-xs ring-1 ring-brand-100 dark:ring-brand-500/20">
                                <?= substr($u['name'], 0, 1) ?>
                            </div>
                            <div>
                                <p class="text-[13px] font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($u['name']) ?></p>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400"><?= htmlspecialchars($u['email']) ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="p-4 text-center">
                        <span class="text-[12px] font-mono font-medium text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-white/[0.03] px-2 py-1 rounded-md">@<?= htmlspecialchars($u['username']) ?></span>
                    </td>
                    <td class="p-4 text-center">
                        <span class="px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest <?= $u['role'] === 'admin' ? 'bg-blue-50 text-blue-500 dark:bg-blue-900/20' : 'bg-purple-50 text-purple-500 dark:bg-purple-900/20' ?>">
                            <?= $u['role'] ?>
                        </span>
                    </td>
                    <td class="p-4 text-center text-[12px] text-gray-500">
                        <?= date('M j, Y', strtotime($u['created_at'])) ?>
                    </td>
                    <td class="p-4 text-center pr-8">
                        <button onclick="deleteUser(<?= $u['id'] ?>)" class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-100 text-red-500 dark:bg-red-900/10 dark:hover:bg-red-900/20 transition-all flex items-center justify-center mx-auto">
                            <i class="fa-solid fa-trash-can text-sm"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div id="userModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-md rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Add New User</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="userForm" class="p-6 space-y-4">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Full Name</label>
                <input type="text" id="name" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Username</label>
                    <input type="text" id="username" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Role</label>
                    <select id="role" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="lecturer">Lecturer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Email</label>
                <input type="email" id="email" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Password</label>
                <input type="password" id="password" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2">
                    <span id="submitBtnText">Create User</span>
                    <i class="fa-solid fa-circle-notch fa-spin hidden" id="submitSpinner"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('userModal');
    const form = document.getElementById('userForm');

    function openAddModal() {
        modal.classList.remove('hidden');
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const btnText = document.getElementById('submitBtnText');
        const spinner = document.getElementById('submitSpinner');
        
        btnText.classList.add('opacity-0');
        spinner.classList.remove('hidden');
        
        const data = {
            action: 'add',
            name: document.getElementById('name').value,
            username: document.getElementById('username').value,
            email: document.getElementById('email').value,
            password: document.getElementById('password').value,
            role: document.getElementById('role').value
        };

        fetch('api/manage_users.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                location.reload();
            } else {
                alert('Error: ' + result.message);
                btnText.classList.remove('opacity-0');
                spinner.classList.add('hidden');
            }
        });
    });

    function deleteUser(id) {
        if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
            fetch('api/manage_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: id })
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
    }
</script>

<?php require_once 'views/layouts/footer.php'; ?>
