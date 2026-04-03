<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkRole(['lecturer']);

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];
$page_title = "My Submissions";
require_once '../views/layouts/header.php';

// Fetch Lecturer's Assigned Classes
$classes_res = $db->query("
    SELECT c.id, c.class_name 
    FROM classes c 
    WHERE c.id IN (SELECT class_id FROM lecturer_classes WHERE lecturer_id = $user_id)
    ORDER BY c.class_name ASC
");
$assigned_classes = $classes_res->fetch_all(MYSQLI_ASSOC);

// Fetch Lecturer's Submissions from the new table
$submissions = $db->query("
    SELECT s.*, c.class_name 
    FROM submissions s 
    JOIN classes c ON s.class_id = c.id 
    WHERE s.lecturer_id = $user_id 
    ORDER BY s.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white transition-all">My Submissions</h2>
        <p class="text-sm text-gray-500">Submit reports, syllabi, or exam papers to admin.</p>
    </div>
    <div class="flex gap-3">
        <button onclick="openTextModal()" class="px-6 py-3 bg-brand-500/10 text-brand-600 dark:text-brand-400 border border-brand-500/20 rounded-2xl text-sm font-bold transition-all active:scale-95 flex items-center gap-2">
            <i class="fa-solid fa-align-left"></i> Submit Text
        </button>
        <button onclick="openUploadModal()" class="px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2">
            <i class="fa-solid fa-cloud-arrow-up"></i> Upload File
        </button>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in mb-12">
    <?php if(empty($submissions)): ?>
        <div class="col-span-full p-20 text-center bg-white dark:bg-gemini-card rounded-[2.5rem] border border-dashed border-gray-200 dark:border-white/[0.05]">
            <i class="fa-solid fa-folder-open text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400 uppercase tracking-widest">No submissions found</p>
        </div>
    <?php else: ?>
        <?php foreach($submissions as $s): 
            $icon = 'fa-file-lines';
            $color = 'brand';
            if ($s['type'] === 'file') {
                $ext = pathinfo($s['file_path'], PATHINFO_EXTENSION);
                if(in_array($ext, ['pdf'])) { $icon = 'fa-file-pdf'; $color = 'red'; }
                elseif(in_array($ext, ['doc', 'docx'])) { $icon = 'fa-file-word'; $color = 'blue'; }
                elseif(in_array($ext, ['xls', 'xlsx', 'csv'])) { $icon = 'fa-file-excel'; $color = 'emerald'; }
            } else {
                $icon = 'fa-align-left'; $color = 'brand';
            }
        ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm relative group overflow-hidden transition-all hover:shadow-xl">
            <div class="absolute -top-10 -right-10 w-32 h-32 bg-<?= $color ?>-500/5 rounded-full blur-3xl opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
            
            <div class="relative z-10">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-2xl bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 text-<?= $color ?>-500 flex items-center justify-center text-xl border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20">
                        <i class="fa-solid <?= $icon ?>"></i>
                    </div>
                    <div class="px-3 py-1 bg-gray-50 dark:bg-white/5 rounded-lg text-[9px] font-black uppercase text-gray-400 tracking-widest border border-gray-100 dark:border-white/10">
                        <?= $s['type'] === 'file' ? strtoupper(pathinfo($s['file_path'], PATHINFO_EXTENSION)) : 'TEXT' ?>
                    </div>
                </div>
                
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-1 truncate" title="<?= htmlspecialchars($s['file_name']) ?>"><?= htmlspecialchars($s['file_name']) ?></h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6"><?= htmlspecialchars($s['class_name']) ?></p>
                
                <div class="flex items-center justify-between py-4 border-t border-gray-100 dark:border-white/[0.05]">
                    <div>
                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Submitted At</p>
                        <p class="text-[10px] font-bold text-gray-700 dark:text-gray-300"><?= date('M j, Y H:i', strtotime($s['created_at'])) ?></p>
                    </div>
                    <div class="flex gap-2">
                        <?php if($s['type'] === 'text'): ?>
                            <button onclick="viewText(<?= $s['id'] ?>)" class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-brand-500 hover:text-white transition-all flex items-center justify-center">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        <?php else: ?>
                            <a href="../<?= htmlspecialchars($s['file_path']) ?>" download class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-brand-500 hover:text-white transition-all flex items-center justify-center">
                                <i class="fa-solid fa-download text-xs"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Upload Modal (File) -->
<div id="uploadModal" class="fixed inset-0 bg-black/60 backdrop-blur-md z-[100] hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-[3rem] shadow-2xl overflow-hidden animate-zoom-in">
        <div class="p-8 border-b border-gray-100 dark:border-white/5 flex justify-between items-center bg-gray-50/20 dark:bg-white/[0.01]">
            <div>
                <h3 class="text-xl font-bold dark:text-white">File Submission</h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Upload PDF, Word, or Excel documents</p>
            </div>
            <button onclick="closeUploadModal()" class="w-10 h-10 rounded-full hover:bg-gray-100 dark:hover:bg-white/10 flex items-center justify-center transition-all">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="uploadForm" class="p-8 space-y-6">
            <div class="space-y-2">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Target Class</label>
                <select name="class_id" required class="w-full px-5 py-4 bg-gray-50 dark:bg-white/5 border-transparent rounded-2xl text-sm font-bold outline-none focus:bg-white transition-all appearance-none cursor-pointer">
                    <option value="">Select a Class...</option>
                    <?php foreach($assigned_classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="space-y-2">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Select Document</label>
                <div class="relative group">
                    <input type="file" name="submission_file" class="hidden" id="file_input" onchange="updateFileName(this)" accept=".pdf,.doc,.docx,.xls,.xlsx">
                    <label for="file_input" class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-gray-100 dark:border-white/10 rounded-[2rem] cursor-pointer hover:border-brand-500/50 hover:bg-brand-50/10 transition-all active:scale-[0.98]">
                        <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-200 group-hover:text-brand-500 mb-3 transition-colors"></i>
                        <span id="file_name_display" class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Click to browse or drop file</span>
                        <span class="text-[9px] text-gray-400 mt-2 opacity-50">PDF, Word, or Excel only (Max 10MB)</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="w-full py-5 bg-brand-500 text-white rounded-[1.75rem] font-bold shadow-lg shadow-brand-500/20 transition-all active:scale-95 flex items-center justify-center gap-3">
                <i class="fa-solid fa-upload"></i> <span id="uploadBtnText">Submit to Admin</span>
            </button>
        </form>
    </div>
</div>

<!-- Text Modal (Editor) -->
<div id="textModal" class="fixed inset-0 bg-black/60 backdrop-blur-md z-[100] hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-2xl rounded-[3rem] shadow-2xl overflow-hidden animate-zoom-in">
        <div class="p-8 border-b border-gray-100 dark:border-white/5 flex justify-between items-center bg-gray-50/20 dark:bg-white/[0.01]">
            <div>
                <h3 class="text-xl font-bold dark:text-white">Text Submission</h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Write or paste your report content</p>
            </div>
            <button onclick="closeTextModal()" class="w-10 h-10 rounded-full hover:bg-gray-100 dark:hover:bg-white/10 flex items-center justify-center transition-all">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="textSubmitForm" class="p-8 space-y-6">
            <div class="space-y-2">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Target Class</label>
                <select id="text_class_id" required class="w-full px-5 py-4 bg-gray-50 dark:bg-white/5 border-transparent rounded-2xl text-sm font-bold outline-none focus:bg-white transition-all appearance-none cursor-pointer">
                    <option value="">Select a Class...</option>
                    <?php foreach($assigned_classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="space-y-2">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Submission Content (Up to 10k words)</label>
                <textarea id="text_content" required placeholder="Type your content here..." rows="12" class="w-full px-6 py-5 bg-gray-50 dark:bg-white/5 border-transparent rounded-[2rem] text-sm font-medium outline-none focus:bg-white transition-all resize-none"></textarea>
                <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest text-right px-2" id="charCount">0 characters</div>
            </div>

            <button type="submit" class="w-full py-5 bg-brand-500 text-white rounded-[1.75rem] font-bold shadow-lg shadow-brand-500/20 transition-all active:scale-95 flex items-center justify-center gap-3">
                <i class="fa-solid fa-paper-plane"></i> <span id="textBtnText">Send Submission</span>
            </button>
        </form>
    </div>
</div>

<!-- Preview Modal -->
<div id="previewModal" class="fixed inset-0 bg-black/60 backdrop-blur-md z-[110] hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-2xl rounded-[3rem] shadow-2xl overflow-hidden animate-zoom-in">
        <div class="p-8 border-b border-gray-100 dark:border-white/5 flex justify-between items-center">
            <h3 class="text-xl font-bold dark:text-white" id="pvTitle">Preview</h3>
            <button onclick="document.getElementById('previewModal').classList.add('hidden')" class="w-10 h-10 rounded-full hover:bg-gray-100 transition-all">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-8 max-h-[60vh] overflow-y-auto">
            <pre id="pvContent" class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap font-sans"></pre>
        </div>
    </div>
</div>

<script>
    const csrfToken = '<?= AuthMiddleware::generateCSRFToken() ?>';

    function openUploadModal() { document.getElementById('uploadModal').classList.remove('hidden'); }
    function closeUploadModal() { document.getElementById('uploadModal').classList.add('hidden'); }
    function openTextModal() { document.getElementById('textModal').classList.remove('hidden'); }
    function closeTextModal() { document.getElementById('textModal').classList.add('hidden'); }

    function updateFileName(input) {
        document.getElementById('file_name_display').innerText = input.files[0] ? input.files[0].name : 'Click to browse or drop file';
    }

    document.getElementById('text_content').oninput = function() {
        document.getElementById('charCount').innerText = this.value.length + " characters";
    };

    // File Submission
    document.getElementById('uploadForm').onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'add_file');
        formData.append('csrf_token', csrfToken);
        
        const btn = document.getElementById('uploadBtnText');
        const originalText = btn.innerText;
        btn.innerText = 'Uploading...';
        
        fetch('../api/manage_submissions.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.success) location.reload();
            else alert(res.message);
        }).finally(() => btn.innerText = originalText);
    };

    // Text Submission
    document.getElementById('textSubmitForm').onsubmit = function(e) {
        e.preventDefault();
        const data = {
            action: 'add_text',
            class_id: document.getElementById('text_class_id').value,
            content: document.getElementById('text_content').value,
            csrf_token: csrfToken
        };
        
        const btn = document.getElementById('textBtnText');
        const originalText = btn.innerText;
        btn.innerText = 'Sending...';

        fetch('../api/manage_submissions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) location.reload();
            else alert(res.message);
        }).finally(() => btn.innerText = originalText);
    };

    function viewText(id) {
        fetch('../api/manage_submissions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({ action: 'get_submission', id: id, csrf_token: csrfToken })
        }).then(res => res.json()).then(res => {
            if (res.success) {
                document.getElementById('pvTitle').innerText = res.data.file_name;
                document.getElementById('pvContent').innerText = res.data.content;
                document.getElementById('previewModal').classList.remove('hidden');
            }
        });
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
