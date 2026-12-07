BEGIN;

-- TRUNCATE TABLE public.order_items, public.orders RESTART IDENTITY;
-- Remove the above from comment status in order to restock and erase all existing orders, 
-- meaning the database will restart as if it new.

UPDATE public.products
SET stock_quantity = 25
WHERE is_active = true;

COMMIT;

-- This is used to restock. 
-- Note stock_quantity is just the max number to have a product in stock and is_active is the availability of the product.