<<<<<<< HEAD

=======
USE krafborneo;
>>>>>>> main

-- Seed 5 Sarawak Craft Categories
INSERT IGNORE INTO categories (category_id, category_name, slug, description, is_active) VALUES
(1, 'Heritage Textiles (Pua Kumbu & Songket)', 'heritage-textiles', 'Traditional handwoven Iban Pua Kumbu and Sarawak gold-thread Songket textiles.', TRUE),
(2, 'Ethnic Beadwork (Manik Sarawak)', 'ethnic-beadwork', 'Intricate handcrafted glass and ceramic beadwork by Bidayuh and Orang Ulu artisans.', TRUE),
(3, 'Rattan, Bemban & Pandanus Weavings', 'rattan-weavings', 'Eco-friendly handwoven baskets, mats, and accessories from Penan and rural weavers.', TRUE),
(4, 'Borneo Wood Carvings & Home Decor', 'wood-carvings', 'Hand-carved Belian ironwood hornbill sculptures, plaques, and home decor.', TRUE),
(5, 'Sarawak Pottery & Artisan Souvenirs', 'pottery-souvenirs', 'Traditional Sarawak ethnic motif ceramics, miniature Sape keepsakes, and gift sets.', TRUE);

-- Seed 20 Sarawak Craft Products
INSERT IGNORE INTO products (product_id, category_id, product_name, description, price_rm, stock_qty, image_filename, is_available) VALUES
(1, 1, 'Iban Pua Kumbu Table Runner', 'Handwoven cotton Pua Kumbu table runner dyed with natural forest roots and traditional Iban motifs.', 189.90, 12, 'pua-kumbu-01.webp', TRUE),
(2, 1, 'Handwoven Cotton Pua Kumbu Wall Tapestry', 'Ceremonial-grade handspun Pua Kumbu tapestry crafted by master weavers in Kapit, Sarawak.', 420.00, 5, 'pua-kumbu-02.webp', TRUE),
(3, 1, 'Sarawak Gold-Thread Songket Shawl', 'Fine Kuching Songket shawl woven with shimmering metallic gold thread in traditional floral patterns.', 280.00, 8, 'songket-shawl-03.webp', TRUE),
(4, 1, 'Motif Engkeramba Cushion Cover Set', 'Pair of handwoven cushion covers featuring protective Engkeramba geometric patterns.', 115.00, 15, 'cushion-set-04.webp', TRUE),
(5, 2, 'Bidayuh Pangiah Ceremonial Bead Necklace', 'Traditional multi-layered Bidayuh glass bead necklace with brass bells and heritage patterns.', 165.00, 9, 'pangiah-necklace-05.webp', TRUE),
(6, 2, 'Orang Ulu Tierra Beaded Collar', 'Statement hand-stitched Orang Ulu beaded collar featuring hornbill and tree-of-life motifs.', 195.00, 7, 'orang-ulu-collar-06.webp', TRUE),
(7, 2, 'Rosette Multi-Strand Beaded Bracelet', 'Lightweight everyday beaded bracelet woven in vibrant Sarawak tribal colorways.', 45.00, 25, 'beaded-bracelet-07.webp', TRUE),
(8, 2, 'Hand-Stitched Beaded Lanyard & Cardholder', 'Durable woven bead lanyard paired with an artisan-trimmed ID cardholder.', 58.00, 20, 'beaded-lanyard-08.webp', TRUE),
(9, 3, 'Penan Ajat Rattan Tote Basket', 'Weather-resistant handwoven Penan Ajat rattan tote bag with contrasting black-and-natural weaves.', 135.00, 14, 'penan-tote-09.webp', TRUE),
(10, 3, 'Bemban Reed Geometric Floor Mat', 'Large hand-plaited Bemban reed floor mat showcasing traditional Sarawak diamond geometry.', 210.00, 6, 'bemban-mat-10.webp', TRUE),
(11, 3, 'Serikin Rattan Fruit & Bread Tray', 'Sturdy hand-coiled rattan serving tray crafted by border artisans near Serikin, Bau.', 68.00, 18, 'serikin-tray-11.webp', TRUE),
(12, 3, 'Woven Mengkuang Laptop Sleeve', 'Padded 14-inch laptop sleeve wrapped in sustainably harvested pandanus (Mengkuang) leaves.', 85.00, 16, 'mengkuang-sleeve-12.webp', TRUE),
(13, 4, 'Carved Rhinoceros Hornbill Figurine', 'Hand-carved Kenyalang (Rhinoceros Hornbill) sculpture symbolizing Sarawak cultural pride.', 245.00, 8, 'hornbill-figurine-13.webp', TRUE),
(14, 4, 'Belian Hardwood Kenyalang Bookends', 'Heavy-duty pair of Borneo ironwood (Belian) bookends engraved with Kenyalang motifs.', 175.00, 10, 'belian-bookends-14.webp', TRUE),
(15, 4, 'Orang Ulu Tree of Life Decorative Wall Plaque', 'Intricately relief-carved hardwood wall plaque depicting the sacred Orang Ulu Tree of Life.', 310.00, 4, 'tree-of-life-15.webp', TRUE),
(16, 4, 'Engraved Belian Wood Coaster Set', 'Set of four laser-and-hand-finished Borneo ironwood coasters with tribal spiral engravings.', 62.00, 22, 'belian-coasters-16.webp', TRUE),
(17, 5, 'Kuching Ethnic Motif Ceramic Vase', 'Wheel-thrown Sarawak stoneware vase hand-carved with indigenous geometric bands.', 128.00, 11, 'ceramic-vase-17.webp', TRUE),
(18, 5, 'Terracotta Tribal Relief Coffee Mug Set', 'Pair of glazed terracotta mugs embossed with traditional Sarawak shield motifs.', 74.00, 19, 'terracotta-mugs-18.webp', TRUE),
(19, 5, 'Miniature Sape Lutong Wooden Keepsake', 'Hand-painted miniature replica of the traditional Orang Ulu Sape lute with display stand.', 149.00, 13, 'mini-sape-19.webp', TRUE),
(20, 5, 'Sarawak Heritage Corporate Gift Box', 'Curated presentation box containing a mini Sape keepsake, beaded bookmark, and Belian coasters.', 260.00, 10, 'corporate-gift-20.webp', TRUE);

-- Seed Cultural & Material Tags
INSERT IGNORE INTO tags (tag_id, tag_name) VALUES
(1, 'Iban Heritage'),
(2, 'Orang Ulu Art'),
(3, 'Eco-Friendly'),
(4, 'VIP Corporate Gift'),
(5, 'Kapit Artisan'),
(6, 'Kuching Crafted');

-- Link Products to Tags (M:N)
INSERT IGNORE INTO product_tags (product_id, tag_id) VALUES
(1, 1), (1, 5),
(2, 1), (2, 4), (2, 5),
(3, 4), (3, 6),
(4, 1),
(5, 3), (5, 6),
(6, 2), (6, 4),
(7, 2),
(8, 2), (8, 6),
(9, 3),
(10, 3),
(11, 3), (11, 6),
(12, 3),
(13, 4), (13, 6),
(14, 4),
(15, 2), (15, 4),
(16, 3),
(17, 6),
(18, 6),
(19, 2), (19, 4),
(20, 4), (20, 6);

SET @n = 0;
UPDATE products
SET image_filename = CONCAT('product-', LPAD((@n := @n + 1), 2, '0'), '.webp')
ORDER BY product_id ASC;