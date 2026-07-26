<?php
// =============================================
// FILE: announcements.php
// Public announcements page - Bootstrap 5
// =============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

$conn = getDBConnection();
$announcements = [];
$result = $conn->query("SELECT * FROM announcements WHERE is_active = TRUE ORDER BY date DESC");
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
    <title>Barangay Hub - Announcements</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ============================================
           COLOR PALETTE
           ============================================ */
        :root {
    --primary: #606c38;
    --primary-dark: #283618;
    --primary-light: #e8eddd;
    --primary-ultra-light: #f4f7ef;
    --secondary: #283618;
    --accent: #dda15e;
    --gray: #6b5e4a;
    --light-bg: #fefae0;
    --card-shadow: 0 8px 24px rgba(0,0,0,0.06);
    --transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}
body { background: var(--light-bg); color: #1E293B; overflow-x: hidden; }

.custom-navbar {
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(0,0,0,0.04);
    box-shadow: 0 2px 16px rgba(0,0,0,0.04);
}
.custom-navbar .nav-link {
    font-weight: 500;
    color: #475569;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    transition: all var(--transition);
}
.custom-navbar .nav-link:hover {
    background: var(--primary-ultra-light);
    color: var(--primary);
}
.custom-navbar .nav-link.active {
    color: var(--primary);
    background: var(--primary-ultra-light);
    font-weight: 600;
}
.custom-navbar .nav-link.text-danger:hover {
    background: #FEF2F2;
    color: #DC2626 !important;
}
.custom-navbar .btn-primary {
    border-radius: 50px;
    padding: 0.4rem 1.2rem;
    font-weight: 600;
    font-size: 0.9rem;
    background: var(--primary);
    border-color: var(--primary);
}
.custom-navbar .btn-primary:hover {
    background: var(--primary-dark);
    border-color: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(96, 108, 56, 0.3);
}
.custom-navbar .btn-outline-secondary {
    border-radius: 50px;
    padding: 0.4rem 1.2rem;
    font-weight: 600;
    font-size: 0.9rem;
    border-color: #CBD5E1;
    color: #283618;
}
.custom-navbar .btn-outline-secondary:hover {
    background: var(--primary-ultra-light);
    border-color: var(--primary);
    color: var(--primary);
}

.announcement-hero {
    background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
    padding: 3rem 0 2.5rem;
    position: relative;
    overflow: hidden;
}
.announcement-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 500px;
    height: 500px;
    background: radial-gradient(circle, rgba(96, 108, 56, 0.15) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.announcement-hero::after {
    content: '';
    position: absolute;
    bottom: -40%;
    left: -10%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.04) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.announcement-hero .container { position: relative; z-index: 2; }
.announcement-hero h1 {
    color: #fff;
    font-weight: 800;
    font-size: 2.5rem;
    letter-spacing: -0.5px;
}
.announcement-hero h1 i { color: #dda15e; }
.announcement-hero p {
    color: rgba(255,255,255,0.7);
    font-size: 1.1rem;
    max-width: 500px;
    margin-bottom: 0;
}
.announcement-hero .badge-count {
    background: rgba(255,255,255,0.12);
    color: #dda15e;
    padding: 0.3rem 1rem;
    border-radius: 50px;
    font-size: 0.85rem;
    border: 1px solid rgba(255,255,255,0.08);
}

.announcement-card {
    border: none;
    border-radius: 1.25rem;
    overflow: hidden;
    transition: all var(--transition);
    box-shadow: var(--card-shadow);
    background: #fff;
    height: 100%;
}
.announcement-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 40px rgba(96, 108, 56, 0.10);
}

.announcement-card .announcement-media {
    height: 200px;
    background-size: cover;
    background-position: center;
    background-color: var(--primary-light);
    position: relative;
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

.announcement-card .announcement-media .category-icon {
    position: absolute;
    bottom: 0.75rem;
    right: 0.75rem;
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(8px);
    padding: 0.4rem 0.8rem;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--secondary);
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.announcement-card .announcement-media .category-icon i { margin-right: 0.3rem; }

.announcement-card .card-body { padding: 1.25rem 1.5rem; }
.announcement-card .card-body .badge {
    font-weight: 600;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    padding: 0.3rem 0.8rem;
    border-radius: 50px;
}
.announcement-card .card-body .badge.bg-primary-soft {
    background: var(--primary-ultra-light);
    color: var(--primary);
}
.announcement-card .card-body .card-title {
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--secondary);
    margin-top: 0.5rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.announcement-card .card-body .card-text {
    color: var(--gray);
    font-size: 0.9rem;
    line-height: 1.6;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.announcement-card .card-body .card-text.text-muted {
    color: #94a3b8 !important;
    font-size: 0.8rem;
}
.announcement-card .card-body .btn-link {
    color: var(--primary);
    font-weight: 600;
    text-decoration: none;
    padding: 0;
}
.announcement-card .card-body .btn-link:hover {
    color: var(--primary-dark);
}

.announcement-card .card-footer {
    background: transparent;
    border-top: 1px solid #f1f5f9;
    padding: 0.75rem 1.5rem 1.25rem;
}

.btn-read-more {
    background: var(--primary-ultra-light);
    color: var(--primary);
    border: none;
    border-radius: 50px;
    padding: 0.4rem 1.2rem;
    font-weight: 600;
    font-size: 0.85rem;
    transition: all var(--transition);
}
.btn-read-more:hover {
    background: var(--primary);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(96, 108, 56, 0.3);
}

.btn-manage {
    background: rgba(255,255,255,0.15);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 50px;
    padding: 0.4rem 1.2rem;
    font-weight: 600;
    font-size: 0.85rem;
    transition: all var(--transition);
    backdrop-filter: blur(4px);
}
.btn-manage:hover {
    background: rgba(255,255,255,0.25);
    color: #fff;
    transform: translateY(-2px);
    border-color: rgba(255,255,255,0.4);
}

.modal-content {
    border: none;
    border-radius: 1.25rem;
    box-shadow: 0 40px 80px rgba(0,0,0,0.15);
}
.modal-header {
    border-bottom: 1px solid #f1f5f9;
    padding: 1.25rem 1.5rem;
}
.modal-header .modal-title {
    font-weight: 700;
    color: var(--secondary);
}
.modal-body { padding: 1.5rem; }
.modal-body #modalCategory { color: var(--primary); }
.modal-body #modalDate { color: #94a3b8; }
.modal-body #modalDescription {
    color: #334155;
    line-height: 1.8;
}
.modal-footer {
    border-top: 1px solid #f1f5f9;
    padding: 1rem 1.5rem;
}

.empty-state {
    padding: 4rem 2rem;
    background: #fff;
    border-radius: 1.25rem;
    box-shadow: var(--card-shadow);
}
.empty-state i {
    font-size: 3.5rem;
    color: #cbd5e1;
    margin-bottom: 1rem;
}
.empty-state h5 { color: #475569; font-weight: 600; }
.empty-state p { color: #94a3b8; }

@media (max-width: 768px) {
    .announcement-hero h1 { font-size: 1.8rem; }
    .announcement-hero p { font-size: 0.95rem; }
    .announcement-hero { padding: 2rem 0 1.5rem; }
    .announcement-card .announcement-media { height: 160px; }
    .announcement-card .card-body .card-title { font-size: 1rem; }
    .announcement-hero .d-flex { flex-wrap: wrap; gap: 0.5rem; }
    .custom-navbar .btn-primary,
    .custom-navbar .btn-outline-secondary {
        padding: 0.25rem 0.8rem;
        font-size: 0.8rem;
    }
}
    </style>
</head>
<body>

    <!-- ============================================
     NAVIGATION
     ============================================ -->
<nav class="navbar navbar-expand-lg custom-navbar sticky-top">
    <div class="container">
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i>Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="announcements.php"><i class="fas fa-bullhorn me-1"></i>Announcements</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li class="nav-item"><a class="nav-link" href="admin_dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="resident_dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

    <!-- ============================================
         HERO BANNER
         ============================================ -->
    <section class="announcement-hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-bullhorn me-3"></i>Barangay Announcements</h1>
                    <p>Stay informed about barangay programs, events, and community news</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <span class="badge-count">
                        <i class="fas fa-newspaper me-1"></i> <?php echo count($announcements); ?> announcements
                    </span>
                    <?php if (isAdmin()): ?>
                        <a href="admin_dashboard.php?section=announcements" class="btn-manage ms-2">
                            <i class="fas fa-cog me-1"></i> Manage
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================
         ANNOUNCEMENTS LIST
         ============================================ -->
    <div class="container py-4">
        <?php if (empty($announcements)): ?>
            <div class="empty-state text-center">
                <i class="fas fa-inbox"></i>
                <h5>No Announcements</h5>
                <p>No announcements at the moment. Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($announcements as $announcement): ?>
                    <?php
                        $categoryClass = 'category-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($announcement['category']));
                        $categoryIcon = [
                            'Financial Assistance' => 'fa-hand-holding-usd',
                            'Bayanihan Program' => 'fa-handshake',
                            'Upcoming Events' => 'fa-calendar-check',
                            'Opportunities' => 'fa-briefcase',
                            'Community News' => 'fa-users',
                            'Health Advisory' => 'fa-heartbeat'
                        ];
                        $icon = $categoryIcon[$announcement['category']] ?? 'fa-tag';
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="announcement-card">
                            <div class="announcement-media <?php echo $categoryClass; ?>"
                                 <?php if (!empty($announcement['image_url'])): ?>
                                 style="background-image: url('uploads/announcements/<?php echo htmlspecialchars($announcement['image_url']); ?>');"
                                 <?php endif; ?>>
                                <span class="category-icon">
                                    <i class="fas <?php echo $icon; ?>"></i> <?php echo htmlspecialchars($announcement['category']); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <span class="badge bg-primary-soft"><?php echo htmlspecialchars($announcement['category']); ?></span>
                                <h5 class="card-title"><?php echo htmlspecialchars($announcement['title']); ?></h5>
                                <p class="card-text text-muted">
                                    <i class="far fa-calendar-alt me-1"></i><?php echo date('F d, Y', strtotime($announcement['date'])); ?>
                                </p>
                                <p class="card-text"><?php echo htmlspecialchars(substr($announcement['description'], 0, 120)); ?><?php echo strlen($announcement['description']) > 120 ? '...' : ''; ?></p>
                            </div>
                            <div class="card-footer">
                                <button class="btn-read-more" onclick="openModal(<?php echo $announcement['id']; ?>)">
                                    Read More <i class="fas fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ============================================
         MODAL
         ============================================ -->
    <div class="modal fade" id="announcementModal" tabindex="-1" aria-labelledby="announcementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="modalCategory" class="fw-semibold"><i class="fas fa-tag me-2"></i></p>
                    <p id="modalDate" class="text-muted"><i class="far fa-calendar-alt me-2"></i></p>
                    <hr>
                    <p id="modalDescription" style="white-space: pre-wrap;"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius:50px; padding:0.4rem 1.5rem;">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================
         LOGIN / REGISTER / LOGOUT MODALS
         ============================================ -->
    <?php include_once 'modal_components.php'; ?>

    <script>
        function openModal(id) {
            const modal = new bootstrap.Modal(document.getElementById('announcementModal'));
            const cards = document.querySelectorAll('.announcement-card');
            let found = false;
            cards.forEach(card => {
                const btn = card.querySelector('.btn-read-more');
                if (btn && btn.onclick && btn.onclick.toString().includes(id)) {
                    const title = card.querySelector('.card-title')?.textContent || 'Announcement';
                    const category = card.querySelector('.badge')?.textContent || '';
                    const dateEl = card.querySelector('.card-text.text-muted');
                    const date = dateEl ? dateEl.textContent.trim() : '';
                    const description = card.querySelector('.card-text:last-child')?.textContent || '';
                    document.getElementById('modalTitle').textContent = title;
                    document.getElementById('modalCategory').innerHTML = '<i class="fas fa-tag me-2"></i>' + category;
                    document.getElementById('modalDate').innerHTML = '<i class="far fa-calendar-alt me-2"></i>' + date;
                    document.getElementById('modalDescription').textContent = description;
                    found = true;
                }
            });
            if (found) {
                modal.show();
            } else {
                fetch(`get_announcement.php?id=${id}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data) {
                            document.getElementById('modalTitle').textContent = data.title;
                            document.getElementById('modalCategory').innerHTML = '<i class="fas fa-tag me-2"></i>' + data.category;
                            document.getElementById('modalDate').innerHTML = '<i class="far fa-calendar-alt me-2"></i>' + new Date(data.date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
                            document.getElementById('modalDescription').textContent = data.description;
                            modal.show();
                        }
                    })
                    .catch(() => alert('Could not load announcement details.'));
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/modal_handlers.js"></script>
    <script src="js/script.js"></script>
</body>
</html>