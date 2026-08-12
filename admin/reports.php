<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

require_once '../includes/config.php';

// Get date range from request
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Fetch revenue data
$revenue_query = "SELECT 
                    DATE(b.created_at) as date,
                    COUNT(b.id) as bookings_count,
                    SUM(s.price * 1.18) as revenue
                  FROM bookings b
                  JOIN services s ON b.service_id = s.id
                  WHERE b.status = 'completed'
                  AND DATE(b.created_at) BETWEEN ? AND ?
                  GROUP BY DATE(b.created_at)
                  ORDER BY date DESC";
$stmt = mysqli_prepare($conn, $revenue_query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$revenue_data = mysqli_stmt_get_result($stmt);

// Fetch category wise revenue
$category_query = "SELECT 
                    c.category_name,
                    COUNT(b.id) as bookings_count,
                    SUM(s.price * 1.18) as revenue
                  FROM bookings b
                  JOIN services s ON b.service_id = s.id
                  JOIN categories c ON s.category_id = c.id
                  WHERE b.status = 'completed'
                  AND DATE(b.created_at) BETWEEN ? AND ?
                  GROUP BY c.id
                  ORDER BY revenue DESC";
$stmt = mysqli_prepare($conn, $category_query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$category_data = mysqli_stmt_get_result($stmt);

// Fetch top providers
$providers_query = "SELECT 
                    p.name,
                    p.phone,
                    s.service_name,
                    COUNT(b.id) as bookings_count,
                    SUM(s.price * 1.18) as revenue
                  FROM providers p
                  JOIN services s ON p.service_id = s.id
                  JOIN bookings b ON p.id = b.provider_id
                  WHERE b.status = 'completed'
                  AND DATE(b.created_at) BETWEEN ? AND ?
                  GROUP BY p.id
                  ORDER BY revenue DESC
                  LIMIT 10";
$stmt = mysqli_prepare($conn, $providers_query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$top_providers = mysqli_stmt_get_result($stmt);

// Calculate totals
$totals_query = "SELECT 
                  COUNT(DISTINCT b.id) as total_bookings,
                  COUNT(DISTINCT u.id) as total_customers,
                  SUM(s.price * 1.18) as total_revenue,
                  AVG(s.price * 1.18) as avg_order_value
                FROM bookings b
                JOIN services s ON b.service_id = s.id
                JOIN users u ON b.user_id = u.id
                WHERE b.status = 'completed'
                AND DATE(b.created_at) BETWEEN ? AND ?";
$stmt = mysqli_prepare($conn, $totals_query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$totals = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
        }
        
        /* Admin Sidebar */
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: #fff;
            position: fixed;
            height: 100vh;
            padding: 30px 20px;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        
        .admin-sidebar h2 {
            font-size: 24px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        
        .admin-sidebar h2 i {
            margin-right: 10px;
            color: #f1c40f;
        }
        
        .admin-nav {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .admin-nav a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: #ecf0f1;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 15px;
        }
        
        .admin-nav a i {
            width: 25px;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .admin-nav a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        
        .admin-nav a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #f1c40f;
        }
        
        /* Admin Main Content */
        .admin-main {
            margin-left: 280px;
            padding: 30px;
        }
        
        /* Header */
        .admin-header {
            background: #fff;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-header h1 {
            font-size: 28px;
            color: #2c3e50;
        }
        
        .admin-header h1 i {
            color: #3498db;
            margin-right: 10px;
        }
        
        .admin-header .date {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        /* Date Filter */
        .date-filter {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .filter-group input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .filter-group input:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #3498db;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
            display: block;
        }
        
        .stat-card .label {
            color: #27ae60;
            font-size: 12px;
        }
        
        /* Charts Row */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .chart-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chart-card h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 18px;
        }
        
        /* Tables */
        .table-container {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow-x: auto;
        }
        
        .table-container h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 18px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            color: #555;
            font-size: 14px;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-success {
            color: #27ae60;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .charts-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Admin Sidebar -->
    <div class="admin-sidebar">
        <h2>
            <i class="fas fa-cogs"></i>
            Admin Panel
        </h2>
        
        <div class="admin-nav">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="users.php">
                <i class="fas fa-users"></i>
                Users
            </a>
            <a href="services.php">
                <i class="fas fa-cogs"></i>
                Services
            </a>
            <a href="providers.php">
                <i class="fas fa-user-tie"></i>
                Providers
            </a>
            <a href="bookings.php">
                <i class="fas fa-calendar-check"></i>
                Bookings
            </a>
            <a href="categories.php">
                <i class="fas fa-tags"></i>
                Categories
            </a>
            <a href="reports.php" class="active">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>
            <a href="settings.php">
                <i class="fas fa-cog"></i>
                Settings
            </a>
            <a href="logout.php" style="margin-top: 50px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </div>
    
    <!-- Admin Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <div class="admin-header">
            <div>
                <h1>
                    <i class="fas fa-chart-bar"></i>
                    Reports & Analytics
                </h1>
                <p class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
        </div>
        
        <!-- Date Filter -->
        <div class="date-filter">
            <form method="GET" action="" style="display: flex; gap: 20px; width: 100%; flex-wrap: wrap;">
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
                </div>
                
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                        Apply Filter
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <span class="number">₹<?php echo number_format($totals['total_revenue'] ?? 0, 2); ?></span>
                <span class="label">for selected period</span>
            </div>
            
            <div class="stat-card">
                <h3>Total Bookings</h3>
                <span class="number"><?php echo $totals['total_bookings'] ?? 0; ?></span>
                <span class="label">completed orders</span>
            </div>
            
            <div class="stat-card">
                <h3>Unique Customers</h3>
                <span class="number"><?php echo $totals['total_customers'] ?? 0; ?></span>
                <span class="label">active users</span>
            </div>
            
            <div class="stat-card">
                <h3>Average Order Value</h3>
                <span class="number">₹<?php echo number_format($totals['avg_order_value'] ?? 0, 2); ?></span>
                <span class="label">per booking</span>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="charts-row">
            <div class="chart-card">
                <h3>Daily Revenue Trend</h3>
                <canvas id="revenueChart" style="width:100%; height:300px;"></canvas>
            </div>
            
            <div class="chart-card">
                <h3>Revenue by Category</h3>
                <canvas id="categoryChart" style="width:100%; height:300px;"></canvas>
            </div>
        </div>
        
        <!-- Top Providers -->
        <div class="table-container">
            <h3>Top Performing Providers</h3>
            <table>
                <thead>
                    <tr>
                        <th>Provider</th>
                        <th>Service</th>
                        <th>Phone</th>
                        <th class="text-right">Bookings</th>
                        <th class="text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($provider = mysqli_fetch_assoc($top_providers)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($provider['name']); ?></td>
                        <td><?php echo htmlspecialchars($provider['service_name']); ?></td>
                        <td><?php echo $provider['phone']; ?></td>
                        <td class="text-right"><?php echo $provider['bookings_count']; ?></td>
                        <td class="text-right text-success">₹<?php echo number_format($provider['revenue'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Daily Breakdown -->
        <div class="table-container">
            <h3>Daily Breakdown</h3>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="text-right">Bookings</th>
                        <th class="text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($revenue_data, 0);
                    $daily_data = [];
                    while ($row = mysqli_fetch_assoc($revenue_data)): 
                        $daily_data[] = $row;
                    ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                        <td class="text-right"><?php echo $row['bookings_count']; ?></td>
                        <td class="text-right text-success">₹<?php echo number_format($row['revenue'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Prepare data for charts
        const dailyData = <?php echo json_encode($daily_data ?? []); ?>;
        const categoryData = <?php 
            mysqli_data_seek($category_data, 0);
            $cats = [];
            while($row = mysqli_fetch_assoc($category_data)) {
                $cats[] = $row;
            }
            echo json_encode($cats); 
        ?>;
        
        // Revenue Chart
        if (dailyData.length > 0) {
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: dailyData.map(d => new Date(d.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })),
                    datasets: [{
                        label: 'Revenue (₹)',
                        data: dailyData.map(d => d.revenue),
                        borderColor: '#27ae60',
                        backgroundColor: 'rgba(39, 174, 96, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }
        
        // Category Chart
        if (categoryData.length > 0) {
            const categoryCtx = document.getElementById('categoryChart').getContext('2d');
            new Chart(categoryCtx, {
                type: 'doughnut',
                data: {
                    labels: categoryData.map(c => c.category_name),
                    datasets: [{
                        data: categoryData.map(c => c.revenue),
                        backgroundColor: [
                            '#3498db',
                            '#27ae60',
                            '#e67e22',
                            '#9b59b6',
                            '#f1c40f',
                            '#e74c3c',
                            '#1abc9c',
                            '#34495e'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>