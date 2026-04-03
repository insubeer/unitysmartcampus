<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$page_title = "Lecturer Submissions";
require_once '../views/layouts/header.php';

// Fetch All Submissions from the new table
$submissions_query = "SELECT s.*, u.name as lecturer_name, c.class_name 
                    FROM submissions s 
                    JOIN users u ON s.lecturer_id = u.id 
                    JOIN classes c ON s.class_id = c.id
                    ORDER BY s.created_at DESC";
$submissions = $db->query($submissions_query)->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Lecturer Submissions</h2>
    <p class="text-sm text-gray-500">Review and manage documents or text submitted by university staff.</p>
</div>

<!-- Storage Info -->
<div class="mb-10 grid grid-cols-1 md:grid-cols-3 gap-6 animate-fade-in">
    <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 shadow-sm border border-gray-100 dark:border-white/[0.05] flex items-center gap-5">
        <div class="w-14 h-14 rounded-2xl bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center text-2xl">
            <i class="fa-solid fa-hard-drive"></i>
        </div>
        <div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Total Storage Used</p>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white">
                <?php
                if (!function_exists('getDirectorySize')) {
                    function getDirectorySize($path) {
                        $size = 0;
                        if (!is_dir($path)) return 0;
                        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path)) as $file) {
                            $size += $file->getSize();
                        }
                        return $size;
                    }
                }
                $bytes = getDirectorySize('../uploads/submissions');
                $units = ['B', 'KB', 'MB', 'GB', 'TB'];
                for ($i = 0; $bytes > 1024 && $i < count($units)-1; $i++) $bytes /= 1024;
                echo round($bytes, 2) . ' ' . ($units[$i] ?? 'B');
                ?>
            </h3>
        </div>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-fade-in">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/20 dark:bg-white/[0.01] border-b border-gray-100 dark:border-white/[0.05]">
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest pl-10">Lecturer</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Document</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Class</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Type</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                <?php if(empty($submissions)): ?>
                <tr>
                    <td colspan="5" class="p-20 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <i class="fa-solid fa-folder-open text-5xl text-gray-200 dark:text-gray-800"></i>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">No Submissions Found</p>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach($submissions as $s): 
                        $icon = 'fa-file-lines';
                        if ($s['type'] === 'file') {
                            $ext = pathinfo($s['file_path'], PATHINFO_EXTENSION);
                            if(in_array($ext, ['pdf'])) $icon = 'fa-file-pdf text-red-500';
                            elseif(in_array($ext, ['doc', 'docx'])) $icon = 'fa-file-word text-blue-500';
                            elseif(in_array($ext, ['xls', 'xlsx', 'csv'])) $icon = 'fa-file-excel text-emerald-500';
                        } else {
                            $icon = 'fa-align-left text-brand-500';
                        }
                    ?>
                    <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-all">
                        <td class="p-6 pl-10">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-brand-50/50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-sm ring-1 ring-brand-100 dark:ring-brand-500/20">
                                    <?= substr($s['lecturer_name'], 0, 1) ?>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($s['lecturer_name']) ?></p>
                                    <p class="text-[10px] font-bold text-gray-400"><?= date('M j, Y H:i', strtotime($s['created_at'])) ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid <?= $icon ?> text-base"></i>
                                <p class="text-[13px] font-bold text-gray-700 dark:text-gray-300 truncate max-w-[200px]" title="<?= htmlspecialchars($s['file_name']) ?>"><?= htmlspecialchars($s['file_name']) ?></p>
                            </div>
                        </td>
                        <td class="p-6">
                            <span class="px-3 py-1 bg-gray-50 dark:bg-white/5 rounded-lg text-[10px] font-black text-gray-500 uppercase tracking-widest border border-gray-100 dark:border-white/10"><?= htmlspecialchars($s['class_name']) ?></span>
                        </td>
                        <td class="p-6">
                            <span class="text-[10px] font-black uppercase tracking-widest <?= $s['type'] === 'text' ? 'text-brand-500' : 'text-emerald-500' ?>"><?= $s['type'] ?></span>
                        </td>
                        <td class="p-6">
                            <div class="flex justify-center gap-2">
                                <?php if($s['type'] === 'text'): ?>
                                    <button onclick="viewText(<?= $s['id'] ?>)" class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-brand-50 dark:hover:bg-brand-500/10 text-brand-500 transition-all flex items-center justify-center">
                                        <i class="fa-solid fa-eye text-sm"></i>
                                    </button>
                                <?php else: ?>
                                    <a href="../<?= htmlspecialchars($s['file_path']) ?>" download class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-brand-50 dark:hover:bg-brand-500/10 text-gray-400 hover:text-brand-500 transition-all flex items-center justify-center">
                                        <i class="fa-solid fa-download text-sm"></i>
                                    </a>
                                <?php endif; ?>
                                <button onclick="deleteSubmission(<?= $s['id'] ?>, '<?= htmlspecialchars($s['file_name']) ?>')" class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-red-50 dark:hover:bg-red-500/10 text-gray-400 hover:text-red-500 transition-all flex items-center justify-center">
                                    <i class="fa-solid fa-trash-can text-sm"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Text Modal -->
<div id="textModal" class="fixed inset-0 bg-black/60 backdrop-blur-md z-[100] hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-2xl rounded-[3rem] shadow-2xl overflow-hidden animate-zoom-in">
        <div class="p-8 border-b border-gray-100 dark:border-white/5 flex justify-between items-center bg-gray-50/30 dark:bg-white/[0.01]">
            <div>
                <h3 class="text-xl font-bold dark:text-white" id="modalTitle">Submission Preview</h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-1" id="modalSubtitle"></p>
            </div>
            <button onclick="closeModal()" class="w-10 h-10 rounded-full hover:bg-gray-100 dark:hover:bg-white/10 flex items-center justify-center transition-all">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="p-8 max-h-[60vh] overflow-y-auto">
            <div id="modalContent" class="text-sm leading-relaxed text-gray-700 dark:text-gray-300 keep-whitespace"></div>
        </div>
    </div>
</div>

<style>
.keep-whitespace { white-space: pre-wrap; word-break: break-word; }
</style>

<script>
    function viewText(id) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_submissions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({ action: 'get_submission', id: id, csrf_token: csrfToken })
        }).then(res => res.json()).then(res => {
            if (res.success) {
                document.getElementById('modalTitle').innerText = res.data.file_name;
                document.getElementById('modalSubtitle').innerText = "By " + res.data.lecturer_name + " • " + res.data.class_name;
                document.getElementById('modalContent').innerText = res.data.content;
                document.getElementById('textModal').classList.remove('hidden');
            } else alert(res.message);
        });
    }

    function closeModal() {
        document.getElementById('textModal').classList.add('hidden');
    }
    function deleteSubmission(id, name) {
        if (confirm(`Are you sure you want to delete "${name}"? This will physically remove the file from the server.`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_submissions.php', {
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
</script>

<?php require_once '../views/layouts/footer.php'; ?>
