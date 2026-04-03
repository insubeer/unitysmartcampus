<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'add') {
    $title = $db->real_escape_string($_POST['title']);
    $desc = $db->real_escape_string($_POST['description']);
    $role = $db->real_escape_string($_POST['target_role']);
    $pinned = isset($_POST['is_pinned']) ? 1 : 0;
    
    $db->query("INSERT INTO announcements (title, description, target_role, is_pinned, created_by) 
                VALUES ('$title', '$desc', '$role', $pinned, $user_id)");
    header("Location: announcements.php?success=added");
    exit();
}

if ($action === 'edit') {
    $id = (int)$_POST['id'];
    $title = $db->real_escape_string($_POST['title']);
    $desc = $db->real_escape_string($_POST['description']);
    $role = $db->real_escape_string($_POST['target_role']);
    $pinned = isset($_POST['is_pinned']) ? 1 : 0;
    
    $db->query("UPDATE announcements SET title='$title', description='$desc', target_role='$role', is_pinned=$pinned WHERE id=$id");
    header("Location: announcements.php?success=updated");
    exit();
}

if ($action === 'delete') {
    $id = (int)$_POST['id'];
    $db->query("DELETE FROM announcements WHERE id = $id");
    header("Location: announcements.php?success=deleted");
    exit();
}

$page_title = "Announcements";
require_once '../views/layouts/header.php';

$announcements = $db->query("SELECT a.*, u.name as creator_name 
                            FROM announcements a 
                            JOIN users u ON a.created_by = u.id 
                            ORDER BY a.is_pinned DESC, a.created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Announcements</h2>
        <p class="text-sm text-gray-500">Post updates and news for lecturers and staff.</p>
    </div>
    <button onclick="openAddModal()" class="px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2">
        <i class="fa-solid fa-bullhorn"></i> New Announcement
    </button>
</div>

<div class="space-y-4 animate-fade-in">
    <?php if(empty($announcements)): ?>
        <div class="p-20 text-center bg-white dark:bg-gemini-card rounded-3xl border border-dashed border-gray-200 dark:border-white/[0.05]">
            <i class="fa-solid fa-message text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400">No announcements yet.</p>
        </div>
    <?php else: ?>
        <?php foreach($announcements as $a): ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm relative group">
            <?php if($a['is_pinned']): ?>
                <div class="absolute top-6 right-16 px-2 py-0.5 bg-brand-50 text-brand-500 dark:bg-brand-500/10 text-[9px] font-black uppercase tracking-widest rounded-md border border-brand-100 dark:border-brand-500/20">
                    <i class="fa-solid fa-thumbtack mr-1"></i> Pinned
                </div>
            <?php endif; ?>
            
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 flex items-center justify-center text-gray-400">
                        <i class="fa-solid fa-quote-left"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($a['title']) ?></h3>
                        <p class="text-[10px] text-gray-400 font-medium">By <?= htmlspecialchars($a['creator_name']) ?> &bull; <?= date('M j, Y', strtotime($a['created_at'])) ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="editAnnouncement(<?= htmlspecialchars(json_encode($a)) ?>)" class="w-8 h-8 rounded-lg text-gray-400 hover:text-brand-500 hover:bg-brand-50 transition-all flex items-center justify-center">
                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                    </button>
                    <button onclick="deleteAnnouncement(<?= $a['id'] ?>)" class="w-8 h-8 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 transition-all flex items-center justify-center">
                        <i class="fa-solid fa-trash-can text-sm"></i>
                    </button>
                </div>
            </div>
            
            <div class="pl-13">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed whitespace-pre-wrap"><?= htmlspecialchars($a['description']) ?></p>
                <div class="mt-4 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-gray-50 dark:bg-white/5 rounded text-[9px] font-black text-gray-500 uppercase tracking-widest">Target: <?= strtoupper($a['target_role']) ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div id="addModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/30">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">New Announcement</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form action="" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Title</label>
                <input type="text" name="title" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Content</label>
                <textarea name="description" rows="4" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Target Audience</label>
                    <select name="target_role" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="all">All Users</option>
                        <option value="lecturer">Lecturers Only</option>
                        <option value="admin">Admins Only</option>
                    </select>
                </div>
                <div class="flex items-center gap-3 pt-6">
                    <input type="checkbox" name="is_pinned" id="is_pinned" class="w-5 h-5 accent-brand-500 rounded-lg">
                    <label for="is_pinned" class="text-sm font-bold text-gray-700 dark:text-gray-300">Pin to top</label>
                </div>
            </div>
            <button type="submit" class="w-full py-4 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all mt-4">Post Announcement</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/30">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Edit Announcement</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form action="" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Title</label>
                <input type="text" name="title" id="edit_title" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Content</label>
                <textarea name="description" id="edit_description" rows="4" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Target Audience</label>
                    <select name="target_role" id="edit_role" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="all">All Users</option>
                        <option value="lecturer">Lecturers Only</option>
                        <option value="admin">Admins Only</option>
                    </select>
                </div>
                <div class="flex items-center gap-3 pt-6">
                    <input type="checkbox" name="is_pinned" id="edit_pinned" class="w-5 h-5 accent-brand-500 rounded-lg">
                    <label for="edit_pinned" class="text-sm font-bold text-gray-700 dark:text-gray-300">Pin to top</label>
                </div>
            </div>
            <button type="submit" class="w-full py-4 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all mt-4">Save Changes</button>
        </form>
    </div>
</div>

<form id="deleteForm" action="" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script>
    function openAddModal() { document.getElementById('addModal').classList.remove('hidden'); }
    function closeModal() { document.getElementById('addModal').classList.add('hidden'); }
    
    function editAnnouncement(data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_title').value = data.title;
        document.getElementById('edit_description').value = data.description;
        document.getElementById('edit_role').value = data.target_role;
        document.getElementById('edit_pinned').checked = data.is_pinned == 1;
        document.getElementById('editModal').classList.remove('hidden');
    }
    
    function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

    function deleteAnnouncement(id) {
        if (confirm('Delete this announcement?')) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
