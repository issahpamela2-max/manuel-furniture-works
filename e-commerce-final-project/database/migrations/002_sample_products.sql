-- AI use: approach discussed with AI; implemented and modified by me.
SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS tmp_sample_products;
CREATE TEMPORARY TABLE tmp_sample_products (
    title VARCHAR(200), category VARCHAR(100), price DOUBLE, image VARCHAR(100),
    keywords VARCHAR(255), description TEXT, origin VARCHAR(20), supplier VARCHAR(120),
    material VARCHAR(120), finish VARCHAR(120), w DECIMAL(6,1), d DECIMAL(6,1), h DECIMAL(6,1),
    availability VARCHAR(20), lead_time VARCHAR(60), customisable TINYINT, featured TINYINT, stock INT
) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_sample_products VALUES
('Adwoa Leather Sofa', 'Living Room', 14500, 'sample-prod-leather-sofa.jpg', 'sofa, couch, leather, living room, seating',
 'A generous sofa in soft tan leather on a solid wawa frame, built and upholstered in our Obuasi workshop. Deep seats, firm back cushions and tapered hardwood legs.',
 'manufactured', NULL, 'Leather on a solid wawa frame', 'Tan leather, oiled legs', 220, 95, 85, 'in_stock', NULL, 1, 1, 0),
('Kumasi Velvet Sofa', 'Living Room', 12800, 'sample-prod-velvet-sofa.jpg', 'sofa, velvet, living room, modern',
 'A slim, modern sofa covered in rich velvet. Made to order in the colour of your choice, with walnut-stained legs.',
 'manufactured', NULL, 'Velvet, solid wood frame', 'Walnut-stained legs', 200, 90, 82, 'made_to_order', '3–4 weeks', 1, 1, 0),
('Ivory Accent Chair', 'Living Room', 4200, 'sample-prod-tufted-chair.jpg', 'chair, armchair, accent chair, tufted',
 'A button-tufted accent chair that brings softness to a bedroom or living room corner.',
 'manufactured', NULL, 'Linen-look fabric, hardwood frame', 'White lacquered legs', 68, 70, 86, 'in_stock', NULL, 0, 0, 0),
('Odum Side Table', 'Living Room', 1350, 'sample-prod-side-table.jpg', 'side table, end table, bedside, odum',
 'A compact side table in solid odum with an open shelf for books and magazines.',
 'manufactured', NULL, 'Solid odum', 'Hand-oiled', 45, 35, 55, 'in_stock', NULL, 1, 0, 0),
('Asante Dining Set', 'Dining', 18900, 'sample-dining-table.jpg', 'dining table, dining set, chairs, family table',
 'A solid wood dining table with matching chairs, sized for everyday family meals and Sunday gatherings.',
 'manufactured', NULL, 'Solid mahogany', 'Satin varnish', 180, 90, 76, 'in_stock', NULL, 1, 1, 0),
('Sapele Bed Frame', 'Bedroom', 9800, 'sample-bedroom-white.jpg', 'bed, bed frame, headboard, bedroom',
 'A sturdy bed frame with an upholstered headboard and solid slats. Made to order in your mattress size.',
 'manufactured', NULL, 'Solid sapele, fabric headboard', 'Dark walnut', 160, 210, 120, 'made_to_order', '2–3 weeks', 1, 1, 0),
('Two-Door Wardrobe', 'Bedroom', 7600, 'sample-wardrobe-wood.jpg', 'wardrobe, closet, bedroom storage',
 'A classic two-door wardrobe with a hanging rail, a shelf and a deep drawer. Can be built to fit your room.',
 'manufactured', NULL, 'Solid wawa with veneer doors', 'Warm walnut', 110, 60, 200, 'in_stock', NULL, 1, 0, 0),
('Fitted Kitchen Cabinets', 'Kitchen & Cabinets', 35000, 'sample-kitchen-wood.jpg', 'kitchen, cabinets, fitted kitchen, cupboards',
 'Wall and base cabinets designed and built for your kitchen. The price shown is a starting price for a small kitchen; we confirm the final price after measuring.',
 'manufactured', NULL, 'Moisture-resistant board with solid wood fronts', 'Your choice', NULL, NULL, NULL, 'made_to_order', '6–8 weeks', 1, 0, 0),
('Floating Office Desk', 'Office', 2900, 'sample-office-desk.jpg', 'desk, office, study, home office',
 'A wall-mounted desk that saves floor space, with a matching shelf above.',
 'manufactured', NULL, 'Solid odum', 'Natural oil', 120, 50, 3, 'in_stock', NULL, 1, 0, 6),
('Tall Open Cabinet', 'Other Furniture', 5200, 'sample-storage-wood.jpg', 'cabinet, shelving, storage, bathroom',
 'A tall open cabinet with eight compartments for towels, books or display pieces.',
 'manufactured', NULL, 'Oak-look veneer on solid frame', 'Light oak', 60, 35, 200, 'in_stock', NULL, 0, 0, 8),
('Medallion Woven Rug', 'Rugs & Carpets', 2400, 'sample-decor-rug.jpg', 'rug, carpet, woven, living room',
 'A soft woven rug with a traditional medallion pattern and fringed ends.',
 'sourced', 'Sample supplier A', 'Polyester blend', NULL, 240, 160, NULL, 'in_stock', NULL, 0, 0, 12),
('Round Wall Mirror', 'Mirrors & Wall Art', 680, 'sample-decor-mirror.jpg', 'mirror, round mirror, wall decor, hallway',
 'A round mirror with a slim black frame, ideal above a sideboard or in a hallway.',
 'sourced', 'Sample supplier B', 'Glass, metal frame', 'Black', 70, 3, 70, 'in_stock', NULL, 0, 0, 15),
('Brass Dome Pendant Light', 'Decorative Lighting', 420, 'sample-decor-pendants.jpg', 'light, pendant, lamp, lighting, brass',
 'A brushed brass dome pendant that gives a warm glow over a dining table or kitchen island.',
 'sourced', 'Sample supplier B', 'Metal', 'Brushed brass', 30, 30, 22, 'in_stock', NULL, 0, 0, 20),
('Speckled Ceramic Vases', 'Cushions, Vases & Ornaments', 350, 'sample-decor-vases.jpg', 'vase, ceramic, ornament, decor',
 'A set of three speckled ceramic vases in soft grey, for dried flowers or on their own.',
 'sourced', 'Sample supplier C', 'Ceramic', 'Matte glaze', NULL, NULL, 30, 'in_stock', NULL, 0, 0, 25),
('Framed Gallery Prints', 'Mirrors & Wall Art', 300, 'sample-decor-wallart.jpg', 'wall art, prints, frames, gallery wall',
 'A set of framed line-art prints for an easy gallery wall.',
 'sourced', 'Sample supplier C', 'Paper prints, wooden frames', 'Oak frames', 40, 3, 50, 'in_stock', NULL, 0, 0, 18);

INSERT INTO hm_products
    (product_cat, product_title, product_price, product_desc, product_image, product_keywords, product_stock,
     origin, supplier_name, material, finish, width_cm, depth_cm, height_cm, availability, lead_time, is_customisable, is_featured)
SELECT c.cat_id, t.title, t.price, t.description, t.image, t.keywords, t.stock,
       t.origin, t.supplier, t.material, t.finish, t.w, t.d, t.h, t.availability, t.lead_time, t.customisable, t.featured
FROM tmp_sample_products t
INNER JOIN hm_categories c ON c.cat_name = t.category
WHERE NOT EXISTS (SELECT 1 FROM hm_products p WHERE p.product_title = t.title);

DROP TEMPORARY TABLE IF EXISTS tmp_sample_options;
CREATE TEMPORARY TABLE tmp_sample_options (
    title VARCHAR(200), option_type VARCHAR(20), option_name VARCHAR(50), price DOUBLE, stock INT
) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_sample_options VALUES
('Adwoa Leather Sofa', 'size', '2-seater', 12000, 3),
('Adwoa Leather Sofa', 'size', '3-seater', 14500, 4),
('Kumasi Velvet Sofa', 'colour', 'Emerald', 12800, 5),
('Kumasi Velvet Sofa', 'colour', 'Charcoal', 12800, 5),
('Kumasi Velvet Sofa', 'colour', 'Tan', 12800, 5),
('Ivory Accent Chair', 'colour', 'Ivory', 4200, 6),
('Ivory Accent Chair', 'colour', 'Tan', 4200, 2),
('Odum Side Table', 'colour', 'Natural Oak', 1350, 10),
('Odum Side Table', 'colour', 'Walnut', 1450, 8),
('Asante Dining Set', 'size', 'Seats 4', 14900, 3),
('Asante Dining Set', 'size', 'Seats 6', 18900, 3),
('Asante Dining Set', 'size', 'Seats 8', 22900, 1),
('Sapele Bed Frame', 'size', 'Double', 8600, 10),
('Sapele Bed Frame', 'size', 'Queen', 9800, 10),
('Sapele Bed Frame', 'size', 'King', 11200, 10),
('Two-Door Wardrobe', 'colour', 'Walnut', 7600, 4),
('Two-Door Wardrobe', 'colour', 'Mahogany', 7900, 3),
('Fitted Kitchen Cabinets', 'finish', 'Matte', 35000, 99),
('Fitted Kitchen Cabinets', 'finish', 'Satin', 35000, 99),
('Fitted Kitchen Cabinets', 'finish', 'Gloss', 38000, 99);

INSERT IGNORE INTO hm_product_size_options (product_id, size_id, price, stock_qty)
SELECT p.product_id, s.size_id, o.price, o.stock
FROM tmp_sample_options o
INNER JOIN hm_products p ON p.product_title = o.title
INNER JOIN hm_product_sizes s ON s.option_type = o.option_type AND s.size_name = o.option_name;

DROP TEMPORARY TABLE IF EXISTS tmp_sample_images;
CREATE TEMPORARY TABLE tmp_sample_images (title VARCHAR(200), image VARCHAR(150), pos INT) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_sample_images VALUES
('Adwoa Leather Sofa', 'sample-living-warm.jpg', 1),
('Kumasi Velvet Sofa', 'sample-living-boho.jpg', 1),
('Asante Dining Set', 'sample-dining-green.jpg', 1),
('Sapele Bed Frame', 'sample-bedroom-luxe.jpg', 1),
('Fitted Kitchen Cabinets', 'sample-kitchen-island.jpg', 1),
('Floating Office Desk', 'sample-shelving-wall.jpg', 1),
('Brass Dome Pendant Light', 'sample-decor-rattan-lights.jpg', 1);

INSERT INTO hm_product_images (product_id, image_file, sort_order)
SELECT p.product_id, i.image, i.pos
FROM tmp_sample_images i
INNER JOIN hm_products p ON p.product_title = i.title
WHERE NOT EXISTS (
    SELECT 1 FROM hm_product_images x WHERE x.product_id = p.product_id AND x.image_file = i.image
);

DROP TEMPORARY TABLE IF EXISTS tmp_sample_products;
DROP TEMPORARY TABLE IF EXISTS tmp_sample_options;
DROP TEMPORARY TABLE IF EXISTS tmp_sample_images;
