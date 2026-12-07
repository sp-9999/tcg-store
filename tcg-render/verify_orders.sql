SELECT o.order_id, p.name, i.quantity, i.price_each, i.quantity * i.price_each AS price_total, o.total AS order_total, p.stock_quantity
FROM public.orders AS o
JOIN public.order_items AS i ON i.order_id = o.order_id
JOIN public.products AS p ON p.product_id = i.product_id
WHERE o.order_id = 1;