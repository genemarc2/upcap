<?php
include '../includes/auth.php';
include '../includes/db.php';

// RESTORE INGREDIENT
if (isset($_POST['restore'])) {
    $id = $_POST['ingredient_id'];

    // Copy back to ingredients
    $stmt = $conn->prepare("INSERT INTO ingredients (name, unit, stock_quantity, minimum_threshold, category)
                            SELECT name, unit, stock_quantity, minimum_threshold, category 
                            FROM archived_ingredients WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // Delete from archive
    $stmt = $conn->prepare("DELETE FROM archived_ingredients WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

// Fetch archived
$result = $conn->query("SELECT * FROM archived_ingredients ORDER BY name ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Archived Ingredients</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f5f5f5; color: #222; }
        .card { border-radius: 12px; background-color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .btn-restore { background-color: #5d4037; color: #fff; border: none; }
        .btn-restore:hover { background-color: #d7ccc8; color: #222; }
        .btn-back { background-color: #5d4037; color: #fff; border: none; }
        .btn-back:hover { background-color: #d7ccc8; color: #222; }
    </style>
</head>
<body>
<div class="container mt-5">
    <h2 class="mb-4">Archived Ingredients</h2>

    <?php if ($result->num_rows === 0): ?>
        <div class="alert alert-info mt-4">No archived ingredients.</div>
    <?php else: ?>
        <div class="row mt-4">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($row['name']) ?></h5>
                            <p class="card-text mb-1"><strong>Category:</strong> <?= htmlspecialchars($row['category']) ?></p>
                            <p class="card-text mb-1"><strong>Unit:</strong> <?= htmlspecialchars($row['unit']) ?></p>
                            <p class="card-text mb-1"><strong>Stock Qty:</strong> <?= number_format($row['stock_quantity'], 2) ?></p>
                            <p class="card-text mb-1"><strong>Threshold:</strong> <?= htmlspecialchars($row['minimum_threshold']) ?></p>
                            <p class="card-text text-muted"><small>Archived: <?= date('M d, Y h:i A', strtotime($row['date_archived'])) ?></small></p>
                            <form method="POST" class="mt-2">
                                <input type="hidden" name="ingredient_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="restore" class="btn btn-restore btn-sm w-100" onclick="return confirm('Restore this ingredient?')">Restore</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <a href="ingredients.php" class="btn btn-back mt-3">← Back to Ingredients</a>
</div>
</body>
</html>
