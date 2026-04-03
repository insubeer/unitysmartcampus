<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$page_title = "Manage Users";
require_once '../views/layouts/header.php';

$db = new Database();
$conn = $db->conn;

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$query = "SELECT * FROM users WHERE role IN ('admin', 'lecturer') AND is_deleted = 0";
if ($search) {
    $query .= " AND (name LIKE '%$search%' OR username LIKE '%$search%' OR email LIKE '%$search%')";
}
$query .= " ORDER BY role, name";
$users = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">User Management</h2>
        <p class="text-sm text-gray-500">Manage administrator and lecturer accounts.</p>
    </div>
    <div class="flex items-center gap-3 w-full md:w-auto">
        <form action="" method="GET" class="relative flex-1 md:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search users..." 
                   class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-gemini-card border border-gray-100 dark:border-white/[0.05] rounded-xl text-sm outline-none focus:ring-2 focus:ring-brand-500/50 transition-all">
        </form>
        <button onclick="openAddModal()" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-plus"></i> Add User
        </button>
    </div>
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
                <?php if(empty($users)): ?>
                <tr>
                    <td colspan="5" class="p-10 text-center text-gray-400 text-sm">No users found.</td>
                </tr>
                <?php endif; ?>
                <?php foreach($users as $u): 
                    $is_online = (isset($u['last_active']) && (time() - strtotime($u['last_active']) < 300));
                    $status_color = $is_online ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600';
                    $status_text = $is_online ? 'Online' : 'Offline';
                ?>
                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                    <td class="p-4 pl-8">
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div class="w-9 h-9 rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-xs ring-1 ring-brand-100 dark:ring-brand-500/20">
                                    <?= substr($u['name'], 0, 1) ?>
                                </div>
                                <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full border-2 border-white dark:border-gemini-card <?= $status_color ?>" title="<?= $status_text ?>"></span>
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
                    <td class="p-4 text-center text-[11px] font-medium <?= $is_online ? 'text-emerald-500' : 'text-gray-400' ?>">
                        <?php 
                        if ($is_online) {
                            echo "Active now";
                        } elseif ($u['last_active']) {
                            $last_active = strtotime($u['last_active']);
                            $diff = time() - $last_active;
                            if ($diff < 86400 && date('Y-m-d', $last_active) == date('Y-m-d')) {
                                echo "Last seen today at " . date('H:i', $last_active);
                            } elseif ($diff < 172800 && date('Y-m-d', $last_active) == date('Y-m-d', strtotime('yesterday'))) {
                                echo "Last seen yesterday at " . date('H:i', $last_active);
                            } else {
                                echo "Last seen " . date('M j, Y', $last_active);
                            }
                        } else {
                            echo "Never";
                        }
                        ?>
                    </td>
                    <td class="p-4 text-center pr-8">
                        <div class="flex items-center justify-center gap-2">
                            <button onclick='openEditModal(<?= json_encode($u) ?>)' class="w-8 h-8 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-500 dark:bg-blue-900/10 dark:hover:bg-blue-900/20 transition-all flex items-center justify-center">
                                <i class="fa-solid fa-pen text-xs"></i>
                            </button>
                            <button onclick="openResetModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>')" class="w-8 h-8 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-500 dark:bg-amber-900/10 dark:hover:bg-amber-900/20 transition-all flex items-center justify-center" title="Reset Password">
                                <i class="fa-solid fa-lock-open text-xs"></i>
                            </button>
                            <button onclick="deleteUser(<?= $u['id'] ?>)" class="w-8 h-8 rounded-lg bg-red-50 hover:bg-red-100 text-red-500 dark:bg-red-900/10 dark:hover:bg-red-900/20 transition-all flex items-center justify-center">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                            <?php if ($u['role'] === 'lecturer'): ?>
                            <button onclick="openExtensionModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>')" class="w-8 h-8 rounded-lg bg-brand-50 hover:bg-brand-100 text-brand-500 dark:bg-brand-900/10 dark:hover:bg-brand-900/20 transition-all flex items-center justify-center" title="Extend Attendance Time">
                                <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit User Modal -->
<div id="userModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-md rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white" id="modalTitle">Add New User</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="userForm" class="p-6 space-y-4">
            <input type="hidden" id="userId">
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
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Email <span class="text-[8px] opacity-50 uppercase tracking-tighter">(Optional)</span></label>
                <input type="email" id="email" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium" placeholder="mail@example.com">
            </div>
            <div id="passwordArea" class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Password</label>
                <input type="password" id="password" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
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

<!-- Reset Password Modal -->
<div id="resetModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-sm rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05]">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Reset Password</h3>
            <p class="text-xs text-gray-500 mt-1">New password for <span id="resetUserName" class="text-brand-500 font-bold"></span></p>
        </div>
        <form id="resetForm" class="p-6 space-y-4">
            <input type="hidden" id="resetUserId">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">New Password</label>
                <input type="password" id="newPassword" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeResetModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm hover:bg-brand-600 transition-all">Reset Access</button>
            </div>
        </form>
    </div>
</div>

<!-- Extension Modal -->
<div id="extensionModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-sm rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05]">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Give Attendance Extension</h3>
            <p class="text-xs text-gray-500 mt-1">Temporary 20-minute bypass for <span id="extLecturerName" class="text-brand-500 font-bold"></span></p>
        </div>
        <form id="extensionForm" class="p-6 space-y-4">
            <input type="hidden" id="extLecturerId">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Select Course</label>
                <select id="extCourseId" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="">Loading courses...</option>
                </select>
            </div>
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeExtensionModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm hover:bg-brand-600 transition-all">Grant 20 Mins</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('userModal');
    const form = document.getElementById('userForm');
    const resetModal = document.getElementById('resetModal');

    function openAddModal() {
        console.log('Opening Add User Modal');
        document.getElementById('modalTitle').innerText = 'Add New User';
        document.getElementById('userId').value = '';
        form.reset();
        document.getElementById('passwordArea').classList.remove('hidden');
        document.getElementById('password').required = true;
        document.getElementById('submitBtnText').innerText = 'Create User';
        modal.classList.remove('hidden');
    }

    function openEditModal(user) {
        document.getElementById('modalTitle').innerText = 'Edit User';
        document.getElementById('userId').value = user.id;
        document.getElementById('name').value = user.name;
        document.getElementById('username').value = user.username;
        document.getElementById('email').value = user.email;
        document.getElementById('role').value = user.role;
        document.getElementById('passwordArea').classList.add('hidden');
        document.getElementById('password').required = false;
        document.getElementById('submitBtnText').innerText = 'Update User';
        modal.classList.remove('hidden');
    }

    function closeModal() { modal.classList.add('hidden'); }

    function openResetModal(id, name) {
        document.getElementById('resetUserId').value = id;
        document.getElementById('resetUserName').innerText = name;
        document.getElementById('newPassword').value = '';
        resetModal.classList.remove('hidden');
    }

    function closeResetModal() { resetModal.classList.add('hidden'); }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('userId').value;
        const action = id ? 'edit' : 'add';
        const data = {
            action: action,
            id: id,
            name: document.getElementById('name').value,
            username: document.getElementById('username').value,
            email: document.getElementById('email').value,
            role: document.getElementById('role').value
        };
        if (action === 'add') data.password = document.getElementById('password').value;

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_users.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        }).then(res => res.json()).then(res => {
            if (res.success) location.reload();
            else alert(res.message);
        });
    });

    document.getElementById('resetForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_users.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
                action: 'reset_password',
                id: document.getElementById('resetUserId').value,
                password: document.getElementById('newPassword').value
            })
        }).then(res => res.json()).then(res => {
            if (res.success) {
                alert('Password reset successfully');
                closeResetModal();
            } else alert(res.message);
        });
    });

    function deleteUser(id) {
        if (confirm('Delete this user?')) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_users.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ action: 'delete', id: id })
            }).then(res => res.json()).then(res => {
                if (res.success) location.reload();
                else alert(res.message);
            });
        }
    }

    const extModal = document.getElementById('extensionModal');
    function openExtensionModal(id, name) {
        document.getElementById('extLecturerId').value = id;
        document.getElementById('extLecturerName').innerText = name;
        
        // Fetch courses for this lecturer
        fetch('../api/get_lecturer_courses.php?lecturer_id=' + id)
            .then(res => res.json())
            .then(data => {
                const select = document.getElementById('extCourseId');
                select.innerHTML = '<option value="all">All Assigned Courses</option>';
                data.forEach(c => {
                    select.innerHTML += `<option value="${c.id}">${c.course_name} (${c.section})</option>`;
                });
            });
        extModal.classList.remove('hidden');
    }

    function closeExtensionModal() { extModal.classList.add('hidden'); }

    document.getElementById('extensionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('../api/give_extension.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                lecturer_id: document.getElementById('extLecturerId').value,
                course_id: document.getElementById('extCourseId').value
            })
        }).then(res => res.json()).then(res => {
            if (res.success) {
                alert('20-minute extension granted successfully!');
                closeExtensionModal();
            } else alert(res.message);
        });
    });
</script>

<?php require_once '../views/layouts/footer.php'; ?>
