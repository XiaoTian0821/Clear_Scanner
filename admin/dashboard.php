<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

$pdo = get_pdo();

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalDocs  = (int)$pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
$totalPdfs  = (int)$pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'converted'")->fetchColumn();
$totalPages = (int)$pdo->query('SELECT COUNT(*) FROM document_pages')->fetchColumn();

// Last 7 days scanning activity for Chart.js
$chartStmt = $pdo->query(
    "SELECT DATE(created_at) AS scan_date, COUNT(*) AS total
     FROM documents
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at)
     ORDER BY scan_date ASC"
);
$chartRows = $chartStmt->fetchAll();
$chartLabels = [];
$chartData   = [];
foreach ($chartRows as $r) {
    $chartLabels[] = date('M d', strtotime($r['scan_date']));
    $chartData[]   = (int)$r['total'];
}

$recentActivities = $pdo->query(
    'SELECT h.*, u.name AS user_name, d.document_name
     FROM scanning_history h
     JOIN users u ON h.user_id = u.user_id
     LEFT JOIN documents d ON h.document_id = d.document_id
     ORDER BY h.activity_date DESC
     LIMIT 10'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold mb-1"><i class="fa-solid fa-gauge-high me-2 text-primary"></i>Admin Dashboard</h2>
        <p class="text-muted mb-0">System-wide statistics, user activity, and document overview.</p>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="feature-icon bg-primary-subtle text-primary"><i class="fa-solid fa-users"></i></div>
                    <div>
                        <div class="text-muted small">Total Users</div>
                        <div class="fs-3 fw-bold"><?= $totalUsers ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="feature-icon bg-success-subtle text-success"><i class="fa-solid fa-file-lines"></i></div>
                    <div>
                        <div class="text-muted small">Scanned Documents</div>
                        <div class="fs-3 fw-bold"><?= $totalDocs ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="feature-icon bg-danger-subtle text-danger"><i class="fa-solid fa-file-pdf"></i></div>
                    <div>
                        <div class="text-muted small">PDFs Generated</div>
                        <div class="fs-3 fw-bold"><?= $totalPdfs ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="feature-icon bg-warning-subtle text-warning"><i class="fa-solid fa-images"></i></div>
                    <div>
                        <div class="text-muted small">Uploaded Pages</div>
                        <div class="fs-3 fw-bold"><?= $totalPages ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white fw-bold py-3">Scanning Activity (Last 7 Days)</div>
                <div class="card-body">
                    <canvas id="adminScanChart" height="220"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white fw-bold py-3">Recent Scanning Activities</div>
                <div class="card-body p-0">
                    <?php if (empty($recentActivities)): ?>
                        <div class="text-center py-5 text-muted">No recent activities.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Document</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentActivities as $act): ?>
                                        <tr>
                                            <td class="fw-medium"><?= e($act['user_name']) ?></td>
                                            <td><span class="badge bg-primary-subtle text-primary"><?= e($act['action']) ?></span></td>
                                            <td class="text-muted"><?= e($act['document_name'] ?? '-') ?></td>
                                            <td class="text-muted"><?= e(date('M d, H:i', strtotime($act['activity_date']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('adminScanChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels ?: ['No Data']) ?>,
            datasets: [{
                label: 'Documents Scanned',
                data: <?= json_encode($chartData ?: [0]) ?>,
                backgroundColor: 'rgba(13, 110, 253, 0.75)',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
