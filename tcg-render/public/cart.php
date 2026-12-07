<?php
session_start();
require __DIR__ . '/db.php';

$_SESSION['cart'] ??= [];
$_SESSION['cart_token'] ??= bin2hex(random_bytes(32));
$cart = &$_SESSION['cart'];

$products = $pdo->query(
    'SELECT product_id, name, price, stock_quantity
     FROM public.products
     WHERE is_active = true'
)->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['cart_token'], $token)) {
        http_response_code(403);
        exit('Invalid cart request.');
    }

    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';

    if (!$productId || $productId < 1) {
        $message = 'Choose a valid product.';
    } elseif ($action === 'remove') {
        unset($cart[$productId]);
    } elseif ($action === 'add' || $action === 'update') {
        $quantity = $action === 'add'
            ? ($cart[$productId] ?? 0) + 1
            : filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if (!isset($products[$productId])) {
            $message = 'This product is no longer available.';
        } elseif (!is_int($quantity) || $quantity < 1) {
            $message = 'Enter a quantity of at least 1.';
        } elseif ($quantity > (int) $products[$productId]['stock_quantity']) {
            $message = 'There is not enough stock for that quantity.';
        } else {
            $cart[$productId] = $quantity;
        }
    }

    $_SESSION['cart_message'] = $message;
    header('Location: cart.php', true, 303);
    exit;
}

$subtotalCents = 0;
$canCalculateTotal = true;
$taxRate = 0.06625; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="styles.css">
    <title>Shopping Cart</title>
</head>
<body>
    <main class="storefront">

        <header class="store-header">
            <h1>Shopping Cart</h1>
            <a class="store-button" href="index.php">Continue Shopping</a>
        </header>
         <p class="notice">
            <strong>Notice:</strong>
                All orders are simulated. This site does not collect credit card information or process payments.
        </p>
        
        <?php if ($message !== ''): ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if (!$cart): ?>
            <p>Your cart is empty.</p>
        <?php endif; ?>

        <?php foreach ($cart as $productId => $quantity): ?>
            <?php
            $product = $products[$productId] ?? null;
            $stock = (int) ($product['stock_quantity'] ?? 0);
            $name = $product['name'] ?? "Product #$productId";
            $lineCents = 0;

            if ($product && $quantity <= $stock) {
                $unitCents = (int) round((float) $product['price'] * 100);
                $lineCents = $unitCents * $quantity;
                $subtotalCents += $lineCents;
            } 
            else {
                $canCalculateTotal = false;
            }
            ?>

            <h2><?= (int) $quantity ?> × <?= htmlspecialchars($name) ?></h2>

            <?php if (!$product || $stock === 0): ?>
                <p>This item is unavailable. Remove it to update your total.</p>
            <?php elseif ($quantity > $stock): ?>
                <p>Only <?= $stock ?> in stock. Reduce the quantity or remove this item.</p>
            <?php else: ?>
                <p>Item total: $<?= number_format($lineCents / 100, 2) ?></p>
            <?php endif; ?>

            <form method="post" action="cart.php">
                <input type="hidden" name="token" value="<?= $_SESSION['cart_token'] ?>">
                <input type="hidden" name="product_id" value="<?= (int) $productId ?>">

                <?php if ($stock > 0): ?>
                    <label>
                        Quantity
                        <input type="number" name="quantity" min="1" max="<?= $stock ?>"
                            value="<?= min($quantity, $stock) ?>" required>
                        </label>
                    <button type="submit" name="action" value="update">Update</button>
                <?php endif; ?>

                <button type="submit" name="action" value="remove" formnovalidate>Remove</button>
            </form>
        <?php endforeach; ?>

        <?php if ($cart && $canCalculateTotal): ?>
            <?php $taxCents = (int) round($subtotalCents * $taxRate); ?>
            <hr>
            <p>Subtotal: $<?= number_format($subtotalCents / 100, 2) ?></p>
            <p>Tax: $<?= number_format($taxCents / 100, 2) ?></p>
            <p><strong>Total: $<?= number_format(($subtotalCents + $taxCents) / 100, 2) ?></strong></p>
            <p><a class="store-button" href="checkout.php">Go to Checkout</a></p>
        <?php endif; ?>
    </main>
</body>
</html>