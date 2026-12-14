<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
$conn = $conn_header;

// ============================================================
// Form Submit — শুধু ছবি upload করে, বাকি কাজ AJAX করবে
// ============================================================
$broadcast_data = null;
$status_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['broadcast_to_all'])) {
    $caption = trim($_POST['message'] ?? '');

    if (empty($caption)) {
        $status_message = '<div class="alert alert-danger"><i class="fas fa-circle-exclamation"></i> মেসেজ খালি রাখা যাবে না।</div>';
    } elseif (!isset($_FILES['photo_file']) || $_FILES['photo_file']['error'] !== UPLOAD_ERR_OK) {
        $status_message = '<div class="alert alert-danger"><i class="fas fa-triangle-exclamation"></i> ছবি আপলোড হয়নি।</div>';
    } elseif (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) {
        $status_message = '<div class="alert alert-danger">BOT_TOKEN সেট নেই।</div>';
    } else {
        $target_dir = __DIR__ . '/uploads/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0775, true);
        $fname  = uniqid('bcast_', true) . '_' . basename($_FILES['photo_file']['name']);
        $fpath  = $target_dir . $fname;

        if (!move_uploaded_file($_FILES['photo_file']['tmp_name'], $fpath)) {
            $status_message = '<div class="alert alert-danger">ফাইল সার্ভারে save হয়নি। Uploads ফোল্ডার permission চেক করো।</div>';
        } else {
            // Total active users count
            $total = (int)$conn->query("SELECT COUNT(*) AS t FROM users")->fetch_assoc()['t'];

            if ($total === 0) {
                @unlink($fpath);
                $status_message = '<div class="alert alert-warning">কোনো active ব্যবহারকারী নেই।</div>';
            } else {
                // AJAX-এর জন্য data pass করো
                $broadcast_data = [
                    'photo_path' => $fpath,
                    'caption'    => $caption,
                    'total'      => $total,
                ];
            }
        }
    }
}
?>

<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
:root {
    --bg-body:#0f172a; --bg-card:#1e293b; --bg-input:#0f172a;
    --text-main:#f1f5f9; --text-muted:#94a3b8;
    --primary:#6366f1; --primary-hover:#4f46e5; --primary-glow:rgba(99,102,241,0.15);
    --success-c:#10b981; --danger-c:#ef4444; --warning-c:#f59e0b;
    --border:rgba(255,255,255,0.08); --radius:16px;
}
*{box-sizing:border-box;}
.bc-wrap{padding:20px;max-width:900px;margin:0 auto;}
.page-header{display:flex;align-items:center;margin-bottom:30px;gap:20px;flex-wrap:wrap;}
.page-title{font-size:24px;font-weight:700;color:var(--text-main);margin:0;}
.btn-back{display:inline-flex;align-items:center;gap:8px;text-decoration:none;color:var(--text-muted);background:rgba(255,255,255,0.03);border:1px solid var(--border);padding:8px 16px;border-radius:8px;font-size:13px;font-weight:600;transition:all .2s;}
.btn-back:hover{color:var(--text-main);background:var(--primary-glow);border-color:var(--primary);transform:translateX(-3px);}
.alert{padding:12px 20px;border-radius:12px;margin-bottom:24px;font-size:14px;font-weight:500;display:flex;align-items:center;gap:10px;}
.alert-success{background:rgba(16,185,129,.1);color:#34d399;border:1px solid rgba(16,185,129,.2);}
.alert-danger{background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.2);}
.alert-warning{background:rgba(245,158,11,.1);color:#fbbf24;border:1px solid rgba(245,158,11,.2);}
.card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:30px;box-shadow:0 4px 6px -1px rgba(0,0,0,.3);margin-bottom:30px;}
.panel-hd{font-size:18px;font-weight:600;color:var(--text-main);margin-bottom:24px;border-bottom:1px solid var(--border);padding-bottom:20px;display:flex;align-items:center;gap:12px;}
.panel-hd i{color:var(--primary);}
.form-group{margin-bottom:25px;}
.form-label{display:block;margin-bottom:10px;color:var(--text-muted);font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;}
.form-control{width:100%;background:var(--bg-input);border:1px solid var(--border);color:#fff;padding:14px 16px;border-radius:8px;font-family:inherit;font-size:15px;outline:none;transition:.2s;resize:vertical;min-height:120px;}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px var(--primary-glow);}
.file-drop{position:relative;width:100%;border:2px dashed var(--border);border-radius:8px;padding:40px 20px;text-align:center;cursor:pointer;transition:.3s;}
.file-drop:hover,.file-drop.drag{border-color:var(--primary);background:var(--primary-glow);}
.file-drop input{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.drop-icon{font-size:32px;color:var(--text-muted);margin-bottom:12px;transition:.3s;}
.file-drop:hover .drop-icon{color:var(--primary);transform:translateY(-4px);}
.drop-label{color:var(--text-main);font-weight:500;font-size:14px;}
.img-preview{margin-top:18px;display:none;justify-content:center;}
.img-preview img{max-width:100%;max-height:260px;border-radius:8px;border:1px solid var(--border);}
.btn-submit{width:100%;padding:16px;background:var(--primary);color:#fff;border:none;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;transition:.2s;display:flex;align-items:center;justify-content:center;gap:10px;margin-top:20px;}
.btn-submit:hover:not(:disabled){background:var(--primary-hover);transform:translateY(-2px);}
.btn-submit:disabled{opacity:.5;cursor:not-allowed;transform:none;}

/* Progress */
.prog-box{background:var(--bg-card);border:1px solid rgba(99,102,241,.35);border-radius:var(--radius);padding:32px;text-align:center;margin-bottom:30px;}
.prog-icon{font-size:52px;margin-bottom:14px;}
.prog-title{font-size:22px;font-weight:700;color:var(--text-main);margin-bottom:6px;}
.prog-sub{color:var(--text-muted);font-size:14px;margin-bottom:22px;min-height:20px;}
.bar-wrap{background:rgba(255,255,255,.05);border-radius:999px;height:10px;overflow:hidden;margin-bottom:22px;}
.bar-fill{height:100%;background:linear-gradient(90deg,var(--primary),#818cf8);border-radius:999px;transition:width .4s ease;}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.stat-item{background:rgba(255,255,255,.03);border:1px solid var(--border);border-radius:12px;padding:14px;}
.stat-num{font-size:24px;font-weight:700;color:var(--text-main);display:block;margin-bottom:4px;}
.stat-lbl{font-size:12px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.stat-item.s-success .stat-num{color:#34d399;}
.stat-item.s-failed  .stat-num{color:#f87171;}
.stat-item.s-total   .stat-num{color:#818cf8;}

/* Error log box */
.err-log{background:rgba(239,68,68,.07);border:1px solid rgba(239,68,68,.2);border-radius:10px;padding:14px;margin-top:14px;text-align:left;font-size:12px;color:#f87171;font-family:monospace;display:none;max-height:120px;overflow-y:auto;}

/* Spin */
@keyframes spin{to{transform:rotate(360deg)}}
.spinning{display:inline-block;animation:spin 1.2s linear infinite;}

@media(max-width:600px){.stats{grid-template-columns:repeat(2,1fr);}.stat-item.s-total{grid-column:span 2;}}
</style>

<div class="bc-wrap">
    <div class="page-header">
        <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
        <h1 class="page-title">Broadcast Hub</h1>
    </div>

    <?php if (!empty($status_message)) echo $status_message; ?>

    <?php if ($broadcast_data): ?>
    <!-- ===== PROGRESS PANEL ===== -->
    <div class="prog-box" id="progBox">
        <div class="prog-icon" id="progIcon"><span class="spinning">⚙️</span></div>
        <div class="prog-title" id="progTitle">Broadcast চলছে...</div>
        <div class="prog-sub"  id="progSub">শুরু হচ্ছে...</div>
        <div class="bar-wrap"><div class="bar-fill" id="barFill" style="width:0%"></div></div>
        <div class="stats">
            <div class="stat-item s-success"><span class="stat-num" id="numSuccess">0</span><span class="stat-lbl">✅ সফল</span></div>
            <div class="stat-item s-failed"> <span class="stat-num" id="numFailed">0</span> <span class="stat-lbl">❌ ব্যর্থ</span></div>
            <div class="stat-item s-total">  <span class="stat-num" id="numTotal"><?= $broadcast_data['total'] ?></span><span class="stat-lbl">👥 মোট</span></div>
        </div>
        <div class="err-log" id="errLog"></div>
    </div>

    <script>
    (function(){
        const TOTAL      = <?= $broadcast_data['total'] ?>;
        const PHOTO_PATH = <?= json_encode($broadcast_data['photo_path']) ?>;
        const CAPTION    = <?= json_encode($broadcast_data['caption']) ?>;
        const BATCH_URL  = '../broadcast_batch.php'; // altasAdmin/ থেকে root

        let totalSuccess = 0, totalFailed = 0, offset = 0;
        let running = true;

        const icon    = document.getElementById('progIcon');
        const title   = document.getElementById('progTitle');
        const sub     = document.getElementById('progSub');
        const bar     = document.getElementById('barFill');
        const ns      = document.getElementById('numSuccess');
        const nf      = document.getElementById('numFailed');
        const errLog  = document.getElementById('errLog');

        function updateUI(done) {
            const processed = totalSuccess + totalFailed;
            const pct = TOTAL > 0 ? Math.round(processed / TOTAL * 100) : 0;
            bar.style.width = pct + '%';
            ns.textContent = totalSuccess;
            nf.textContent = totalFailed;
            sub.textContent = processed + ' / ' + TOTAL + ' জন process হয়েছে (' + pct + '%)';

            if (done) {
                icon.innerHTML  = totalFailed === 0 ? '✅' : (totalSuccess === 0 ? '❌' : '⚠️');
                title.textContent = 'Broadcast সম্পন্ন!';
                sub.textContent   = 'সফল: ' + totalSuccess + ' | ব্যর্থ: ' + totalFailed + ' | মোট: ' + TOTAL;
                bar.style.width   = '100%';
            }
        }

        function logError(msgs) {
            if (!msgs || msgs.length === 0) return;
            errLog.style.display = 'block';
            msgs.forEach(m => {
                errLog.innerHTML += m + '<br>';
            });
            errLog.scrollTop = errLog.scrollHeight;
        }

        async function sendBatch() {
            if (!running) return;

            const fd = new FormData();
            fd.append('photo_path', PHOTO_PATH);
            fd.append('caption',    CAPTION);
            fd.append('offset',     offset);

            let data;
            try {
                const res = await fetch(BATCH_URL, {
                    method:  'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body:    fd,
                });
                data = await res.json();
            } catch(e) {
                // Network error — 3 সেকেন্ড পর retry
                sub.textContent = '⚠️ Network error, retry করছি...';
                setTimeout(sendBatch, 3000);
                return;
            }

            if (data.error) {
                icon.innerHTML  = '❌';
                title.textContent = 'Error!';
                sub.textContent   = data.error;
                logError([data.error]);
                running = false;
                return;
            }

            if (data.done) {
                updateUI(true);
                running = false;
                return;
            }

            totalSuccess += data.success || 0;
            totalFailed  += data.failed  || 0;
            offset        = data.next_offset;
            logError(data.errors);
            updateUI(false);

            // ছোট pause দিয়ে next batch
            setTimeout(sendBatch, 300);
        }

        // Start!
        sendBatch();

        // Page বন্ধের আগে warning
        window.addEventListener('beforeunload', function(e) {
            if (running) {
                e.preventDefault();
                e.returnValue = 'Broadcast এখনো চলছে! বন্ধ করলে অসম্পূর্ণ থাকবে।';
                return e.returnValue;
            }
        });
    })();
    </script>

    <?php else: ?>
    <!-- ===== FORM ===== -->
    <div class="card">
        <div class="panel-hd"><i class="fas fa-paper-plane"></i><h3>System Notification</h3></div>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label">Message (Caption)</label>
                <textarea name="message" class="form-control" placeholder="Broadcast message লিখো..." required></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Photo</label>
                <div class="file-drop" id="fileDrop">
                    <input type="file" name="photo_file" id="photoFile" accept="image/jpeg,image/png,image/gif" required>
                    <div class="drop-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                    <span class="drop-label" id="dropLabel">Click বা Drag করে ছবি upload করো</span>
                </div>
                <div class="img-preview" id="imgPrev"><img id="prevImg" src="" alt=""></div>
            </div>
            <button type="submit" name="broadcast_to_all" class="btn-submit">
                <i class="fas fa-satellite-dish"></i> Execute Broadcast
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
// File preview
const photoFile = document.getElementById('photoFile');
if (photoFile) {
    photoFile.addEventListener('change', function(){
        const label = document.getElementById('dropLabel');
        const prev  = document.getElementById('imgPrev');
        const img   = document.getElementById('prevImg');
        if (this.files[0]) {
            label.innerHTML = '<span style="color:var(--primary)"><i class="fas fa-check-circle"></i> ' + this.files[0].name + '</span>';
            const r = new FileReader();
            r.onload = e => { img.src = e.target.result; prev.style.display='flex'; };
            r.readAsDataURL(this.files[0]);
        }
    });
    // Drag visual
    const drop = document.getElementById('fileDrop');
    if (drop) {
        drop.addEventListener('dragover',  () => drop.classList.add('drag'));
        drop.addEventListener('dragleave', () => drop.classList.remove('drag'));
        drop.addEventListener('drop',      () => drop.classList.remove('drag'));
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>