<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$user = getCurrentUser();
$department = $_SESSION['department'] ?? 'admin';
$role = $_SESSION['role'] ?? 'staff';
$is_manager = isManager();
$is_admin = isAdmin();

// Get statistics based on department
$stats = [];

try {
    // Common stats
    $stats['projects'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status != 'completed'")->fetchColumn() ?? 0;
    $stats['materials'] = $pdo->query("SELECT COUNT(*) FROM materials WHERE status = 'active'")->fetchColumn() ?? 0;
    
    // Department specific stats
    if ($department === 'procurement' || $is_admin) {
        $stats['purchase_requests'] = $pdo->query("SELECT COUNT(*) FROM purchase_requests WHERE status IN ('pending', 'approved')")->fetchColumn() ?? 0;
        $stats['purchase_orders'] = $pdo->query("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('draft', 'sent', 'confirmed')")->fetchColumn() ?? 0;
        $stats['quotations'] = $pdo->query("SELECT COUNT(*) FROM quotations WHERE status = 'received'")->fetchColumn() ?? 0;
    }
    
    if ($department === 'engineering' || $is_admin) {
        $stats['ongoing_projects'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'ongoing'")->fetchColumn() ?? 0;
        $stats['completed_projects'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'completed'")->fetchColumn() ?? 0;
    }
    
    if ($department === 'accounting' || $is_admin) {
        $stats['pending_invoices'] = $pdo->query("SELECT COUNT(*) FROM invoices WHERE status IN ('sent', 'partial')")->fetchColumn() ?? 0;
        $stats['total_receivables'] = $pdo->query("SELECT COALESCE(SUM(amount - paid_amount), 0) FROM invoices WHERE status IN ('sent', 'partial')")->fetchColumn() ?? 0;
    }
    
    if ($department === 'warehouse' || $is_admin) {
        $stats['total_items'] = $pdo->query("SELECT COUNT(*) FROM materials WHERE status = 'active'")->fetchColumn() ?? 0;
        $stats['low_stock'] = $pdo->query("SELECT COUNT(*) FROM materials WHERE current_stock <= min_stock AND status = 'active'")->fetchColumn() ?? 0;
        $stats['total_value'] = $pdo->query("SELECT COALESCE(SUM(current_stock * cost_per_unit), 0) FROM materials WHERE status = 'active'")->fetchColumn() ?? 0;
    }
    
    // Recent activity
    $recent_activity = $pdo->query("
        SELECT al.*, u.full_name 
        FROM activity_log al 
        LEFT JOIN users u ON al.user_id = u.id 
        ORDER BY al.created_at DESC 
        LIMIT 10
    ")->fetchAll();
    
} catch(PDOException $e) {
    $stats = [];
    $recent_activity = [];
}

// Include header
$page_title = 'Dashboard - ' . APP_NAME;
include 'includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
    <div class="dept-badge" style="background:rgba(255,255,255,0.15);padding:0.5rem 1.2rem;border-radius:30px;font-size:0.85rem;">
        <i class="fas <?php echo getDepartmentIcon($department); ?>"></i>
        <?php echo getDepartmentName($department); ?>
        <?php if ($is_manager): ?>
            <span style="background: #f59e0b; color: #0f172a; padding: 2px 8px; border-radius: 10px; font-size: 0.65rem; margin-left: 6px;">MANAGER</span>
        <?php endif; ?>
    </div>
</div>

<!-- Welcome Message -->
<div class="card" style="background:linear-gradient(135deg, #1e2a3a, #0f172a);color:white;border:none;">
    <h2 style="color:white;margin:0;">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?>!</h2>
    <p style="color:#94a3b8;margin-top:0.3rem;">Here's what's happening with your projects today.</p>
</div>

<!-- Quick Actions -->
<div class="quick-actions" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:2rem;">
    <?php if ($department === 'procurement' || $is_admin): ?>
    <a href="<?php echo APP_URL; ?>modules/procurement/purchase_requests.php?action=add" class="quick-action" style="background:white;border-radius:12px;padding:1.2rem;text-align:center;text-decoration:none;color:#1a1a2e;box-shadow:0 2px 8px rgba(0,0,0,0.08);transition:all 0.2s;">
        <i class="fas fa-file-invoice" style="color:#4e73df;font-size:1.8rem;display:block;margin-bottom:0.5rem;"></i>
        <span style="font-size:0.9rem;font-weight:500;">New Purchase Request</span>
    </a>
    <a href="<?php echo APP_URL; ?>modules/procurement/purchase_orders.php?action=add" class="quick-action" style="background:white;border-radius:12px;padding:1.2rem;text-align:center;text-decoration:none;color:#1a1a2e;box-shadow:0 2px 8px rgba(0,0,0,0.08);transition:all 0.2s;">
        <i class="fas fa-shopping-cart" style="color:#1cc88a;font-size:1.8rem;display:block;margin-bottom:0.5rem;"></i>
        <span style="font-size:0.9rem;font-weight:500;">New Purchase Order</span>
    </a>
    <?php endif; ?>
    
    <?php if ($department === 'engineering' || $is_admin): ?>
    <a href="<?php echo APP_URL; ?>modules/engineering/projects.php?action=add" class="quick-action" style="background:white;border-radius:12px;padding:1.2rem;text-align:center;text-decoration:none;color:#1a1a2e;box-shadow:0 2px 8px rgba(0,0,0,0.08);transition:all 0.2s;">
        <i class="fas fa-building" style="color:#4e73df;font-size:1.8rem;display:block;margin-bottom:0.5rem;"></i>
        <span style="font-size:0.9rem;font-weight:500;">New Project</span>
    </a>
    <?php endif; ?>
    
    <?php if ($department === 'accounting' || $is_admin): ?>
    <a href="<?php echo APP_URL; ?>modules/accounting/invoices.php?action=add" class="quick-action" style="background:white;border-radius:12px;padding:1.2rem;text-align:center;text-decoration:none;color:#1a1a2e;box-shadow:0 2px 8px rgba(0,0,0,0.08);transition:all 0.2s;">
        <i class="fas fa-file-invoice-dollar" style="color:#1cc88a;font-size:1.8rem;display:block;margin-bottom:0.5rem;"></i>
        <span style="font-size:0.9rem;font-weight:500;">New Invoice</span>
    </a>
    <?php endif; ?>
    
    <?php if ($department === 'warehouse' || $is_admin): ?>
    <a href="<?php echo APP_URL; ?>modules/warehouse/stock.php?action=add" class="quick-action" style="background:white;border-radius:12px;padding:1.2rem;text-align:center;text-decoration:none;color:#1a1a2e;box-shadow:0 2px 8px rgba(0,0,0,0.08);transition:all 0.2s;">
        <i class="fas fa-warehouse" style="color:#36b9cc;font-size:1.8rem;display:block;margin-bottom:0.5rem;"></i>
        <span style="font-size:0.9rem;font-weight:500;">Receive Stock</span>
    </a>
    <?php endif; ?>
</div>

<!-- Statistics -->
<div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1.5rem;margin-bottom:2rem;">
    <?php if ($department === 'procurement' || $is_admin): ?>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #4e73df;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-file-invoice" style="color:#4e73df;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['purchase_requests'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Pending Purchase Requests</div>
    </div>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #1cc88a;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-shopping-cart" style="color:#1cc88a;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['purchase_orders'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Active Purchase Orders</div>
    </div>
    <?php endif; ?>
    
    <?php if ($department === 'engineering' || $is_admin): ?>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #f6c23e;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-play-circle" style="color:#f6c23e;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['ongoing_projects'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Ongoing Projects</div>
    </div>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #1cc88a;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-check-circle" style="color:#1cc88a;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['completed_projects'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Completed Projects</div>
    </div>
    <?php endif; ?>
    
    <?php if ($department === 'accounting' || $is_admin): ?>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #f6c23e;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-file-invoice-dollar" style="color:#f6c23e;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['pending_invoices'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Pending Invoices</div>
    </div>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #e74a3b;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-money-bill-wave" style="color:#e74a3b;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;">₱<?php echo number_format($stats['total_receivables'] ?? 0, 2); ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Total Receivables</div>
    </div>
    <?php endif; ?>
    
    <?php if ($department === 'warehouse' || $is_admin): ?>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #36b9cc;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-boxes" style="color:#36b9cc;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['total_items'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Total Items in Stock</div>
    </div>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #e74a3b;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-exclamation-triangle" style="color:#e74a3b;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['low_stock'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Low Stock Items</div>
    </div>
    <?php endif; ?>
    
    <!-- Common stats -->
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #4e73df;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-project-diagram" style="color:#4e73df;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['projects'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Active Projects</div>
    </div>
    <div class="stat-card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid #36b9cc;">
        <div class="stat-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-cubes" style="color:#36b9cc;"></i></div>
        <div class="stat-value" style="font-size:1.8rem;font-weight:700;color:#1a1a2e;"><?php echo $stats['materials'] ?? 0; ?></div>
        <div class="stat-label" style="color:#64748b;font-size:0.9rem;">Materials Catalog</div>
    </div>
</div>

<!-- Recent Activity -->
<div class="card" style="background:white;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
    <h3><i class="fas fa-clock"></i> Recent Activity</h3>
    <?php if (empty($recent_activity)): ?>
        <p style="color: #94a3b8; text-align: center; padding: 1rem;">No recent activity</p>
    <?php else: ?>
        <?php foreach ($recent_activity as $activity): ?>
        <div style="padding:0.8rem 0;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
            <div>
                <span style="font-weight:600;color:#1a1a2e;"><?php echo htmlspecialchars($activity['action']); ?></span>
                <span style="color:#64748b;"> - <?php echo htmlspecialchars($activity['module']); ?></span>
                <?php if ($activity['details']): ?>
                    <div style="font-size:0.85rem;color:#64748b;"><?php echo htmlspecialchars($activity['details']); ?></div>
                <?php endif; ?>
            </div>
            <div style="color:#94a3b8;font-size:0.85rem;">
                <?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?>
                <span style="margin:0 4px;">•</span>
                <?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>