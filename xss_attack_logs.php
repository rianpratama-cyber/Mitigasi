<?php
/**
 * XSS Attack Log Viewer
 * Web interface to view and manage XSS attack logs
 * 
 * Date: September 5, 2025
 * Version: 1.0
 */

include 'config.php';
include 'xss_detector.php';

// Make sure XSS protection functions are available
if (!function_exists('escapeHtml')) {
    function escapeHtml($string) {
        if (is_null($string)) return '';
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('escapeAttribute')) {
    function escapeAttribute($string) {
        if (is_null($string)) return '';
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('escapeJs')) {
    function escapeJs($string) {
        return json_encode($string, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }
}

// Validate admin session
validateSession();
if (!isset($_SESSION['username'])) {
    header("Location: index.php?error=access_denied");
    exit;
}

$xss_detector = new XSSDetector($koneksi);

// Handle actions
$message = '';
$error = '';

if ($_POST) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'mark_false_positive':
                    $id = filter_var($_POST['log_id'], FILTER_VALIDATE_INT);
                    if ($id) {
                        $stmt = $koneksi->prepare("UPDATE xss_attack_logs SET false_positive = TRUE WHERE id = ?");
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $message = 'Marked as false positive.';
                    }
                    break;
                    
                case 'block_ip':
                    $ip = filter_var($_POST['ip_address'], FILTER_VALIDATE_IP);
                    if ($ip) {
                        $stmt = $koneksi->prepare("INSERT IGNORE INTO blocked_ips (ip_address, reason, blocked_until) VALUES (?, 'Manual block from XSS log', DATE_ADD(NOW(), INTERVAL 24 HOUR))");
                        $stmt->bind_param("s", $ip);
                        $stmt->execute();
                        $message = "IP address {$ip} has been blocked for 24 hours.";
                    }
                    break;
                    
                case 'clear_logs':
                    $days = filter_var($_POST['days'], FILTER_VALIDATE_INT);
                    if ($days && $days > 0) {
                        $stmt = $koneksi->prepare("DELETE FROM xss_attack_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL ? DAY)");
                        $stmt->bind_param("i", $days);
                        $stmt->execute();
                        $affected = $stmt->affected_rows;
                        $message = "Cleared {$affected} log entries older than {$days} days.";
                    }
                    break;
            }
        }
    }
}

// Pagination and filtering
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$per_page = 25;
$offset = ($page - 1) * $per_page;

$risk_filter = $_GET['risk'] ?? '';
$attack_type_filter = $_GET['attack_type'] ?? '';
$ip_filter = $_GET['ip'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Build WHERE clause
$where_conditions = ["1=1"];
$params = [];
$param_types = "";

if ($risk_filter) {
    $where_conditions[] = "risk_level = ?";
    $params[] = $risk_filter;
    $param_types .= "s";
}

if ($attack_type_filter) {
    $where_conditions[] = "attack_type = ?";
    $params[] = $attack_type_filter;
    $param_types .= "s";
}

if ($ip_filter) {
    $where_conditions[] = "ip_address = ?";
    $params[] = $ip_filter;
    $param_types .= "s";
}

if ($date_filter) {
    $where_conditions[] = "DATE(timestamp) = ?";
    $params[] = $date_filter;
    $param_types .= "s";
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM xss_attack_logs WHERE {$where_clause}";
$count_stmt = $koneksi->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $per_page);

// Get logs
$sql = "SELECT * FROM xss_attack_logs WHERE {$where_clause} ORDER BY timestamp DESC LIMIT ? OFFSET ?";
$stmt = $koneksi->prepare($sql);
$params[] = $per_page;
$params[] = $offset;
$param_types .= "ii";
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats = $xss_detector->getAttackStats();

// Get unique values for filters
$attack_types = $koneksi->query("SELECT DISTINCT attack_type FROM xss_attack_logs ORDER BY attack_type")->fetch_all(MYSQLI_ASSOC);
$risk_levels = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];

$csrf_token = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XSS Attack Monitor - VulnTest Security</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .risk-critical { color: #dc3545; font-weight: bold; }
        .risk-high { color: #fd7e14; font-weight: bold; }
        .risk-medium { color: #ffc107; }
        .risk-low { color: #6c757d; }
        .payload-cell { max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .payload-full { white-space: pre-wrap; word-break: break-all; }
        .stats-card { transition: transform 0.2s; }
        .stats-card:hover { transform: translateY(-2px); }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="content p-4">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col">
                    <h2><i class="bi bi-shield-exclamation"></i> XSS Attack Monitor</h2>
                    <p class="text-muted">Real-time monitoring and logging of XSS attack attempts</p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> <?php echo escapeHtml($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo escapeHtml($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <?php
                $total_attacks = array_sum(array_column($stats, 'count'));
                $critical_attacks = array_sum(array_column(array_filter($stats, function($s) { return $s['risk_level'] === 'CRITICAL'; }), 'count'));
                $unique_ips = count(array_unique(array_column($logs, 'ip_address')));
                ?>
                <div class="col-md-3">
                    <div class="card stats-card border-danger">
                        <div class="card-body text-center">
                            <i class="bi bi-exclamation-triangle-fill text-danger fs-1"></i>
                            <h4 class="text-danger"><?php echo $total_attacks; ?></h4>
                            <p class="mb-0">Total Attacks (24h)</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card border-warning">
                        <div class="card-body text-center">
                            <i class="bi bi-shield-exclamation text-warning fs-1"></i>
                            <h4 class="text-warning"><?php echo $critical_attacks; ?></h4>
                            <p class="mb-0">Critical Attacks</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card border-info">
                        <div class="card-body text-center">
                            <i class="bi bi-geo-alt-fill text-info fs-1"></i>
                            <h4 class="text-info"><?php echo $unique_ips; ?></h4>
                            <p class="mb-0">Unique IPs</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card border-success">
                        <div class="card-body text-center">
                            <i class="bi bi-shield-check text-success fs-1"></i>
                            <h4 class="text-success"><?php echo count($logs); ?></h4>
                            <p class="mb-0">Logged Events</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-funnel"></i> Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label">Risk Level</label>
                            <select name="risk" class="form-select">
                                <option value="">All Levels</option>
                                <?php foreach ($risk_levels as $level): ?>
                                    <option value="<?php echo $level; ?>" <?php echo $risk_filter === $level ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(strtolower($level)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Attack Type</label>
                            <select name="attack_type" class="form-select">
                                <option value="">All Types</option>
                                <?php foreach ($attack_types as $type): ?>
                                    <option value="<?php echo escapeAttribute($type['attack_type']); ?>" 
                                            <?php echo $attack_type_filter === $type['attack_type'] ? 'selected' : ''; ?>>
                                        <?php echo escapeHtml($type['attack_type']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">IP Address</label>
                            <input type="text" name="ip" class="form-control" value="<?php echo escapeAttribute($ip_filter); ?>" placeholder="xxx.xxx.xxx.xxx">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Date</label>
                            <input type="date" name="date" class="form-control" value="<?php echo escapeAttribute($date_filter); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <a href="xss_attack_logs.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-clockwise"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Attack Logs Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-table"></i> Attack Logs (<?php echo $total_records; ?> records)</h5>
                    <div>
                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#clearLogsModal">
                            <i class="bi bi-trash"></i> Clear Old Logs
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Time</th>
                                    <th>Risk</th>
                                    <th>Type</th>
                                    <th>IP Address</th>
                                    <th>User</th>
                                    <th>Source</th>
                                    <th>Payload Preview</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="bi bi-shield-check fs-1 d-block mb-2"></i>
                                            No XSS attacks detected with current filters.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <tr <?php echo $log['false_positive'] ? 'class="table-secondary"' : ''; ?>>
                                            <td class="text-nowrap">
                                                <?php echo date('M j, H:i:s', strtotime($log['timestamp'])); ?>
                                                <?php if ($log['false_positive']): ?>
                                                    <small class="text-muted d-block">False Positive</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo match($log['risk_level']) {
                                                        'CRITICAL' => 'danger',
                                                        'HIGH' => 'warning',
                                                        'MEDIUM' => 'info',
                                                        'LOW' => 'secondary'
                                                    };
                                                ?>">
                                                    <?php echo escapeHtml($log['risk_level']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo escapeHtml($log['attack_type']); ?></small>
                                            </td>
                                            <td class="text-nowrap">
                                                <code><?php echo escapeHtml($log['ip_address']); ?></code>
                                            </td>
                                            <td>
                                                <?php echo escapeHtml($log['user_id']); ?>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo escapeHtml($log['source_parameter']); ?>
                                                    <?php if ($log['source_page']): ?>
                                                        <br><span class="text-muted"><?php echo escapeHtml(basename($log['source_page'])); ?></span>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td class="payload-cell">
                                                <span class="text-danger" title="<?php echo escapeAttribute($log['original_input']); ?>">
                                                    <?php echo escapeHtml(substr($log['original_input'], 0, 50)); ?>
                                                    <?php if (strlen($log['original_input']) > 50): ?>...<?php endif; ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-info" data-bs-toggle="modal" 
                                                            data-bs-target="#detailModal<?php echo $log['id']; ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <?php if (!$log['false_positive']): ?>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo escapeAttribute($csrf_token); ?>">
                                                            <input type="hidden" name="action" value="mark_false_positive">
                                                            <input type="hidden" name="log_id" value="<?php echo $log['id']; ?>">
                                                            <button type="submit" class="btn btn-warning" title="Mark as False Positive">
                                                                <i class="bi bi-flag"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo escapeAttribute($csrf_token); ?>">
                                                        <input type="hidden" name="action" value="block_ip">
                                                        <input type="hidden" name="ip_address" value="<?php echo escapeAttribute($log['ip_address']); ?>">
                                                        <button type="submit" class="btn btn-danger" title="Block IP Address" 
                                                                onclick="return confirm('Block IP <?php echo escapeJs($log['ip_address']); ?> for 24 hours?')">
                                                            <i class="bi bi-ban"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="card-footer">
                        <nav aria-label="Page navigation">
                            <ul class="pagination pagination-sm mb-0 justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&risk=<?php echo urlencode($risk_filter); ?>&attack_type=<?php echo urlencode($attack_type_filter); ?>&ip=<?php echo urlencode($ip_filter); ?>&date=<?php echo urlencode($date_filter); ?>">Previous</a>
                                </li>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&risk=<?php echo urlencode($risk_filter); ?>&attack_type=<?php echo urlencode($attack_type_filter); ?>&ip=<?php echo urlencode($ip_filter); ?>&date=<?php echo urlencode($date_filter); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&risk=<?php echo urlencode($risk_filter); ?>&attack_type=<?php echo urlencode($attack_type_filter); ?>&ip=<?php echo urlencode($ip_filter); ?>&date=<?php echo urlencode($date_filter); ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Detail Modals -->
    <?php foreach ($logs as $log): ?>
        <div class="modal fade" id="detailModal<?php echo $log['id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-shield-exclamation"></i> Attack Details #<?php echo $log['id']; ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Timestamp:</strong><br>
                                <?php echo date('Y-m-d H:i:s', strtotime($log['timestamp'])); ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Risk Level:</strong><br>
                                <span class="badge bg-<?php 
                                    echo match($log['risk_level']) {
                                        'CRITICAL' => 'danger',
                                        'HIGH' => 'warning', 
                                        'MEDIUM' => 'info',
                                        'LOW' => 'secondary'
                                    };
                                ?>"><?php echo escapeHtml($log['risk_level']); ?></span>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Attack Type:</strong><br>
                                <?php echo escapeHtml($log['attack_type']); ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Source:</strong><br>
                                <?php echo escapeHtml($log['source_parameter']); ?>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>IP Address:</strong><br>
                                <code><?php echo escapeHtml($log['ip_address']); ?></code>
                            </div>
                            <div class="col-md-6">
                                <strong>User ID:</strong><br>
                                <?php echo escapeHtml($log['user_id']); ?>
                            </div>
                        </div>
                        <hr>
                        <strong>Original Input:</strong>
                        <pre class="bg-light p-3 payload-full"><?php echo escapeHtml($log['original_input']); ?></pre>
                        
                        <strong>Detected Patterns:</strong>
                        <pre class="bg-danger text-white p-3"><?php echo escapeHtml($log['detected_payload']); ?></pre>
                        
                        <?php if ($log['user_agent']): ?>
                            <strong>User Agent:</strong>
                            <small class="text-muted d-block"><?php echo escapeHtml($log['user_agent']); ?></small>
                        <?php endif; ?>
                        
                        <?php if ($log['referer']): ?>
                            <strong>Referer:</strong>
                            <small class="text-muted d-block"><?php echo escapeHtml($log['referer']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Clear Logs Modal -->
    <div class="modal fade" id="clearLogsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Clear Old Logs</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeAttribute($csrf_token); ?>">
                        <input type="hidden" name="action" value="clear_logs">
                        <p>Delete logs older than how many days?</p>
                        <div class="mb-3">
                            <label class="form-label">Days:</label>
                            <input type="number" name="days" class="form-control" value="30" min="1" max="365" required>
                        </div>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            This action cannot be undone. Please make sure you have backups if needed.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Clear Logs</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
