<?php
    session_start();

    $_SESSION['admin_token'] ??= bin2hex(random_bytes(32));
    $isOwner = $_SESSION['is_owner'] ?? false;
    $message = $_SESSION['admin_message'] ?? '';
    unset($_SESSION['admin_message']);

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $token = $_POST['token'] ?? '';

        if(!is_string($token) || !hash_equals($_SESSION['admin_token'], $token)){
            http_response_code(403);
            exit('Invalid request. Open admin.php again.');
        }

        $action = $_POST['action'] ?? '';
        if($action === 'login' && !$isOwner){
            $passwordHash = getenv('ADMIN_PASSWORD_HASH');
            if($passwordHash === false || $passwordHash === '') {
                error_log('Owner login check: ADMIN_PASSWORD_HASH is missing or empty.');
            }
            else {
                $hashInfo = password_get_info($passwordHash);
                if($passwordHash === false || $passwordHash === '') {
                    error_log('Owner login check: ADMIN_PASSWORD_HASH is missing or empty.');
                }
                else {
                    error_log('Owner login check: hash type is ' . $hashInfo['algoName']);
                }
            }
            $password = $_POST['password'] ?? '';

            if(is_string($passwordHash) && is_string($password) && password_verify($password, $passwordHash)){
                session_regenerate_id(true);
                $_SESSION['is_owner'] = true;
            }
            else{
                $_SESSION['admin_message'] = 'Incorrect owner password.';
            }
        }
        elseif($action ==='logout' && $isOwner){
            unset($_SESSION['is_owner'], $_SESSION['admin_token']);
        }
        elseif($action === 'add_product' && $isOwner){
            $name = trim(filter_input(INPUT_POST, 'name') ?? '');
            $description = trim(filter_input(INPUT_POST, 'description') ?? '');
            $game = filter_input(INPUT_POST, 'tcg_game');
            $price = trim(filter_input(INPUT_POST, 'price') ?? '');
            $stock = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 25],]);

            if($name === '' || strlen($name) > 150 || $description === '' 
                || !in_array($game, ['Pokemon', 'Yu-Gi-Oh!', 'One Piece'], true)
                || !preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $price)
                || (float) $price > 10000
                || !is_int($stock)){
                $_SESSION['admin_message'] = 'Check the product name, description, game, price, and stock.';
            }
            else{
                require __DIR__ . '/db.php';
            
                $insert = $pdo -> prepare(
                    'INSERT INTO public.products
                        (name, description, tcg_game, price, stock_quantity, is_active)
                    VALUES (?, ?, ?, ?, ?, true)'
                );
                
                $insert -> execute([$name, $description, $game, $price, $stock]);

                $_SESSION['admin_message'] = 'Product added.';
            }
        }
        elseif($action === 'delete_product' && $isOwner){
            $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
            
            if(!is_int($productId) || $productId < 1){
                $_SESSION['admin_message'] = 'Choose a valid product.';
            }
            else{
                require __DIR__ . '/db.php';

                $delete = $pdo->prepare(
                    'DELETE FROM public.products AS p
                    WHERE p.product_id = ? AND p.is_active = false AND NOT EXISTS(
                        SELECT 1
                        FROM public.order_items AS i
                        WHERE i.product_id = p.product_id
                    )'
                );

                $delete->execute([$productId]);

                $_SESSION['admin_message'] = $delete->rowCount() == 1
                    ? 'Notice: Product permanently deleted.'
                    : 'Notice: Product could not be deleted. It must be inactive and have no order history.';
            }
        }
        elseif($action === 'deactivate_product' && $isOwner){
            $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

            if(is_int($productId) && $productId > 0){
                require __DIR__ . '/db.php';

                $deactivate = $pdo -> prepare(
                    'UPDATE public.products
                    SET is_active = false
                    WHERE product_id = ? AND is_active = true'
                );

                $deactivate -> execute([$productId]);

                $_SESSION['admin_message'] = $deactivate -> rowCount() === 1
                ? 'Notice: Product deactivated.'
                : 'Notice: This listing is already inactive or could not be found.';
            }
            else{
                $_SESSION['admin_message'] = 'Choose a valid product.';
            }
        }
        elseif($action === 'reactivate_product' && $isOwner){
            $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

            if(is_int($productId) && $productId > 0){
                require __DIR__ . '/db.php';

                $reactivate = $pdo -> prepare(
                    'UPDATE public.products
                    SET is_active = true
                    WHERE product_id = ? AND is_active = false'
                );

                $reactivate -> execute([$productId]);

                $_SESSION['admin_message'] = $reactivate -> rowCount() === 1
                ? 'Notice: Product reactivated.'
                : 'Notice: This listing is already active or could not be found.';
            }
            else{
                $_SESSION['admin_message'] = 'Choose a valid product.';
            }
        }
        elseif($action === 'update_stock' && $isOwner){
            $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
            $oldStock = filter_input(INPUT_POST, 'old_stock', FILTER_VALIDATE_INT);
            $newStock = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 25],]);

            if($productId > 0 && is_int($oldStock) && is_int($newStock)){
                require __DIR__ . '/db.php';

                $update = $pdo -> prepare(
                    'UPDATE public.products
                    SET stock_quantity = ?
                    WHERE product_id = ? AND stock_quantity = ?'
                );

                $update -> execute([$newStock, $productId, $oldStock]);
            
                $_SESSION['admin_message'] = $update -> rowCount() === 1
                    ? 'Notice: Stock updated.'
                    : 'Notice: Stock changed since you opened the page. Check the current quantity and try again.';
            }
            else{
                $_SESSION['admin_message'] = 'Enter a valid whole-number stock quantity.';
            }
        }

        header('Location: admin.php', true, 303);
        exit;
    }

    if($isOwner){
        require __DIR__ . '/db.php';

        $products = $pdo -> query(
            'SELECT product_id, name, stock_quantity, is_active
            FROM public.products
            ORDER BY product_id'
        ) -> fetchAll(PDO::FETCH_ASSOC);
    }
?>

<!DOCTYPE html>
<html lang='en'>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="styles.css">
        <title>Inventory</title>
    </head>
    <body>
        <main class="storefront">
            <header class="store-header">
                <h1>Owner Inventory</h1>
                <a class="store-button" href = "index.php">Back to Store</a>
            </header>

            <?php if($message !== ''): ?>
                <p role = "status"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>

            <?php if (!$isOwner): ?>
                <form method = "post">
                    <input type = "hidden" name = "token" value = "<?= $_SESSION['admin_token'] ?>">
                    <label>
                        Owner password: 
                        <input type="password" name="password" required>
                    </label>
                    <br>
                    <br>
                    <button class="store-button" type="submit" name = "action" value = "login">Sign In</button>
                </form>
        
            <?php else: ?>
                <form class="add-product-form" method="post">
                    <input type = "hidden" name = "token" value = "<?= $_SESSION['admin_token'] ?>">
                    <button class="store-button" type="submit" name="action" value="logout">Sign Out</button>
                </form>

                <h2>Add Product</h2>

                <form class="add-product-form" method="post">
                    <input type = "hidden" name = "token" value = "<?= $_SESSION['admin_token'] ?>">

                    <p><label>Name <input name = "name" maxlength = "150" required></label></p>
                    <p><label>Description <textarea name = "description" required></textarea></label></p>
                    <p>
                        <label>Game
                            <select name = "tcg_game" required>
                                <option value = "">Choose a Game</option>
                                <option>Pokemon</option>
                                <option>Yu-Gi-Oh!</option>
                                <option>One Piece</option>
                            </select>
                        </label>
                    </p>
                    <p><label>Price ($) <input name = "price" type = "number" min = "0" max = "10000.00" step = "0.01" required></label></p>
                    <p><label>Stock <input name="stock_quantity" type = "number" min= "0" max = "25" required></label></p>

                    <br>
                    <button class="store-button" type = "submit" name = "action" value = "add_product">Add Product</button>
                </form>

                <h2>Update Stock</h2>
                <?php foreach ($products as $product): ?>
                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                    <div class="inventory-actions">
                        <form method = "post">
                            <input type = "hidden" name = "token" value = "<?= $_SESSION['admin_token'] ?>">
                            <input type = "hidden" name = "product_id" value = "<?= (int) $product['product_id'] ?>">
                            <input type = "hidden" name = "old_stock" value = "<?= (int) $product['stock_quantity'] ?>">
                            <label>
                                Stock Quantity:
                                <input type = "number" name = "stock_quantity" min = "0" max ="25" value = "<?= (int) $product['stock_quantity'] ?>" required>
                            </label>
                            <button type = "submit" name = "action" value = "update_stock">Update Stock</button>
                        </form>
                        <?php if($product['is_active']): ?>
                            <form method = "post">
                                <input type = "hidden" name = "token" value = "<?= $_SESSION['admin_token'] ?>">
                                <input type = "hidden" name = "product_id" value = "<?= (int) $product['product_id'] ?>">
                                <button type = "submit" name = "action" value = "deactivate_product">
                                    Deactivate Listing 
                                </button>
                            </form>
                        <?php else: ?>
                            <form method = "post">
                                <input type="hidden" name="token" value="<?= $_SESSION['admin_token'] ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                                <button type="submit" name="action" value="reactivate_product">
                                    Reactivate Listing
                                </button>
                            </form>
                            <form method = "post" onsubmit="return confirm('Permanently delete this product?');">
                                <input type="hidden" name="token" value="<?= $_SESSION['admin_token'] ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                                <button type="submit" name="action" value="delete_product">
                                    Delete Product
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </body>
</html>
