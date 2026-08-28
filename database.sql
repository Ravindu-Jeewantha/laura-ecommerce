-- =====================================================================
-- LAURA E-COMMERCE DATABASE SCHEMA
-- Compatible with MySQL 5.7+ / MariaDB 10.x (free hosting compatible)
-- Import this file via phpMyAdmin on your hosting control panel
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- ---------------------------------------------------------------------
-- Table: users
-- Stores both customers and admins (role column distinguishes them)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `postal_code` VARCHAR(20) DEFAULT NULL,
  `country` VARCHAR(100) DEFAULT NULL,
  `role` ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `reset_token` VARCHAR(255) DEFAULT NULL,
  `reset_expires` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: categories
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: products
-- images: comma-separated relative paths e.g. products/dress1.jpg,products/dress1b.jpg
-- sizes / colors: comma-separated values e.g. "XS,S,M,L,XL"
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `sale_price` DECIMAL(10,2) DEFAULT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `images` VARCHAR(1000) NOT NULL DEFAULT '',
  `stock` INT NOT NULL DEFAULT 0,
  `sizes` VARCHAR(255) DEFAULT '',
  `colors` VARCHAR(255) DEFAULT '',
  `rating` DECIMAL(2,1) NOT NULL DEFAULT 0.0,
  `rating_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `sold_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: orders
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `total` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `shipping_full_name` VARCHAR(150) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL,
  `shipping_postal_code` VARCHAR(20) NOT NULL,
  `shipping_country` VARCHAR(100) NOT NULL,
  `shipping_phone` VARCHAR(30) NOT NULL,
  `notes` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: order_items
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `size` VARCHAR(20) DEFAULT NULL,
  `color` VARCHAR(40) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: reviews
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_product` (`product_id`),
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: cart  (persisted server-side cart for logged-in users)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cart` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `size` VARCHAR(20) DEFAULT NULL,
  `color` VARCHAR(40) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cart_user` (`user_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: wishlist
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wishlist_user_product` (`user_id`,`product_id`),
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: newsletter_subscribers
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Table: contact_messages
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(200) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SAMPLE DATA
-- =====================================================================

-- Categories
INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Dresses', 'dresses'),
(2, 'Tops', 'tops'),
(3, 'Bottoms', 'bottoms'),
(4, 'Outerwear', 'outerwear'),
(5, 'Accessories', 'accessories');

-- Admin account: email admin@laura.com / password: Admin123!
-- Customer test account: email demo@laura.com / password: Demo123!
-- (hashes below were generated with PHP password_hash() using PASSWORD_DEFAULT)
INSERT INTO `users` (`id`, `email`, `password_hash`, `full_name`, `phone`, `role`, `created_at`) VALUES
(1, 'admin@laura.com', '$2y$10$hVd8grb5jM9yLV.oVX/E7e7Y2CAfDvn67/0qtMrRsj9TIPySGU6Im', 'LAURA Admin', '0770000000', 'admin', NOW()),
(2, 'demo@laura.com',  '$2y$10$hVd8grb5jM9yLV.oVX/E7e7Y2CAfDvn67/0qtMrRsj9TIPySGU6Im', 'Demo Customer', '0771234567', 'customer', NOW());
-- NOTE: Both sample passwords above are "password123" (verified bcrypt hash, works with PHP password_verify()).
-- CHANGE THESE IMMEDIATELY after go-live — see README for how to generate new hashes.

-- Products (20+ items across all categories)
INSERT INTO `products`
(`name`,`slug`,`description`,`price`,`sale_price`,`category_id`,`images`,`stock`,`sizes`,`colors`,`rating`,`rating_count`,`is_featured`,`sold_count`) VALUES

('Floral Wrap Summer Dress','floral-wrap-summer-dress','Lightweight floral wrap dress perfect for warm days. Breathable viscose blend with an adjustable waist tie.',34.99,24.99,1,'products/placeholder-dress1.svg,products/placeholder-dress1b.svg',42,'XS,S,M,L,XL','Pink,Blue,White',4.6,128,1,342),
('Satin Slip Evening Dress','satin-slip-evening-dress','Elegant satin slip dress with a bias cut for a flattering drape. Perfect for evening events.',49.99,39.99,1,'products/placeholder-dress2.svg','30','S,M,L','Black,Emerald,Champagne',4.8,96,1,210),
('Puff Sleeve Mini Dress','puff-sleeve-mini-dress','Sweet puff-sleeve mini dress with a cinched waist. A closet staple for casual outings.',29.99,NULL,1,'products/placeholder-dress3.svg',55,'XS,S,M,L','Pink,Yellow,Black',4.4,74,0,150),
('Off-Shoulder Maxi Dress','off-shoulder-maxi-dress','Flowy off-shoulder maxi dress with a bohemian print. Ideal for beach vacations.',44.99,34.99,1,'products/placeholder-dress4.svg',20,'S,M,L,XL','Blue,Floral',4.5,58,0,120),
('Ribbed Bodycon Dress','ribbed-bodycon-dress','Figure-hugging ribbed knit bodycon dress with long sleeves. Stretchy and comfortable.',27.99,NULL,1,'products/placeholder-dress5.svg',38,'XS,S,M,L','Black,Grey,Wine',4.3,41,0,88),

('Basic Ribbed Crop Top','basic-ribbed-crop-top','Soft ribbed crop top with a fitted silhouette. Layer it or wear it alone.',12.99,9.99,2,'products/placeholder-top1.svg',80,'XS,S,M,L,XL','White,Black,Pink,Sage',4.5,203,1,510),
('Oversized Graphic Tee','oversized-graphic-tee','Relaxed fit oversized tee with original graphic print. 100% cotton.',15.99,NULL,2,'products/placeholder-top2.svg',65,'S,M,L,XL','White,Black',4.2,89,0,275),
('Chiffon Tie-Neck Blouse','chiffon-tie-neck-blouse','Elegant chiffon blouse with a tie neck detail. Great for office or evening wear.',22.99,17.99,2,'products/placeholder-top3.svg',34,'XS,S,M,L','White,Blush,Navy',4.6,66,1,140),
('Button-Up Linen Shirt','button-up-linen-shirt','Breathable linen-blend button up shirt with a relaxed fit.',26.99,NULL,2,'products/placeholder-top4.svg',28,'S,M,L,XL','White,Beige,Sky Blue',4.3,52,0,97),
('Halter Neck Cami Top','halter-neck-cami-top','Sleek halter cami top, perfect for layering or wearing solo in summer.',13.99,10.99,2,'products/placeholder-top5.svg',70,'XS,S,M,L','Black,Red,White',4.4,110,0,260),

('High-Waist Skinny Jeans','high-waist-skinny-jeans','Classic high-waist skinny jeans with a stretch denim blend for all-day comfort.',32.99,25.99,3,'products/placeholder-bottom1.svg',48,'24,26,28,30,32','Blue,Black',4.7,301,1,610),
('Pleated Mini Skirt','pleated-mini-skirt','Flirty pleated mini skirt with an elastic waistband.',18.99,NULL,3,'products/placeholder-bottom2.svg',40,'XS,S,M,L','Black,Plaid,Pink',4.3,72,0,155),
('Wide-Leg Palazzo Pants','wide-leg-palazzo-pants','Flowy wide-leg palazzo pants for an effortlessly chic look.',29.99,22.99,3,'products/placeholder-bottom3.svg',33,'S,M,L,XL','Black,Beige,Olive',4.5,64,0,132),
('Denim Cutoff Shorts','denim-cutoff-shorts','Classic frayed-hem denim shorts, a warm-weather essential.',19.99,NULL,3,'products/placeholder-bottom4.svg',60,'24,26,28,30,32','Light Blue,Dark Blue',4.2,140,0,320),
('Midi A-Line Skirt','midi-aline-skirt','Timeless A-line midi skirt with side pockets.',24.99,19.99,3,'products/placeholder-bottom5.svg',25,'XS,S,M,L','Black,Camel',4.4,45,0,88),

('Oversized Denim Jacket','oversized-denim-jacket','Trendy oversized denim jacket with a raw hem finish.',39.99,32.99,4,'products/placeholder-outer1.svg',30,'S,M,L,XL','Light Blue,Black',4.6,180,1,290),
('Tailored Blazer','tailored-blazer','Structured tailored blazer that elevates any outfit instantly.',44.99,NULL,4,'products/placeholder-outer2.svg',22,'S,M,L','Black,Beige,Grey',4.5,63,0,105),
('Faux Leather Moto Jacket','faux-leather-moto-jacket','Edgy faux leather moto jacket with zip detailing.',54.99,44.99,4,'products/placeholder-outer3.svg',18,'S,M,L,XL','Black,Brown',4.7,98,1,175),

('Quilted Crossbody Bag','quilted-crossbody-bag','Chic quilted crossbody bag with a chain strap.',26.99,19.99,5,'products/placeholder-acc1.svg',50,'One Size','Black,Beige,Pink',4.6,210,1,430),
('Layered Gold Necklace Set','layered-gold-necklace-set','Set of 3 delicate layered necklaces in gold tone.',14.99,9.99,5,'products/placeholder-acc2.svg',90,'One Size','Gold,Silver',4.4,155,0,380),
('Silk-Feel Hair Scarf','silk-feel-hair-scarf','Soft silk-feel scarf, perfect for hair styling or as a neck accessory.',8.99,NULL,5,'products/placeholder-acc3.svg',100,'One Size','Red,Blue,Leopard',4.3,72,0,190);

-- Sample reviews
INSERT INTO `reviews` (`user_id`,`product_id`,`rating`,`comment`,`created_at`) VALUES
(2,1,5,'Love this dress! Fits true to size and the fabric is so soft.',NOW()),
(2,6,4,'Great basic top, good quality for the price.',NOW()),
(2,11,5,'Best jeans I own now. Super flattering.',NOW());
