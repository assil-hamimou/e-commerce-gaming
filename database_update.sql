USE gamestore_db;

-- Convert the bundled demo catalogue from euros to dirhams once.
UPDATE games
SET price = ROUND(price * 10.5, 2),
    old_price = CASE WHEN old_price IS NULL THEN NULL ELSE ROUND(old_price * 10.5, 2) END
WHERE slug IN ('spider-man-2','elden-ring','ea-fc-24','cod-mw3','zelda-totk','gran-turismo-7','cyberpunk-2077','hogwarts-legacy')
  AND price < 100;


INSERT INTO categories (name, slug, description, icon)
VALUES ('Crédits de jeu', 'credits-de-jeu', 'Crédits et monnaies pour vos jeux préférés', NULL)
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description), icon=NULL;

INSERT INTO games (title, slug, description, short_description, price, old_price, stock, category_id, platform_id, image, publisher, release_date, rating, is_featured, is_new)
SELECT 'Grand Theft Auto VI', 'gta-6', 'Explorez Vice City et l’État de Leonida dans le nouvel épisode de la série Grand Theft Auto.', 'Le nouvel épisode Grand Theft Auto', 750.00, 850.00, 25, (SELECT id FROM categories WHERE slug='action'), (SELECT id FROM platforms WHERE slug='ps5'), 'https://cdn.alza.cz/Foto/ImgGalery/Image/gta-6-jason-and-lucia.jpg', 'Rockstar Games', '2026-11-19', 'PEGI 18', TRUE, TRUE
ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), short_description=VALUES(short_description), price=VALUES(price), old_price=VALUES(old_price), image=VALUES(image), is_featured=TRUE, is_new=TRUE;

INSERT INTO games (title, slug, description, short_description, price, stock, category_id, platform_id, image, publisher, release_date, rating, is_featured, is_new)
SELECT 'Grand Theft Auto V', 'gta-5', 'Parcourez Los Santos et suivez les histoires de Michael, Franklin et Trevor.', 'L’aventure criminelle à Los Santos', 350.00, 30, (SELECT id FROM categories WHERE slug='action'), (SELECT id FROM platforms WHERE slug='ps5'), 'https://upload.wikimedia.org/wikipedia/vi/f/f8/Grand_Theft_Auto_V_DVD_cover.jpg', 'Rockstar Games', '2013-09-17', 'PEGI 18', TRUE, FALSE
ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), price=VALUES(price), image=VALUES(image);

INSERT INTO games (title, slug, description, short_description, price, stock, category_id, platform_id, image, publisher, rating, is_featured, is_new)
SELECT 'EA SPORTS FC 27', 'fc-27', 'Vivez le football avec les clubs et les joueurs de la saison dans EA SPORTS FC 27.', 'La nouvelle saison de football', 650.00, 30, (SELECT id FROM categories WHERE slug='sport'), (SELECT id FROM platforms WHERE slug='ps5'), 'https://img.netzwelt.de/dw1600_dh900_sw1072_sh603_sx0_sy0_sr16x9_nu2/picture/original/2026/07/ea-sports-fc-27-standard-edition-cover-469064.jpeg', 'EA Sports', 'PEGI 16', TRUE, FALSE
ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), price=VALUES(price), image=VALUES(image), is_new=FALSE;

INSERT INTO games (title, slug, description, short_description, price, stock, category_id, platform_id, image, publisher, release_date, rating, is_featured, is_new)
SELECT 'Red Dead Redemption 2', 'red-dead-redemption-2', 'Suivez Arthur Morgan et la bande de Van der Linde dans une aventure au cœur de l’Ouest américain.', 'Une aventure dans l’Ouest américain', 450.00, 25, (SELECT id FROM categories WHERE slug='action'), (SELECT id FROM platforms WHERE slug='ps5'), 'https://www.gameshop.qa/wp-content/uploads/2022/04/Red-Dead-Redemption-2.jpg', 'Rockstar Games', '2018-10-26', 'PEGI 18', TRUE, FALSE
ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), price=VALUES(price), image=VALUES(image);

INSERT INTO games (title, slug, description, short_description, price, stock, category_id, platform_id, image, publisher, rating, is_featured, is_new)
SELECT 'Valorant Points', 'valorant-coins', 'Crédits numériques pour débloquer des contenus dans Valorant.', 'Crédits pour Valorant', 100.00, 100, (SELECT id FROM categories WHERE slug='credits-de-jeu'), (SELECT id FROM platforms WHERE slug='pc'), 'https://store974.com/cdn/shop/products/NewProject-2022-03-03T170110.840_0a05cd19-c922-454c-be10-17c6e1cc29e4-735940.jpg?crop=center&height=1000&v=1647175104&width=1000', 'Riot Games', 'PEGI 16', FALSE, FALSE
ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), price=VALUES(price), image=VALUES(image);

INSERT INTO games (title, slug, description, short_description, price, stock, category_id, platform_id, image, publisher, rating, is_featured, is_new)
SELECT 'V-Bucks Fortnite', 'fortnite-vbucks', 'Crédits numériques pour Fortnite. La plateforme et la livraison dépendent de votre compte.', 'Crédits pour Fortnite', 100.00, 100, (SELECT id FROM categories WHERE slug='credits-de-jeu'), (SELECT id FROM platforms WHERE slug='pc'), 'https://www.clipartkey.com/mpngs/m/112-1124684_fortnite-v-bucks.png', 'Epic Games', 'PEGI 12', FALSE, FALSE
ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), price=VALUES(price), image=VALUES(image);

INSERT INTO games (title, slug, description, short_description, price, stock, category_id, platform_id, image, publisher, rating, is_featured, is_new)
SELECT 'FC Coins', 'fc-coins', 'Crédits numériques pour EA SPORTS FC. La plateforme et le contenu dépendent de votre compte.', 'Crédits pour EA SPORTS FC', 100.00, 100, (SELECT id FROM categories WHERE slug='credits-de-jeu'), (SELECT id FROM platforms WHERE slug='ps5'), 'https://boostingmarket.com/images/games/fc-boost/packs/fc-coins-boost.webp', 'EA Sports', 'PEGI 3', FALSE, FALSE
ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), price=VALUES(price), image=VALUES(image);

-- Add payment tracking without rewriting existing order history.
SET @payment_status_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='payment_status');
SET @payment_status_sql = IF(@payment_status_exists=0, 'ALTER TABLE orders ADD payment_status ENUM(''pending'',''paid'') NOT NULL DEFAULT ''pending''', 'SELECT 1');
PREPARE payment_status_stmt FROM @payment_status_sql;
EXECUTE payment_status_stmt;
DEALLOCATE PREPARE payment_status_stmt;

SET @codes_emailed_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='codes_emailed_at');
SET @codes_emailed_sql = IF(@codes_emailed_exists=0, 'ALTER TABLE orders ADD codes_emailed_at TIMESTAMP NULL DEFAULT NULL', 'SELECT 1');
PREPARE codes_emailed_stmt FROM @codes_emailed_sql;
EXECUTE codes_emailed_stmt;
DEALLOCATE PREPARE codes_emailed_stmt;

CREATE TABLE IF NOT EXISTS product_codes (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    game_id INT NOT NULL,
    order_item_id INT NULL,
    code_value VARCHAR(255) NOT NULL,
    status ENUM('available','delivered') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_product_code (game_id, code_value),
    INDEX available_codes (game_id, status),
    FOREIGN KEY (game_id) REFERENCES games(id),
    FOREIGN KEY (order_item_id) REFERENCES order_items(id)
);

-- Run `php scripts/create_admin.php` after setting the private admin values in .env.
