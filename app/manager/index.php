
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

            // Get selected user and coffin
            $userId = (int)($_POST['user_id'] ?? 0);
            $coffinId = (int)($_POST['coffin_id'] ?? 0);

            // Get customization details
            $design = trim($_POST['order_design'] ?? '');
            $interior = trim($_POST['order_interior'] ?? '');
            $handle = trim($_POST['order_handle'] ?? '');
            $engraving = trim($_POST['order_engraving'] ?? '');

            $status = trim($_POST['order_status'] ?? '');

            // Get the selected coffin details and price
            $stmt = $pdo->prepare("
                SELECT coffin_material, coffin_size, coffin_color, coffin_price
                FROM coffins
                WHERE coffin_id = ?
            ");
            $stmt->execute([$coffinId]);
            $coffin = $stmt->fetch();

            // Validate selected user
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $selectedUser = $stmt->fetch();

            $validDesigns = ['Simple', 'Classic', 'Elegant', 'Modern'];
            $validInteriors = ['Standard', 'White', 'Cream', 'Velvet', 'Blue'];
            $validHandles = ['Standard', 'Gold', 'Silver'];

            if (
                $userId > 0 &&
                $selectedUser &&
                $coffin &&
                in_array($design, $validDesigns, true) &&
                in_array($interior, $validInteriors, true) &&
                in_array($handle, $validHandles, true) &&
                strlen($engraving) <= 100 &&
                $status !== ''
            ) {
                $total = (float)$coffin['coffin_price'];

                if ($postAction === 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO orders (
                            user_id,
                            coffin_id,
                            order_material,
                            order_size,
                            order_color,
                            order_design,
                            order_interior,
                            order_handle,
                            order_engraving,
                            order_total,
                            order_status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $userId,
                        $coffinId,
                        $coffin['coffin_material'],
                        $coffin['coffin_size'],
                        $coffin['coffin_color'],
                        $design,
                        $interior,
                        $handle,
                        $engraving !== '' ? $engraving : null,
                        $total,
                        $status
                    ]);

                    $_SESSION['alert'] = 'Order created successfully.';

                } else {
                    $stmt = $pdo->prepare("
                        UPDATE orders
                        SET user_id = ?,
                            coffin_id = ?,
                            order_material = ?,
                            order_size = ?,
                            order_color = ?,
                            order_design = ?,
                            order_interior = ?,
                            order_handle = ?,
                            order_engraving = ?,
                            order_total = ?,
                            order_status = ?
                        WHERE order_id = ?
                    ");

                    $stmt->execute([
                        $userId,
                        $coffinId,
                        $coffin['coffin_material'],
                        $coffin['coffin_size'],
                        $coffin['coffin_color'],
                        $design,
                        $interior,
                        $handle,
                        $engraving !== '' ? $engraving : null,
                        $total,
                        $status,
                        $recordId
                    ]);

                    $_SESSION['alert'] = 'Order updated successfully.';
                }

            } else {
                $_SESSION['alert'] = 'Please complete all required order fields and select valid records.';
            }
        }

    } catch (PDOException $e) {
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

    // Load orders using user_id instead of customer_id
    $stmt = $pdo->query("
        SELECT
            o.*,
            u.user_username,
            u.user_email,
            c.coffin_type
        FROM orders o
        INNER JOIN users u ON o.user_id = u.user_id
        INNER JOIN coffins c ON o.coffin_id = c.coffin_id
        ORDER BY o.order_id DESC
    ");

    $rows = $stmt->fetchAll();

    // Load registered users for the order form
    $customers = $pdo->query("
        SELECT user_id, user_username, user_email
        FROM users
        ORDER BY user_username
    ")->fetchAll();

    // Load available coffins
    $coffins = $pdo->query("
        SELECT coffin_id, coffin_type, coffin_material, coffin_size, coffin_color, coffin_price
        FROM coffins
        ORDER BY coffin_id DESC
    ")->fetchAll();

    if ($action === 'update') {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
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
                    <th>User</th>
                    <th>Coffin</th>
                    <th>Material</th>
                    <th>Size</th>
                    <th>Color</th>
                    <th>Design</th>
                    <th>Interior</th>
                    <th>Handle</th>
                    <th>Engraving</th>
                    <th>Order Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['order_id']) ?></td>
                        <td>
                            <?= e($row['user_username']) ?><br>
                            <?= e($row['user_email']) ?>
                        </td>
                        <td><?= e($row['coffin_type']) ?></td>
                        <td><?= e($row['order_material']) ?></td>
                        <td><?= e($row['order_size']) ?></td>
                        <td><?= e($row['order_color']) ?></td>
                        <td><?= e($row['order_design']) ?></td>
                        <td><?= e($row['order_interior']) ?></td>
                        <td><?= e($row['order_handle']) ?></td>
                        <td><?= e($row['order_engraving'] ?? '') ?></td>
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
                    <label>User</label><br>
                    <select name="user_id" required>
                        <option value="">-- Select User --</option>

                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= e($customer['user_id']) ?>"
                                <?= ((int)($edit['user_id'] ?? 0) === (int)$customer['user_id']) ? 'selected' : '' ?>>
                                <?= e($customer['user_username'] . ' - ' . $customer['user_email']) ?>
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
                                    $coffin['coffin_color'] . ' - ' .
                                    number_format((float)$coffin['coffin_price'], 2)
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Design</label><br>
                    <select name="order_design" required>
                        <?php foreach (['Simple', 'Classic', 'Elegant', 'Modern'] as $design): ?>
                            <option value="<?= e($design) ?>"
                                <?= (($edit['order_design'] ?? 'Simple') === $design) ? 'selected' : '' ?>>
                                <?= e($design) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Interior</label><br>
                    <select name="order_interior" required>
                        <?php foreach (['Standard', 'White', 'Cream', 'Velvet', 'Blue'] as $interior): ?>
                            <option value="<?= e($interior) ?>"
                                <?= (($edit['order_interior'] ?? 'Standard') === $interior) ? 'selected' : '' ?>>
                                <?= e($interior) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Handle</label><br>
                    <select name="order_handle" required>
                        <?php foreach (['Standard', 'Gold', 'Silver'] as $handle): ?>
                            <option value="<?= e($handle) ?>"
                                <?= (($edit['order_handle'] ?? 'Standard') === $handle) ? 'selected' : '' ?>>
                                <?= e($handle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Engraving (Optional)</label><br>
                    <input
                        type="text"
                        name="order_engraving"
                        maxlength="100"
                        value="<?= e($edit['order_engraving'] ?? '') ?>"
                    >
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
                    Material, size, and color will come from the selected coffin.
                    Order total is currently the selected coffin's price.
                </p>

                <button type="submit"><?= $action === 'create' ? 'Save Order' : 'Update Order' ?></button>
                <a href="index.php?section=orders">Cancel</a>
            </form>

        <?php endif; ?>

    <?php endif; ?>

    <p><a href="../auth/signout.php">Sign Out</a></p>

</body>
</html>
