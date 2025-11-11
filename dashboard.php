<?php
include 'includes/auth.php';
include 'includes/db.php';

$role = $_SESSION['role'];

// --- Total Sales Today
$sales_today = 0;
$orders_today = 0;
$today = date('Y-m-d');

$sql_sales = "SELECT SUM(total_amount) as total_sales, COUNT(*) as total_orders 
              FROM orders 
              WHERE DATE(order_date) = '$today' AND status != 'Cancelled'";
$result = $conn->query($sql_sales);
if ($result && $row = $result->fetch_assoc()) {
    $sales_today = $row['total_sales'] ?? 0;
    $orders_today = $row['total_orders'] ?? 0;
}

// --- Total Revenue
$revenue = $conn->query("SELECT SUM(total_amount) AS total FROM orders WHERE status != 'Cancelled'")
                ->fetch_assoc()['total'];

// --- Monthly Sales
$monthly_sql = "SELECT MONTH(order_date) AS month, SUM(total_amount) AS total
                FROM orders 
                WHERE status = 'Completed' AND YEAR(order_date) = YEAR(CURDATE())
                GROUP BY month
                ORDER BY month";
$monthly_result = $conn->query($monthly_sql);
$monthly_data = array_fill(1, 12, 0);
while ($row = $monthly_result->fetch_assoc()) {
    $monthly_data[(int)$row['month']] = (float)$row['total'];
}

// --- Weekly Sales (last 4 weeks)
$weekly_sql = "SELECT WEEK(order_date) AS week, SUM(total_amount) AS total
               FROM orders 
               WHERE status = 'Completed' AND order_date >= CURDATE() - INTERVAL 28 DAY
               GROUP BY WEEK(order_date)
               ORDER BY WEEK(order_date)";
$weekly_result = $conn->query($weekly_sql);
$weekly_data = array_fill(0, 4, 0);
$current_week = date('W');
while ($row = $weekly_result->fetch_assoc()) {
    $index = 3 - ((int)$current_week - (int)$row['week']);
    if (isset($weekly_data[$index])) $weekly_data[$index] = (float)$row['total'];
}

// --- Daily Sales (last 7 days)
$daily_sql = "SELECT DATE(order_date) AS date, SUM(total_amount) AS total
              FROM orders 
              WHERE status = 'Completed' AND order_date >= CURDATE() - INTERVAL 6 DAY
              GROUP BY DATE(order_date)
              ORDER BY DATE(order_date)";
$daily_result = $conn->query($daily_sql);
$daily_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $daily_data[$date] = 0;
}
while ($row = $daily_result->fetch_assoc()) {
    $daily_data[$row['date']] = (float)$row['total'];
}

// --- Top Selling Products
$top_products_sql = "SELECT p.name, SUM(oi.quantity) AS total_sold
                     FROM order_items oi
                     JOIN products p ON oi.product_id = p.id
                     JOIN orders o ON oi.order_id = o.id
                     WHERE o.status = 'Completed'
                     GROUP BY oi.product_id
                     ORDER BY total_sold DESC
                     LIMIT 5";
$top_products_result = $conn->query($top_products_sql);
$top_products = [];
while ($row = $top_products_result->fetch_assoc()) {
    $top_products[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>The Brew Cafe | Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { display: flex; min-height: 100vh; margin: 0; font-family: Poppins, sans-serif; background-color: #f5f5f5; }

        /* --- Sidebar --- */
        .sidebar { width: 220px; background-color: #1b1b1b; color: white; padding-top: 20px; position: fixed; top: 0; left: 0; height: 100%; overflow-y: auto; box-shadow: 2px 0 8px rgba(0,0,0,0.1); }
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 12px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2); /* subtle border */
            transition: background 0.3s, color 0.3s;
        }

        .sidebar a:hover {
            background-color: #5d4037;
            border-bottom-color: rgba(255,255,255,0.5); /* optional hover highlight */
        }
        .sidebar .brand { font-size: 1.3rem; font-weight: bold; text-align: center; padding: 10px; border-bottom: 1px solid #444; }

        /* --- Content --- */
        .content { margin-left: 220px; padding: 20px; flex: 1; }

        /* --- Top KPI Cards --- */
        .top-stats { position: sticky; top: 0; z-index: 1050; background: rgba(255,255,255,0.9); backdrop-filter: blur(8px); padding: 10px; border-radius: 10px; display: flex; gap: 1rem; margin-bottom: 1rem; }
        .top-stats .card { transition: all 0.2s ease; border-radius: 12px; }
        .top-stats .card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }

        /* --- Other Cards --- */
        .card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: all 0.2s ease; }
        .card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }

        h5, h6 { font-weight: bold; color: #000; }

        canvas { max-height: 200px; height: 200px; }

        /* --- Top Products List --- */
        .list-group-item { border-radius: 8px; margin-bottom: 0.5rem; }

        /* --- Buttons --- */
        .btn-outline-secondary { border-radius: 8px; transition: all 0.3s ease; }
        .btn-outline-secondary:hover { background-color: #000; color: #fff; transform: translateY(-2px); }

        /* --- Responsive --- */
        @media (max-width: 768px) { .content { margin-left: 0; padding: 10px; } .sidebar { width: 100%; position: relative; height: auto; } }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="brand">
        <div style="width:120px;height:120px;border-radius:50%;overflow:hidden;margin:0 auto;border:4px solid #fff; background-color:#fff;">
            <img src="assets/images/brew-logo.png" alt="The Brew Cafe Logo" style="width:100%;height:auto;">
        </div>
    </div>
    <a href="dashboard.php">Dashboard</a>
    <a href="admin/pos.php">Point of Sale</a>
    <a href="admin/order_history.php">Order History</a>
    <?php if($role === 'admin'): ?>
        <a href="admin/ingredients.php">Manage Ingredients</a>
        <a href="admin/materials.php">Manage Materials</a>
        <a href="admin/products.php">Manage Products</a>
    <?php endif; ?>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <div class="container-fluid">
        <!-- KPI Cards -->
<div class="d-flex gap-3 mt-4 top-stats flex-wrap">
    <div class="flex-fill">
        <div class="card bg-light mb-3 h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Total Sales Today</h5>
                <p class="card-text">₱ <?= number_format($sales_today,2) ?></p>
            </div>
        </div>
    </div>
    <div class="flex-fill">
        <div class="card bg-light mb-3 h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Orders Today</h5>
                <p class="card-text"><?= $orders_today ?> orders</p>
            </div>
        </div>
    </div>
    <div class="flex-fill">
        <div class="card bg-light mb-3 h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Total Revenue</h5>
                <p class="card-text">₱ <?= number_format($revenue,2) ?></p>
            </div>
        </div>
    </div>
</div>


        <!-- Top 5 Products -->
        <div class="mt-4">
            <h5 class="d-flex justify-content-between align-items-center">
                5 Best-Selling Products
                <button class="btn btn-sm btn-outline-secondary d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#topProductsCollapse" aria-expanded="false" aria-controls="topProductsCollapse" id="topProductsBtn">
                    <span id="topProductsArrow" style="display:inline-block; transition: transform 0.3s;">&#9654;</span>
                    <span class="ms-1">Show</span>
                </button>
            </h5>
            <div class="collapse" id="topProductsCollapse">
                <ul class="list-group mb-4 mt-2">
                    <?php foreach($top_products as $product): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($product['name']) ?>
                            <span class="badge bg-primary rounded-pill">x<?= $product['total_sold'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Sales Graphs -->
        <div class="row">
            <div class="col-md-4 mb-4">
                <h6>Monthly Sales</h6>
                <canvas id="monthlyChart"></canvas>
            </div>
            <div class="col-md-4 mb-4">
                <h6>Weekly Sales (Last 4 Weeks)</h6>
                <canvas id="weeklyChart"></canvas>
            </div>
            <div class="col-md-4 mb-4">
                <h6>Daily Sales (Last 7 Days)</h6>
                <canvas id="dailyChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('topProductsCollapse').addEventListener('show.bs.collapse', function () {
    document.getElementById('topProductsArrow').style.transform = 'rotate(90deg)';
    document.querySelector('#topProductsBtn span.ms-1').textContent = 'Hide';
});
document.getElementById('topProductsCollapse').addEventListener('hide.bs.collapse', function () {
    document.getElementById('topProductsArrow').style.transform = 'rotate(0deg)';
    document.querySelector('#topProductsBtn span.ms-1').textContent = 'Show';
});

// Gradient helper
function createGradient(ctx, colors) {
    const gradient = ctx.createLinearGradient(0,0,0,200);
    gradient.addColorStop(0, colors[0]);
    gradient.addColorStop(1, colors[1]);
    return gradient;
}

// Monthly Chart
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'bar',
    data: {
        labels: ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"],
        datasets: [{
            label: '₱ Sales',
            data: <?= json_encode(array_values($monthly_data)) ?>,
            backgroundColor: createGradient(monthlyCtx, ['rgba(75,192,192,0.5)','rgba(75,192,192,0.1)']),
            borderRadius: 8,
            borderSkipped: false
        }]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{tooltip:{callbacks:{label: ctx=>'₱ '+Number(ctx.raw).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2})}}}, scales:{y:{beginAtZero:true,ticks:{callback: val=>'₱ '+val}, grid:{color:'rgba(0,0,0,0.05)'}}, x:{grid:{display:false}}} }
});

// Weekly Chart
const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
new Chart(weeklyCtx, {
    type: 'bar',
    data: {
        labels: ["4w ago","3w ago","2w ago","Last week"],
        datasets:[{
            label:'₱ Sales',
            data: <?= json_encode(array_values($weekly_data)) ?>,
            backgroundColor:createGradient(weeklyCtx,['rgba(255,159,64,0.5)','rgba(255,159,64,0.1)']),
            borderRadius:8,borderSkipped:false
        }]
    },
    options:{responsive:true, maintainAspectRatio:false, plugins:{tooltip:{callbacks:{label: ctx=>'₱ '+Number(ctx.raw).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2})}}}, scales:{y:{beginAtZero:true,ticks:{callback: val=>'₱ '+val},grid:{color:'rgba(0,0,0,0.05)'}},x:{grid:{display:false}}}}
});

// Daily Chart
const dailyCtx = document.getElementById('dailyChart').getContext('2d');
const dailyGradient = dailyCtx.createLinearGradient(0,0,0,200);
dailyGradient.addColorStop(0,'rgba(153,102,255,0.4)');
dailyGradient.addColorStop(1,'rgba(153,102,255,0.05)');

new Chart(dailyCtx,{
    type:'line',
    data:{
        labels: <?= json_encode(array_keys($daily_data)) ?>,
        datasets:[{
            label:'₱ Sales',
            data: <?= json_encode(array_values($daily_data)) ?>,
            fill:true,
            backgroundColor:dailyGradient,
            borderColor:'rgba(153,102,255,1)',
            tension:0.4,
            pointBackgroundColor:'rgba(153,102,255,1)',
            pointRadius:5
        }]
    },
    options:{
        responsive:true, maintainAspectRatio:false,
        plugins:{tooltip:{callbacks:{label: ctx=>'₱ '+Number(ctx.raw).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2})}}},
        scales:{y:{beginAtZero:true,ticks:{callback: val=>'₱ '+val},grid:{color:'rgba(0,0,0,0.05)'}},x:{grid:{display:false}}}
    }
});
</script>
</body>
</html>
