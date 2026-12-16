<?php
// Shared Bottom Navigation Bar for all WatchHam WebApp pages
// Expects $user_id (or $chat_id) and optional $active_nav ('mine', 'rigs', 'squad', 'vault', 'miner')
$nav_uid = htmlspecialchars((string)($user_id ?? $chat_id ?? '0'));
$active_nav = $active_nav ?? '';
?>
<nav class="mine-bottom-nav">
    <a href="index.php?user_id=<?php echo $nav_uid; ?>" class="mine-bnav-item <?php echo $active_nav === 'mine' ? 'active' : ''; ?>">
        <i class="fas fa-microchip"></i>
        <span>Mine</span>
    </a>
    <a href="job1.php?user_id=<?php echo $nav_uid; ?>" class="mine-bnav-item <?php echo $active_nav === 'rigs' ? 'active' : ''; ?>">
        <i class="fas fa-server"></i>
        <span>Rigs</span>
    </a>
    <a href="refer.php?user_id=<?php echo $nav_uid; ?>" class="mine-bnav-fab <?php echo $active_nav === 'squad' ? 'active' : ''; ?>">
        <div class="mine-bnav-fab-btn"><i class="fas fa-bolt"></i></div>
        <div class="mine-bnav-fab-label">Squad</div>
    </a>
    <a href="withdraw.php?user_id=<?php echo $nav_uid; ?>" class="mine-bnav-item <?php echo $active_nav === 'vault' ? 'active' : ''; ?>">
        <i class="fas fa-wallet"></i>
        <span>Vault</span>
    </a>
    <a href="profile.php?user_id=<?php echo $nav_uid; ?>" class="mine-bnav-item <?php echo $active_nav === 'miner' ? 'active' : ''; ?>">
        <i class="fas fa-user-astronaut"></i>
        <span>Miner</span>
    </a>
</nav>
