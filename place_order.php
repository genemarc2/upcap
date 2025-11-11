<?php
include '../includes/db.php';

header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['cart']) || empty($data['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
    exit;
}

$customer_name = trim($data['customer_name'] ?? '');
$cart = $data['cart'];
$discountType = $data['discount'] ?? ''; // 'pwd', 'senior', or ''

$total = 0;

// Calculate total
foreach ($cart as $item) {
    $total += $item['price'] * $item['qty'];
}

// Apply 20% discount if PWD or Senior
if ($discountType === 'pwd' || $discountType === 'senior') {
    $total *= 0.8;
}

// Insert into orders table, include discount type
$stmt = $conn->prepare("INSERT INTO orders (customer_name, total_amount, status, discount_type) VALUES (?, ?, 'Completed', ?)");
$stmt->bind_param("sds", $customer_name, $total, $discountType);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to insert order.']);
    exit;
}
$order_id = $stmt->insert_id;
$stmt->close();

// Insert order items
$stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
foreach ($cart as $item) {
    $stmt->bind_param("iiid", $order_id, $item['id'], $item['qty'], $item['price']);
    $stmt->execute();
}
$stmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Order placed successfully.',
    'order_id' => $order_id
]);
?>
