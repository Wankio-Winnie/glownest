<?php
require_once 'db.php';

// Create DB if it doesn't exist, then reconnect with DB selected
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
} catch (PDOException $e) {
    die("Failed to create database: " . $e->getMessage());
}

$pdo = getDB();

$tables = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(150) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS services (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        category VARCHAR(100) NOT NULL,
        subcategory VARCHAR(100),
        price DECIMAL(10,2) DEFAULT 0.00,
        description TEXT,
        image_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        category VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) DEFAULT 0.00,
        stock INT DEFAULT 0,
        description TEXT,
        image_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS providers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(150) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        specialty VARCHAR(100),
        gender ENUM('Male','Female','Other'),
        bio TEXT,
        profile_image VARCHAR(255),
        rating DECIMAL(3,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2),
        status ENUM('unpaid','ordered','delivered','refunded') DEFAULT 'unpaid',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        item_type ENUM('service','product') NOT NULL,
        item_id INT NOT NULL,
        item_name VARCHAR(150) NOT NULL,
        quantity INT DEFAULT 1,
        unit_price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        item_type ENUM('service','product') NOT NULL,
        item_id INT NOT NULL,
        item_name VARCHAR(150) NOT NULL,
        quantity INT DEFAULT 1,
        unit_price DECIMAL(10,2) NOT NULL,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        provider_id INT NOT NULL,
        order_id INT NOT NULL,
        rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
        comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS refunds (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        order_id INT NOT NULL,
        reason TEXT,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        sender_type ENUM('user','provider') NOT NULL,
        message_text TEXT NOT NULL,
        is_read TINYINT DEFAULT 0,
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        message VARCHAR(255) NOT NULL,
        is_read TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

$errors = [];
foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
    }
}

// ── SEED SERVICES ────────────────────────────────────────────────────────────
$serviceCount = (int)$pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
if ($serviceCount === 0) {
    $services = [
        // Hairstyler
        ['Knotless Braids',     'Hairstyler', 2500, 'Beautiful knotless braids for a protective natural look.',       'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=400&q=80'],
        ['Box Braids',          'Hairstyler', 2000, 'Classic box braids in various sizes and lengths.',               'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Cornrows',            'Hairstyler', 1200, 'Neat and stylish cornrow patterns for any occasion.',            'https://images.unsplash.com/photo-1614267157481-ca2b81ac6fcc?w=400&q=80'],
        ['Boho Braids',         'Hairstyler', 3000, 'Bohemian-style braids with curly ends for a free-spirited look.','https://images.unsplash.com/photo-1519699047748-de8e457a634e?w=400&q=80'],
        ['Spanish Curls',       'Hairstyler', 3500, 'Gorgeous Spanish curl style that frames the face beautifully.', 'https://images.unsplash.com/photo-1526045431048-f857369baa09?w=400&q=80'],
        ['Wig Installation',    'Hairstyler', 1500, 'Professional wig installation with a natural-looking hairline.', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=400&q=80'],
        ['Locs Installation',   'Hairstyler', 4000, 'Start your loc journey with professional installation.',         'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Dye Application',     'Hairstyler', 2800, 'Vibrant hair coloring with professional-grade dyes.',            'https://images.unsplash.com/photo-1519699047748-de8e457a634e?w=400&q=80'],
        ['Henna Application',   'Hairstyler',  800, 'Natural henna for hair conditioning and coloring.',             'https://images.unsplash.com/photo-1526045431048-f857369baa09?w=400&q=80'],
        ['Hair Relaxation',     'Hairstyler', 1800, 'Chemical relaxer treatment for smooth, straightened hair.',     'https://images.unsplash.com/photo-1614267157481-ca2b81ac6fcc?w=400&q=80'],
        // Pedicure & Manicure
        ['Tips + Gel',          'Pedicure & Manicure', 1500, 'Nail tips with long-lasting gel polish overlay.',           'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Plain Gel',           'Pedicure & Manicure',  900, 'Solid gel polish for a flawless, durable finish.',          'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Acrylic Nails',       'Pedicure & Manicure', 2000, 'Full set of acrylic nail extensions in any shape.',         'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Stick Ons',           'Pedicure & Manicure',  500, 'Quick and easy press-on nails for instant glam.',           'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Henna Nails',         'Pedicure & Manicure',  600, 'Traditional henna art applied to nails and hands.',        'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        // Haircut
        ['Uppercut',            'Haircut', 700, 'Modern uppercut fade for a sharp, clean look.',         'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=400&q=80'],
        ['Jordan Cut',          'Haircut', 800, 'Classic Jordan-style cut with precision fade.',         'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=400&q=80'],
        // Waxing
        ['Brazilian Waxing',    'Waxing', 2500, 'Full Brazilian wax for complete smoothness.',               'https://images.unsplash.com/photo-1560750133-2d5c2e72f985?w=400&q=80'],
        ['Vajacial Waxing',     'Waxing', 2200, 'Vajacial treatment combining waxing with a facial for the area.','https://images.unsplash.com/photo-1560750133-2d5c2e72f985?w=400&q=80'],
        ['Facial Waxing',       'Waxing',  800, 'Precise facial hair removal for brows, upper lip, and chin.','https://images.unsplash.com/photo-1560750133-2d5c2e72f985?w=400&q=80'],
        ['Full Body Waxing',    'Waxing', 5000, 'Comprehensive full-body hair removal treatment.',           'https://images.unsplash.com/photo-1560750133-2d5c2e72f985?w=400&q=80'],
        ['Beard/Chin Waxing',   'Waxing',  600, 'Clean beard and chin line waxing for a defined shape.',   'https://images.unsplash.com/photo-1560750133-2d5c2e72f985?w=400&q=80'],
        // Spa & Steaming
        ['Facial Steaming',     'Spa & Steaming', 1200, 'Deep-cleansing facial steam to open pores and refresh skin.','https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=400&q=80'],
        ['Full Body Steaming',  'Spa & Steaming', 2500, 'Detoxifying full-body steam session for total relaxation.',  'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=400&q=80'],
        // Massage
        ['Neck Massage',        'Massage', 1000, 'Targeted neck and shoulder massage to relieve tension.',  'https://images.unsplash.com/photo-1519823551278-64ac92734fb1?w=400&q=80'],
        ['Back Massage',        'Massage', 1500, 'Relaxing back massage for stress and pain relief.',       'https://images.unsplash.com/photo-1519823551278-64ac92734fb1?w=400&q=80'],
        ['Full Body Massage',   'Massage', 3000, 'Luxurious full-body massage for complete mind-body wellness.','https://images.unsplash.com/photo-1519823551278-64ac92734fb1?w=400&q=80'],
    ];

    $stmt = $pdo->prepare("INSERT INTO services (name, category, price, description, image_url) VALUES (?,?,?,?,?)");
    foreach ($services as $s) {
        $stmt->execute($s);
    }
}

// ── SEED PRODUCTS ────────────────────────────────────────────────────────────
$productCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
if ($productCount === 0) {
    $products = [
        // Hair Products
        ['Wax',          'Hair Products',  350, 50, 'Strong-hold hair wax for styling any look.',             'https://images.unsplash.com/photo-1522338242992-e1a54906a8da?w=400&q=80'],
        ['Hairfood',     'Hair Products',  450, 40, 'Nourishing hair food to moisturize and condition hair.',  'https://images.unsplash.com/photo-1522338242992-e1a54906a8da?w=400&q=80'],
        ['Styling Gel',  'Hair Products',  300, 60, 'Extra-hold styling gel for long-lasting definition.',     'https://images.unsplash.com/photo-1522338242992-e1a54906a8da?w=400&q=80'],
        ['Shampoo',      'Hair Products',  550, 45, 'Gentle cleansing shampoo for all hair types.',            'https://images.unsplash.com/photo-1522338242992-e1a54906a8da?w=400&q=80'],
        ['Conditioner',  'Hair Products',  600, 35, 'Deep conditioner for soft, manageable hair.',             'https://images.unsplash.com/photo-1522338242992-e1a54906a8da?w=400&q=80'],
        ['Hair Spray',   'Hair Products',  400, 55, 'Lightweight finishing spray for hold and shine.',         'https://images.unsplash.com/photo-1522338242992-e1a54906a8da?w=400&q=80'],
        // Nail Products
        ['Acetone',      'Nail Products',  200, 80, 'Pure acetone nail polish remover.',                       'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Stick Ons',    'Nail Products',  350, 70, 'Pack of press-on nails in various designs.',              'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Tips',         'Nail Products',  250, 90, 'Clear nail extension tips for acrylics.',                 'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Gel Polish',   'Nail Products',  700, 40, 'Long-lasting gel nail polish in 50+ shades.',             'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Nail Polish',  'Nail Products',  400, 65, 'Classic nail polish for a quick colour fix.',              'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['UV Light',     'Nail Products', 2500, 15, 'Professional UV/LED lamp for curing gel nails.',          'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        ['Nail File',    'Nail Products',  150, 100,'Premium nail file set for shaping and buffing.',           'https://images.unsplash.com/photo-1604654894610-df63bc536371?w=400&q=80'],
        // Hair / Braids
        ['Braids',       'Hair / Braids',  300, 200,'Premium synthetic braiding hair in multiple colours.',    'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Guez Girl',    'Hair / Braids',  450, 80, 'Guez Girl braiding hair for natural-looking styles.',     'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Locs',         'Hair / Braids',  500, 60, 'Synthetic locs for easy locs installation.',              'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Spanish Curls','Hair / Braids',  600, 50, 'Bouncy Spanish curl hair extensions.',                    'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Wigs',         'Hair / Braids', 3500, 25, 'Ready-to-wear human hair blend wigs.',                    'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Thice Kool',   'Hair / Braids',  550, 40, 'Thice Kool braiding hair for thick, full styles.',        'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
        ['Brazilian Wool','Hair / Braids', 400, 70, 'Soft Brazilian wool for twist and crochet styles.',       'https://images.unsplash.com/photo-1605497788044-5a32c7078486?w=400&q=80'],
    ];

    $stmt = $pdo->prepare("INSERT INTO products (name, category, price, stock, description, image_url) VALUES (?,?,?,?,?,?)");
    foreach ($products as $p) {
        $stmt->execute($p);
    }
}

// ── SEED PROVIDERS ───────────────────────────────────────────────────────────
$providerCount = (int)$pdo->query("SELECT COUNT(*) FROM providers")->fetchColumn();
if ($providerCount === 0) {
    $providers = [
        ['Amara Osei',     'amara@glownest.co',   password_hash('provider123', PASSWORD_DEFAULT), 'Hairdresser',   'Female', 'Specialising in protective styles, braids and natural hair care with 7+ years experience.', 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=300&q=80', 4.80],
        ['Zainab Hassan',  'zainab@glownest.co',  password_hash('provider123', PASSWORD_DEFAULT), 'Nail Tech',     'Female', 'Nail artist with a passion for gel, acrylic and nail art. Your nails are my canvas!',        'https://images.unsplash.com/photo-1508214751196-bcfd4ca60f91?w=300&q=80', 4.90],
        ['David Kamau',    'david@glownest.co',   password_hash('provider123', PASSWORD_DEFAULT), 'Barber',        'Male',   'Precision cuts and fades. Certified barber with 5 years in top-tier salons across Nairobi.',  'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=300&q=80', 4.70],
        ['Fatima Mwangi',  'fatima@glownest.co',  password_hash('provider123', PASSWORD_DEFAULT), 'Masseuse',      'Female', 'Licensed massage therapist offering relaxation and therapeutic body treatments.',               'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?w=300&q=80', 4.85],
        ['Grace Njoroge',  'grace@glownest.co',   password_hash('provider123', PASSWORD_DEFAULT), 'Wig Installer', 'Female', 'Wig installation specialist — invisible knots, HD lace, and custom tinting.',                  'https://images.unsplash.com/photo-1489424731084-a5d8b219a5bb?w=300&q=80', 4.75],
        ['Liam Otieno',    'liam@glownest.co',    password_hash('provider123', PASSWORD_DEFAULT), 'Aesthetician',  'Male',   'Skin care expert offering facials, steaming, and waxing for all skin types.',                  'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?w=300&q=80', 4.60],
    ];

    $stmt = $pdo->prepare("INSERT INTO providers (full_name, email, password_hash, specialty, gender, bio, profile_image, rating) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($providers as $p) {
        $stmt->execute($p);
    }
}

echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<title>GlowNest — DB Init</title>
<style>
  body{font-family:Poppins,sans-serif;background:#FCE4EC;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
  .card{background:#fff;border-radius:16px;padding:2.5rem 3rem;box-shadow:0 8px 32px rgba(194,24,91,.15);max-width:520px;width:100%;text-align:center}
  h1{color:#C2185B;margin-bottom:.5rem}
  p{color:#555;line-height:1.7}
  .badge{display:inline-block;background:#C2185B;color:#fff;border-radius:8px;padding:.3rem .9rem;font-size:.85rem;margin:.25rem}
  a{display:inline-block;margin-top:1.5rem;background:#C2185B;color:#fff;padding:.75rem 2rem;border-radius:50px;text-decoration:none;font-weight:600;transition:.2s}
  a:hover{background:#880E4F}
  .err{color:#c00;text-align:left;background:#fff0f0;border-radius:8px;padding:1rem;margin-top:1rem;font-size:.85rem}
</style></head><body>
<div class="card">
  <h1>✨ GlowNest DB Ready</h1>
  <p>All tables created and seed data loaded successfully.</p>
  <div>';
$labels = ['users','services','products','providers','orders','order_items','cart','reviews','refunds','messages','notifications'];
foreach ($labels as $l) {
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM `$l`")->fetchColumn();
    echo "<span class='badge'>$l: $cnt rows</span>";
}
echo '</div>';
if (!empty($errors)) {
    echo '<div class="err"><strong>Errors:</strong><br>' . implode('<br>', array_map('htmlspecialchars', $errors)) . '</div>';
}
echo '<a href="../index.html">Go to GlowNest &rarr;</a></div></body></html>';
