-- Run once after schema.sql on a fresh database.
BEGIN;

INSERT INTO public.products
    (name, description, tcg_game, price, stock_quantity, is_active, image_url)
VALUES
    ('ME03: Perfect Order', 'A sealed booster box', 'Pokemon', 200.00, 25, true, 'Images/ME03_Perfect_Order.jpg'),
    ('ME04: Chaos Rising', 'A sealed booster box', 'Pokemon', 200.00, 25, true, 'Images/ME04_Chaos_Rising.jpg'),
    ('ME05: Pitch Black', 'A sealed booster box', 'Pokemon', 200.00, 25, true, 'Images/ME05_Pitch_Black.jpg'),
    ('ME06: Delta Reign', 'A sealed booster box', 'Pokemon', 200.00, 25, true, 'Images/ME06_Delta_Reign.png'),
    ('Chaos Origins', 'A sealed booster box', 'Yu-Gi-Oh!', 100.00, 25, true, 'Images/Chaos_Origins.jpg'),
    ('Magnificent Monsters', 'A sealed booster box', 'Yu-Gi-Oh!', 250.00, 25, true, 'Images/Magnificent_Monsters.png'),
    ('Beyond the Brave', 'A sealed booster box', 'Yu-Gi-Oh!', 100.00, 25, true, 'Images/Beyond_the_Brave.png'),
    ('Magnificent Maestros', 'A sealed booster box', 'Yu-Gi-Oh!', 250.00, 25, true, 'Images/Magnificent_Maestros.png'),
    ('ST-31: RED Monkey D. Luffy', 'A sealed starter deck box', 'One Piece', 150.00, 25, true, 'Images/RED_Monkey_D_Luffy.png'),
    ('ST-32: GREEN Roronoa Zoro', 'A sealed starter deck box', 'One Piece', 150.00, 25, true, 'Images/GREEN_Roronoa_Zoro.png');

COMMIT;
