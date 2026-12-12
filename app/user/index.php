<?php
require_once(__DIR__ . '/../../config/config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$message = '';

// Customization prices
$materials = [
    'Ordinary Wood' => 0,
    'Mahogany' => 3000,
    'Narra' => 5000,
    'Steel' => 7000
];

$sizes = [
    'S' => 0,
    'M' => 1000,
    'L' => 2000,
    'XL' => 3000
];

$colors = [
    'Natural' => 0,
    'Brown' => 500,
    'Dark Brown' => 500,
    'Black' => 500,
    'White' => 500,
    'Silver' => 500
];

$designs = [
    'Simple Design' => 0,
    'Classic Design' => 1000,
    'Elegant Design' => 2000,
    'Modern Design' => 2500
];

$interiors = [
    'Standard Interior' => 0,
    'White Interior' => 1000,
    'Cream Interior' => 1500,
    'Velvet Interior' => 2000,
    'Blue Interior' => 2000
];

$handles = [
    'Standard' => 0,
    'Gold' => 1000,
    'Silver' => 1000
];

// Get available coffins
$stmt = $pdo->query("SELECT * FROM coffins ORDER BY coffin_id ASC");
$coffins = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Place order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $coffin_id = filter_input(INPUT_POST, 'coffin_id', FILTER_VALIDATE_INT);

    $material = $_POST['material'] ?? '';
    $size = $_POST['size'] ?? '';
    $color = $_POST['color'] ?? '';
    $design = $_POST['design'] ?? '';
    $interior = $_POST['interior'] ?? '';
    $handle = $_POST['handle'] ?? '';
    $engraving = trim($_POST['engraving'] ?? '');

    // Validate customization selections
    if (
        !$coffin_id ||
        !isset($materials[$material]) ||
        !isset($sizes[$size]) ||
        !isset($colors[$color]) ||
        !isset($designs[$design]) ||
        !isset($interiors[$interior]) ||
        !isset($handles[$handle]) ||
        strlen($engraving) > 100
    ) {
        $message = "Invalid selection. Please check your customization options.";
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

            // Calculate total price
            $total =
                $coffin['coffin_price'] +
                $materials[$material] +
                $sizes[$size] +
                $colors[$color] +
                $designs[$design] +
                $interiors[$interior] +
                $handles[$handle];

            // Save order directly in orders table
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
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $user_id,
                $coffin_id,
                $material,
                $size,
                $color,
                $design,
                $interior,
                $handle,
                $engraving,
                $total,
                'Pending'
            ]);

            // Redirect after successful order
            header('Location: index.php?success=1');
            exit;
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

        <!-- Coffin Selection -->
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

        <!-- Material -->
        <h3>Choose Material</h3>

        <select name="material" id="material" required>

            <?php foreach ($materials as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                    - <?php echo $price == 0 ? 'Included' : '₱' . number_format($price, 2); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- Size -->
        <h3>Choose Size</h3>

        <select name="size" id="size" required>

            <?php foreach ($sizes as $name => $price): ?>

                <option
                    value="<?php echo $name; ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo $name; ?>
                    - <?php echo $price == 0 ? 'Included' : '₱' . number_format($price, 2); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- Color -->
        <h3>Choose Color</h3>

        <select name="color" id="color" required>

            <?php foreach ($colors as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                    - <?php echo $price == 0 ? 'Included' : '₱' . number_format($price, 2); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- Design -->
        <h3>Choose Design</h3>

        <select name="design" id="design" required>

            <?php foreach ($designs as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                    - <?php echo $price == 0 ? 'Included' : '₱' . number_format($price, 2); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- Interior -->
        <h3>Choose Interior</h3>

        <select name="interior" id="interior" required>

            <?php foreach ($interiors as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                    - <?php echo $price == 0 ? 'Included' : '₱' . number_format($price, 2); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- Handle -->
        <h3>Choose Handle</h3>

        <select name="handle" id="handle" required>

            <?php foreach ($handles as $name => $price): ?>

                <option
                    value="<?php echo htmlspecialchars($name); ?>"
                    data-price="<?php echo $price; ?>"
                >
                    <?php echo htmlspecialchars($name); ?>
                    - <?php echo $price == 0 ? 'Included' : '₱' . number_format($price, 2); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- Engraving -->
        <h3>Engraving</h3>

        <input
            type="text"
            name="engraving"
            maxlength="100"
            placeholder="Enter engraving text (optional)"
        >

        <!-- Price Summary -->
        <h2>Price Summary</h2>

        <p>
            Total Price:
            <strong id="totalPrice">₱0.00</strong>
        </p>

        <button type="submit">
            Place Order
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

            total += Number(selectedCoffin.dataset.price || 0);

            // Get customization prices
            let fields = [
                "material",
                "size",
                "color",
                "design",
                "interior",
                "handle"
            ];

            fields.forEach(function(field) {

                let select = document.getElementById(field);

                let option =
                    select.options[select.selectedIndex];

                total += Number(option.dataset.price || 0);

            });

            // Display total price
            document.getElementById("totalPrice").textContent =
                "₱" + total.toLocaleString("en-PH", {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

        }

        // Update price whenever selection changes
        document.querySelectorAll("select").forEach(function(select) {

            select.addEventListener("change", calculateTotal);

        });

        // Calculate initial price
        calculateTotal();

    </script>

</body>
</html>