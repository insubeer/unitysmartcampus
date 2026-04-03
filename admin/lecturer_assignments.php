<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$page_title = "Lecturer Assignments";
require_once '../views/layouts/header.php';

$db = (new Database())->conn;

// Fetch all lecturers with their assigned classes and courses
$query = "SELECT u.id, u.name, u.email, u.last_active,
                 GROUP_CONCAT(DISTINCT c.class_name SEPARATOR '||') as classes,
                 GROUP_CONCAT(DISTINCT c.shift_type SEPARATOR '||') as shifts,
                 GROUP_CONCAT(DISTINCT crs.course_name SEPARATOR '||') as courses
          FROM users u
          LEFT JOIN lecturer_classes lc ON u.id = lc.lecturer_id
          LEFT JOIN classes c ON lc.class_id = c.id
          LEFT JOIN schedules s ON c.id = s.class_id
          LEFT JOIN courses crs ON s.course_id = crs.id AND crs.is_deleted = 0
          WHERE u.role = 'lecturer' AND u.is_deleted = 0
          GROUP BY u.id
          ORDER BY u.name ASC";

$lecturers = $db->query($query)->fetch_all(MYSQLI_ASSOC);

$colors = ['brand', 'blue', 'emerald', 'purple', 'amber', 'rose', 'indigo'];
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Lecturer Assignments</h2>
        <p class="text-sm text-gray-500">Live overview of staff assignments, shifts, and courses.</p>
    </div>
    <a href="classes.php" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all flex items-center gap-2">
        <i class="fa-solid fa-link"></i> Manage Assignments
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
    <?php foreach($lecturers as $idx => $l): 
        $color = $colors[$idx % count($colors)];
        $is_online = (strtotime($l['last_active']) > strtotime('-5 minutes'));
        $assigned_courses = $l['courses'] ? explode('||', $l['courses']) : [];
    ?>
    <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-6 shadow-sm border border-gray-100 dark:border-white/[0.05] relative group hover:shadow-xl transition-all flex flex-col">
        <div class="flex items-start justify-between mb-6">
            <div class="relative">
                <div class="w-16 h-16 rounded-2xl bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 text-<?= $color ?>-500 flex items-center justify-center text-2xl border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20 shadow-sm">
                    <?= strtoupper(substr($l['name'], 0, 1)) ?>
                </div>
                <?php if($is_online): ?>
                    <div class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 border-2 border-white dark:border-gemini-card shadow-sm animate-pulse"></div>
                <?php endif; ?>
            </div>
            <div class="text-right">
                <span class="px-2.5 py-1 rounded-lg bg-gray-50 dark:bg-white/5 text-[9px] font-black <?= $is_online ? 'text-emerald-500' : 'text-gray-400' ?> uppercase tracking-tighter">
                    <?= $is_online ? 'Online' : 'Offline' ?>
                </span>
            </div>
        </div>

        <div class="mb-4">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors"><?= htmlspecialchars($l['name']) ?></h3>
            <p class="text-[11px] text-gray-500 truncate"><?= htmlspecialchars($l['email']) ?></p>
        </div>

        <div class="space-y-4 mb-6 flex-1">
            <div class="p-4 bg-gray-50 dark:bg-white/[0.02] rounded-2xl border border-gray-100 dark:border-white/5">
                <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-2">Classes & Shifts</div>
                <?php 
                $assigned_classes = $l['classes'] ? explode('||', $l['classes']) : [];
                $assigned_shifts = $l['shifts'] ? explode('||', $l['shifts']) : [];
                
                if(!empty($assigned_classes)): 
                    foreach($assigned_classes as $i => $cname):
                ?>
                    <div class="flex items-center justify-between mb-1.5 last:mb-0">
                        <span class="text-[12px] font-bold text-gray-700 dark:text-gray-200"><?= htmlspecialchars($cname) ?></span>
                        <span class="px-1.5 py-0.5 rounded bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 text-[8px] font-black text-<?= $color ?>-600 dark:text-<?= $color ?>-400 border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20 uppercase"><?= htmlspecialchars($assigned_shifts[$i] ?? 'N/A') ?></span>
                    </div>
                <?php endforeach; else: ?>
                    <em class="text-xs text-rose-400 font-medium tracking-tight">Unassigned to any class</em>
                <?php endif; ?>
            </div>

            <div>
                <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-2 flex items-center justify-between">
                    <span>Assigned Courses</span>
                    <span class="bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 rounded text-[8px]"><?= count($assigned_courses) ?></span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <?php if(empty($assigned_courses)): ?>
                        <span class="text-[10px] text-gray-400 italic">No courses mapped</span>
                    <?php else: ?>
                        <?php foreach(array_slice($assigned_courses, 0, 3) as $cname): ?>
                            <span class="px-2 py-1 bg-white dark:bg-white/[0.03] border border-gray-100 dark:border-white/10 rounded-lg text-[10px] font-medium text-gray-600 dark:text-gray-400"><?= htmlspecialchars($cname) ?></span>
                        <?php endforeach; ?>
                        <?php if(count($assigned_courses) > 3): ?>
                            <span class="px-2 py-1 bg-gray-50 dark:bg-white/[0.01] rounded-lg text-[10px] font-bold text-gray-400">+<?= count($assigned_courses) - 3 ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="mt-auto pt-4 border-t border-gray-100 dark:border-white/[0.05] flex items-center justify-between">
            <span class="text-[10px] text-gray-400">Last active: <?= date('H:i', strtotime($l['last_active'])) ?></span>
            <button class="w-8 h-8 rounded-full bg-gray-50 dark:bg-white/5 flex items-center justify-center text-gray-400 hover:text-brand-500 transition-colors">
                <i class="fa-solid fa-message text-[10px]"></i>
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once '../views/layouts/footer.php'; ?>
