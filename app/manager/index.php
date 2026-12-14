
<?php
// Database Connection
$host = 'localhost';
$db = 'coffin_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
}

session_start();

$section = $_GET['section'] ?? 'customers';
$action = $_GET['action'] ?? '';
$id = (int)($_GET['id'] ?? 0);

$allowedSections = ['customers', 'coffins', 'orders'];
if (!in_array($section, $allowedSections, true)) {
    $section = 'customers';
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['form_action'] ?? '';
    $recordId = (int)($_POST['id'] ?? 0);

    try {
        if ($postAction === 'delete') {
            $tables = [
                'customers' => 'customers',
                'coffins' => 'coffins',
                'orders' => 'orders'
            ];

            $idColumns = [
                'customers' => 'customer_id',
                'coffins' => 'coffin_id',
                'orders' => 'order_id'
            ];

            if (isset($tables[$section]) && $recordId > 0) {
                $stmt = $pdo->prepare(
                    "DELETE FROM {$tables[$section]} WHERE {$idColumns[$section]} = ?"
                );
                $stmt->execute([$recordId]);
                $_SESSION['alert'] = 'Record deleted successfully.';
            }

        } elseif ($section === 'customers' && in_array($postAction, ['create', 'update'], true)) {

            $firstName = trim($_POST['customer_first_name'] ?? '');
            $lastName = trim($_POST['customer_last_name'] ?? '');
            $contact = trim($_POST['customer_contact'] ?? '');
            $address = trim($_POST['customer_address'] ?? '');

            if ($firstName !== '' && $lastName !== '' && $contact !== '' && $address !== '') {
                if ($postAction === 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO customers
                            (customer_first_name, customer_last_name, customer_contact, customer_address)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$firstName, $lastName, $contact, $address]);
                    $_SESSION['alert'] = 'Customer added successfully.';

                } else {
                    $stmt = $pdo->prepare("
                        UPDATE customers
                        SET customer_first_name = ?,
                            customer_last_name = ?,
                            customer_contact = ?,
                            customer_address = ?
                        WHERE customer_id = ?
                    ");
                    $stmt->execute([$firstName, $lastName, $contact, $address, $recordId]);
                    $_SESSION['alert'] = 'Customer updated successfully.';
                }
            } else {
                $_SESSION['alert'] = 'Please fill in all customer fields.';
            }

        } elseif ($section === 'coffins' && in_array($postAction, ['create', 'update'], true)) {

            $type = trim($_POST['coffin_type'] ?? '');
            $material = trim($_POST['coffin_material'] ?? '');
            $size = $_POST['coffin_size'] ?? '';
            $color = trim($_POST['coffin_color'] ?? '');
            $price = (float)($_POST['coffin_price'] ?? 0);

            if (
                $type !== '' &&
                $material !== '' &&
                in_array($size, ['S', 'M', 'L', 'XL'], true) &&
                $color !== '' &&
                $price >= 0
            ) {
                if ($postAction === 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO coffins
                            (coffin_type, coffin_material, coffin_size, coffin_color, coffin_price)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$type, $material, $size, $color, $price]);
                    $_SESSION['alert'] = 'Coffin added successfully.';

                } else {
                    $stmt = $pdo->prepare("
                        UPDATE coffins
                        SET coffin_type = ?,
                            coffin_material = ?,
                            coffin_size = ?,
                            coffin_color = ?,
                            coffin_price = ?
                        WHERE coffin_id = ?
                    ");
                    $stmt->execute([$type, $material, $size, $color, $price, $recordId]);
                    $_SESSION['alert'] = 'Coffin updated successfully.';
                }
            } else {
                $_SESSION['alert'] = 'Please enter valid coffin information.';
            }

        } elseif ($section === 'orders' && in_array($postAction, ['create', 'update'], true)) {

            // Get selected customer and coffin
            $customerId = (int)($_POST['customer_id'] ?? 0);
            $coffinId = (int)($_POST['coffin_id'] ?? 0);

            // Get customization details
            $material = trim($_POST['customization_material'] ?? '');
            $size = trim($_POST['customization_size'] ?? '');
            $color = trim($_POST['customization_color'] ?? '');
            $design = trim($_POST['customization_design'] ?? '');
            $interior = trim($_POST['customization_interior'] ?? '');
            $handle = trim($_POST['customization_handle'] ?? '');
            $engraving = trim($_POST['customization_engraving'] ?? '');
            $customizationMessage = trim($_POST['customization_message'] ?? '');

            $status = trim($_POST['order_status'] ?? '');

            // Get selected coffin details and price
            $stmt = $pdo->prepare("
                SELECT coffin_id, coffin_price
                FROM coffins
                WHERE coffin_id = ?
            ");
            $stmt->execute([$coffinId]);
            $coffin = $stmt->fetch();

            // Validate selected customer
            $stmt = $pdo->prepare("
                SELECT customer_id
                FROM customers
                WHERE customer_id = ?
            ");
            $stmt->execute([$customerId]);
            $selectedCustomer = $stmt->fetch();

            $validMaterials = ['Ordinary Wood', 'Mahogany', 'Narra', 'Steel'];
            $validSizes = ['S', 'M', 'L', 'XL'];
            $validColors = ['Natural', 'Brown', 'Dark Brown', 'Black', 'White', 'Silver'];
            $validDesigns = [
                'Simple Design',
                'Classic Design',
                'Elegant Design',
                'Modern Design'
            ];
            $validInteriors = [
                'Standard Interior',
                'White Interior',
                'Cream Interior',
                'Velvet Interior',
                'Blue Interior'
            ];
            $validHandles = ['Standard', 'Gold', 'Silver'];
            $validStatuses = ['Pending', 'In Progress', 'Completed', 'Cancelled'];

            if (
                $customerId > 0 &&
                $selectedCustomer &&
                $coffin &&
                in_array($material, $validMaterials, true) &&
                in_array($size, $validSizes, true) &&
                in_array($color, $validColors, true) &&
                in_array($design, $validDesigns, true) &&
                in_array($interior, $validInteriors, true) &&
                in_array($handle, $validHandles, true) &&
                strlen($engraving) <= 100 &&
                strlen($customizationMessage) <= 2000 &&
                in_array($status, $validStatuses, true)
            ) {
                $total = (float)$coffin['coffin_price'];

                // Start transaction
                $pdo->beginTransaction();

                if ($postAction === 'create') {

                    // Save customization details
                    $stmt = $pdo->prepare("
                        INSERT INTO customizations (
                            coffin_id,
                            customization_material,
                            customization_size,
                            customization_color,
                            customization_design,
                            customization_interior,
                            customization_handle,
                            customization_engraving,
                            customization_message
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $coffinId,
                        $material,
                        $size,
                        $color,
                        $design,
                        $interior,
                        $handle,
                        $engraving !== '' ? $engraving : null,
                        $customizationMessage !== '' ? $customizationMessage : null
                    ]);

                    // Get newly created customization ID
                    $customizationId = $pdo->lastInsertId();

                    // Save order
                    $stmt = $pdo->prepare("
                        INSERT INTO orders (
                            customer_id,
                            customization_id,
                            order_date,
                            order_total,
                            order_status
                        )
                        VALUES (?, ?, NOW(), ?, ?)
                    ");

                    $stmt->execute([
                        $customerId,
                        $customizationId,
                        $total,
                        $status
                    ]);

                    $pdo->commit();

                    $_SESSION['alert'] = 'Order created successfully.';

                } else {

                    // Get existing customization ID
                    $stmt = $pdo->prepare("
                        SELECT customization_id
                        FROM orders
                        WHERE order_id = ?
                    ");
                    $stmt->execute([$recordId]);
                    $existingOrder = $stmt->fetch();

                    if (!$existingOrder) {
                        throw new Exception('Order not found.');
                    }

                    $customizationId = $existingOrder['customization_id'];

                    // Update customization details
                    $stmt = $pdo->prepare("
                        UPDATE customizations
                        SET coffin_id = ?,
                            customization_material = ?,
                            customization_size = ?,
                            customization_color = ?,
                            customization_design = ?,
                            customization_interior = ?,
                            customization_handle = ?,
                            customization_engraving = ?,
                            customization_message = ?
                        WHERE customization_id = ?
                    ");

                    $stmt->execute([
                        $coffinId,
                        $material,
                        $size,
                        $color,
                        $design,
                        $interior,
                        $handle,
                        $engraving !== '' ? $engraving : null,
                        $customizationMessage !== '' ? $customizationMessage : null,
                        $customizationId
                    ]);

                    // Update order details
                    $stmt = $pdo->prepare("
                        UPDATE orders
                        SET customer_id = ?,
                            order_total = ?,
                            order_status = ?
                        WHERE order_id = ?
                    ");

                    $stmt->execute([
                        $customerId,
                        $total,
                        $status,
                        $recordId
                    ]);

                    $pdo->commit();

                    $_SESSION['alert'] = 'Order updated successfully.';
                }

            } else {
                $_SESSION['alert'] = 'Please complete all required order fields and select valid records.';
            }
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['alert'] = 'Unable to complete the action: ' . $e->getMessage();
    }

    header("Location: index.php?section=" . urlencode($section));
    exit;
}

// Load data for the selected section
$rows = [];
$edit = null;

if ($section === 'customers') {

    $rows = $pdo->query("
        SELECT * FROM customers
        ORDER BY customer_id DESC
    ")->fetchAll();

    if ($action === 'update') {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
        $stmt->execute([$id]);
        $edit = $stmt->fetch();
    }

} elseif ($section === 'coffins') {

    $rows = $pdo->query("
        SELECT * FROM coffins
        ORDER BY coffin_id DESC
    ")->fetchAll();

    if ($action === 'update') {
        $stmt = $pdo->prepare("SELECT * FROM coffins WHERE coffin_id = ?");
        $stmt->execute([$id]);
        $edit = $stmt->fetch();
    }

} elseif ($section === 'orders') {

    // Load orders using the correct database relationships
    $stmt = $pdo->query("
        SELECT
            o.order_id,
            o.customer_id,
            o.customization_id,
            o.order_date,
            o.order_total,
            o.order_status,

            c.customer_first_name,
            c.customer_last_name,
            c.customer_contact,

            cu.customization_material,
            cu.customization_size,
            cu.customization_color,
            cu.customization_design,
            cu.customization_interior,
            cu.customization_handle,
            cu.customization_engraving,
            cu.customization_message,

            co.coffin_id,
            co.coffin_type,
            co.coffin_price

        FROM orders o

        INNER JOIN customers c
            ON o.customer_id = c.customer_id

        INNER JOIN customizations cu
            ON o.customization_id = cu.customization_id

        INNER JOIN coffins co
            ON cu.coffin_id = co.coffin_id

        ORDER BY o.order_id DESC
    ");

    $rows = $stmt->fetchAll();

    // Load customers for the order form
    $customers = $pdo->query("
        SELECT
            customer_id,
            customer_first_name,
            customer_last_name,
            customer_contact
        FROM customers
        ORDER BY customer_first_name
    ")->fetchAll();

    // Load available coffins
    $coffins = $pdo->query("
        SELECT coffin_id, coffin_type, coffin_material, coffin_size, coffin_color, coffin_price
        FROM coffins
        ORDER BY coffin_id DESC
    ")->fetchAll();

    if ($action === 'update') {
        $stmt = $pdo->prepare("
            SELECT
                o.*,
                cu.customization_material,
                cu.customization_size,
                cu.customization_color,
                cu.customization_design,
                cu.customization_interior,
                cu.customization_handle,
                cu.customization_engraving,
                cu.customization_message,
                cu.coffin_id
            FROM orders o
            INNER JOIN customizations cu
                ON o.customization_id = cu.customization_id
            WHERE o.order_id = ?
        ");
        $stmt->execute([$id]);
        $edit = $stmt->fetch();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coffin ProMax System</title>
</head>
<body>

    <h1>Coffin ProMax System</h1>

    <nav>
        <a href="index.php?section=customers">Customers</a> |
        <a href="index.php?section=coffins">Coffins</a> |
        <a href="index.php?section=orders">Orders</a>
    </nav>

    <hr>

    <?php if (isset($_SESSION['alert'])): ?>
        <p><?= e($_SESSION['alert']) ?></p>
        <?php unset($_SESSION['alert']); ?>
    <?php endif; ?>


    <?php if ($section === 'customers'): ?>

        <h2>Customers</h2>

        <?php if ($action !== 'create' && $action !== 'update'): ?>

            <p><a href="index.php?section=customers&action=create">Add Customer</a></p>

            <table border="1" cellpadding="8">
                <tr>
                    <th>ID</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Contact</th>
                    <th>Address</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>

                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['customer_id']) ?></td>
                        <td><?= e($row['customer_first_name']) ?></td>
                        <td><?= e($row['customer_last_name']) ?></td>
                        <td><?= e($row['customer_contact']) ?></td>
                        <td><?= e($row['customer_address']) ?></td>
                        <td><?= e($row['customer_created_at']) ?></td>
                        <td>
                            <a href="index.php?section=customers&action=update&id=<?= e($row['customer_id']) ?>">Edit</a>

                            <form method="POST" style="display:inline">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?= e($row['customer_id']) ?>">
                                <button type="submit" onclick="return confirm('Delete this customer?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

        <?php else: ?>

            <h3><?= $action === 'create' ? 'Add Customer' : 'Update Customer' ?></h3>

            <form method="POST">
                <input type="hidden" name="form_action" value="<?= e($action) ?>">
                <input type="hidden" name="id" value="<?= e($id) ?>">

                <p>
                    <label>First Name</label><br>
                    <input type="text" name="customer_first_name" value="<?= e($edit['customer_first_name'] ?? '') ?>" required>
                </p>

                <p>
                    <label>Last Name</label><br>
                    <input type="text" name="customer_last_name" value="<?= e($edit['customer_last_name'] ?? '') ?>" required>
                </p>

                <p>
                    <label>Contact</label><br>
                    <input type="text" name="customer_contact" value="<?= e($edit['customer_contact'] ?? '') ?>" required>
                </p>

                <p>
                    <label>Address</label><br>
                    <input type="text" name="customer_address" value="<?= e($edit['customer_address'] ?? '') ?>" required>
                </p>

                <button type="submit"><?= $action === 'create' ? 'Save' : 'Update' ?></button>
                <a href="index.php?section=customers">Cancel</a>
            </form>

        <?php endif; ?>


    <?php elseif ($section === 'coffins'): ?>

        <h2>Coffins</h2>

        <?php if ($action !== 'create' && $action !== 'update'): ?>

            <p><a href="index.php?section=coffins&action=create">Add Coffin</a></p>

            <table border="1" cellpadding="8">
                <tr>
                    <th>ID</th>
                    <th>Type</th>
                    <th>Material</th>
                    <th>Size</th>
                    <th>Color</th>
                    <th>Price</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>

                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['coffin_id']) ?></td>
                        <td><?= e($row['coffin_type']) ?></td>
                        <td><?= e($row['coffin_material']) ?></td>
                        <td><?= e($row['coffin_size']) ?></td>
                        <td><?= e($row['coffin_color']) ?></td>
                        <td><?= e(number_format((float)$row['coffin_price'], 2)) ?></td>
                        <td><?= e($row['coffin_created_at']) ?></td>
                        <td>
                            <a href="index.php?section=coffins&action=update&id=<?= e($row['coffin_id']) ?>">Edit</a>

                            <form method="POST" style="display:inline">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?= e($row['coffin_id']) ?>">
                                <button type="submit" onclick="return confirm('Delete this coffin?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

        <?php else: ?>

            <h3><?= $action === 'create' ? 'Add Coffin' : 'Update Coffin' ?></h3>

            <form method="POST">
                <input type="hidden" name="form_action" value="<?= e($action) ?>">
                <input type="hidden" name="id" value="<?= e($id) ?>">

                <p>
                    <label>Type</label><br>
                    <input type="text" name="coffin_type" value="<?= e($edit['coffin_type'] ?? '') ?>" required>
                </p>

                <p>
                    <label>Material</label><br>
                    <input type="text" name="coffin_material" value="<?= e($edit['coffin_material'] ?? '') ?>" required>
                </p>

                <p>
                    <label>Size</label><br>
                    <select name="coffin_size" required>
                        <?php foreach (['S', 'M', 'L', 'XL'] as $size): ?>
                            <option value="<?= e($size) ?>" <?= (($edit['coffin_size'] ?? '') === $size) ? 'selected' : '' ?>>
                                <?= e($size) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Color</label><br>
                    <input type="text" name="coffin_color" value="<?= e($edit['coffin_color'] ?? '') ?>" required>
                </p>

                <p>
                    <label>Price</label><br>
                    <input type="number" name="coffin_price" min="0" step="0.01" value="<?= e($edit['coffin_price'] ?? '') ?>" required>
                </p>

                <button type="submit"><?= $action === 'create' ? 'Save' : 'Update' ?></button>
                <a href="index.php?section=coffins">Cancel</a>
            </form>

        <?php endif; ?>


    <?php elseif ($section === 'orders'): ?>

        <h2>Orders</h2>

        <?php if ($action !== 'create' && $action !== 'update'): ?>

            <p><a href="index.php?section=orders&action=create">Create Order</a></p>

            <table border="1" cellpadding="8">
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Coffin</th>
                    <th>Material</th>
                    <th>Size</th>
                    <th>Color</th>
                    <th>Design</th>
                    <th>Interior</th>
                    <th>Handle</th>
                    <th>Engraving</th>
                    <th>Customization Suggestions</th>
                    <th>Order Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['order_id']) ?></td>
                        <td>
                            <?= e($row['customer_first_name'] . ' ' . $row['customer_last_name']) ?>
                        </td>
                        <td><?= e($row['coffin_type']) ?></td>
                        <td><?= e($row['customization_material']) ?></td>
                        <td><?= e($row['customization_size']) ?></td>
                        <td><?= e($row['customization_color']) ?></td>
                        <td><?= e($row['customization_design']) ?></td>
                        <td><?= e($row['customization_interior']) ?></td>
                        <td><?= e($row['customization_handle']) ?></td>
                        <td><?= e($row['customization_engraving'] ?? '') ?></td>
                        <td><?= nl2br(e($row['customization_message'] ?? '')) ?></td>
                        <td><?= e($row['order_date']) ?></td>
                        <td><?= e(number_format((float)$row['order_total'], 2)) ?></td>
                        <td><?= e($row['order_status']) ?></td>
                        <td>
                            <a href="index.php?section=orders&action=update&id=<?= e($row['order_id']) ?>">Edit</a>

                            <form method="POST" style="display:inline">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?= e($row['order_id']) ?>">
                                <button type="submit" onclick="return confirm('Delete this order?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

        <?php else: ?>

            <h3><?= $action === 'create' ? 'Create Order' : 'Update Order' ?></h3>

            <form method="POST">
                <input type="hidden" name="form_action" value="<?= e($action) ?>">
                <input type="hidden" name="id" value="<?= e($id) ?>">

                <p>
                    <label>Customer</label><br>
                    <select name="customer_id" required>
                        <option value="">-- Select Customer --</option>

                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= e($customer['customer_id']) ?>"
                                <?= ((int)($edit['customer_id'] ?? 0) === (int)$customer['customer_id']) ? 'selected' : '' ?>>
                                <?= e(
                                    $customer['customer_first_name'] . ' ' .
                                    $customer['customer_last_name']
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Coffin</label><br>
                    <select name="coffin_id" required>
                        <option value="">-- Select Coffin --</option>

                        <?php foreach ($coffins as $coffin): ?>
                            <option value="<?= e($coffin['coffin_id']) ?>"
                                <?= ((int)($edit['coffin_id'] ?? 0) === (int)$coffin['coffin_id']) ? 'selected' : '' ?>>
                                <?= e(
                                    $coffin['coffin_type'] . ' - ' .
                                    $coffin['coffin_material'] . ' - ' .
                                    $coffin['coffin_size'] . ' - ' .
                                    $coffin['coffin_color'] . ' - ₱' .
                                    number_format((float)$coffin['coffin_price'], 2)
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Material</label><br>
                    <select name="customization_material" required>
                        <?php foreach (['Ordinary Wood', 'Mahogany', 'Narra', 'Steel'] as $material): ?>
                            <option value="<?= e($material) ?>"
                                <?= (($edit['customization_material'] ?? '') === $material) ? 'selected' : '' ?>>
                                <?= e($material) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Size</label><br>
                    <select name="customization_size" required>
                        <?php foreach (['S', 'M', 'L', 'XL'] as $size): ?>
                            <option value="<?= e($size) ?>"
                                <?= (($edit['customization_size'] ?? '') === $size) ? 'selected' : '' ?>>
                                <?= e($size) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Color</label><br>
                    <select name="customization_color" required>
                        <?php foreach (['Natural', 'Brown', 'Dark Brown', 'Black', 'White', 'Silver'] as $color): ?>
                            <option value="<?= e($color) ?>"
                                <?= (($edit['customization_color'] ?? '') === $color) ? 'selected' : '' ?>>
                                <?= e($color) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Design</label><br>
                    <select name="customization_design" required>
                        <?php foreach (['Simple Design', 'Classic Design', 'Elegant Design', 'Modern Design'] as $design): ?>
                            <option value="<?= e($design) ?>"
                                <?= (($edit['customization_design'] ?? 'Simple Design') === $design) ? 'selected' : '' ?>>
                                <?= e($design) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Interior</label><br>
                    <select name="customization_interior" required>
                        <?php foreach (['Standard Interior', 'White Interior', 'Cream Interior', 'Velvet Interior', 'Blue Interior'] as $interior): ?>
                            <option value="<?= e($interior) ?>"
                                <?= (($edit['customization_interior'] ?? 'Standard Interior') === $interior) ? 'selected' : '' ?>>
                                <?= e($interior) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Handle</label><br>
                    <select name="customization_handle" required>
                        <?php foreach (['Standard', 'Gold', 'Silver'] as $handle): ?>
                            <option value="<?= e($handle) ?>"
                                <?= (($edit['customization_handle'] ?? 'Standard') === $handle) ? 'selected' : '' ?>>
                                <?= e($handle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Engraving (Optional)</label><br>
                    <input
                        type="text"
                        name="customization_engraving"
                        maxlength="100"
                        value="<?= e($edit['customization_engraving'] ?? '') ?>"
                    >
                </p>

                <p>
                    <label>Customization Suggestions (Optional)</label><br>
                    <textarea
                        name="customization_message"
                        rows="5"
                        maxlength="2000"
                    ><?= e($edit['customization_message'] ?? '') ?></textarea>
                </p>

                <p>
                    <label>Order Status</label><br>
                    <select name="order_status" required>
                        <?php foreach (['Pending', 'In Progress', 'Completed', 'Cancelled'] as $status): ?>
                            <option value="<?= e($status) ?>"
                                <?= (($edit['order_status'] ?? 'Pending') === $status) ? 'selected' : '' ?>>
                                <?= e($status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    Order total is based on the selected coffin's price.
                </p>

                <button type="submit"><?= $action === 'create' ? 'Save Order' : 'Update Order' ?></button>
                <a href="index.php?section=orders">Cancel</a>
            </form>

        <?php endif; ?>

    <?php endif; ?>

    <p><a href="../auth/signout.php">Sign Out</a></p>

</body>
</html>
