<?php
// =============================================
// FILE: login.php
// Login - Split Screen UI Design
// =============================================
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

$registrationNotice = '';
if (isset($_SESSION['flash_title']) && isset($_SESSION['flash_message'])) {
    $registrationNotice = $_SESSION['flash_message'];
    unset($_SESSION['flash_title'], $_SESSION['flash_message']);
}

$role = $_GET['role'] ?? 'resident';
$loginLabel = 'Login as Resident';
$loginSubtitle = 'Use your resident credentials to access resident services.';

if ($role === 'admin') {
    $loginLabel = 'Login as Barangay Partner';
    $loginSubtitle = 'Use your admin credentials to access the barangay dashboard.';
}

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: resident_dashboard.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            $passwordMatches =($password === $user['password_hash']) || ((string) $user['password_hash'] === (string) $password);

            if ($passwordMatches) {
                $normalizedRole = normalizeUserRole($user['role']);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $normalizedRole;

                if (isset($_SESSION['login_welcome_type']) && $_SESSION['login_welcome_type'] === 'new') {
                    $_SESSION['flash_title'] = 'Login Success';
                    $_SESSION['flash_message'] = 'Login successful. Welcome!';
                    unset($_SESSION['login_welcome_type']);
                } else {
                    $_SESSION['flash_title'] = 'Login Success';
                    $_SESSION['flash_message'] = 'Login successful. Welcome Back!';
                }

                if ($normalizedRole === 'Barangay Admin') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: resident_dashboard.php');
                }
                exit();
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Hub - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
    --primary: #606c38;
    --primary-dark: #283618;
    --primary-light: #e8eddd;
    --primary-ultra-light: #f4f7ef;
    --secondary: #283618;
    --gray: #6b5e4a;
    --light-bg: #fefae0;
    --card-shadow: 0 20px 40px rgba(0,0,0,0.08);
    --transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}
body {
    background: #fff;
    height: 100vh;
    overflow: hidden;
}
.split-container { display: flex; height: 100vh; width: 100%; }

.left-panel {
    flex: 1;
    background: linear-gradient(135deg, #283618 0%, #606c38 100%);
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 3rem;
}
.left-panel .bg-image {
    position: absolute;
    inset: 0;
    background-image: url('https://images.unsplash.com/photo-1580587771525-78b9dba3b914?w=1200&q=80');
    background-size: cover;
    background-position: center;
    opacity: 0.15;
    z-index: 0;
}
.left-panel .shape {
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
    z-index: 0;
}
.left-panel .shape-1 {
    width: 500px;
    height: 500px;
    background: radial-gradient(circle, rgba(96, 108, 56, 0.3) 0%, transparent 70%);
    top: -10%;
    right: -10%;
}
.left-panel .shape-2 {
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
    bottom: -5%;
    left: -5%;
}
.left-panel .shape-3 {
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(221, 161, 94, 0.15) 0%, transparent 70%);
    top: 40%;
    left: 20%;
}
.left-panel .content {
    position: relative;
    z-index: 1;
    color: #fff;
    text-align: center;
    max-width: 500px;
}
.left-panel .content .logo {
    font-size: 3rem;
    font-weight: 800;
    margin-bottom: 1rem;
    letter-spacing: -1px;
}
.left-panel .content .logo i { color: #dda15e; margin-right: 0.5rem; }
.left-panel .content h2 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.75rem;
    line-height: 1.2;
}
.left-panel .content h2 span { color: #dda15e; }
.left-panel .content p {
    color: rgba(255,255,255,0.7);
    font-size: 1rem;
    line-height: 1.8;
    margin-bottom: 1.5rem;
}
.left-panel .content .features {
    display: flex;
    justify-content: center;
    gap: 2rem;
    flex-wrap: wrap;
}
.left-panel .content .features .feature-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: rgba(255,255,255,0.8);
    font-size: 0.85rem;
}
.left-panel .content .features .feature-item i { color: #dda15e; font-size: 1rem; }

.right-panel {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #fff;
    padding: 2rem;
}
.right-panel .form-container {
    width: 100%;
    max-width: 420px;
    padding: 2.5rem;
    border-radius: 1.5rem;
    border: 2px solid var(--primary-light);
    box-shadow: 
        0 0 0 1px rgba(96, 108, 56, 0.05),
        0 20px 40px rgba(0, 0, 0, 0.06),
        inset 0 1px 0 rgba(255, 255, 255, 0.8);
    background: #fff;
    transition: all var(--transition);
    position: relative;
}
.right-panel .form-container::before {
    content: '';
    position: absolute;
    inset: -2px;
    border-radius: 1.5rem;
    padding: 2px;
    background: linear-gradient(135deg, var(--primary-light), var(--primary), var(--primary-dark));
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.5s ease;
}
.right-panel .form-container:hover::before { opacity: 1; }
.right-panel .form-container .brand-mobile {
    display: none;
    text-align: center;
    margin-bottom: 1.5rem;
}
.right-panel .form-container .brand-mobile .logo {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--secondary);
}
.right-panel .form-container .brand-mobile .logo i { color: var(--primary); }
.right-panel .form-container .form-header { margin-bottom: 2rem; }
.right-panel .form-container .form-header h2 {
    font-size: 1.75rem;
    font-weight: 700;
    color: var(--secondary);
    margin-bottom: 0.25rem;
}
.right-panel .form-container .form-header p {
    color: var(--gray);
    font-size: 0.95rem;
}

.role-toggle {
    display: flex;
    background: #f1f5f9;
    border-radius: 50px;
    padding: 0.25rem;
    margin-bottom: 1.5rem;
    border: 1px solid #e2e8f0;
}
.role-toggle .role-btn {
    flex: 1;
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 50px;
    font-weight: 600;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all var(--transition);
    background: transparent;
    color: var(--gray);
}
.role-toggle .role-btn.active {
    background: var(--primary);
    color: #fff;
    box-shadow: 0 4px 12px rgba(96, 108, 56, 0.3);
}
.role-toggle .role-btn:hover:not(.active) { color: var(--secondary); }

.form-control {
    width: 100%;
    border-radius: 0.75rem;
    border: 2px solid #e2e8f0;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all var(--transition);
    height: 3.2rem;
    line-height: 1.5;
}
.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(96, 108, 56, 0.1);
}
.form-label {
    font-weight: 600;
    font-size: 0.85rem;
    color: var(--secondary);
    margin-bottom: 0.3rem;
}

.show-password-wrapper {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.25rem;
}
.show-password-wrapper input[type="checkbox"] {
    width: 1rem;
    height: 1rem;
    accent-color: var(--primary);
    cursor: pointer;
    border-radius: 0.25rem;
    border: 2px solid #e2e8f0;
    flex-shrink: 0;
}
.show-password-wrapper input[type="checkbox"]:checked { border-color: var(--primary); }
.show-password-wrapper label {
    font-size: 0.85rem;
    color: var(--gray);
    cursor: pointer;
    user-select: none;
    font-weight: 500;
}
.show-password-wrapper label:hover { color: var(--secondary); }

.btn-login {
    width: 100%;
    padding: 0.75rem;
    border-radius: 50px;
    font-weight: 600;
    font-size: 1rem;
    background: var(--primary);
    border: none;
    color: #fff;
    transition: all var(--transition);
    margin-top: 0.5rem;
}
.btn-login:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(96, 108, 56, 0.3);
}
.btn-login i { margin-right: 0.5rem; }

.form-footer {
    text-align: center;
    margin-top: 1.5rem;
    color: var(--gray);
    font-size: 0.9rem;
}
.form-footer a {
    color: var(--primary);
    font-weight: 600;
    text-decoration: none;
}
.form-footer a:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.alert-custom {
    border-radius: 0.75rem;
    padding: 0.75rem 1rem;
    font-size: 0.9rem;
    border: none;
    margin-bottom: 1rem;
}
.alert-custom.alert-danger {
    background: #FEF2F2;
    color: #DC2626;
}
.alert-custom.alert-success {
    background: #D1FAE5;
    color: #065F46;
}

@media (max-width: 991.98px) {
    .left-panel { display: none; }
    .right-panel { flex: 1; padding: 1.5rem; }
    .right-panel .form-container {
        padding: 1.5rem;
        border: 2px solid var(--primary-light);
    }
    .right-panel .form-container .brand-mobile { display: block; }
    body { overflow-y: auto; }
    .split-container { height: auto; min-height: 100vh; }
}
@media (max-width: 576px) {
    .right-panel .form-container {
        padding: 1.25rem;
        border-radius: 1rem;
    }
    .right-panel .form-container .form-header h2 { font-size: 1.4rem; }
    .role-toggle .role-btn {
        font-size: 0.75rem;
        padding: 0.4rem 0.75rem;
    }
    .form-control {
        height: 2.8rem;
        font-size: 0.9rem;
        padding: 0.6rem 0.9rem;
    }
    .show-password-wrapper label { font-size: 0.8rem; }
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
.modal-footer {
    border-top: 1px solid #f1f5f9;
    padding: 1rem 1.5rem;
}
.modal .btn-primary {
    border-radius: 50px;
    padding: 0.4rem 1.5rem;
    font-weight: 600;
    background: var(--primary);
    border-color: var(--primary);
}
.modal .btn-primary:hover {
    background: var(--primary-dark);
    border-color: var(--primary-dark);
}
    </style>
</head>
<body>

    <!-- ===== SPLIT SCREEN CONTAINER ===== -->
    <div class="split-container">

        <!-- ===== LEFT PANEL - BARANGAY IMAGE ===== -->
        <div class="left-panel">
            <div class="bg-image"></div>
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>

            <div class="content">
                <div class="logo">
                    <i class="fas fa-landmark"></i> Barangay U.P Online Management 
                </div>
                <h2>Barangay Services<br><span>at Your Fingertips</span></h2>
                <p>
                    Access barangay certificates, file reports, and stay informed about community programs — all online, anytime, anywhere.
                </p>
                <div class="features">
                    <span class="feature-item"><i class="fas fa-check-circle"></i> 100% Online</span>
                    <span class="feature-item"><i class="fas fa-lock"></i> Secure</span>
                    <span class="feature-item"><i class="fas fa-clock"></i> 24/7 Access</span>
                </div>
            </div>
        </div>

        <!-- ===== RIGHT PANEL - LOGIN FORM ===== -->
        <div class="right-panel">
            <div class="form-container">

                <!-- Mobile Brand -->
                <div class="brand-mobile">
                    <div class="logo">
                        <i class="fas fa-landmark"></i> Barangay U.P
                    </div>
                </div>

                <!-- Form Header -->
                <div class="form-header">
                    <h2><?php echo htmlspecialchars($loginLabel); ?></h2>
                    <p><?php echo htmlspecialchars($loginSubtitle); ?></p>
                </div>

                <!-- Alerts -->
                <?php if ($error): ?>
                    <div class="alert-custom alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                <?php if ($registrationNotice): ?>
                    <div class="alert-custom alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($registrationNotice); ?>
                    </div>
                <?php endif; ?>

                <!-- Role Toggle -->
                <div class="role-toggle">
                    <button class="role-btn <?php echo $role === 'resident' ? 'active' : ''; ?>" data-role="resident" onclick="switchRole('resident')">
                        <i class="fas fa-user me-1"></i> Resident
                    </button>
                    <button class="role-btn <?php echo $role === 'admin' ? 'active' : ''; ?>" data-role="admin" onclick="switchRole('admin')">
                        <i class="fas fa-user-tie me-1"></i> Barangay Partner
                    </button>
                </div>

                <!-- Login Form -->
                <form method="POST" action="login.php" autocomplete="off">
                    <input type="hidden" name="role" value="<?php echo htmlspecialchars($role); ?>">

                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="Enter your email" required>
                    </div>

                    <!-- Password -->
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                    </div>

                    <!-- Show Password Checkbox -->
                    <div class="show-password-wrapper">
                        <input type="checkbox" id="showPassword">
                        <label for="showPassword">Show Password</label>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </button>
                </form>

                <!-- Form Footer -->
                <div class="form-footer">
                    Don't have an account? <a href="register.php">Register here</a>
                </div>

            </div>
        </div>

    </div>

    <!-- ===== MESSAGE MODAL ===== -->
    <div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="messageTitle">Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="messageText"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== SCRIPTS ===== -->
    <script>
        // Role switcher
        function switchRole(role) {
            window.location.href = 'login.php?role=' + role;
        }

        // ===== SHOW PASSWORD CHECKBOX =====
        document.addEventListener('DOMContentLoaded', function() {
            const showPasswordCheckbox = document.getElementById('showPassword');
            const passwordInput = document.getElementById('password');

            if (showPasswordCheckbox && passwordInput) {
                showPasswordCheckbox.addEventListener('change', function() {
                    if (this.checked) {
                        passwordInput.setAttribute('type', 'text');
                    } else {
                        passwordInput.setAttribute('type', 'password');
                    }
                });
            }

            // ===== MESSAGE MODAL =====
            <?php if (!empty($_SESSION['flash_message']) && !empty($_SESSION['flash_title'])): ?>
                const modal = new bootstrap.Modal(document.getElementById('messageModal'));
                document.getElementById('messageTitle').textContent = <?php echo json_encode($_SESSION['flash_title']); ?>;
                document.getElementById('messageText').textContent = <?php echo json_encode($_SESSION['flash_message']); ?>;
                modal.show();
                <?php unset($_SESSION['flash_title'], $_SESSION['flash_message']); ?>
            <?php endif; ?>
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>