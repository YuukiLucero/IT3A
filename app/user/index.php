
<?php
require_once(__DIR__ . '/../../config/config.php');

$message = '';

// Customization prices (all included in the coffin plan)
$materials = [
    'Ordinary Wood' => 0,
    'Mahogany' => 0,
    'Narra' => 0,
    'Steel' => 0
];

$sizes = [
    'S' => 0,
    'M' => 0,
    'L' => 0,
    'XL' => 0
];

$colors = [
    'Natural' => 0,
    'Brown' => 0,
    'Dark Brown' => 0,
    'Black' => 0,
    'White' => 0,
    'Silver' => 0
];

$designs = [
    'Simple Design' => 0,
    'Classic Design' => 0,
    'Elegant Design' => 0,
    'Modern Design' => 0
];

$interiors = [
    'Standard Interior' => 0,
    'White Interior' => 0,
    'Cream Interior' => 0,
    'Velvet Interior' => 0,
    'Blue Interior' => 0
];

$handles = [
    'Standard' => 0,
    'Gold' => 0,
    'Silver' => 0
];

// Get available coffins
$stmt = $pdo->query("SELECT * FROM coffins ORDER BY coffin_id ASC");
$coffins = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available customers
$stmt = $pdo->query("
    SELECT customer_id, customer_first_name, customer_last_name
    FROM customers
    ORDER BY customer_id ASC
");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Place order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customer_id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
    $coffin_id = filter_input(INPUT_POST, 'coffin_id', FILTER_VALIDATE_INT);

    $material = $_POST['material'] ?? '';
    $size = $_POST['size'] ?? '';
    $color = $_POST['color'] ?? '';
    $design = $_POST['design'] ?? '';
    $interior = $_POST['interior'] ?? '';
    $handle = $_POST['handle'] ?? '';
    $engraving = trim($_POST['engraving'] ?? '');
    $customization_message = trim($_POST['customization_message'] ?? '');

    // Validate customization selections
    if (
        !$customer_id ||
        !$coffin_id ||
        !isset($materials[$material]) ||
        !isset($sizes[$size]) ||
        !isset($colors[$color]) ||
        !isset($designs[$design]) ||
        !isset($interiors[$interior]) ||
        !isset($handles[$handle]) ||
        strlen($engraving) > 100 ||
        strlen($customization_message) > 2000
    ) {
        $message = "Invalid selection. Please check your customization options.";
    } else {

        try {

            // Get selected customer
            $stmt = $pdo->prepare("
                SELECT customer_id
                FROM customers
                WHERE customer_id = ?
            ");

            $stmt->execute([$customer_id]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$customer) {
                $message = "Selected customer does not exist.";
            } else {

                // Get selected coffin
                $stmt = $pdo->prepare("
                    SELECT coffin_id, coffin_price
                    FROM coffins
                    WHERE coffin_id = ?
                ");

                $stmt->execute([$coffin_id]);
                $coffin = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$coffin) {
                    $message = "Selected coffin does not exist.";
                } else {

                    // Calculate total price (coffin plan price only)
                    $total = $coffin['coffin_price'];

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
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $coffin_id,
                        $material,
                        $size,
                        $color,
                        $design,
                        $interior,
                        $handle,
                        $engraving,
                        $customization_message
                    ]);

                    // Get newly created customization ID
                    $customization_id = $pdo->lastInsertId();

                    // Save order
                    $stmt = $pdo->prepare("
                        INSERT INTO orders (
                            customer_id,
                            customization_id,
                            order_date,
                            order_total,
                            order_status
                        ) VALUES (?, ?, NOW(), ?, ?)
                    ");

                    $stmt->execute([
                        $customer['customer_id'],
                        $customization_id,
                        $total,
                        'Pending'
                    ]);

                    // Redirect after successful order
                    header('Location: index.php?success=1');
                    exit;
                }
            }

        } catch (PDOException $e) {
            error_log("Order placement error: " . $e->getMessage());
            $message = "Unable to place your order. Please try again.";
        }
    }
}

// Success message
if (isset($_GET['success'])) {
    $message = "Your coffin order has been placed successfully!";
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Coffin ProMax</title>
</head>

<body>

    <h1>Welcome to Coffin ProMax</h1>

    <p>Customize your own coffin according to your preferences.</p>

    <a href="../auth/signout.php">Sign Out</a>

    <hr>

    <h2>Customize Your Coffin</h2>

    <p>
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        // Customer Selection
        <h3>Select Customer</h3>

        <label>Customer Name:</label>

        <select name="customer_id" id="customer_id" required>

            <option value="">
                Select Customer
            </option>

            <?php foreach ($customers as $customer): ?>

                <option
                    value="<?php echo $customer['customer_id']; ?>"
                    <?php echo (isset($_POST['customer_id']) && $_POST['customer_id'] == $customer['customer_id']) ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($customer['customer_first_name'] . ' ' . $customer['customer_last_name']); ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Coffin Selection
        <h3>Select Coffin</h3>

        <label>Coffin Type:</label>

        <select name="coffin_id" id="coffin_id" required>

            <option value="" data-price="0">
                Select Coffin
            </option>

            <?php foreach ($coffins as $coffin): ?>

                <option
                    value="<?php echo $coffin['coffin_id']; ?>"
                    data-price="<?php echo $coffin['coffin_price']; ?>"
                >
                    <?php echo htmlspecialchars($coffin['coffin_type']); ?>
                    - ₱<?php echo number_format($coffin['coffin_price'], 2); ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Material
        <h3>Choose Material</h3>

        <select name="material" id="material" required>

            <?php foreach ($materials as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Size
        <h3>Choose Size</h3>

        <select name="size" id="size" required>

            <?php foreach ($sizes as $name => $price): ?>

                <option
                    value="<?php echo $name; ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo $name; ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Color
        <h3>Choose Color</h3>

        <select name="color" id="color" required>

            <?php foreach ($colors as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Design
        <h3>Choose Design</h3>

        <select name="design" id="design" required>

            <?php foreach ($designs as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Interior
        <h3>Choose Interior</h3>

        <select name="interior" id="interior" required>

            <?php foreach ($interiors as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Handle
        <h3>Choose Handle</h3>

        <select name="handle" id="handle" required>

            <?php foreach ($handles as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                </option>

            <?php endforeach; ?>

        </select>

        // Engraving
        <h3>Engraving</h3>

        <input
            type="text"
            name="engraving"
            maxlength="100"
            placeholder="Enter engraving text (optional)"
        >

        <!-- Customization Suggestion -->
        <h3>Customization Suggestions</h3>

        <p>Have a specific coffin design in mind? Tell us your ideas or preferred details.</p>

        <textarea
            name="customization_message"
            rows="5"
            maxlength="2000"
            placeholder="Describe your preferred coffin design here (optional)"
        ></textarea>

        // Price Summary

        <h2>Price Summary</h2>

        <p>
            Total Price:
            <strong id="totalPrice">₱0.00</strong>
        </p>

        <button type="submit">
            Avail Plan
        </button>

    </form>

    <hr>

    <script>

        function calculateTotal() {

            let total = 0;

            // Get coffin price
            let coffin = document.getElementById("coffin_id");

            let selectedCoffin =
                coffin.options[coffin.selectedIndex];

            total = Number(selectedCoffin.dataset.price || 0);

            // Display total price
            document.getElementById("totalPrice").textContent =
                "₱" + total.toLocaleString("en-PH", {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

        }

        // Update price whenever coffin selection changes
        document.getElementById("coffin_id").addEventListener("change", calculateTotal);

        // Calculate initial price
        calculateTotal();

    </script>

</body>
</html>
