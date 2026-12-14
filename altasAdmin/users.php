<?php
require_once 'admin_init.php';

// --- Logic: Toggle Block ---
if (isset($_GET['action']) && $_GET['action'] === 'toggle_block' && isset($_GET['id'])) {
    require_once __DIR__ . '/../db.php'; 
    $user_id_to_toggle = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($user_id_to_toggle && isset($conn)) {
        $stmt = $conn->prepare("UPDATE users SET is_blocked = NOT is_blocked WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $user_id_to_toggle);
            if ($stmt->execute()) {
                $_SESSION['message'] = "<div class='alert alert-success'>User status updated!</div>";
            } else {
                $_SESSION['message'] = "<div class='alert alert-danger'>Update failed.</div>";
            }
            $stmt->close();
        }
        $conn->close();
        header("Location: users.php");
        exit;
    }
}

// --- Logic: Delete User ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    require_once __DIR__ . '/../db.php'; 
    $user_id_to_delete = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($user_id_to_delete && isset($conn)) {
        $stmt = $conn->prepare("SELECT chat_id FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $user_id_to_delete);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $chat_id = $user['chat_id'];
                $stmt->close();
                $conn->begin_transaction();
                try {
                    $conn->query("DELETE FROM ad_logs WHERE chat_id = '$chat_id'");
                    $conn->query("DELETE FROM completed_tasks WHERE user_id = '$chat_id'");
                    $conn->query("DELETE FROM job1_ads_completed WHERE chat_id = '$chat_id'");
                    $conn->query("DELETE FROM users WHERE id = $user_id_to_delete");
                    $conn->commit();
                    $_SESSION['message'] = "<div class='alert alert-success'>Node purged successfully!</div>";
                } catch (Exception $e) {
                    $conn->rollback();
                    $_SESSION['message'] = "<div class='alert alert-danger'>Purge failed.</div>";
                }
            }
        }
        $conn->close();
        header("Location: users.php");
        exit;
    }
}

require_once 'includes/header.php';
 $conn = $conn_header;

// Search Logic
 $search_query = "";
 $where_clause = "WHERE 1";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    $search_query = $search_term;
    $escaped = $conn->real_escape_string($search_term);
    $where_clause = "WHERE `first_name` LIKE '%$escaped%' OR `username` LIKE '%$escaped%' OR `chat_id` = '$escaped'";
}
 $users = $conn->query("SELECT * FROM users $where_clause ORDER BY id DESC");
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        /* --- Dark Theme Palette --- */
        --bg-body: #0f172a;
        --bg-card: #1e293b;
        --bg-header: #1e293b;
        
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
        
        --primary: #6366f1;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .users-page-container {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 20px;
    }

    /* Left side container for Title + Back Button */
    .header-left {
        display: flex;
        align-items: center;
        gap: 0; /* handled by margin on button */
    }

    .page-title {
        font-size: 24px;
        font-weight: 700;
        color: var(--text-main);
        margin: 0;
    }

    /* --- Back Button Styling --- */
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: var(--text-muted);
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid var(--border);
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s;
        margin-right: 20px; /* Space from title */
        white-space: nowrap;
    }
    .btn-back:hover {
        color: var(--text-main);
        background: rgba(99, 102, 241, 0.1);
        border-color: var(--primary);
        transform: translateX(-3px); /* Slight move left animation */
    }

    /* --- Alerts --- */
    .alert {
        padding: 12px 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .alert-success { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
    .alert-danger { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }

    /* --- Search Bar --- */
    .search-container {
        width: 100%;
        max-width: 400px;
    }
    .search-box {
        display: flex;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 12px;
        overflow: hidden;
        transition: 0.3s;
    }
    .search-box:focus-within {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }
    .search-box input {
        flex: 1;
        background: transparent;
        border: none;
        padding: 12px 16px;
        color: var(--text-main);
        font-family: inherit;
        outline: none;
    }
    .search-box button {
        background: var(--primary);
        color: #fff;
        border: none;
        padding: 0 20px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
    }
    .search-box button:hover { background: #4f46e5; }

    /* --- Table Container --- */
    .table-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    .table-responsive {
        overflow-x: auto; /* Allows horizontal scroll if content is too wide */
        max-height: 75vh;
    }

    .custom-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        min-width: 800px; /* Ensure table doesn't get too squashed on small screens */
    }
    
    .custom-table thead {
        background: #253146;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .custom-table th {
        text-align: left;
        padding: 16px 20px;
        font-weight: 600;
        color: var(--text-muted);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border);
    }
    
    /* Specific Column Widths */
    .col-node { width: 30%; }
    .col-id { width: 20%; }
    .col-balance { width: 15%; }
    .col-actions { width: 35%; /* More space for buttons */ }

    .custom-table td {
        padding: 14px 20px;
        border-bottom: 1px solid var(--border);
        color: var(--text-main);
        vertical-align: middle;
    }
    .custom-table tr:last-child td { border-bottom: none; }
    .custom-table tr:hover td { background: rgba(255,255,255,0.02); }

    /* User Info Cell */
    .user-info { display: flex; align-items: center; gap: 12px; }
    .user-avatar {
        width: 36px; height: 36px; border-radius: 50%;
        object-fit: cover; border: 2px solid var(--border);
    }
    .user-details div:first-child { font-weight: 600; color: var(--text-main); font-size: 14px; }
    .user-details div:last-child { font-size: 12px; color: var(--text-muted); }

    /* --- Action Buttons Group --- */
    .action-group {
        display: flex;
        gap: 6px; /* Tighter gap */
        align-items: center;
        flex-wrap: nowrap; /* Force to stay on one line on desktop */
        white-space: nowrap;
    }

    .btn-action {
        padding: 5px 10px; /* Smaller padding */
        border-radius: 6px;
        font-size: 11px; /* Smaller font */
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: 0.2s;
        cursor: pointer;
        border: 1px solid transparent;
        white-space: nowrap; /* Prevent text wrapping inside button */
        line-height: 1.2;
    }

    /* Button Colors */
    .btn-edit { background: rgba(99, 102, 241, 0.15); color: #818cf8; border-color: rgba(99, 102, 241, 0.2); }
    .btn-edit:hover { background: rgba(99, 102, 241, 0.25); color: #fff; }

    .btn-history { background: rgba(16, 185, 129, 0.1); color: #34d399; border-color: rgba(16, 185, 129, 0.2); }
    .btn-history:hover { background: rgba(16, 185, 129, 0.2); }

    .btn-block { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border-color: rgba(245, 158, 11, 0.2); }
    .btn-block:hover { background: rgba(245, 158, 11, 0.2); }

    .btn-delete { background: rgba(239, 68, 68, 0.1); color: #f87171; border-color: rgba(239, 68, 68, 0.2); }
    .btn-delete:hover { background: rgba(239, 68, 68, 0.2); }

    /* --- Modal Styling (Dark) --- */
    .modal {
        display: none; position: fixed; z-index: 2000; inset: 0;
        background: rgba(0, 0, 0, 0.7);
        backdrop-filter: blur(5px);
        align-items: center; justify-content: center;
    }
    .modal-content {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        width: 90%; max-width: 400px;
        padding: 24px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        animation: fadeIn 0.2s ease-out;
    }
    @keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
    
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .modal-title { font-size: 18px; font-weight: 600; color: var(--text-main); }
    .close-modal { background: none; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer; }
    
    .form-group { margin-bottom: 16px; }
    .form-label { display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 13px; font-weight: 500; }
    .form-control {
        width: 100%; padding: 12px; border-radius: 8px;
        background: #0f172a; border: 1px solid var(--border);
        color: #fff; font-size: 14px;
    }
    .form-control:focus { outline: none; border-color: var(--primary); }

    .radio-group { display: flex; gap: 10px; margin-bottom: 20px; }
    .radio-option { flex: 1; position: relative; }
    .radio-option input { position: absolute; opacity: 0; }
    .radio-pill {
        display: block; text-align: center; padding: 10px;
        border-radius: 8px; border: 1px solid var(--border);
        background: rgba(255,255,255,0.02); color: var(--text-muted);
        cursor: pointer; transition: 0.2s; font-size: 13px; font-weight: 500;
    }
    .radio-option input:checked + .radio-pill.add { background: rgba(16, 185, 129, 0.15); color: var(--success); border-color: var(--success); }
    .radio-option input:checked + .radio-pill.deduct { background: rgba(239, 68, 68, 0.15); color: var(--danger); border-color: var(--danger); }

    .btn-submit {
        width: 100%; padding: 12px; border-radius: 8px;
        background: var(--primary); color: #fff; border: none;
        font-weight: 600; cursor: pointer; transition: 0.2s;
    }
    .btn-submit:hover { background: #4f46e5; }

    /* --- Mobile Responsive --- */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .search-container { max-width: 100%; width: 100%; }
        
        /* Convert table to cards */
        .custom-table thead { display: none; }
        .custom-table, .custom-table tbody, .custom-table tr, .custom-table td {
            display: block;
            width: 100%;
        }
        .custom-table tr {
            margin-bottom: 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 15px;
            background: rgba(255,255,255,0.01);
        }
        .custom-table td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: none;
            padding: 8px 0;
            text-align: right;
        }
        .custom-table td::before {
            content: attr(data-label);
            color: var(--text-muted);
            font-size: 12px;
            margin-right: 15px;
            font-weight: 600;
        }
        
        /* Stack buttons vertically in mobile card view for better touch targets */
        .action-group {
            flex-wrap: wrap;
            flex-direction: column;
            width: 100%;
            margin-top: 10px;
            gap: 8px;
        }
        .btn-action {
            width: 100%;
            justify-content: center;
            padding: 10px;
            font-size: 12px;
        }
        .user-info { width: 100%; margin-bottom: 10px; }
        
        .btn-back {
            margin-bottom: 10px;
        }
    }
</style>

<div class="users-page-container">
    <div class="page-header">
        <div class="header-left">
            <!-- NEW BACK BUTTON -->
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            
            <h2 class="page-title">Identity Nodes</h2>
        </div>
        
        <div class="search-container">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Search node..." value="<?= htmlspecialchars($search_query) ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])) { echo $_SESSION['message']; unset($_SESSION['message']); } ?>

    <div class="table-card">
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th class="col-node">User Node</th>
                        <th class="col-id">Chat ID</th>
                        <th class="col-balance">Balance</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && $users->num_rows > 0): ?>
                        <?php while($user = $users->fetch_assoc()): ?>
                        <tr id="user-row-<?= $user['id'] ?>">
                            <td data-label="User Node">
                                <div class="user-info">
                                    <img src="<?= htmlspecialchars($user['profile_photo_url'] ?? 'https://ui-avatars.com/api/?name='.$user['first_name'].'&background=random') ?>" class="user-avatar" alt="Avatar">
                                    <div class="user-details">
                                        <div><?= htmlspecialchars($user['first_name']) ?></div>
                                        <div>@<?= htmlspecialchars($user['username'] ?? 'unknown') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Chat ID">
                                <code style="color:var(--text-muted); font-size:12px;"><?= $user['chat_id'] ?></code>
                            </td>
                            <!-- SHIB Removed -->
                            <td data-label="Balance" style="color: var(--success); font-weight: 600;">
                                <?= number_format($user['total_balance'], 2) ?>
                            </td>
                            <!-- Status Removed -->
                            <td data-label="Actions">
                                <div class="action-group">
                                    <!-- Edit Balance -->
                                    <button class="btn-action btn-edit balance-edit-btn" data-userid="<?= $user['id'] ?>" data-username="<?= htmlspecialchars($user['first_name']) ?>">
                                        <i class="fas fa-pen"></i> Edit
                                    </button>

                                    <!-- Task History -->
                                    <a href="task_history.php?user_id=<?= $user['chat_id'] ?>&from=users" class="btn-action btn-history">
                                        <i class="fas fa-history"></i> Task History
                                    </a>

                                    <!-- Block User -->
                                    <a href="users.php?action=toggle_block&id=<?= $user['id'] ?>" class="btn-action btn-block">
                                        <i class="fas fa-<?= $user['is_blocked'] ? 'unlock' : 'ban' ?>"></i> <?= $user['is_blocked'] ? 'Unblock' : 'Block' ?>
                                    </a>

                                    <!-- Delete User -->
                                    <a href="users.php?action=delete&id=<?= $user['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Are you sure you want to delete this user permanently?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center; padding:40px; color:var(--text-muted);">No active nodes found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Balance Modal -->
<div id="balanceModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Adjust Liquidity</h3>
            <button class="close-modal" type="button"><i class="fas fa-times"></i></button>
        </div>
        <form id="balanceUpdateForm">
            <input type="hidden" name="user_id" id="modalUserId">
            <input type="hidden" name="action_type" id="modalActionType" value="add">

            <div class="form-group">
                <label class="form-label">User</label>
                <input type="text" class="form-control" id="modalUserNameDisplay" disabled>
            </div>

            <div class="form-group">
                <label class="form-label">Amount</label>
                <input type="number" name="amount" step="0.01" min="0" required class="form-control" id="modalAmountInput" placeholder="0.00">
            </div>

            <label class="form-label">Operation Type</label>
            <div class="radio-group">
                <label class="radio-option">
                    <input type="radio" name="action_type" value="add" checked onchange="document.getElementById('modalActionType').value='add'">
                    <span class="radio-pill add">Add Balance</span>
                </label>
                <label class="radio-option">
                    <input type="radio" name="action_type" value="deduct" onchange="document.getElementById('modalActionType').value='deduct'">
                    <span class="radio-pill deduct">Deduct Balance</span>
                </label>
            </div>

            <button type="submit" class="btn-submit">Confirm Transaction</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('balanceModal');
    const balanceForm = document.getElementById('balanceUpdateForm');
    
    // Modal Styling (Quick inline)
    modal.style.display = 'none';
    modal.style.position = 'fixed';
    modal.style.zIndex = '2000';
    modal.style.inset = '0';
    modal.style.background = 'rgba(0, 0, 0, 0.7)';
    modal.style.alignItems = 'center';
    modal.style.justifyContent = 'center';
    modal.style.backdropFilter = 'blur(5px)';

    const modalContent = modal.querySelector('.modal-content');
    modalContent.style.background = '#1e293b';
    modalContent.style.border = '1px solid rgba(255,255,255,0.08)';
    modalContent.style.borderRadius = '16px';
    modalContent.style.width = '90%';
    modalContent.style.maxWidth = '400px';
    modalContent.style.padding = '24px';

    // Open Modal
    document.querySelectorAll('.balance-edit-btn').forEach(btn => {
        btn.onclick = (e) => {
            e.preventDefault();
            const userId = btn.dataset.userid;
            const username = btn.dataset.username;
            
            document.getElementById('modalUserId').value = userId;
            document.getElementById('modalUserNameDisplay').value = username + ' (ID: ' + userId + ')';
            document.getElementById('modalAmountInput').value = '';
            document.querySelector('input[name="action_type"][value="add"]').checked = true;
            
            modal.style.display = 'flex';
        }
    });

    // Close Modal
    document.querySelector('.close-modal').onclick = () => modal.style.display = 'none';
    window.onclick = (e) => { if (e.target == modal) modal.style.display = 'none'; };

    // Submit Balance
    balanceForm.onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('update_balance.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                location.reload();
            } else {
                alert(data.message || "Error updating balance");
            }
        })
        .catch(err => alert("Connection error"));
    }
});
</script>