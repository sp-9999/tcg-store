<?php
    session_start();

    $_SESSION['cart_token'] ??= bin2hex(random_bytes(32));

    require __DIR__ . '/db.php';

   $games = $pdo->query(
    'SELECT DISTINCT tcg_game 
    FROM public.products 
    WHERE is_active = true 
    ORDER BY tcg_game'
   )->fetchAll(PDO::FETCH_COLUMN);

   $selectedGame = $_GET['game'] ?? '';
   IF(!IN_ARRAY($selectedGame, $games, true)){
    $selectionGame = '';
   }

   $sql = 
   'SELECT product_id, name, tcg_game, description, image_url, price, stock_quantity
   FROM public.products
   WHERE is_active = true';
   
   $params = [];

   if($selectedGame !== ''){
    $sql .= ' AND tcg_game = :game';
    $params['game'] = $selectedGame;
   }

   $sortOptions = [
    'default' => 'product_id ASC',
    'name_az' => 'LOWER(name) ASC, product_id ASC',
    'price_low' => 'price ASC, product_id ASC',
    'price_high' => 'PRICE DESC, product_id ASC',
   ];

   $selectedSort = $_GET['sort'] ?? 'default';

   if(!is_string($selectedSort) || !isset($sortOptions[$selectedSort])) {
    $selectedSort = 'default';
   }

   $sql .= ' ORDER BY ' . $sortOptions[$selectedSort];

   $stmt = $pdo->prepare($sql);
   $stmt->execute($params);
   $products = $stmt->fetchAll(PDO:: FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="styles.css">
    <title>TCG Store</title>
</head>
<body>
    <main class="storefront">
        <header class="store-header">
            <h1>TCG STORE</h1>
            <a class="store-button" href="cart.php">View Cart</a>
        </header>
        <p class="notice">
            <strong>Notice:</strong>
                All orders are simulated. This site does not collect credit card information or process payments. Admin may login through here:
        </p>
        <a href = "https://tcg-store-b7je.onrender.com/admin.php"> Link </a>

        <form class="catalog-filter" method="get" action="index.php">
            
            <label for="game">Filter by Game</label>
            <select id="game" name="game">
                <option value="">All games</option>
                <?php foreach($games as $game): ?>
                    <option value="<?= htmlspecialchars($game)  ?>"
                        <?= $game === $selectedGame ? 'selected' : ''?>>
                        <?= htmlspecialchars($game) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="sort">Sort by</label>
            <select id="sort" name="sort">
                <option value="default" <?= $selectedSort === 'default' ? 'selected' : '' ?>>
                    Default
                </option>
                <option value="name_az" <?= $selectedSort === 'name_az' ? 'selected' : ''?>>
                    Name: A-Z 
                </option>
                <option value="price_low" <?= $selectedSort === 'price_low' ? 'selected' : '' ?>>
                    Price: Low to High
                </option>
                 <option value="price_high" <?= $selectedSort === 'price_high' ? 'selected' : '' ?>>
                    Price: High to Low
                </option>
            </select>

            <button class="store-button" type="submit">Apply Filter</button>
        </form>

        <section class="product-grid" aria-label="Products">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <?php  if(!empty($product['image_url'])): ?>
                        <image class="product-image" 
                            src="<?= htmlspecialchars($product['image_url']) ?>" 
                            alt="<?= htmlspecialchars($product['name']) ?>" 
                            loading="lazy">
                    <?php endif; ?>
                    <h2><?= htmlspecialchars($product['name']) ?></h2>
                    <p><strong>Franchise: </strong><?= htmlspecialchars($product['tcg_game']) ?></p>
                    <p><strong>Product Description: </strong><?= htmlspecialchars($product['description']) ?></p>
                    <p><strong>Price: </strong>$<?=  number_format((float) $product['price'], 2) ?></p>
    
                    <?php if ($product['stock_quantity'] > 0): ?>
                        <p class="product-stock-available"><?= (int) $product['stock_quantity'] ?> in stock</p>
                        <form method="post" action="cart.php">
                            <input type="hidden" name="token" value="<?= $_SESSION['cart_token'] ?>">
                            <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                            <button class="store-button" type="submit" name="action" value="add">Add to Cart</button>
                        </form>
                    <?php else: ?>
                        <p class="product-stock-unavailable">Out of stock</p>
                <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </main>
</body>
</html>
