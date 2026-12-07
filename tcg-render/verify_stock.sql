SELECT product_id, name, tcg_game, price, stock_quantity
FROM public.products
WHERE is_active = true
ORDER BY product_id;

-- This is used list products and their elements (product_id, name, etc.)