<?php
include 'config.php';

// Validate session
validateSession();

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: index.php?error=security_violation");
    exit;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Filters
$status_filter = $_GET['status'] ?? '';
$user_type_filter = $_GET['user_type'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Build query
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($status_filter)) {
    $where_conditions[] = "login_status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if (!empty($user_type_filter)) {
    $where_conditions[] = "user_type = ?";
    $params[] = $user_type_filter;
    $param_types .= 's';
}

if (!empty($date_filter)) {
    $where_conditions[] = "DATE(created_at) = ?";
    $params[] = $date_filter;
    $param_types .= 's';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM login_logs $where_clause";
if (!empty($params)) {
    $count_stmt = $koneksi->prepare($count_sql);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_records = $koneksi->query($count_sql)->fetch_assoc()['total'];
}

$total_pages = ceil($total_records / $per_page);

// Get logs
$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

$sql = "SELECT * FROM login_logs $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$logs = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Log Keamanan - SIA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>

<body class="bg-light">
    <?php include 'sidebar.php'; ?>
    <div class="content p-4">
        <div class="card shadow p-4">
            <h3 class="mb-3"><i class="bi bi-shield-exclamation"></i> Log Keamanan</h3>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="get" class="row g-3">
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Semua Status</option>
                                <option value="success" <?php echo $status_filter === 'success' ? 'selected' : ''; ?>>Success</option>
                                <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="blocked" <?php echo $status_filter === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="user_type" class="form-label">Tipe User</label>
                            <select class="form-select" id="user_type" name="user_type">
                                <option value="">Semua Tipe</option>
                                <option value="admin" <?php echo $user_type_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="mahasiswa" <?php echo $user_type_filter === 'mahasiswa' ? 'selected' : ''; ?>>Mahasiswa</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="date" class="form-label">Tanggal</label>
                            <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                                <a href="security_logs.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-clockwise"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h5>
                                <?php
                                $stmt = $koneksi->prepare("SELECT COUNT(*) as count FROM login_logs WHERE login_status = 'success' AND DATE(created_at) = CURDATE()");
                                $stmt->execute();
                                echo $stmt->get_result()->fetch_assoc()['count'];
                                ?>
                            </h5>
                            <small>Login Sukses Hari Ini</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body text-center">
                            <h5>
                                <?php
                                $stmt = $koneksi->prepare("SELECT COUNT(*) as count FROM login_logs WHERE login_status = 'failed' AND DATE(created_at) = CURDATE()");
                                $stmt->execute();
                                echo $stmt->get_result()->fetch_assoc()['count'];
                                ?>
                            </h5>
                            <small>Login Gagal Hari Ini</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h5>
                                <?php
                                $stmt = $koneksi->prepare("SELECT COUNT(*) as count FROM login_logs WHERE login_status = 'blocked' AND DATE(created_at) = CURDATE()");
                                $stmt->execute();
                                echo $stmt->get_result()->fetch_assoc()['count'];
                                ?>
                            </h5>
                            <small>Login Diblokir Hari Ini</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h5><?php echo $total_records; ?></h5>
                            <small>Total Log</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Logs Table -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>User ID</th>
                            <th>Tipe</th>
                            <th>Status</th>
                            <th>IP Address</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = $logs->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($log['user_id']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $log['user_type'] === 'admin' ? 'primary' : 'secondary'; ?>">
                                    <?php echo ucfirst($log['user_type']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_icon = '';
                                switch ($log['login_status']) {
                                    case 'success':
                                        $status_class = 'success';
                                        $status_icon = 'check-circle';
                                        break;
                                    case 'failed':
                                        $status_class = 'danger';
                                        $status_icon = 'x-circle';
                                        break;
                                    case 'blocked':
                                        $status_class = 'warning';
                                        $status_icon = 'shield-x';
                                        break;
                                }
                                ?>
                                <span class="badge bg-<?php echo $status_class; ?>">
                                    <i class="bi bi-<?php echo $status_icon; ?>"></i>
                                    <?php echo ucfirst($log['login_status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                            <td><?php echo htmlspecialchars($log['failure_reason'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if ($logs->num_rows === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center">Tidak ada log yang ditemukan.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>&user_type=<?php echo urlencode($user_type_filter); ?>&date=<?php echo urlencode($date_filter); ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>&user_type=<?php echo urlencode($user_type_filter); ?>&date=<?php echo urlencode($date_filter); ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>&user_type=<?php echo urlencode($user_type_filter); ?>&date=<?php echo urlencode($date_filter); ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>
