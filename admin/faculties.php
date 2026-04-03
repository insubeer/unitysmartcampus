<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'add') {
    $name = $db->real_escape_string($_POST['faculty_name']);
    $dean = $db->real_escape_string($_POST['dean']);
    $db->query("INSERT INTO faculties (faculty_name, dean) VALUES ('$name', '$dean')");
    header("Location: faculties.php?success=added");
    exit();
}

if ($action === 'delete') {
    $id = (int)$_POST['id'];
    $db->query("UPDATE faculties SET is_deleted = 1, deleted_at = NOW() WHERE id = $id");
    header("Location: faculties.php?success=deleted");
    exit();
}

if ($action === 'restore') {
    $id = (int)$_POST['id'];
    $db->query("UPDATE faculties SET is_deleted = 0, deleted_at = NULL WHERE id = $id");
    header("Location: faculties.php?success=restored");
    exit();
}

if ($action === 'permanent_delete') {
    $id = (int)$_POST['id'];
    // Check if there are still students or courses (though they should be handled by the UI check, we do a safety check)
    $student_count = $db->query("SELECT COUNT(*) FROM students WHERE faculty_id = $id")->fetch_row()[0];
    $course_count = $db->query("SELECT COUNT(*) FROM courses WHERE faculty_id = $id")->fetch_row()[0];
    
    if ($student_count > 0 || $course_count > 0) {
        header("Location: faculties.php?view=deleted&error=dependency");
        exit();
    }
    
    $db->query("DELETE FROM faculties WHERE id = $id");
    header("Location: faculties.php?success=permanently_deleted");
    exit();
}

$page_title = "Faculties";
require_once '../views/layouts/header.php';

$show_deleted = isset($_GET['view']) && $_GET['view'] === 'deleted';
$where = $show_deleted ? "WHERE is_deleted = 1" : "WHERE is_deleted = 0";
$faculties = $db->query("SELECT * FROM faculties $where ORDER BY faculty_name")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Faculty Management</h2>
        <p class="text-sm text-gray-500">Manage university departments and academic faculties.</p>
    </div>
    <div class="flex items-center gap-3">
        <?php if($show_deleted): ?>
            <a href="faculties.php" class="px-6 py-3 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-2xl text-sm font-bold hover:bg-gray-50 transition-all flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Active
            </a>
        <?php else: ?>
            <a href="?view=deleted" class="px-6 py-3 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-2xl text-sm font-bold hover:bg-gray-50 transition-all flex items-center gap-2">
                <i class="fa-solid fa-trash-clock"></i> Recycle Bin
            </a>
            <button onclick="openAddModal()" class="px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> Add Faculty
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if(isset($_GET['success']) && $_GET['success'] === 'restored'): ?>
<div class="mb-6 p-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-100 dark:border-blue-500/20 rounded-2xl flex items-center gap-3 text-blue-600 dark:text-blue-400 animate-fade-in">
    <i class="fa-solid fa-clock-rotate-left text-lg"></i>
    <p class="text-sm font-bold">Faculty successfully restored.</p>
</div>
<?php endif; ?>

<?php if(isset($_GET['error']) && $_GET['error'] === 'dependency'): ?>
<div class="mb-6 p-4 bg-rose-50 dark:bg-rose-500/10 border border-rose-100 dark:border-rose-500/20 rounded-2xl flex items-center gap-3 text-rose-600 dark:text-rose-400 animate-shake">
    <i class="fa-solid fa-circle-exclamation text-lg"></i>
    <p class="text-sm font-bold">Cannot delete faculty: There are students or courses still assigned to this department.</p>
</div>
<?php endif; ?>

<?php if(isset($_GET['success'])): ?>
<div class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20 rounded-2xl flex items-center gap-3 text-emerald-600 dark:text-emerald-400 animate-fade-in">
    <i class="fa-solid fa-circle-check text-lg"></i>
    <p class="text-sm font-bold">Faculty successfully <?= $_GET['success'] === 'deleted' ? 'removed' : ($_GET['success'] === 'permanently_deleted' ? 'permanently deleted' : 'added') ?>.</p>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in">
    <?php foreach($faculties as $f): 
        $student_count = $db->query("SELECT COUNT(*) FROM students WHERE faculty_id = {$f['id']}")->fetch_row()[0];
        $course_count = $db->query("SELECT COUNT(*) FROM courses WHERE faculty_id = {$f['id']}")->fetch_row()[0];
    ?>
    <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm relative group overflow-hidden">
        <div class="absolute -top-10 -right-10 w-32 h-32 bg-brand-50 rounded-full blur-3xl opacity-0 group-hover:opacity-100 transition-opacity"></div>
        
        <div class="relative z-10">
            <div class="flex items-center justify-between mb-4">
                <div class="w-10 h-10 rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center text-lg border border-brand-100 dark:border-brand-500/20">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <?php if($show_deleted): ?>
                    <div class="flex items-center gap-1">
                        <button onclick="restoreFaculty(<?= $f['id'] ?>, '<?= htmlspecialchars($f['faculty_name']) ?>')" class="w-8 h-8 rounded-lg text-emerald-400 hover:text-emerald-500 hover:bg-emerald-50 transition-all flex items-center justify-center" title="Restore">
                            <i class="fa-solid fa-trash-can-arrow-up text-sm"></i>
                        </button>
                        <button onclick="permanentDeleteFaculty(<?= $f['id'] ?>, '<?= htmlspecialchars($f['faculty_name']) ?>')" class="w-8 h-8 rounded-lg text-rose-400 hover:text-rose-500 hover:bg-rose-50 transition-all flex items-center justify-center" title="Delete Permanently">
                            <i class="fa-solid fa-skull-crossbones text-sm"></i>
                        </button>
                    </div>
                <?php else: ?>
                    <button onclick="deleteFaculty(<?= $f['id'] ?>, '<?= htmlspecialchars($f['faculty_name']) ?>', <?= $course_count ?>)" class="w-8 h-8 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 transition-all flex items-center justify-center">
                        <i class="fa-solid fa-trash-can text-sm"></i>
                    </button>
                <?php endif; ?>
            </div>
            
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4"><?= htmlspecialchars($f['faculty_name']) ?></h3>
            
            <div class="grid grid-cols-2 gap-3 mb-4">
                <div class="bg-gray-50 dark:bg-white/5 p-3 rounded-2xl border border-gray-100 dark:border-white/5">
                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Students</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white"><?= $student_count ?></p>
                </div>
                <div class="bg-gray-50 dark:bg-white/5 p-3 rounded-2xl border border-gray-100 dark:border-white/5">
                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Courses</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white"><?= $course_count ?></p>
                </div>
            </div>

            <div class="flex items-center gap-3 px-1">
                <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center text-slate-400">
                    <i class="fa-solid fa-user-tie text-[10px]"></i>
                </div>
                <div>
                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Dean Name</p>
                    <p class="text-xs font-bold text-gray-700 dark:text-gray-300"><?= $f['dean'] ? htmlspecialchars($f['dean']) : 'Not Assigned' ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add Modal -->
<div id="addModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-sm rounded-[2rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Add Faculty</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form action="" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Faculty Name</label>
                <input type="text" name="faculty_name" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium" placeholder="e.g. Computer Science">
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Dean Name</label>
                <input type="text" name="dean" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium" placeholder="Full name of Dean">
            </div>
            <button type="submit" class="w-full py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all mt-4">Create Faculty</button>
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
    function deleteFaculty(id, name, courseCount) {
        let msg = `Move the faculty "${name}" to recycle bin?`;
        if (courseCount > 0) {
            msg = `WARNING: "${name}" has ${courseCount} active courses. Moving to recycle bin will hide these courses. Proceed?`;
        }
        if (confirm(msg)) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
    function restoreFaculty(id, name) {
        if (confirm(`Restore the faculty "${name}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `<input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="${id}">`;
            document.body.appendChild(form);
            form.submit();
        }
    }
    function permanentDeleteFaculty(id, name) {
        if (confirm(`CRITICAL: Permanently delete "${name}"? This action cannot be undone and will fail if there are active students or courses.`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'faculties.php?view=deleted'; // Ensure we stay on the deleted view
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'permanent_delete';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = id;

            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
