<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkRole(['super_admin', 'admin']);

$page_title = "Lecturer Submissions";
require_once '../views/layouts/header.php';

$db = (new Database())->conn;
$query = "SELECT lf.*, u.name as lecturer_name 
          FROM lecturer_files lf 
          JOIN users u ON lf.lecturer_id = u.id 
          ORDER BY lf.created_at DESC";
$files = $db->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Lecturer File Submissions</h2>
    <p class="text-sm text-gray-500">View and download files submitted by lecturers.</p>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-200/50 dark:border-white/[0.05]">
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest pl-10">Lecturer</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">File Name</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Description</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Date</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center pr-10">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                <?php if(empty($files)): ?>
                <tr>
                    <td colspan="5" class="p-20 text-center text-gray-400 font-medium">No files submitted yet.</td>
                </tr>
                <?php else: foreach($files as $f): ?>
                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                    <td class="p-4 pl-10">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-xs ring-1 ring-brand-100 dark:ring-brand-500/20">
                                <?= substr($f['lecturer_name'], 0, 1) ?>
                            </div>
                            <span class="text-[13px] font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($f['lecturer_name']) ?></span>
                        </div>
                    </td>
                    <td class="p-4">
                        <span class="text-[13px] text-gray-600 dark:text-gray-300 font-medium"><?= htmlspecialchars($f['file_name']) ?></span>
                    </td>
                    <td class="p-4">
                        <p class="text-[12px] text-gray-500 max-w-xs truncate"><?= htmlspecialchars($f['description'] ?: 'No description') ?></p>
                    </td>
                    <td class="p-4 text-center">
                        <span class="text-[12px] text-gray-500"><?= date('M j, Y H:i', strtotime($f['created_at'])) ?></span>
                    </td>
                    <td class="p-4 text-center pr-10">
                        <a href="../<?= htmlspecialchars($f['file_path']) ?>" download class="inline-flex items-center gap-2 px-4 py-2 bg-brand-50 hover:bg-brand-100 text-brand-500 dark:bg-brand-500/10 dark:hover:bg-brand-500/20 rounded-xl text-[11px] font-black uppercase tracking-wider transition-all">
                            <i class="fa-solid fa-download"></i> Download
                        </a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../views/layouts/footer.php'; ?>
