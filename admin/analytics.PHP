<?php
/**
 * Admin Analytics Page
 */

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdminLogin();

// Get date range from URL parameters
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get analytics data
function getAnalyticsData($startDate, $endDate) {
    global $pdo;
    
    try {
        // QR Code generation statistics
        $stmt = $pdo->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as total_qr,
                qr_type,
                country
            FROM qr_statistics 
            WHERE DATE(created_at) BETWEEN ? AND ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$startDate, $endDate]);
        $qrData = $stmt->fetchAll();
        
        // Daily QR generation trends
        $stmt = $pdo->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as count
            FROM qr_statistics 
            WHERE DATE(created_at) BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $stmt->execute([$startDate, $endDate]);
        $dailyQR = $stmt->fetchAll();
        
        // QR type distribution
        $stmt = $pdo->prepare("
            SELECT 
                qr_type,
                COUNT(*) as count,
                ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM qr_statistics WHERE DATE(created_at) BETWEEN ? AND ?)), 2) as percentage
            FROM qr_statistics 
            WHERE DATE(created_at) BETWEEN ? AND ?
            GROUP BY qr_type
            ORDER BY count DESC
        ");
        $stmt->execute([$startDate, $endDate, $startDate, $endDate]);
        $qrTypes = $stmt->fetchAll();
        
        // Country distribution
        $stmt = $pdo->prepare("
            SELECT 
                country,
                COUNT(*) as count
            FROM qr_statistics 
            WHERE DATE(created_at) BETWEEN ? AND ? AND country != 'Unknown'
            GROUP BY country
            ORDER BY count DESC
            LIMIT 10
        ");
        $stmt->execute([$startDate, $endDate]);
        $countries = $stmt->fetchAll();
        
        // Site visits
        $stmt = $pdo->prepare("
            SELECT 
                visit_date as date,
                COUNT(*) as visits,
                COUNT(DISTINCT ip_address) as unique_visitors
            FROM site_analytics 
            WHERE visit_date BETWEEN ? AND ?
            GROUP BY visit_date
            ORDER BY visit_date
        ");
        $stmt->execute([$startDate, $endDate]);
        $visits = $stmt->fetchAll();
        
        // Top pages
        $stmt = $pdo->prepare("
            SELECT 
                page_url,
                COUNT(*) as views
            FROM site_analytics 
            WHERE visit_date BETWEEN ? AND ?
            GROUP BY page_url
            ORDER BY views DESC
            LIMIT 10
        ");
        $stmt->execute([$startDate, $endDate]);
        $topPages = $stmt->fetchAll();
        
        // Hourly distribution
        $stmt = $pdo->prepare("
            SELECT 
                HOUR(visit_time) as hour,
                COUNT(*) as count
            FROM site_analytics 
            WHERE visit_date BETWEEN ? AND ?
            GROUP BY HOUR(visit_time)
            ORDER BY hour
        ");
        $stmt->execute([$startDate, $endDate]);
        $hourlyData = $stmt->fetchAll();
        
        return [
            'qr_data' => $qrData,
            'daily_qr' => $dailyQR,
            'qr_types' => $qrTypes,
            'countries' => $countries,
            'visits' => $visits,
            'top_pages' => $topPages,
            'hourly_data' => $hourlyData
        ];
        
    } catch (Exception $e) {
        error_log("Analytics error: " . $e->getMessage());
        return [
            'qr_data' => [],
            'daily_qr' => [],
            'qr_types' => [],
            'countries' => [],
            'visits' => [],
            'top_pages' => [],
            'hourly_data' => []
        ];
    }
}

$analytics = getAnalyticsData($startDate, $endDate);
$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Admin Panel</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #1a202c;
            line-height: 1.6;
        }
        
        .admin-header {
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .admin-header h1 {
            color: #5D5CDE;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .admin-nav {
            display: flex;
            gap: 2rem;
            margin-left: 2rem;
        }
        
        .admin-nav a {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .admin-nav a:hover, .admin-nav a.active {
            color: #5D5CDE;
            background: #f1f5f9;
        }
        
        .admin-user {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logout-btn {
            background: #ef4444;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.2s;
        }
        
        .logout-btn:hover {
            background: #dc2626;
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-header h2 {
            font-size: 1.8rem;
            color: #1a202c;
        }
        
        .date-filter {
            display: flex;
            gap: 1rem;
            align-items: center;
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .date-filter input {
            padding: 8px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        
        .date-filter button {
            background: #5D5CDE;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }
        
        .stat-card.qr { border-left-color: #5D5CDE; }
        .stat-card.visits { border-left-color: #10b981; }
        .stat-card.countries { border-left-color: #f59e0b; }
        .stat-card.popular { border-left-color: #ef4444; }
        
        .stat-card h3 {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-card .number {
            font-size: 2rem;
            font-weight: 700;
            color: #1a202c;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .chart-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .chart-header {
            padding: 1.5rem 1.5rem 0;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 1.5rem;
        }
        
        .chart-header h3 {
            font-size: 1.1rem;
            color: #1a202c;
            font-weight: 600;
        }
        
        .chart-body {
            padding: 0 1.5rem 1.5rem;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }
        
        .data-tables {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table-header {
            padding: 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table-header h3 {
            font-size: 1.1rem;
            color: #1a202c;
            font-weight: 600;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .data-table th {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
            font-size: 0.9rem;
        }
        
        .data-table td {
            color: #64748b;
        }
        
        .data-table tr:hover {
            background: #f9fafb;
        }
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 4px;
        }
        
        .progress-fill {
            height: 100%;
            background: #5D5CDE;
            transition: width 0.3s ease;
        }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: #64748b;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .admin-nav {
                margin-left: 0;
            }
            
            .admin-user {
                margin-left: 0;
            }
            
            .container {
                padding: 0 1rem;
            }
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .date-filter {
                flex-direction: column;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .data-tables {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <h1><i class="fas fa-qrcode"></i> QR Code Generator</h1>
        <nav class="admin-nav">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
            <a href="seo.php"><i class="fas fa-search"></i> SEO</a>
            <a href="analytics.php" class="active"><i class="fas fa-chart-bar"></i> Analytics</a>
            <a href="file-manager.php"><i class="fas fa-folder"></i> Files</a>
        </nav>
        <div class="admin-user">
            <span>Welcome, <?php echo escape($admin['username']); ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </header>
    
    <div class="container">
        <div class="page-header">
            <h2><i class="fas fa-chart-bar"></i> Analytics Dashboard</h2>
            
            <form method="GET" class="date-filter">
                <label for="start_date">From:</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                
                <label for="end_date">To:</label>
                <input type="date" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                
                <button type="submit">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </form>
        </div>
        
        <!-- Overview Stats -->
        <div class="stats-overview">
            <div class="stat-card qr">
                <h3>Total QR Codes</h3>
                <div class="number"><?php echo count($analytics['qr_data']); ?></div>
            </div>
            
            <div class="stat-card visits">
                <h3>Total Visits</h3>
                <div class="number"><?php echo array_sum(array_column($analytics['visits'], 'visits')); ?></div>
            </div>
            
            <div class="stat-card countries">
                <h3>Countries</h3>
                <div class="number"><?php echo count($analytics['countries']); ?></div>
            </div>
            
            <div class="stat-card popular">
                <h3>Most Popular QR</h3>
                <div class="number"><?php echo !empty($analytics['qr_types']) ? ucfirst($analytics['qr_types'][0]['qr_type']) : 'N/A'; ?></div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="charts-grid">
            <!-- Daily QR Generation -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Daily QR Generation</h3>
                </div>
                <div class="chart-body">
                    <?php if (!empty($analytics['daily_qr'])): ?>
                        <div class="chart-container">
                            <canvas id="dailyQRChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-chart-line"></i>
                            <p>No QR generation data available for the selected period</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- QR Type Distribution -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-pie"></i> QR Type Distribution</h3>
                </div>
                <div class="chart-body">
                    <?php if (!empty($analytics['qr_types'])): ?>
                        <div class="chart-container">
                            <canvas id="qrTypeChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-chart-pie"></i>
                            <p>No QR type data available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Hourly Activity -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-clock"></i> Hourly Activity</h3>
                </div>
                <div class="chart-body">
                    <?php if (!empty($analytics['hourly_data'])): ?>
                        <div class="chart-container">
                            <canvas id="hourlyChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-clock"></i>
                            <p>No hourly activity data available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Visits vs QR Generation -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-area"></i> Visits vs QR Generation</h3>
                </div>
                <div class="chart-body">
                    <?php if (!empty($analytics['visits']) && !empty($analytics['daily_qr'])): ?>
                        <div class="chart-container">
                            <canvas id="visitsQRChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-chart-area"></i>
                            <p>Insufficient data for comparison</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Data Tables -->
        <div class="data-tables">
            <!-- Top Countries -->
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-globe"></i> Top Countries</h3>
                </div>
                <?php if (!empty($analytics['countries'])): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Country</th>
                                <th>QR Codes</th>
                                <th>Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $totalCountryQR = array_sum(array_column($analytics['countries'], 'count'));
                            foreach (array_slice($analytics['countries'], 0, 10) as $country): 
                                $percentage = $totalCountryQR > 0 ? ($country['count'] / $totalCountryQR) * 100 : 0;
                            ?>
                            <tr>
                                <td><?php echo escape($country['country']); ?></td>
                                <td><?php echo number_format($country['count']); ?></td>
                                <td>
                                    <?php echo number_format($percentage, 1); ?>%
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-globe"></i>
                        <p>No country data available</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- QR Type Performance -->
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-list"></i> QR Type Performance</h3>
                </div>
                <?php if (!empty($analytics['qr_types'])): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($analytics['qr_types'] as $type): ?>
                            <tr>
                                <td>
                                    <i class="fas fa-<?php 
                                        $icons = [
                                            'url' => 'link',
                                            'vcard' => 'user',
                                            'email' => 'envelope',
                                            'text' => 'file-text',
                                            'wifi' => 'wifi',
                                            'phone' => 'phone',
                                            'sms' => 'sms'
                                        ];
                                        echo $icons[$type['qr_type']] ?? 'qrcode';
                                    ?>"></i>
                                    <?php echo ucfirst($type['qr_type']); ?>
                                </td>
                                <td><?php echo number_format($type['count']); ?></td>
                                <td>
                                    <?php echo $type['percentage']; ?>%
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $type['percentage']; ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-list"></i>
                        <p>No QR type data available</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Top Pages -->
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-file-alt"></i> Top Pages</h3>
                </div>
                <?php if (!empty($analytics['top_pages'])): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Page</th>
                                <th>Views</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($analytics['top_pages'], 0, 10) as $page): ?>
                            <tr>
                                <td>
                                    <?php 
                                    $url = $page['page_url'];
                                    if ($url === '/' || $url === '') {
                                        echo '<i class="fas fa-home"></i> Homepage';
                                    } else {
                                        echo '<i class="fas fa-file"></i> ' . escape($url);
                                    }
                                    ?>
                                </td>
                                <td><?php echo number_format($page['views']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-file-alt"></i>
                        <p>No page view data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Chart configurations
        const chartConfig = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        };
        
        // Daily QR Generation Chart
        <?php if (!empty($analytics['daily_qr'])): ?>
        const dailyQRData = {
            labels: <?php echo json_encode(array_column($analytics['daily_qr'], 'date')); ?>,
            datasets: [{
                label: 'QR Codes Generated',
                data: <?php echo json_encode(array_column($analytics['daily_qr'], 'count')); ?>,
                borderColor: '#5D5CDE',
                backgroundColor: 'rgba(93, 92, 222, 0.1)',
                tension: 0.4,
                fill: true
            }]
        };
        
        new Chart(document.getElementById('dailyQRChart'), {
            type: 'line',
            data: dailyQRData,
            options: chartConfig
        });
        <?php endif; ?>
        
        // QR Type Distribution Chart
        <?php if (!empty($analytics['qr_types'])): ?>
        const qrTypeData = {
            labels: <?php echo json_encode(array_map('ucfirst', array_column($analytics['qr_types'], 'qr_type'))); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($analytics['qr_types'], 'count')); ?>,
                backgroundColor: [
                    '#5D5CDE',
                    '#10B981',
                    '#F59E0B',
                    '#EF4444',
                    '#8B5CF6',
                    '#06B6D4',
                    '#84CC16'
                ]
            }]
        };
        
        new Chart(document.getElementById('qrTypeChart'), {
            type: 'doughnut',
            data: qrTypeData,
            options: chartConfig
        });
        <?php endif; ?>
        
        // Hourly Activity Chart
        <?php if (!empty($analytics['hourly_data'])): ?>
        const hourlyData = {
            labels: <?php echo json_encode(array_map(function($h) { return $h . ':00'; }, array_column($analytics['hourly_data'], 'hour'))); ?>,
            datasets: [{
                label: 'Activity Count',
                data: <?php echo json_encode(array_column($analytics['hourly_data'], 'count')); ?>,
                backgroundColor: 'rgba(93, 92, 222, 0.8)',
                borderColor: '#5D5CDE',
                borderWidth: 1
            }]
        };
        
        new Chart(document.getElementById('hourlyChart'), {
            type: 'bar',
            data: hourlyData,
            options: {
                ...chartConfig,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        <?php endif; ?>
        
        // Visits vs QR Generation Chart
        <?php if (!empty($analytics['visits']) && !empty($analytics['daily_qr'])): ?>
        // Merge visit and QR data by date
        const visitsByDate = {};
        <?php foreach ($analytics['visits'] as $visit): ?>
        visitsByDate['<?php echo $visit['date']; ?>'] = <?php echo $visit['visits']; ?>;
        <?php endforeach; ?>
        
        const qrByDate = {};
        <?php foreach ($analytics['daily_qr'] as $qr): ?>
        qrByDate['<?php echo $qr['date']; ?>'] = <?php echo $qr['count']; ?>;
        <?php endforeach; ?>
        
        // Get all unique dates
        const allDates = [...new Set([
            ...Object.keys(visitsByDate),
            ...Object.keys(qrByDate)
        ])].sort();
        
        const visitsQRData = {
            labels: allDates,
            datasets: [
                {
                    label: 'Site Visits',
                    data: allDates.map(date => visitsByDate[date] || 0),
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    yAxisID: 'y'
                },
                {
                    label: 'QR Codes Generated',
                    data: allDates.map(date => qrByDate[date] || 0),
                    borderColor: '#5D5CDE',
                    backgroundColor: 'rgba(93, 92, 222, 0.1)',
                    yAxisID: 'y1'
                }
            ]
        };
        
        new Chart(document.getElementById('visitsQRChart'), {
            type: 'line',
            data: visitsQRData,
            options: {
                ...chartConfig,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>