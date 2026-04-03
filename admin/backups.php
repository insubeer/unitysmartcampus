<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$page_title = "System Backups";
require_once '../views/layouts/header.php';
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Database Backups</h2>
        <p class="text-sm text-gray-500">Create, manage, and restore system snapshots.</p>
    </div>
    <button onclick="createBackup()" id="createBtn" class="px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-lg shadow-brand-200 transition-all flex items-center gap-2">
        <i class="fa-solid fa-cloud-arrow-up"></i> Create Snapshot
    </button>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden">
    <table class="w-full text-left">
        <thead>
            <tr class="bg-gray-50/50 dark:bg-white/[0.01] border-b border-gray-100 dark:border-white/[0.05]">
                <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest pl-10">Backup Name</th>
                <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Size</th>
                <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Date Created</th>
                <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right pr-10">Actions</th>
            </tr>
        </thead>
        <tbody id="backupList" class="divide-y divide-gray-100 dark:divide-white/[0.02]">
            <!-- Dynamic content -->
        </tbody>
    </table>
</div>

<script>
    function loadBackups() {
        fetch('../api/backup_system.php?action=list')
            .then(res => res.json())
            .then(data => {
                const list = document.getElementById('backupList');
                list.innerHTML = '';
                if (data.backups.length === 0) {
                    list.innerHTML = '<tr><td colspan="4" class="p-20 text-center text-gray-400 font-medium">No backups found.</td></tr>';
                    return;
                }
                data.backups.forEach(b => {
                    list.innerHTML += `
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01]">
                            <td class="p-6 pl-10">
                                <span class="text-sm font-bold text-gray-900 dark:text-white">${b.name}</span>
                            </td>
                            <td class="p-6">
                                <span class="text-xs font-medium text-gray-500">${b.size}</span>
                            </td>
                            <td class="p-6">
                                <span class="text-xs font-medium text-gray-500">${b.date}</span>
                            </td>
                            <td class="p-6 text-right pr-10 space-x-2">
                                <button onclick="deleteBackup('${b.name}')" class="w-9 h-9 rounded-xl bg-red-50 dark:bg-red-500/10 text-red-500 flex items-center justify-center inline-flex hover:bg-red-100 transition-all">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });
            });
    }

    function createBackup() {
        const btn = document.getElementById('createBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Processing...';
        
        fetch('../api/backup_system.php?action=create')
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                loadBackups();
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Create Snapshot';
            });
    }

    function deleteBackup(name) {
        if (!confirm('Delete this backup?')) return;
        fetch(`../api/backup_system.php?action=delete&file=${name}`)
            .then(res => res.json())
            .then(data => { if (data.success) loadBackups(); });
    }

    loadBackups();
</script>

<?php require_once '../views/layouts/header.php'; ?>
