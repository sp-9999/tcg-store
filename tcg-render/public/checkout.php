<?php
    session_start();

    $orderId = $_SESSION['test_order_id'] ?? null;
    unset($_SESSION['test_order_id']);

    $cart = $_SESSION['cart'] ?? [];
    if(!$cart && $orderId === null){
        header('Location: cart.php');
        exit;
    }

    $_SESSION['cart_token'] ??= bin2hex(random_bytes(32));
    $error = '';

    if($_SERVER['REQUEST_METHOD'] === 'POST' && $cart){
        $token = $_POST['token'] ?? '';
        if(!is_string($token) || !hash_equals($_SESSION['cart_token'], $token)){
            http_response_code(403);
            exit('Invalid checkout request');
        }

        $name = trim((string) ($_POST['customer_name'] ?? ''));
        $email = trim((string) ($_POST['customer_email'] ?? ''));
        $address = trim((string) ($_POST['shipping_address'] ?? ''));

        if ($name === '' || strlen($name) > 150 || $address === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a name, a valid email, and a shipping address.';
        }
        else{
            try{
                require __DIR__ . '/db.php';
                $pdo->beginTransaction();

                $findProduct = $pdo->prepare(
                    'SELECT name, price, (price * 100)::bigint AS price_cents, stock_quantity
                    FROM public.products
                    WHERE product_id = ? and is_active = true
                    FOR UPDATE'
                );

                $items = [];
                $emailOrders = [];
                $subtotalCents = 0;
                ksort($cart, SORT_NUMERIC);

                foreach($cart as $productID => $quantity){
                    $findProduct->execute([$productID]);
                    $product = $findProduct->fetch(PDO::FETCH_ASSOC);

                    if(!$product || $quantity < 1 || $quantity > (int) $product['stock_quantity']){
                        $error = 'An item is unavailable or has insufficient stock. Check your cart.';
                        break;
                    }

                    $items[$productID] = $product['price'];
                    $emailOrders[] = [
                        'name' => $product['name'],
                        'units' => $quantity,
                        'price' => $product['price'],
                    ];
                    $subtotalCents += (int) $product['price_cents'] * $quantity;
                }

                if($error !== ''){
                    $pdo->rollBack();
                }
                else{
                    $subtotal = sprintf('%d.%02d', intdiv($subtotalCents, 100), $subtotalCents % 100);

                    $taxRate = 0.06625;
                    $taxCents = (int) round($subtotalCents * $taxRate);
                    $totalCents = $subtotalCents + $taxCents;

                    $tax = sprintf('%d.%02d', intdiv($taxCents, 100), $taxCents % 100);
                    $total = sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100);

                    $saveOrder = $pdo->prepare(
                        "INSERT INTO public.orders
                            (customer_name, customer_email, shipping_address, subtotal, tax, total, status)
                        VALUES (?, ?, ?, ?, ?, ?, 'pending')
                        RETURNING order_id"
                    );

                    $saveOrder >execute([$name, $email, $address, $subtotal, $tax, $total]);
                    $newOrderId = $saveOrder->fetchColumn();

                    $saveItem = $pdo->prepare(
                        'INSERT INTO public.order_items (order_id, product_id, quantity, price_each)
                        VALUES (?, ?, ?, ?)'
                    );

                    $reduceStock = $pdo->prepare(
                        'UPDATE public.products
                        SET stock_quantity = stock_quantity - ?
                        WHERE product_id = ?'
                    );

                    foreach($items as $productId => $priceEach){
                        $quantity = $cart[$productId];
                        $saveItem->execute([$newOrderId, $productId, $quantity, $priceEach]);
                        $reduceStock->execute([$quantity, $productId]);
                    }

                    $pdo->commit();
                    unset($_SESSION['cart']);
                    $_SESSION['test_order_id'] = $newOrderId;

                    $emailParams = [
                        'order_id' => (int) $newOrderId,
                        'customer_name' => $name,
                        'customer_email' => $email,
                        'orders' => $emailOrders,
                        'order_total' => $total,
                    ];

                    try{
                        require_once __DIR__ . '/order_email.php';
                        sendOrderEmails($emailParams);
                    }
                    catch(Throwable $e){
                        error_log("Order #$newOrderId: email setup failed: ". $e->getMessage());
                    }

                    header('Location: checkout.php', true, 303);
                    exit;
                }
            }
            catch(PDOException $e){
                if(isset($pdo) && $pdo->inTransaction()){
                    $pdo->rollBack();
                }

                error_log($e->getMessage());
                $error = 'The test order could not be saved. Check the Apache error log.';
            }
        }
    }
?>

<!DOCTYPE html>
<html lang='en'>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="styles.css">
        <title>Checkout</title>
    </head>
    <body>
        <main class="storefront">
            <header class="store-header">
                <h1>Checkout</h1>
                <a class="store-button" href="cart.php">Back to Cart</a>
            </header>
            <p class="notice">
                <strong>Notice:</strong>
                    All orders are simulated. This site does not collect credit card information or process payments.
            </p>

            <?php if($orderId !== null): ?>
                <p>Test order #<?= (int) $orderId ?> was placed.</p>
                <p><a href="index.php">Continue Shopping</a></p>
            <?php else: ?>
                <?php if ($error !== ''): ?>
                    <p role="alert"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <form method = "post" action = "checkout.php">
            
                    <input type="hidden" name = "token" value = "<?= $_SESSION['cart_token'] ?>">

                    <p>
                        <label for = "customer_name">Customer name</label><br>
                        <input type = "text" id = "customer_name" name = "customer_name" maxlength = "150" required>
                    </p>

                    <p>
                        <label for = "customer_email">Email</label><br>
                        <input type = "email" id = "customer_email" name = "customer_email" maxlength = "254" required>
                    </p>

                    <p>
                        <label for = "shipping_address">Shipping address</label><br>
                        <textarea id = "shipping_address" name = "shipping_address" rows = "3" cols = "40" required></textarea>
                    </p>

                        <button type = "submit">Place Test Order</button>
                    </form>
        
            <?php endif; ?>
        </main>
    </body>
</html>
