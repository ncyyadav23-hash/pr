<?php
require_once __DIR__ . '/config/database.php';
$user = getCurrentUser();

$bookingErrors = [];
$bookingSuccess = '';
$bookingData = [
    'service_category' => 'hotels',
    'service_name' => '',
    'full_name' => $user['name'] ?? '',
    'email' => $user['email'] ?? '',
    'phone' => '',
    'travel_date' => '',
    'message' => '',
];

try {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS service_bookings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NULL,
            service_category VARCHAR(80) NOT NULL,
            service_name VARCHAR(190) NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(40) NOT NULL,
            travel_date DATE NOT NULL,
            message TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_service_user (user_id),
            CONSTRAINT fk_service_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;'
    );
} catch (PDOException $e) {
    $bookingErrors[] = 'The booking database setup is not available. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['booking_mode'] ?? '') === 'service_booking') {
    $bookingData = [
        'service_category' => trim($_POST['service_category'] ?? 'hotels'),
        'service_name' => trim($_POST['service_name'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'travel_date' => $_POST['travel_date'] ?? '',
        'message' => trim($_POST['message'] ?? ''),
    ];

    if ($bookingData['service_name'] === '' || $bookingData['full_name'] === '' || $bookingData['email'] === '' || $bookingData['phone'] === '' || $bookingData['travel_date'] === '') {
        $bookingErrors[] = 'Please complete all required booking fields before submitting.';
    }
    if (!filter_var($bookingData['email'], FILTER_VALIDATE_EMAIL)) {
        $bookingErrors[] = 'Please enter a valid email address.';
    }
    if ($bookingData['travel_date'] && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingData['travel_date'])) {
        $bookingErrors[] = 'Please enter a valid date for travel.';
    }

    if (empty($bookingErrors)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO service_bookings (user_id, service_category, service_name, full_name, email, phone, travel_date, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $user['id'] ?? null,
                $bookingData['service_category'],
                $bookingData['service_name'],
                $bookingData['full_name'],
                $bookingData['email'],
                $bookingData['phone'],
                $bookingData['travel_date'],
                $bookingData['message'],
            ]);
            $bookingSuccess = 'Your booking request has been submitted. Our team will contact you shortly.';
            $bookingData['service_name'] = '';
            $bookingData['phone'] = '';
            $bookingData['travel_date'] = '';
            $bookingData['message'] = '';
        } catch (PDOException $e) {
            $bookingErrors[] = 'Unable to save your booking request right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Services - Nepal Tour & Travel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;600;700&family=Noto+Sans+Devanagari:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <img src="img/logo.png?v=2" alt="Logo" class="logo-icon">
                <span class="logo-text">
                    Nepal
                    <span class="logo-subtitle">Tour & Travel</span>
                </span>
            </a>
            <ul class="nav-menu">
                <li><a href="index.php#places" class="nav-link">Places</a></li>
                <li><a href="index.php#things" class="nav-link">Activities</a></li>
                <li><a href="index.php#festivals" class="nav-link">Festivals</a></li>
                <li><a href="services.php" class="nav-link">Services</a></li>
                <li><a href="index.php#plan" class="nav-link">Plan</a></li>
                <li><a href="about.php" class="nav-link">About</a></li>
                <li><a href="admin.php" class="nav-link admin-nav-link">Admin</a></li>
                <?php if ($user): ?>
                    <li><a href="logout.php" class="nav-link">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link">Login</a></li>
                    <li><a href="signup.php" class="nav-link">Signup</a></li>
                <?php endif; ?>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <main class="services-page">
        <section class="services-hero" id="services">
            <div class="container">
                <p class="services-kicker">Book and explore</p>
                <h1>Travel Services Across Nepal</h1>
                <p>Find flights, hotels, bus routes, car and bike rentals, and shopping destinations in one connected portal.</p>
            </div>
        </section>

        <section class="service-finder">
            <div class="container">
                <div class="service-highlight">
                    <div>
                        <p class="services-kicker">Fast booking support</p>
                        <h2>Plan your stay, ride, and shopping in one place</h2>
                    </div>
                    <a href="#serviceBooking" class="btn-action btn-primary-action" style="text-decoration:none;">Book a Service</a>
                </div>

                <?php if (!empty($bookingErrors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($bookingErrors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($bookingSuccess): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($bookingSuccess) ?></div>
                <?php endif; ?>

                <div class="service-search">
                    <label for="serviceSearch" class="sr-only">Search services</label>
                    <input type="text" id="serviceSearch" class="service-search-input" placeholder="Search flights, hotels, buses, rentals, malls...">
                    <button type="button" class="service-action-btn" id="serviceSearchBtn">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Search</span>
                    </button>
                    <button type="button" class="service-action-btn service-action-secondary" id="liveTrackBtn">
                        <i class="fa-solid fa-location-dot"></i>
                        <span>Live Track</span>
                    </button>
                </div>

                <div class="service-tabs" role="tablist" aria-label="Travel service categories">
                    <button type="button" class="service-tab" data-service-tab="flights">Flights</button>
                    <button type="button" class="service-tab active" data-service-tab="hotels">Hotels</button>
                    <button type="button" class="service-tab" data-service-tab="buses">Buses</button>
                    <button type="button" class="service-tab" data-service-tab="rentals">Rentals</button>
                    <button type="button" class="service-tab" data-service-tab="malls">Malls</button>
                </div>

                <div id="serviceFeedback" class="service-feedback" aria-live="polite"></div>

                <section id="flights" class="service-section" data-service-panel="flights">
                    <div class="service-section-heading">
                        <h2>Flight Booking</h2>
                        <p>Domestic routes, mountain flights, and airport transfer support for faster travel.</p>
                    </div>
                    <div class="service-grid" id="flightsGrid">
                        <div class="service-card">
                            <h3>Mountain Flights</h3>
                            <p>Scenic Himalayan flights for Everest views and short premium sightseeing experiences.</p>
                        </div>
                        <div class="service-card">
                            <h3>Domestic Route Tickets</h3>
                            <p>Book common routes including Kathmandu, Pokhara, Bhairahawa, Bharatpur, and Nepalgunj.</p>
                        </div>
                        <div class="service-card">
                            <h3>Airport Pickup</h3>
                            <p>Connect flight bookings with pickup, hotel drop-off, and onward travel arrangements.</p>
                        </div>
                        <div class="service-card">
                            <h3>Schedule Support</h3>
                            <p>Get help choosing flight times that match trekking starts, tours, and hotel check-ins.</p>
                        </div>
                    </div>
                </section>

                <section id="hotels" class="service-section active" data-service-panel="hotels">
                    <div class="service-section-heading">
                        <h2>Premium Hotels</h2>
                        <p>Comfortable stays in Kathmandu, Pokhara, Chitwan, Lumbini, and the mountains.</p>
                    </div>
                    <div class="service-grid" id="hotelsGrid">
                        <div class="service-card">
                            <h3>Luxury & Boutique Hotels</h3>
                            <p>Choose from handpicked luxury hotels and boutique resorts with city views, mountain vistas, and premium amenities.</p>
                        </div>
                        <div class="service-card">
                            <h3>Family-Friendly Stays</h3>
                            <p>Family suites and comfortable rooms with extra beds, kids activities, and convenient access to cultural attractions.</p>
                        </div>
                        <div class="service-card">
                            <h3>Budget & Mid-Range Options</h3>
                            <p>Affordable guesthouses and clean budget hotels that deliver value and local hospitality without compromise.</p>
                        </div>
                        <div class="service-card">
                            <h3>Mountain Lodge Bookings</h3>
                            <p>Reserve tea houses and lodges along trekking routes with support for permits, guides, and porter services.</p>
                        </div>
                    </div>
                </section>

                <section id="buses" class="service-section" data-service-panel="buses">
                    <div class="service-section-heading">
                        <h2>Deluxe Bus Services</h2>
                        <p>Popular routes with sample tracking updates for a connected travel experience.</p>
                    </div>
                    <div class="service-grid" id="busesGrid">
                        <div class="service-card">
                            <h3>Intercity Express</h3>
                            <p>Fast and reliable buses on major routes like Kathmandu–Pokhara, Kathmandu–Chitwan, and Pokhara–Lumbini.</p>
                        </div>
                        <div class="service-card">
                            <h3>Tourist Deluxe Coaches</h3>
                            <p>Comfortable air-conditioned coaches with onboard comfort, refreshments, and safe travel for tourists.</p>
                        </div>
                        <div class="service-card">
                            <h3>Local Bus Routes</h3>
                            <p>Economical options for short distances, city transfers, and travel between hill towns.</p>
                        </div>
                        <div class="service-card">
                            <h3>Live Tracking Support</h3>
                            <p>Track your bus journey and receive status updates during selected routes for peace of mind.</p>
                        </div>
                    </div>
                    <div class="tracking-panel">
                        <div class="tracking-map">
                            <i class="fa-solid fa-map-location-dot"></i>
                            <span>Live bus tracking map placeholder</span>
                        </div>
                        <div class="tracking-info" id="liveTracking">Live Tracking: Bus KTMT-101 - 8 km from Pokhara, ETA: 20 mins</div>
                    </div>
                </section>

                <section id="rentals" class="service-section" data-service-panel="rentals">
                    <div class="service-section-heading">
                        <h2>Bike and Car Rentals</h2>
                        <p>Flexible rental options for city travel, hill routes, and longer adventures.</p>
                    </div>
                    <div class="service-grid" id="rentalGrid">
                        <div class="service-card">
                            <h3>Motorbike Rentals</h3>
                            <p>Rent motorcycles and scooters for self-guided travel around lakes, valleys, and hill roads.</p>
                        </div>
                        <div class="service-card">
                            <h3>Private Cars with Drivers</h3>
                            <p>Hire private cars and 4x4s with professional drivers for convenient travel to remote areas.</p>
                        </div>
                        <div class="service-card">
                            <h3>Airport Transfers</h3>
                            <p>Arrive comfortably with airport pickup and drop-off services for Kathmandu, Pokhara, and other regional airports.</p>
                        </div>
                        <div class="service-card">
                            <h3>Flexible Rental Durations</h3>
                            <p>Short-term rentals, day trips, and extended hire plans designed to match your itinerary.</p>
                        </div>
                    </div>
                </section>

                <section id="malls" class="service-section" data-service-panel="malls">
                    <div class="service-section-heading">
                        <h2>Shopping Malls and Complexes</h2>
                        <p>Explore shopping, food, cinema, and leisure spots during your trip.</p>
                    </div>
                    <div class="service-grid" id="mallGrid">
                        <div class="service-card">
                            <h3>Shopping Destinations</h3>
                            <p>Visit major malls with fashion stores, handicraft stalls, electronics shops, and local souvenirs.</p>
                        </div>
                        <div class="service-card">
                            <h3>Food Courts & Dining</h3>
                            <p>Enjoy diverse food halls, cafés, and restaurants featuring Nepali and international cuisine.</p>
                        </div>
                        <div class="service-card">
                            <h3>Entertainment & Leisure</h3>
                            <p>Spend time at cinemas, family entertainment centers, and indoor attractions in top mall complexes.</p>
                        </div>
                        <div class="service-card">
                            <h3>Shopping Tours</h3>
                            <p>Get guided shopping support for local crafts, gifts, and authentic Nepali merchandise.</p>
                        </div>
                    </div>
                </section>
            </div>

            <section id="serviceBooking" class="service-booking-section" aria-labelledby="bookingHeading">
                <div class="service-section-heading">
                    <h2 id="bookingHeading">Book a Service</h2>
                    <p>Submit a quick booking request for the service you want and our travel consultant will follow up.</p>
                </div>
                <div class="service-booking-form">
                    <form method="post">
                        <input type="hidden" name="booking_mode" value="service_booking">
                        <div class="form-row">
                            <label>
                                Service Category
                                <select id="serviceCategory" name="service_category" required>
                                    <option value="hotels"<?= $bookingData['service_category'] === 'hotels' ? ' selected' : '' ?>>Hotels</option>
                                    <option value="flights"<?= $bookingData['service_category'] === 'flights' ? ' selected' : '' ?>>Flights</option>
                                    <option value="buses"<?= $bookingData['service_category'] === 'buses' ? ' selected' : '' ?>>Buses</option>
                                    <option value="rentals"<?= $bookingData['service_category'] === 'rentals' ? ' selected' : '' ?>>Rentals</option>
                                    <option value="malls"<?= $bookingData['service_category'] === 'malls' ? ' selected' : '' ?>>Malls</option>
                                </select>
                            </label>
                            <label>
                                Service Name
                                <input id="serviceName" type="text" name="service_name" value="<?= htmlspecialchars($bookingData['service_name']) ?>" placeholder="e.g. Hotel Himalaya" required>
                            </label>
                        </div>
                        <div class="form-row">
                            <label>
                                Your Name
                                <input id="fullName" type="text" name="full_name" value="<?= htmlspecialchars($bookingData['full_name']) ?>" required>
                            </label>
                            <label>
                                Email Address
                                <input id="email" type="email" name="email" value="<?= htmlspecialchars($bookingData['email']) ?>" required>
                            </label>
                        </div>
                        <div class="form-row">
                            <label>
                                Phone Number
                                <input id="phone" type="tel" name="phone" value="<?= htmlspecialchars($bookingData['phone']) ?>" required>
                            </label>
                            <label>
                                Travel Date
                                <input id="travelDate" type="date" name="travel_date" value="<?= htmlspecialchars($bookingData['travel_date']) ?>" required>
                            </label>
                        </div>
                        <label>
                            Additional Message
                            <textarea id="message" name="message" placeholder="Tell us any special requests or travel details."><?= htmlspecialchars($bookingData['message']) ?></textarea>
                        </label>
                        <div class="form-actions">
                            <button type="submit" class="btn-action btn-primary-action">Submit Booking Request</button>
                        </div>
                    </form>
                </div>
            </section>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="index.php#places">Destinations</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="#">FAQ</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Follow Us</h4>
                    <div class="social-links">
                        <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Contact Info</h4>
                    <p>Email: info@nepalitourtravel.com</p>
                    <p>Phone: +9779763658085</p>
                    <p>Location: Butwal</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Nepal Tour and Travel. All rights reserved. | Privacy Policy | Terms of Service</p>
            </div>
        </div>
    </footer>

    <button id="scrollToTop" class="scroll-to-top" style="display:none;"><i class="fa-solid fa-chevron-up"></i></button>
    <script src="script.js?v=4"></script>
</body>
</html>
