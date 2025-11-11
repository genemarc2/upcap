<?php
include '../includes/db.php';

// Get filter
$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';

$sql = "SELECT 
            o.id AS order_id, 
            o.customer_name, 
            o.total_amount, 
            o.order_date, 
            o.status,
            p.name AS product_name, 
            oi.quantity, 
            oi.price
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.status = 'Completed'";

if (!empty($start_date) && !empty($end_date)) {
    $sql .= " AND DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'";
}

$sql .= " ORDER BY o.order_date DESC";

$result = $conn->query($sql);

$orders = [];
while ($row = $result->fetch_assoc()) {
    $month = date('F Y', strtotime($row['order_date']));
    $order_id = $row['order_id'];

    $orders[$month][$order_id]['customer_name'] = $row['customer_name'];
    $orders[$month][$order_id]['order_date']    = $row['order_date'];
    $orders[$month][$order_id]['total_amount']  = $row['total_amount'];
    $orders[$month][$order_id]['items'][] = [
        'name'  => $row['product_name'],
        'qty'   => $row['quantity'],
        'price' => $row['price']
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order History - Receipts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fafafa; font-family: 'Segoe UI', sans-serif; }
        h2 { color: #222; font-weight: bold; }
        .month-header {
            margin: 30px 0 15px;
            font-size: 1.3rem;
            font-weight: 600;
            color: #333;
        }
        .card {
            border-radius: 12px;
            border: 1px solid #eee;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            transition: transform .2s;
            background: #fff;
        }
        .card:hover { transform: translateY(-3px); }
        .card-body { display: flex; flex-direction: column; }
        .btn-print {
            background-color: #000;
            color: #fff;
        }
        .btn-print:hover { background-color: #333; }
        .btn-view {
            background-color: #e0e0e0;
            color: #333;
        }
        .btn-view:hover { background-color: #cfcfcf; }
        .filter-box { font-size: 0.9rem; }
        .receipt-details {
            background: #fff;
            border-radius: 8px;
            padding: 10px;
            margin-top: 10px;
            border: 1px solid #eee;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
            font-family: 'Segoe UI', sans-serif;
            font-size: 0.85rem;
        }
        .receipt-details hr {
            border-top: 1px solid #ddd;
            margin: 4px 0;
        }
        .receipt-details ul li {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }
    </style>
</head>
<body class="p-4">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Order Receipt History</h2>

    <!-- Date Filter -->
    <form method="GET" class="text-end filter-box">
        <div class="d-flex flex-column align-items-end">
            <div class="d-flex">
                <input type="date" name="start_date" 
                       class="form-control form-control-sm me-1" 
                       style="width: 140px;" 
                       value="<?= htmlspecialchars($start_date) ?>">
                <input type="date" name="end_date" 
                       class="form-control form-control-sm" 
                       style="width: 140px;" 
                       value="<?= htmlspecialchars($end_date) ?>">
            </div>
            <div class="mt-1">
                <button type="submit" class="btn btn-dark btn-sm me-1">Search</button>
                <a href="order_history.php" class="btn btn-secondary btn-sm">Clear</a>
            </div>
        </div>
    </form>
</div>

<div class="mb-3">
    <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
</div>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">No completed receipts yet.</div>
<?php else: ?>
    <?php foreach ($orders as $month => $month_orders): ?>
        <div class="month-header"><?= $month ?></div>
        <div class="row g-3">
    <?php foreach ($month_orders as $order_id => $order): ?>
        <div class="col-md-3 col-sm-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h6 class="mb-1"><?= htmlspecialchars($order['customer_name']) ?></h6>
                    <small class="text-muted mb-2"><?= date('M d, Y', strtotime($order['order_date'])) ?></small>
                    <p class="mb-2 fw-bold">₱<?= number_format($order['total_amount'], 2) ?></p>
                    
                    <div class="mt-auto d-flex gap-1">
                        <a href="receipt.php?order_id=<?= $order_id ?>" target="_blank" class="btn btn-sm btn-print w-100">🖨 Print</a>
                        <button class="btn btn-sm btn-view w-100" type="button" data-bs-toggle="collapse" data-bs-target="#receipt<?= $order_id ?>">
                            👁 View
                        </button>
                    </div>

                    <!-- Collapsible POS-style Receipt -->
                    <div id="receipt<?= $order_id ?>" class="collapse receipt-details">
                        <div class="mb-1"><strong>Receipt #<?= $order_id ?></strong></div>
                        <div class="mb-1"><small>Customer: <?= htmlspecialchars($order['customer_name']) ?></small></div>
                        <div class="mb-1"><small>Date: <?= date('M d, Y H:i', strtotime($order['order_date'])) ?></small></div>
                        <hr class="my-1">
                        <ul class="list-unstyled mb-1">
                            <?php foreach ($order['items'] as $item): ?>
                                <li>
                                    <span><?= htmlspecialchars($item['name']) ?> x<?= $item['qty'] ?></span>
                                    <span>₱<?= number_format($item['price'] * $item['qty'], 2) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <hr class="my-1">
                        <div class="d-flex justify-content-between fw-bold" style="color:#000;">
                            <span>Total:</span>
                            <span>₱<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
    <?php endforeach; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
