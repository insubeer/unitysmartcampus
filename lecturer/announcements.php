<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];

$page_title = "Announcements";
require_once '../views/layouts/header.php';

$announcements = $db->query("SELECT a.*, u.name as creator_name 
                            FROM announcements a 
                            JOIN users u ON a.created_by = u.id 
                            WHERE a.target_role IN ('all', 'lecturer')
                            ORDER BY a.is_pinned DESC, a.created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Campus News</h2>
    <p class="text-sm text-gray-500">Stay updated with the latest announcements from administration.</p>
</div>

<div class="max-w-4xl space-y-4 animate-fade-in">
    <?php if(empty($announcements)): ?>
        <div class="p-20 text-center bg-white dark:bg-gemini-card rounded-3xl border border-dashed border-gray-200 dark:border-white/[0.05]">
            <i class="fa-solid fa-message text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400">No announcements for you today.</p>
        </div>
    <?php else: ?>
        <?php foreach($announcements as $a): ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm relative group">
            <?php if($a['is_pinned']): ?>
                <div class="absolute top-6 right-8 px-2 py-0.5 bg-brand-50 text-brand-500 dark:bg-brand-500/10 text-[9px] font-black uppercase tracking-widest rounded-md border border-brand-100 dark:border-brand-500/20">
                    <i class="fa-solid fa-thumbtack mr-1"></i> Pinned
                </div>
            <?php endif; ?>
            
            <div class="flex items-start gap-4 mb-4">
                <div class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 flex items-center justify-center text-gray-400">
                    <i class="fa-solid fa-quote-left"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($a['title']) ?></h3>
                    <p class="text-[10px] text-gray-400 font-medium">By Admin &bull; <?= date('M j, Y', strtotime($a['created_at'])) ?></p>
                </div>
            </div>
            
            <div class="pl-14">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed whitespace-pre-wrap"><?= htmlspecialchars($a['description']) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../views/layouts/footer.php'; ?>
