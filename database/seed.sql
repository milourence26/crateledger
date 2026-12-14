-- CrateLedger Sample Seed Dataset
-- Realistic demo data for immediate portfolio review (relative dates over last 30 days)

INSERT INTO users (id, full_name, email, password_hash, role) VALUES
    (1, 'Maya Chen', 'maya.chen@crateledger.local', '$2y$10$Uzz8vAajuLT7I4L2ClXzjOrEi8rrjmB.hqX9UjKNS1yB.aWL84uZe', 'admin'),
    (2, 'Devon Brooks', 'devon.brooks@crateledger.local', '$2y$10$.5/R2IYu83kueg2XSeVOFumdO0T91Pvqr3/DO3AFe7Ks29tm6g18.', 'staff');

INSERT INTO categories (id, name, code, description) VALUES
    (1, 'Workspace Hardware', 'HW', 'Ergonomic desk mounts, laptop risers, and anodized aluminum desk accessories.'),
    (2, 'Audio & Studio', 'AU', 'Broadcast microphones, audio interfaces, boom arms, and studio monitors.'),
    (3, 'Lighting & Rigging', 'LT', 'Bi-color LED panels, softboxes, C-stands, and desk clamp lighting kits.'),
    (4, 'Cables & Power', 'CB', 'High-wattage USB-C cables, surge-protected PD hubs, and XLR studio cabling.'),
    (5, 'Packaging & Mailers', 'PK', 'Recycled kraft shipping cartons, padded mailers, and thermal label rolls.'),
    (6, 'Modular Storage', 'ST', 'Stackable parts bins, drawer dividers, and warehouse shelf organizers.');

INSERT INTO products (id, category_id, sku, name, unit_label, unit_cost, unit_price, stock_quantity, reorder_level, supplier_name, image_path, description, is_active) VALUES
    (1,  1, 'HW-1042', 'Anodized Aluminum Laptop Riser',       'pcs',  24.50,  58.00,  6,  8, 'Northbeam Metals',   'assets/img/products/hw.svg', 'CNC-machined open-vent stand for 13 to 16 inch laptops.', 1),
    (2,  1, 'HW-1088', 'Articulated Dual Monitor Arm',         'pcs',  52.00, 129.00,  0,  6, 'Northbeam Metals',   'assets/img/products/hw.svg', 'Gas-spring desk clamp mount supporting up to 9 kg per arm.', 1),
    (3,  1, 'HW-1105', 'Wool Felt Desk Mat (90x40cm)',         'pcs',  11.00,  32.00, 34, 12, 'Loomcraft Goods',    'assets/img/products/hw.svg', 'Merino wool blend mat with anti-slip natural cork backing.', 1),
    (4,  2, 'AU-2014', 'Cardioid Dynamic Broadcast Mic',       'pcs',  68.00, 159.00,  3,  8, 'SignalRidge Audio',  'assets/img/products/au.svg', 'XLR dynamic vocal microphone with integrated shock mount.', 1),
    (5,  2, 'AU-2055', '2-Channel USB-C Audio Interface',      'pcs',  74.00, 165.00, 19,  6, 'SignalRidge Audio',  'assets/img/products/au.svg', '24-bit/192kHz desktop audio preamp with 48V phantom power.', 1),
    (6,  2, 'AU-2090', 'Low-Profile Desk Boom Arm',            'pcs',  29.00,  74.00, 22,  8, 'SignalRidge Audio',  'assets/img/products/au.svg', 'Internal cable channel boom arm with heavy-duty C-clamp.', 1),
    (7,  3, 'LT-3021', 'Bi-Color LED Key Panel 60W',           'pcs',  54.00, 134.00,  4,  6, 'HelioFrame Optics',  'assets/img/products/lt.svg', 'CRI 97+ edge-lit panel with 2700K-6500K stepless dimmer.', 1),
    (8,  3, 'LT-3044', 'Telescoping Desk Light Stand',         'pcs',  14.50,  36.00, 28, 10, 'HelioFrame Optics',  'assets/img/products/lt.svg', 'Aluminum 1/4-20 thread stand extending from 42cm to 105cm.', 1),
    (9,  3, 'LT-3078', 'Clip-On Monitor Light Bar',            'pcs',  19.00,  49.00, 17,  8, 'HelioFrame Optics',  'assets/img/products/lt.svg', 'Asymmetric glare-free LED bar with wireless rotary dial.', 1),
    (10, 4, 'CB-4019', 'Braided USB-C 240W Cable (2m)',        'pcs',   6.20,  19.50,  0, 20, 'Copperline Supply',  'assets/img/products/cb.svg', 'E-marker PD 3.1 nylon-braided power & data cable.', 1),
    (11, 4, 'CB-4042', 'GaN 140W 4-Port Desktop Charger',      'pcs',  38.00,  89.00, 26, 10, 'Copperline Supply',  'assets/img/products/cb.svg', 'Three USB-C PD ports plus one USB-A quick-charge port.', 1),
    (12, 4, 'CB-4080', 'Shielded XLR Studio Cable (3m)',       'pcs',   7.50,  22.00, 41, 15, 'Copperline Supply',  'assets/img/products/cb.svg', 'Oxygen-free copper conductor with matte zinc connectors.', 1),
    (13, 5, 'PK-5012', 'Kraft Corrugated Mailer 12x9x4',       'box',  18.00,  34.00,  0, 40, 'AlderBox Packaging', 'assets/img/products/pk.svg', 'Bundle of 25 crush-resistant 32-ECT recycled shipping boxes.', 1),
    (14, 5, 'PK-5033', 'Direct Thermal 4x6 Labels (500/Roll)', 'roll',  6.80,  16.50, 62, 20, 'AlderBox Packaging', 'assets/img/products/pk.svg', 'Perforated smudge-proof shipping labels for thermal printers.', 1),
    (15, 5, 'PK-5071', 'Water-Activated Kraft Packing Tape',   'roll',  4.10,  11.00, 54, 18, 'AlderBox Packaging', 'assets/img/products/pk.svg', 'Fiberglass-reinforced gummed paper tape, 70mm x 100m.', 1),
    (16, 6, 'ST-6008', 'Stackable Parts Bin Set (12-Pack)',    'set',  21.00,  48.00,  5, 10, 'Gridline Plastics',  'assets/img/products/st.svg', 'Interlocking polypropylene bins with label holder fronts.', 1),
    (17, 6, 'ST-6034', 'Under-Desk Steel Cable Tray',          'pcs',  15.50,  39.00, 31, 10, 'Northbeam Metals',   'assets/img/products/st.svg', 'Powder-coated steel tray with felt clamp pads, no drilling.', 1),
    (18, 6, 'ST-6060', 'Modular Drawer Organizer Kit',         'set',  12.00,  29.50, 27,  8, 'Gridline Plastics',  'assets/img/products/st.svg', '8-piece matte slate desk tray set for tools and stationery.', 1);

INSERT INTO stock_movements (product_id, user_id, movement_type, reason, quantity, unit_cost_at_time, unit_price_at_time, total_amount, reference_no, notes, occurred_at) VALUES
    -- Initial & periodic restocks (IN)
    (1,  1, 'IN',  'restock', 18, 24.50,  58.00,  441.00, 'PO-2026-101', 'Monthly hardware replenishment',              NOW() - INTERVAL 29 DAY),
    (2,  1, 'IN',  'restock', 10, 52.00, 129.00,  520.00, 'PO-2026-102', 'Batch delivery from Northbeam Metals',        NOW() - INTERVAL 28 DAY),
    (4,  1, 'IN',  'restock', 14, 68.00, 159.00,  952.00, 'PO-2026-103', 'Audio studio stock-in',                       NOW() - INTERVAL 27 DAY),
    (7,  2, 'IN',  'restock', 12, 54.00, 134.00,  648.00, 'PO-2026-104', 'Lighting panel inbound shipment',             NOW() - INTERVAL 26 DAY),
    (10, 2, 'IN',  'restock', 45,  6.20,  19.50,  279.00, 'PO-2026-105', 'USB-C braided cable restock',                 NOW() - INTERVAL 25 DAY),
    (13, 1, 'IN',  'restock', 50, 18.00,  34.00,  900.00, 'PO-2026-106', 'Bulk kraft mailer bundles',                   NOW() - INTERVAL 24 DAY),
    (16, 2, 'IN',  'restock', 20, 21.00,  48.00,  420.00, 'PO-2026-107', 'Warehouse parts bins restock',                NOW() - INTERVAL 23 DAY),
    (11, 1, 'IN',  'restock', 30, 38.00,  89.00, 1140.00, 'PO-2026-108', 'GaN charger batch receive',                   NOW() - INTERVAL 21 DAY),
    (5,  1, 'IN',  'restock', 25, 74.00, 165.00, 1850.00, 'PO-2026-109', 'Audio interface Q4 stock',                    NOW() - INTERVAL 19 DAY),
    (14, 2, 'IN',  'restock', 80,  6.80,  16.50,  544.00, 'PO-2026-110', 'Thermal label rolls pallet',                  NOW() - INTERVAL 15 DAY),
    (3,  1, 'IN',  'restock', 40, 11.00,  32.00,  440.00, 'PO-2026-111', 'Desk mat seasonal replenishment',             NOW() - INTERVAL 11 DAY),
    (17, 2, 'IN',  'restock', 35, 15.50,  39.00,  542.50, 'PO-2026-112', 'Under-desk tray inbound',                     NOW() - INTERVAL 8 DAY),
    (9,  1, 'IN',  'restock', 24, 19.00,  49.00,  456.00, 'PO-2026-113', 'Monitor light bar restock',                   NOW() - INTERVAL 5 DAY),

    -- Sales dispatches over the last 30 days (OUT / sale)
    (1,  1, 'OUT', 'sale',     4, 24.50,  58.00,  232.00, 'SO-2026-201', 'Studio desk refresh order',                   NOW() - INTERVAL 27 DAY),
    (2,  1, 'OUT', 'sale',     4, 52.00, 129.00,  516.00, 'SO-2026-202', 'Agency workstation rollout',                  NOW() - INTERVAL 26 DAY),
    (4,  2, 'OUT', 'sale',     3, 68.00, 159.00,  477.00, 'SO-2026-203', 'Podcast booth kit dispatch',                  NOW() - INTERVAL 25 DAY),
    (10, 2, 'OUT', 'sale',    18,  6.20,  19.50,  351.00, 'SO-2026-204', 'IT cable pack fulfillment',                   NOW() - INTERVAL 24 DAY),
    (13, 1, 'OUT', 'sale',    22, 18.00,  34.00,  748.00, 'SO-2026-205', 'E-commerce packaging order',                  NOW() - INTERVAL 23 DAY),
    (7,  1, 'OUT', 'sale',     3, 54.00, 134.00,  402.00, 'SO-2026-206', 'Video studio lighting kit',                   NOW() - INTERVAL 22 DAY),
    (5,  2, 'OUT', 'sale',     3, 74.00, 165.00,  495.00, 'SO-2026-207', 'Sound engineering order',                     NOW() - INTERVAL 21 DAY),
    (11, 1, 'OUT', 'sale',     5, 38.00,  89.00,  445.00, 'SO-2026-208', 'Remote team charger bundle',                  NOW() - INTERVAL 20 DAY),
    (16, 2, 'OUT', 'sale',     8, 21.00,  48.00,  384.00, 'SO-2026-209', 'Bench organizer supply order',                NOW() - INTERVAL 19 DAY),
    (3,  1, 'OUT', 'sale',    10, 11.00,  32.00,  320.00, 'SO-2026-210', 'Coworking desk mats',                         NOW() - INTERVAL 18 DAY),
    (6,  2, 'OUT', 'sale',     4, 29.00,  74.00,  296.00, 'SO-2026-211', 'Creator desk bundle',                         NOW() - INTERVAL 17 DAY),
    (12, 1, 'OUT', 'sale',    12,  7.50,  22.00,  264.00, 'SO-2026-212', 'Live venue XLR pack',                         NOW() - INTERVAL 16 DAY),
    (2,  1, 'OUT', 'sale',     3, 52.00, 129.00,  387.00, 'SO-2026-213', 'Design team monitor upgrade',                 NOW() - INTERVAL 15 DAY),
    (14, 2, 'OUT', 'sale',    16,  6.80,  16.50,  264.00, 'SO-2026-214', 'Fulfillment center label pack',               NOW() - INTERVAL 14 DAY),
    (8,  1, 'OUT', 'sale',     7, 14.50,  36.00,  252.00, 'SO-2026-215', 'Desk stand bulk order',                       NOW() - INTERVAL 13 DAY),
    (4,  1, 'OUT', 'sale',     4, 68.00, 159.00,  636.00, 'SO-2026-216', 'Broadcast room expansion',                    NOW() - INTERVAL 12 DAY),
    (13, 2, 'OUT', 'sale',    18, 18.00,  34.00,  612.00, 'SO-2026-217', 'Monthly carton fulfillment',                  NOW() - INTERVAL 11 DAY),
    (10, 1, 'OUT', 'sale',    15,  6.20,  19.50,  292.50, 'SO-2026-218', 'USB-C cable wholesale order',                 NOW() - INTERVAL 10 DAY),
    (17, 2, 'OUT', 'sale',     6, 15.50,  39.00,  234.00, 'SO-2026-219', 'Office cable management kit',                 NOW() - INTERVAL 9 DAY),
    (9,  1, 'OUT', 'sale',     5, 19.00,  49.00,  245.00, 'SO-2026-220', 'Engineering desk lighting',                   NOW() - INTERVAL 8 DAY),
    (11, 1, 'OUT', 'sale',     6, 38.00,  89.00,  534.00, 'SO-2026-221', 'Travel kit PD chargers',                      NOW() - INTERVAL 7 DAY),
    (1,  2, 'OUT', 'sale',     5, 24.50,  58.00,  290.00, 'SO-2026-222', 'Ergonomic riser order',                       NOW() - INTERVAL 6 DAY),
    (5,  1, 'OUT', 'sale',     4, 74.00, 165.00,  660.00, 'SO-2026-223', 'Voiceover suite order',                       NOW() - INTERVAL 5 DAY),
    (7,  2, 'OUT', 'sale',     4, 54.00, 134.00,  536.00, 'SO-2026-224', 'Streaming desk key panels',                   NOW() - INTERVAL 4 DAY),
    (18, 1, 'OUT', 'sale',     9, 12.00,  29.50,  265.50, 'SO-2026-225', 'Studio drawer kits',                          NOW() - INTERVAL 4 DAY),
    (15, 2, 'OUT', 'sale',    14,  4.10,  11.00,  154.00, 'SO-2026-226', 'Warehouse tape supply',                       NOW() - INTERVAL 3 DAY),
    (2,  1, 'OUT', 'sale',     3, 52.00, 129.00,  387.00, 'SO-2026-227', 'Final dual arm allocation (stock depleted)',  NOW() - INTERVAL 2 DAY),
    (10, 2, 'OUT', 'sale',    12,  6.20,  19.50,  234.00, 'SO-2026-228', 'Cable bundle dispatch (stock depleted)',      NOW() - INTERVAL 2 DAY),
    (4,  1, 'OUT', 'sale',     4, 68.00, 159.00,  636.00, 'SO-2026-229', 'Creator studio order',                        NOW() - INTERVAL 1 DAY),
    (13, 1, 'OUT', 'sale',    10, 18.00,  34.00,  340.00, 'SO-2026-230', 'Urgent carton dispatch (stock depleted)',     NOW() - INTERVAL 1 DAY),
    (11, 2, 'OUT', 'sale',     4, 38.00,  89.00,  356.00, 'SO-2026-231', 'Direct retail dispatch',                      NOW() - INTERVAL 10 HOUR),
    (16, 1, 'OUT', 'sale',     7, 21.00,  48.00,  336.00, 'SO-2026-232', 'Workshop storage bins',                       NOW() - INTERVAL 4 HOUR),

    -- Non-sale adjustments & returns for ledger realism
    (1,  2, 'IN',  'return',   2, 24.50,  58.00,  116.00, 'RT-2026-014', 'Unopened customer return, inspected OK',      NOW() - INTERVAL 10 DAY),
    (7,  1, 'OUT', 'damaged',  1, 54.00, 134.00,   54.00, 'ADJ-2026-009','Cracked diffuser during transit check',       NOW() - INTERVAL 6 DAY),
    (12, 2, 'OUT', 'adjustment', 2, 7.50, 22.00,   15.00, 'ADJ-2026-012','Cycle count reconciliation',                  NOW() - INTERVAL 3 DAY);
