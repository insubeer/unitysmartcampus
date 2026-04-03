<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
require_once 'config/Database.php';

AuthMiddleware::checkAuthenticated();

$page_title = "Announcements";
require_once 'views/layouts/header.php';

$role = $_SESSION['role'] ?? 'lecturer';
$user_id = $_SESSION['user_id'];

$db = new Database();
$conn = $db->conn;

// Fetch Announcements based on role
$query = "SELECT a.*, u.name as author_name, u.role as author_role 
          FROM announcements a 
          JOIN users u ON a.created_by = u.id 
          WHERE a.target_role = 'all' OR a.target_role = ? 
          ORDER BY a.is_pinned DESC, a.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $role);
$stmt->execute();
$announcements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="max-w-4xl mx-auto">
    
    <?php if($role === 'super_admin' || $role === 'admin'): ?>
    <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-8 shadow-sm border border-gray-100 dark:border-gemini-border mb-8 animate-fade-in">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Post New Announcement</h3>
        <form id="announcementForm" class="space-y-4">
            <div>
                <input type="text" id="title" placeholder="Announcement Title" required class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-transparent rounded-2xl outline-none focus:border-brand-500 transition-all text-gray-800 dark:text-white font-medium">
            </div>
            <div>
                <textarea id="description" rows="4" placeholder="Type your message here..." required class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-transparent rounded-2xl outline-none focus:border-brand-500 transition-all text-gray-800 dark:text-white font-medium resize-none"></textarea>
            </div>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-2">
                <div class="flex items-center gap-4">
                    <select id="target_role" class="bg-gray-50 dark:bg-gemini-input border-none rounded-xl text-xs font-bold text-gray-500 px-4 py-2 outline-none">
                        <option value="all">All Roles</option>
                        <option value="lecturer">Lecturers Only</option>
                        <option value="admin">Admins Only</option>
                    </select>
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" id="is_pinned" class="w-4 h-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                        <span class="text-xs font-bold text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300">Pin to Top</span>
                    </label>
                </div>
                <button type="submit" id="postBtn" class="px-8 py-4 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-transform active:scale-95 flex items-center gap-2 shrink-0">
                    <i class="fa-solid fa-paper-plane text-sm"></i> <span>Post Announcement</span>
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="space-y-6 animate-fade-in" style="animation-delay: 0.1s;">
        <?php if(empty($announcements)): ?>
            <div class="py-20 text-center bg-white dark:bg-gemini-card rounded-[2rem] border border-dashed border-gray-200 dark:border-gemini-border">
                <i class="fa-solid fa-bullhorn text-5xl text-gray-100 dark:text-gray-700 mb-4 block"></i>
                <p class="text-gray-400 font-medium">No announcements published yet.</p>
            </div>
        <?php else: foreach($announcements as $a): ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-8 shadow-sm border <?= $a['is_pinned'] ? 'border-brand-100 dark:border-brand-500/20' : 'border-gray-100 dark:border-gemini-border' ?> relative overflow-hidden group transition-all hover:shadow-md">
            <?php if($a['is_pinned']): ?>
                <div class="absolute top-0 left-0 w-1.5 h-full bg-brand-500"></div>
            <?php endif; ?>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <?php if($a['is_pinned']): ?>
                            <span class="px-3 py-1 bg-brand-50 text-brand-500 dark:bg-brand-900/20 dark:text-brand-400 text-[10px] font-black uppercase tracking-widest rounded-lg">Important</span>
                        <?php else: ?>
                            <span class="px-3 py-1 bg-gray-100 text-gray-500 dark:bg-gemini-input dark:text-gray-400 text-[10px] font-black uppercase tracking-widest rounded-lg">General</span>
                        <?php endif; ?>
                        <span class="text-xs font-bold text-gray-400 border-l border-gray-200 dark:border-gemini-border pl-3"><?= date('M j, Y h:i A', strtotime($a['created_at'])) ?></span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($a['title']) ?></h3>
                </div>
                <?php if($a['is_pinned']): ?>
                    <div class="w-10 h-10 rounded-full bg-gray-50 dark:bg-gemini-input flex items-center justify-center text-brand-500">
                        <i class="fa-solid fa-thumbtack text-lg"></i>
                    </div>
                <?php endif; ?>
            </div>
            <p class="text-gray-500 dark:text-gray-400 leading-relaxed text-sm">
                <?= nl2br(htmlspecialchars($a['description'])) ?>
            </p>
            <div class="mt-6 flex items-center gap-3 border-t border-gray-100 dark:border-gemini-border pt-6">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-900/30 flex items-center justify-center text-blue-600 font-black text-sm shadow-inner uppercase">
                    <?= substr($a['author_name'], 0, 1) ?>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white mb-0.5"><?= htmlspecialchars($a['author_name']) ?></p>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest"><?= str_replace('_', ' ', $a['author_role']) ?></p>
                </div>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<script>
    const form = document.getElementById('announcementForm');
    if(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('postBtn');
            const initialText = btn.innerHTML;
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Posting...';
            
            const data = {
                title: document.getElementById('title').value,
                description: document.getElementById('description').value,
                target_role: document.getElementById('target_role').value,
                is_pinned: document.getElementById('is_pinned').checked ? 1 : 0
            };
            
            fetch('api/save_announcement.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(result => {
                if(result.success) {
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                    btn.disabled = false;
                    btn.innerHTML = initialText;
                }
            });
        });
    }
</script>

<?php require_once 'views/layouts/footer.php'; ?>
