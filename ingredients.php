<?php
include '../includes/auth.php';
include '../includes/db.php';

// ADD INGREDIENT
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $unit = $_POST['unit'];
    $stock = $_POST['stock_quantity'];
    $threshold = $_POST['minimum_threshold'];
    $category = $_POST['category'];

    if (!empty($name) && !empty($unit)) {
        $stmt = $conn->prepare("INSERT INTO ingredients (name, unit, stock_quantity, minimum_threshold, category) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdds", $name, $unit, $stock, $threshold, $category);
        $stmt->execute();
        $stmt->close();
    }
}

// ARCHIVE INGREDIENT
if (isset($_POST['archive'])) {
    $id = $_POST['ingredient_id'];
    $stmt = $conn->prepare("SELECT * FROM ingredients WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $ingredient = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($ingredient) {
        $stmt = $conn->prepare("INSERT INTO archived_ingredients (name, unit, stock_quantity, minimum_threshold, category, date_archived) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssdds", $ingredient['name'], $ingredient['unit'], $ingredient['stock_quantity'], $ingredient['minimum_threshold'], $ingredient['category']);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM ingredients WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

// RESTOCK INGREDIENT
if (isset($_POST['restock'])) {
    $id = $_POST['ingredient_id'];
    $amount = $_POST['add_quantity'];
    $stmt = $conn->prepare("UPDATE ingredients SET stock_quantity = stock_quantity + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $id);
    $stmt->execute();
    $stmt->close();
}

// INGREDIENT CATEGORIES
$categories = [
    'Core Ingredients',
    'Dairy & Alternatives',
    'Flavoring & Sweeteners',
    'Food Items'
];

// FETCH INGREDIENTS BY CATEGORY
$ingredients_by_category = [];
foreach ($categories as $cat) {
    $stmt = $conn->prepare("SELECT * FROM ingredients WHERE category = ? ORDER BY name ASC");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $ingredients_by_category[$cat] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Ingredient Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fafafa; font-family: 'Segoe UI', sans-serif; }
        h2 { color: #222; font-weight: bold; }
        .category-tab { 
            cursor: pointer; 
            padding: 10px 20px; 
            border-radius: 20px; 
            background-color: #f0f0f0; 
            margin: 5px; 
            font-weight: 600; 
            transition: all 0.2s ease; 
        }
        .category-tab.active { background-color: #000; color: #fff; }
        .category-tab:hover { background-color: #ddd; transform: scale(1.05); }

        .product-card { 
            background: #fff; 
            border-radius: 12px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
            transition: all 0.3s ease; 
            padding: 15px;
            display: flex;
            flex-direction: column;
        }
        .product-card:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 6px 14px rgba(0,0,0,0.12); 
        }

        .btn-primary, .btn-success, .archive-btn, .restock-btn {
            border-radius: 8px;
            font-weight: 600;
        }

        .archive-btn { 
            font-size: 0.85rem; 
            background-color: #ff5252; 
            color: white; 
            border: none; 
            padding: 6px 10px; 
            cursor: pointer; 
            transition: background-color 0.2s ease; 
        }
        .archive-btn:hover { background-color: #e53935; }

        .restock-btn { 
            font-size: 0.85rem; 
            background-color: #000; 
            color: white; 
            border: none; 
            padding: 6px 10px; 
            cursor: pointer; 
            transition: background-color 0.2s ease; 
        }
        .restock-btn:hover { background-color: #333; }

        .form-control, .form-select { border-radius: 8px; }
        .btn-success { background-color: #000; border: none; }
        .btn-success:hover { background-color: #333; }
    </style>
</head>
<body class="p-4">

<div class="container mt-4">
    <h2 class="mb-4">Ingredient Management</h2>

    <div class="mb-3 d-flex gap-2">
        <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
        <a href="archived_ingredients.php" class="btn btn-outline-secondary">View Archived Ingredients</a>
    </div>

    <!-- Add Ingredient Form -->
    <form method="POST" class="row g-3 p-3 bg-white rounded shadow-sm mb-4">
        <div class="col-md-2"><input type="text" name="name" class="form-control" placeholder="Ingredient Name" required></div>
        <div class="col-md-2">
            <select name="unit" class="form-select" required>
                <option disabled selected>Choose Unit</option>
                <option value="g">Grams (g)</option>
                <option value="kg">Kilograms (kg)</option>
                <option value="ml">Milliliters (ml)</option>
                <option value="L">Liters (L)</option>
                <option value="pcs">Pieces (pcs)</option>
                <option value="pack">Pack</option>
                <option value="box">Box</option>
            </select>
        </div>
        <div class="col-md-2"><input type="number" step="0.01" name="stock_quantity" class="form-control" placeholder="Initial Qty" required></div>
        <div class="col-md-2"><input type="number" step="0.01" name="minimum_threshold" class="form-control" placeholder="Min Threshold" required></div>
        <div class="col-md-2">
            <select name="category" class="form-select" required>
                <option disabled selected>Choose Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>"><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" name="add" class="btn btn-success w-100">➕ Add</button></div>
    </form>

    <!-- Category Tabs -->
    <div class="d-flex flex-wrap mb-3">
        <?php foreach ($categories as $index => $cat): ?>
            <div class="category-tab <?= $index === 0 ? 'active' : '' ?>" onclick="showCategory('<?= $cat ?>')"><?= $cat ?></div>
        <?php endforeach; ?>
    </div>

    <!-- Ingredient Cards -->
    <?php foreach ($categories as $index => $cat): ?>
        <div class="row g-3 category-section" id="cat-<?= $cat ?>" style="<?= $index !== 0 ? 'display:none;' : '' ?>">
            <?php if (!empty($ingredients_by_category[$cat])): ?>
                <?php foreach ($ingredients_by_category[$cat] as $row): ?>
                    <div class="col-md-3">
                        <div class="product-card">
                            <h6><?= htmlspecialchars($row['name']) ?></h6>
                            <p class="text-muted mb-1">Unit: <?= htmlspecialchars($row['unit']) ?></p>
                            <p class="text-muted mb-1">Stock: <?= number_format($row['stock_quantity'], 2) ?></p>
                            <p class="text-muted mb-2">Threshold: <?= number_format($row['minimum_threshold'], 2) ?></p>
                            <p>
                                <?php if ($row['stock_quantity'] <= $row['minimum_threshold']): ?>
                                    <span class="badge bg-danger">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge bg-success">OK</span>
                                <?php endif; ?>
                            </p>

                            <!-- Archive -->
                            <form method="POST" class="d-inline mb-1">
                                <input type="hidden" name="ingredient_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="archive" class="archive-btn" onclick="return confirm('Archive this ingredient?')">Archive</button>
                            </form>

                            <!-- Restock -->
                            <button type="button" class="restock-btn" onclick="document.getElementById('restock-form-<?= $row['id'] ?>').style.display='block'">Restock</button>
                            <form method="POST" id="restock-form-<?= $row['id'] ?>" style="display:none;" class="mt-2">
                                <input type="hidden" name="ingredient_id" value="<?= $row['id'] ?>">
                                <input type="number" name="add_quantity" step="0.01" class="form-control mb-1" placeholder="Add Qty" required>
                                <button type="submit" name="restock" class="btn btn-sm btn-success w-100">Update</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No ingredients in this category.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<script>
function showCategory(cat) {
    document.querySelectorAll('.category-section').forEach(sec => sec.style.display = 'none');
    document.getElementById('cat-' + cat).style.display = 'flex';
    document.querySelectorAll('.category-tab').forEach(tab => tab.classList.remove('active'));
    event.target.classList.add('active');
}
</script>

</body>
</html>
