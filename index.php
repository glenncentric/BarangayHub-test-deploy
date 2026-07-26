<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

// Get latest announcements for visitors
$conn = getDBConnection();
$announcements = [];
$result = $conn->query("SELECT * FROM announcements WHERE is_active = TRUE ORDER BY date DESC LIMIT 6");
while ($row = $result->fetch_assoc()) {
    $announcements[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay U.P online Management – Digital Barangay Services</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Font: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <!-- ... rest of head ... -->
    <style>
        /* ============================================
           GLOBAL & VARIABLES (BLUE PALETTE)
           ============================================ */
        :root {
    --primary: #606c38;
    --primary-dark: #283618;
    --primary-light: #e8eddd;
    --primary-ultra-light: #f4f7ef;
    --secondary-blue: #283618;   /* used for headings */
    --accent: #dda15e;
    --gray: #6b5e4a;
    --card-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
    --transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
body {
    background: #fefae0;
    color: #1E293B;
    overflow-x: hidden;
}

.btn-primary {
    background: var(--primary);
    border-color: var(--primary);
    font-weight: 600;
    padding: 0.7rem 2rem;
    border-radius: 50px;
    transition: all var(--transition);
    color: #fff;
}
.btn-primary:hover {
    background: var(--primary-dark);
    border-color: var(--primary-dark);
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(96, 108, 56, 0.35);
    color: #fff;
}
.btn-outline-secondary {
    border-radius: 50px;
    font-weight: 600;
    padding: 0.7rem 2rem;
    border-color: rgba(255, 255, 255, 0.4);
    color: #fff;
    backdrop-filter: blur(4px);
    background: rgba(255, 255, 255, 0.1);
}
.btn-outline-secondary:hover {
    background: rgba(255, 255, 255, 0.2);
    border-color: #fff;
    color: #fff;
    transform: translateY(-3px);
}
.badge-soft-primary {
    background: rgba(96, 108, 56, 0.12);
    color: var(--primary);
    font-weight: 600;
    padding: 0.4rem 1.2rem;
    border-radius: 50px;
    letter-spacing: 0.3px;
}

.navbar {
    backdrop-filter: blur(16px) saturate(180%);
    -webkit-backdrop-filter: blur(16px) saturate(180%);
    background: rgba(255, 255, 255, 0.75) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}
.navbar-brand {
    font-weight: 800;
    font-size: 1.5rem;
    color: var(--secondary-blue) !important;
}
.navbar-brand i { color: var(--primary); }
.navbar .nav-link {
    font-weight: 500;
    color: #475569;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    transition: all var(--transition);
}
.navbar .nav-link:hover {
    background: var(--primary-ultra-light);
    color: var(--primary);
}

.hero {
    position: relative;
    padding: 120px 0 100px;
    min-height: 90vh;
    display: flex;
    align-items: center;
    background-image: linear-gradient(135deg, rgba(40, 54, 24, 0.75) 0%, rgba(96, 108, 56, 0.6) 100%),
        url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=1600&q=80');
    background-size: cover;
    background-position: center 30%;
    background-attachment: fixed;
    overflow: hidden;
}
.hero::before {
    content: '';
    position: absolute;
    top: -20%;
    right: -5%;
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(96, 108, 56, 0.15) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
    animation: floatBlob 12s infinite alternate ease-in-out;
}
.hero::after {
    content: '';
    position: absolute;
    bottom: -10%;
    left: -5%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(221, 161, 94, 0.10) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
    animation: floatBlob 15s infinite alternate-reverse ease-in-out;
}
@keyframes floatBlob {
    0% { transform: translate(0, 0) scale(1); }
    100% { transform: translate(30px, -30px) scale(1.1); }
}
.hero .container { position: relative; z-index: 2; }
.hero h1 {
    font-weight: 800;
    font-size: 3.5rem;
    line-height: 1.15;
    color: #fff;
}
.hero .highlight {
    background: linear-gradient(135deg, #dda15e, #bc6c25);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.hero .lead {
    color: rgba(255, 255, 255, 0.8);
    font-size: 1.25rem;
    max-width: 540px;
    font-weight: 400;
}
.hero .badge-soft-primary {
    background: rgba(96, 108, 56, 0.25);
    color: #dda15e;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.mockup-card {
    background: rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(16px) saturate(180%);
    -webkit-backdrop-filter: blur(16px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 1.5rem;
    padding: 1.75rem;
    transition: all var(--transition);
    color: #fff;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
}
.mockup-card:hover {
    transform: translateY(-6px);
    background: rgba(255, 255, 255, 0.18);
    border-color: rgba(255, 255, 255, 0.3);
}
.mockup-card .badge {
    background: rgba(255, 255, 255, 0.15);
    color: #fff;
    padding: 0.3rem 0.8rem;
}
.mockup-card .qr-box {
    width: 100px;
    height: 100px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 1rem;
    border: 2px dashed rgba(255, 255, 255, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.mockup-card .qr-box img { width: 100%; height: 100%; object-fit: cover; }
.mockup-card .mockup-status { color: #86EFAC; font-weight: 600; }
.mockup-dark {
    background: rgba(40, 54, 24, 0.6);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 1.5rem;
    padding: 1.5rem;
    color: #fff;
}
.mockup-dark .bg-primary-soft {
    background: rgba(96, 108, 56, 0.3);
    border-radius: 1rem;
    padding: 0.75rem 1rem;
}
.text-muted-light { color: rgba(255, 255, 255, 0.6) !important; }

.announcement-card {
    border: none;
    border-radius: 1.25rem;
    transition: all var(--transition);
    overflow: hidden;
}
.announcement-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
}
.announcement-card .announcement-media {
    height: 180px;
    background-size: cover;
    background-position: center;
    background-color: #e9ecef;
}
.announcement-card .announcement-media.category-financial-assistance {
    background: linear-gradient(135deg, #FEF3C7, #FDE68A);
}
.announcement-card .announcement-media.category-bayanihan-program {
    background: linear-gradient(135deg, #e8eddd, #b8c49a);
}
.announcement-card .announcement-media.category-upcoming-events {
    background: linear-gradient(135deg, #D1FAE5, #6EE7B7);
}
.announcement-card .announcement-media.category-opportunities {
    background: linear-gradient(135deg, #EDE9FE, #A78BFA);
}
.announcement-card .announcement-media.category-community-news {
    background: linear-gradient(135deg, #FCE7F3, #F9A8D4);
}
.announcement-card .announcement-media.category-health-advisory {
    background: linear-gradient(135deg, #FEE2E2, #FCA5A5);
}
.announcement-card .card-body { padding: 1.25rem; }
.announcement-card .card-footer {
    background: transparent;
    border-top: 1px solid #f1f5f9;
    padding: 0.75rem 1.25rem;
}
.announcement-card .badge {
    font-weight: 600;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.section-title {
    font-weight: 800;
    font-size: 2.4rem;
    color: #283618;
}
.section-subtitle {
    color: var(--gray);
    max-width: 600px;
    margin: 0 auto;
}

.feature-card, .step-card {
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.5);
    border-radius: 1.5rem;
    padding: 2rem 1.5rem;
    height: 100%;
    transition: all var(--transition);
    box-shadow: var(--card-shadow);
}
.feature-card:hover, .step-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 25px 50px rgba(96, 108, 56, 0.12);
    border-color: var(--primary-light);
    background: #ffffff;
}

.feature-icon {
    font-size: 2.8rem;
    color: var(--primary);
    background: var(--primary-ultra-light);
    width: 80px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 1.25rem;
    margin-bottom: 1.5rem;
    transition: all var(--transition);
}
.feature-card:hover .feature-icon {
    background: var(--primary);
    color: #fff;
    transform: scale(1.05) rotate(-2deg);
    box-shadow: 0 10px 25px rgba(96, 108, 56, 0.3);
}

.step-number {
    font-size: 4rem;
    font-weight: 800;
    color: rgba(96, 108, 56, 0.06);
    position: absolute;
    top: 0.5rem;
    right: 1.5rem;
    line-height: 1;
}
.step-card { position: relative; }

.cta-banner {
    background: linear-gradient(135deg, #283618 0%, #606c38 100%);
    border-radius: 2rem;
    padding: 4rem 2rem;
    color: #fff;
    position: relative;
    overflow: hidden;
    box-shadow: 0 20px 40px rgba(96, 108, 56, 0.25);
}
.cta-banner::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 500px;
    height: 500px;
    background: rgba(255, 255, 255, 0.04);
    border-radius: 50%;
    pointer-events: none;
}
.cta-banner .btn-outline-light {
    border-radius: 50px;
    font-weight: 600;
    padding: 0.7rem 2.5rem;
    border-color: rgba(255, 255, 255, 0.4);
    color: #fff;
}
.cta-banner .btn-outline-light:hover {
    background: #fff;
    color: var(--primary-dark);
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.footer {
    border-top: 1px solid #E2E8F0;
    background: #fff;
}
.footer a {
    color: var(--gray);
    text-decoration: none;
    transition: color var(--transition);
}
.footer a:hover { color: var(--primary); }

@media (max-width: 768px) {
    .hero {
        padding: 80px 0 60px;
        min-height: auto;
        background-attachment: scroll;
    }
    .hero h1 { font-size: 2.4rem; }
    .hero .lead { font-size: 1rem; }
    .section-title { font-size: 1.8rem; }
    .cta-banner { padding: 2.5rem 1.5rem; border-radius: 1.5rem; }
    .feature-icon { width: 60px; height: 60px; font-size: 2rem; }
    .announcement-card .announcement-media { height: 140px; }
}
    </style>
</head>
<body>

<!-- ============================================
     NAVBAR
     ============================================ -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-landmark me-2"></i>Barangay U.P Online Management
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <li class="nav-item"><a class="nav-link" href="#announcements">Announcements</a></li>
                <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
                <li class="nav-item"><a class="nav-link" href="#cta">For Barangays</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li class="nav-item"><a class="btn btn-primary ms-2" href="admin_dashboard.php">Dashboard</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="btn btn-primary ms-2" href="resident_dashboard.php">Dashboard</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="btn btn-outline-danger ms-2" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="btn btn-primary ms-2" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-outline-secondary ms-2" href="register.php" style="color:#0F172A; border-color:#CBD5E1;">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- ============================================
     HERO
     ============================================ -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge badge-soft-primary mb-4">
                    <i class="fas fa-bolt me-2"></i>Digital Government Services
                </span>
                <h1>
                    Barangay Certificates,<br>
                    <span class="highlight">Anytime, Anywhere</span>
                </h1>
                <p class="lead mt-3">
                    Request barangay clearance, indigency, and residency certificates online — no queues, no paperwork. Fast, secure, and built for every Filipino.
                </p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'resident_dashboard.php'; ?>" class="btn btn-primary btn-lg">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    <?php else: ?>
                        <a href="login.php?role=resident" class="btn btn-primary btn-lg">
                            <i class="fas fa-user me-2"></i>Resident Login
                        </a>
                        <a href="login.php?role=admin" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-building me-2"></i>Barangay Partner
                        </a>
                    <?php endif; ?>
                </div>
                <div class="mt-4 d-flex align-items-center gap-4 text-white-50 small">
                    <span><i class="fas fa-check-circle text-success me-1"></i> 100% Online</span>
                    <span><i class="fas fa-lock text-primary-100 me-1"></i> Secure</span>
                    <span><i class="fas fa-clock text-warning me-1"></i> 24/7 Access</span>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="d-flex flex-column gap-3">
                    <div class="mockup-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="badge">BARANGAY CLEARANCE</span>
                            <span class="text-white-50 small">#2026-001234</span>
                        </div>
                        <div class="my-3 d-flex justify-content-center">
                            <div class="qr-box">
                                <img src="images/rickroll.png" alt="QR Code">
                            </div>
                        </div>
                        <p><strong>Issued to:</strong> Juan Dela Cruz</p>
                        <p><strong>Valid until:</strong> July 2027</p>
                        <span class="mockup-status"><i class="fas fa-check-circle me-1"></i> Verified</span>
                    </div>
                    <div class="mockup-dark">
                        <div class="d-flex justify-content-between">
                            <span>9:41</span>
                            <span>■ 🔋</span>
                        </div>
                        <p class="text-muted-light small mt-2">My Requests</p>
                        <h3 class="text-white">3 Active</h3>
                        <div class="mt-3 p-3 bg-primary-soft d-flex align-items-center gap-2">
                            <span class="badge bg-white text-primary">✓</span>
                            <div>
                                <strong class="text-white">Request Approved</strong><br>
                                <small class="text-muted-light">Ready in 24 hours</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     ANNOUNCEMENTS (For Visitors)
     ============================================ -->
<section id="announcements" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge badge-soft-primary mb-2">
                <i class="fas fa-bullhorn me-1"></i> Latest Updates
            </span>
            <h2 class="section-title">Announcements & Opportunities</h2>
            <p class="section-subtitle">Stay informed about barangay programs, events, and community news</p>
        </div>
        
        <?php if (empty($announcements)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">No announcements at the moment. Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($announcements as $announcement): ?>
                    <?php
                        $categoryClass = 'category-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($announcement['category']));
                    ?>
                    <div class="col-md-4">
                        <div class="card announcement-card h-100 shadow-sm">
                            <div class="announcement-media <?php echo $categoryClass; ?>" 
                                 <?php if (!empty($announcement['image_url'])): ?>
                                 style="background-image: url('uploads/announcements/<?php echo htmlspecialchars($announcement['image_url']); ?>');"
                                 <?php endif; ?>></div>
                            <div class="card-body">
                                <span class="badge bg-primary bg-opacity-10 text-primary mb-2">
                                    <?php echo htmlspecialchars($announcement['category']); ?>
                                </span>
                                <h5 class="card-title fw-bold"><?php echo htmlspecialchars($announcement['title']); ?></h5>
                                <p class="card-text text-muted small">
                                    <i class="far fa-calendar-alt me-1"></i><?php echo date('F d, Y', strtotime($announcement['date'])); ?>
                                </p>
                                <p class="card-text">
                                    <?php echo htmlspecialchars(substr($announcement['description'], 0, 120)); ?>
                                    <?php if (strlen($announcement['description']) > 120): ?>...<?php endif; ?>
                                </p>
                            </div>
                            <div class="card-footer bg-transparent border-0">
                                <a href="announcements.php" class="btn btn-outline-primary btn-sm">
                                    Read More <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="announcements.php" class="btn btn-primary">
                    View All Announcements <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============================================
     FEATURES
     ============================================ -->
<section id="features" class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge badge-soft-primary mb-2">Why BaryoHub</span>
            <h2 class="section-title">Everything you need in one platform</h2>
            <p class="section-subtitle">Streamlined services designed for residents and barangay staff</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <div class="feature-icon mx-auto"><i class="fas fa-file-alt"></i></div>
                    <h5 class="fw-bold">Online Certificate Requests</h5>
                    <p class="text-muted">Submit requests for clearance, indigency, and residency in minutes.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <div class="feature-icon mx-auto"><i class="fas fa-qrcode"></i></div>
                    <h5 class="fw-bold">QR Code Verification</h5>
                    <p class="text-muted">Every certificate includes a secure QR code for instant authenticity.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <div class="feature-icon mx-auto"><i class="fas fa-credit-card"></i></div>
                    <h5 class="fw-bold">Secure Online Payments</h5>
                    <p class="text-muted">Pay fees safely using cards, e-wallets, or bank transfers.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <div class="feature-icon mx-auto"><i class="fas fa-bolt"></i></div>
                    <h5 class="fw-bold">Faster Processing</h5>
                    <p class="text-muted">Automated workflows help staff process requests quickly.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <div class="feature-icon mx-auto"><i class="fas fa-users"></i></div>
                    <h5 class="fw-bold">Centralized Resident Database</h5>
                    <p class="text-muted">Maintain comprehensive resident records with ease.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <div class="feature-icon mx-auto"><i class="fas fa-chart-line"></i></div>
                    <h5 class="fw-bold">Revenue Tracking & Reports</h5>
                    <p class="text-muted">Access analytics and generate reports for transparency.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     HOW IT WORKS
     ============================================ -->
<section id="how-it-works" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge badge-soft-primary mb-2">Simple Process</span>
            <h2 class="section-title">Get your certificate in 3 steps</h2>
            <p class="section-subtitle">From request to download – it's that easy</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-number">01</span>
                    <div class="feature-icon" style="width:60px; height:60px; font-size:1.8rem; margin-bottom:1rem;"><i class="fas fa-pen-fancy"></i></div>
                    <h5 class="fw-bold">Create Your Request</h5>
                    <p class="text-muted">Register or log in, fill out the form, and upload any required documents.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-number">02</span>
                    <div class="feature-icon" style="width:60px; height:60px; font-size:1.8rem; margin-bottom:1rem;"><i class="fas fa-credit-card"></i></div>
                    <h5 class="fw-bold">Pay & Track</h5>
                    <p class="text-muted">Complete secure payment and monitor your request status in real time.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-number">03</span>
                    <div class="feature-icon" style="width:60px; height:60px; font-size:1.8rem; margin-bottom:1rem;"><i class="fas fa-download"></i></div>
                    <h5 class="fw-bold">Download Certificate</h5>
                    <p class="text-muted">Get notified when approved, then download your certificate with QR code.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     CTA BANNER
     ============================================ -->
<section id="cta" class="py-5">
    <div class="container">
        <div class="cta-banner text-center">
            <span class="badge bg-white text-primary mb-3" style="font-weight:700; padding:0.4rem 1.5rem;">🏢 FOR BARANGAY OFFICES</span>
            <h2 class="fw-bold display-6">Modernize your barangay services</h2>
            <p class="mx-auto" style="max-width: 700px; opacity: 0.9;">
                Join progressive barangays across the Philippines using BaryoHub to serve communities more efficiently.
                Free to set up, easy to manage, and built for government service.
            </p>
            <a href="register.php" class="btn btn-outline-light mt-3">
                Get Started <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>

<!-- ============================================
     FOOTER

     ============================================ -->
<footer class="footer py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start">
                <span class="fw-bold"><i class="fas fa-landmark text-primary me-2"></i>BaryoHub</span>
                <span class="text-muted ms-3">&copy; 2026 All rights reserved.</span>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <a href="#" class="me-3"><i class="fab fa-facebook"></i></a>
                <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                <a href="#" class="me-3"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </div>
</footer>



<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/modal_handlers.js"></script>
<script src="js/script.js"></script>
</body>
</html>