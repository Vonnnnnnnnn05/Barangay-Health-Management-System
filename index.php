<?php
session_start();
require_once 'conn.php';

// Determine dashboard URL if user is already logged in
$dashboardUrl = null;
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            $dashboardUrl = 'Admin/dashboard.php';
            break;
        case 'health_worker':
            $dashboardUrl = 'Health-Workers/dashboard.php';
            break;
        case 'patient':
            $dashboardUrl = 'Patient/dashboard.php';
            break;
    }
}

$loginError = '';
$registerError = '';
$registerSuccess = '';
$activeModal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn) {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $activeModal = 'login';
        $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
        $password = trim($_POST['password'] ?? '');

        if (empty($email) || empty($password)) {
            $loginError = 'Please fill in all fields.';
        } else {
            $query = "SELECT * FROM users WHERE email = '$email' AND status = 'active'";
            $result = mysqli_query($conn, $query);

            if ($result && mysqli_num_rows($result) === 1) {
                $user = mysqli_fetch_assoc($result);
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['profile_picture'] = $user['profile_picture'];

                    switch ($user['role']) {
                        case 'admin':
                            header("Location: Admin/dashboard.php");
                            break;
                        case 'health_worker':
                            header("Location: Health-Workers/dashboard.php");
                            break;
                        case 'patient':
                            header("Location: Patient/dashboard.php");
                            break;
                    }
                    exit();
                } else {
                    $loginError = 'Invalid email or password.';
                }
            } else {
                $loginError = 'Invalid email or password.';
            }
        }
    } elseif ($action === 'register') {
        $activeModal = 'register';
        $first_name = mysqli_real_escape_string($conn, trim($_POST['first_name'] ?? ''));
        $last_name  = mysqli_real_escape_string($conn, trim($_POST['last_name'] ?? ''));
        $email      = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
        $phone      = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));
        $gender     = mysqli_real_escape_string($conn, $_POST['gender'] ?? 'Other');
        $dob        = mysqli_real_escape_string($conn, $_POST['date_of_birth'] ?? '');
        $address    = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
        $password   = trim($_POST['password'] ?? '');
        $confirm    = trim($_POST['confirm_password'] ?? '');

        if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
            $registerError = 'Please fill in all required fields.';
        } elseif ($password !== $confirm) {
            $registerError = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $registerError = 'Password must be at least 6 characters.';
        } else {
            $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
            if ($check && mysqli_num_rows($check) > 0) {
                $registerError = 'Email address already registered.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $dobSql = !empty($dob) ? "'$dob'" : "NULL";
                $query = "INSERT INTO users (first_name, last_name, email, password, role, phone, gender, date_of_birth, address, status)
                          VALUES ('$first_name', '$last_name', '$email', '$hashed', 'patient', '$phone', '$gender', $dobSql, '$address', 'active')";
                if (mysqli_query($conn, $query)) {
                    $registerSuccess = 'Registration successful! You can now sign in.';
                    $activeModal = 'login';
                } else {
                    $registerError = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

// Default settings fallback
$siteSettings = [
    'system_name'   => 'Barangay Health Management System',
    'barangay_name' => 'Barangay Health Center',
    'contact_email' => 'admin@barangay.com',
    'contact_phone' => '09171234567',
];

$stats = [
    'patients'     => 0,
    'workers'      => 0,
    'medicines'    => 0,
    'appointments' => 0,
];

if (isset($conn) && $conn) {
    $resSettings = @mysqli_query($conn, "SELECT setting_key, setting_value FROM settings");
    if ($resSettings) {
        while ($row = mysqli_fetch_assoc($resSettings)) {
            $siteSettings[$row['setting_key']] = $row['setting_value'];
        }
    }

    $resPatients = @mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role = 'patient' AND status = 'active'");
    if ($resPatients && $r = mysqli_fetch_assoc($resPatients)) $stats['patients'] = (int)$r['cnt'];

    $resWorkers = @mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role = 'health_worker' AND status = 'active'");
    if ($resWorkers && $r = mysqli_fetch_assoc($resWorkers)) $stats['workers'] = (int)$r['cnt'];

    $resMeds = @mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM medicines WHERE quantity > 0");
    if ($resMeds && $r = mysqli_fetch_assoc($resMeds)) $stats['medicines'] = (int)$r['cnt'];

    $resAppts = @mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM appointments");
    if ($resAppts && $r = mysqli_fetch_assoc($resAppts)) $stats['appointments'] = (int)$r['cnt'];
}

$systemName   = htmlspecialchars($siteSettings['system_name']);
$barangayName = htmlspecialchars($siteSettings['barangay_name']);
$contactEmail = htmlspecialchars($siteSettings['contact_email']);
$contactPhone = htmlspecialchars($siteSettings['contact_phone']);
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $barangayName; ?> | <?php echo $systemName; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        teal: {
                            DEFAULT: '#0F766E',
                            50: '#F0FDFA',
                            100: '#CCFBF1',
                            600: '#0D6B64',
                            700: '#0A5550',
                            800: '#115E59',
                            900: '#134E4A'
                        },
                        beige: {
                            DEFAULT: '#F5F5DC',
                            light: '#FAF9F0'
                        },
                        orange: {
                            DEFAULT: '#F97316',
                            600: '#E06612'
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-beige-light text-slate-800 font-sans antialiased">

    <!-- Navigation -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-teal-100 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Brand -->
                <a href="index.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-teal text-white flex items-center justify-center shadow-sm group-hover:bg-teal-700 transition">
                        <i class="fa-solid fa-heart-pulse text-lg"></i>
                    </div>
                    <div>
                        <span class="block text-base font-bold text-teal-900 leading-tight"><?php echo $barangayName; ?></span>
                        <span class="block text-[11px] font-medium text-slate-500">Community Health Portal</span>
                    </div>
                </a>

                <!-- Desktop Links -->
                <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600">
                    <a href="#home" class="hover:text-teal transition">Home</a>
                    <a href="#services" class="hover:text-teal transition">Services</a>
                    <a href="#how-it-works" class="hover:text-teal transition">How It Works</a>
                    <a href="#contact" class="hover:text-teal transition">Contact</a>
                </nav>

                <!-- Auth Actions -->
                <div class="hidden md:flex items-center gap-3">
                    <?php if ($dashboardUrl): ?>
                        <a href="<?php echo $dashboardUrl; ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition">
                            <i class="fa-solid fa-gauge-high"></i>
                            Go to Dashboard
                        </a>
                    <?php else: ?>
                        <button type="button" onclick="openAuthModal('login')" class="px-4 py-2 rounded-xl text-sm font-semibold text-teal hover:bg-teal-50 transition">
                            Sign In
                        </button>
                        <button type="button" onclick="openAuthModal('register')" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-orange hover:bg-orange-600 text-white text-sm font-semibold shadow-sm transition">
                            <i class="fa-solid fa-user-plus"></i>
                            Register
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Mobile Menu Button -->
                <button id="mobile-menu-btn" type="button" class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Toggle Menu">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-slate-100 bg-white px-4 py-4 space-y-3">
            <a href="#home" class="block text-sm font-semibold text-slate-700 hover:text-teal">Home</a>
            <a href="#services" class="block text-sm font-semibold text-slate-700 hover:text-teal">Services</a>
            <a href="#how-it-works" class="block text-sm font-semibold text-slate-700 hover:text-teal">How It Works</a>
            <a href="#contact" class="block text-sm font-semibold text-slate-700 hover:text-teal">Contact</a>
            <div class="pt-3 border-t border-slate-100 flex flex-col gap-2">
                <?php if ($dashboardUrl): ?>
                    <a href="<?php echo $dashboardUrl; ?>" class="w-full text-center px-4 py-2.5 rounded-xl bg-teal text-white text-sm font-semibold">Go to Dashboard</a>
                <?php else: ?>
                    <button type="button" onclick="openAuthModal('login')" class="w-full text-center px-4 py-2.5 rounded-xl border border-teal text-teal text-sm font-semibold">Sign In</button>
                    <button type="button" onclick="openAuthModal('register')" class="w-full text-center px-4 py-2.5 rounded-xl bg-orange text-white text-sm font-semibold">Register as Patient</button>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section (80% Neutral Base, 10% Teal, 10% Orange) -->
    <section id="home" class="relative overflow-hidden bg-gradient-to-b from-beige-light via-white to-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
            <div class="grid lg:grid-cols-12 gap-12 items-center">
                <!-- Left Copy -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-teal-50 border border-teal-200 text-xs font-semibold tracking-wide text-teal-800">
                        <i class="fa-solid fa-shield-heart text-orange"></i>
                        Trusted Barangay Primary Healthcare
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 leading-tight tracking-tight">
                        Accessible, Compassionate Care for Every <span class="text-teal">Barangay</span> Family
                    </h1>

                    <p class="text-base sm:text-lg text-slate-600 max-w-2xl leading-relaxed">
                        Book health center appointments online, track immunizations, monitor medical records and prescriptions, and chat directly with our Barangay Health Workers—all in one place.
                    </p>

                    <div class="flex flex-wrap gap-4 pt-2">
                        <?php if ($dashboardUrl): ?>
                            <a href="<?php echo $dashboardUrl; ?>" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-teal hover:bg-teal-700 text-white font-semibold shadow-sm transition">
                                <i class="fa-solid fa-arrow-right"></i>
                                Open My Dashboard
                            </a>
                        <?php else: ?>
                            <button type="button" onclick="openAuthModal('register')" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-orange hover:bg-orange-600 text-white font-semibold shadow-sm transition">
                                <i class="fa-solid fa-calendar-check"></i>
                                Book an Appointment
                            </button>
                            <button type="button" onclick="openAuthModal('login')" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 font-semibold transition">
                                <i class="fa-solid fa-right-to-bracket text-teal"></i>
                                Patient &amp; Staff Login
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center gap-6 text-sm text-slate-600">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-teal"></i> Free Barangay Checkups</span>
                        <span class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-teal"></i> Digital Health Records</span>
                        <span class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-teal"></i> Free Essential Medicines</span>
                    </div>
                </div>

                <!-- Right Live Stats Card -->
                <div class="lg:col-span-5">
                    <div class="bg-white text-slate-800 rounded-2xl shadow-lg p-6 sm:p-8 border border-slate-200">
                        <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-teal">Live Center Overview</p>
                                <h2 class="text-lg font-bold text-slate-900"><?php echo $barangayName; ?></h2>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Open
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="w-9 h-9 rounded-lg bg-teal text-white flex items-center justify-center mb-3">
                                    <i class="fa-solid fa-users"></i>
                                </div>
                                <p class="text-2xl font-extrabold text-slate-900"><?php echo number_format($stats['patients']); ?></p>
                                <p class="text-xs font-medium text-slate-600">Registered Patients</p>
                            </div>

                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="w-9 h-9 rounded-lg bg-orange text-white flex items-center justify-center mb-3">
                                    <i class="fa-solid fa-user-nurse"></i>
                                </div>
                                <p class="text-2xl font-extrabold text-slate-900"><?php echo number_format($stats['workers']); ?></p>
                                <p class="text-xs font-medium text-slate-600">Health Workers</p>
                            </div>

                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="w-9 h-9 rounded-lg bg-teal text-white flex items-center justify-center mb-3">
                                    <i class="fa-solid fa-pills"></i>
                                </div>
                                <p class="text-2xl font-extrabold text-slate-900"><?php echo number_format($stats['medicines']); ?></p>
                                <p class="text-xs font-medium text-slate-600">Medicines Available</p>
                            </div>

                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="w-9 h-9 rounded-lg bg-orange text-white flex items-center justify-center mb-3">
                                    <i class="fa-solid fa-calendar-day"></i>
                                </div>
                                <p class="text-2xl font-extrabold text-slate-900"><?php echo number_format($stats['appointments']); ?></p>
                                <p class="text-xs font-medium text-slate-600">Total Appointments</p>
                            </div>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span><i class="fa-solid fa-location-dot text-teal mr-1"></i> Barangay Hall Compound</span>
                            <a href="#contact" class="font-semibold text-teal hover:underline">View Hours &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="py-16 lg:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold uppercase tracking-widest text-orange">Our Services</span>
                <h2 class="mt-2 text-3xl font-extrabold text-teal-900">Comprehensive Community Health Services</h2>
                <p class="mt-3 text-slate-600">Everything you and your family need for preventive care, consultations, and ongoing treatment.</p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="p-6 rounded-2xl bg-beige-light border border-teal-100 hover:shadow-lg hover:-translate-y-0.5 transition">
                    <div class="w-12 h-12 rounded-xl bg-teal text-white flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-stethoscope"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">General Consultations</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Routine checkups, blood pressure and blood sugar monitoring, and primary care consultations with our barangay health team.</p>
                </div>

                <div class="p-6 rounded-2xl bg-beige-light border border-teal-100 hover:shadow-lg hover:-translate-y-0.5 transition">
                    <div class="w-12 h-12 rounded-xl bg-orange text-white flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-syringe"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Immunization Programs</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Scheduled infant, pediatric, maternal, and senior vaccinations with digital dose tracking and reminders.</p>
                </div>

                <div class="p-6 rounded-2xl bg-beige-light border border-teal-100 hover:shadow-lg hover:-translate-y-0.5 transition">
                    <div class="w-12 h-12 rounded-xl bg-teal text-white flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-person-pregnant"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Maternal &amp; Prenatal Care</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Regular prenatal checkups, fetal monitoring, iron-folate supplementation, and maternal tetanus protection.</p>
                </div>

                <div class="p-6 rounded-2xl bg-beige-light border border-teal-100 hover:shadow-lg hover:-translate-y-0.5 transition">
                    <div class="w-12 h-12 rounded-xl bg-orange text-white flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-capsules"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Medicine Dispensing</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Free essential medicines and maintenance refills tracked accurately from our barangay pharmacy inventory.</p>
                </div>

                <div class="p-6 rounded-2xl bg-beige-light border border-teal-100 hover:shadow-lg hover:-translate-y-0.5 transition">
                    <div class="w-12 h-12 rounded-xl bg-teal text-white flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-file-medical"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Digital Medical Records</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">View your medical history, past treatments, and prescribed dosages anytime through your patient portal.</p>
                </div>

                <div class="p-6 rounded-2xl bg-beige-light border border-teal-100 hover:shadow-lg hover:-translate-y-0.5 transition">
                    <div class="w-12 h-12 rounded-xl bg-orange text-white flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Direct Health Worker Chat</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Message Barangay Health Workers directly for appointment follow-ups, medicine inquiries, and health guidance.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="py-16 lg:py-20 bg-beige-light border-y border-teal-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold uppercase tracking-widest text-teal">Simple Process</span>
                <h2 class="mt-2 text-3xl font-extrabold text-teal-900">How to Use the Health Portal</h2>
                <p class="mt-3 text-slate-600">Get started in minutes and skip long waiting lines at the health center.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <div class="bg-white rounded-2xl p-7 shadow-sm border border-teal-100 relative">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-teal text-white font-bold text-sm mb-4">1</span>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Create Your Account</h3>
                    <p class="text-sm text-slate-600">Register as a barangay resident using your basic details to access your personal health dashboard.</p>
                </div>

                <div class="bg-white rounded-2xl p-7 shadow-sm border border-teal-100 relative">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-orange text-white font-bold text-sm mb-4">2</span>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Schedule an Appointment</h3>
                    <p class="text-sm text-slate-600">Pick your preferred date, time, and health worker for checkups, prenatal visits, or medicine refills.</p>
                </div>

                <div class="bg-white rounded-2xl p-7 shadow-sm border border-teal-100 relative">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-teal text-white font-bold text-sm mb-4">3</span>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Visit &amp; Track Progress</h3>
                    <p class="text-sm text-slate-600">Visit the health center on your confirmed slot and view your treatments, vaccines, and medicines online.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact & CTA Section -->
    <section id="contact" class="py-16 lg:py-20 bg-beige-light border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-10 items-center">
                <div class="space-y-5">
                    <span class="text-xs font-bold uppercase tracking-widest text-orange">Visit or Contact Us</span>
                    <h2 class="text-3xl font-extrabold text-slate-900">Need Assistance? Reach Out to <span class="text-teal"><?php echo $barangayName; ?></span></h2>
                    <p class="text-slate-600 leading-relaxed">Our Barangay Health Workers are ready to assist you with consultations, immunizations, and medical inquiries during clinic hours.</p>

                    <div class="space-y-3 pt-2 text-sm text-slate-700">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-teal"><i class="fa-solid fa-location-dot"></i></span>
                            <span>Barangay Hall Compound, Barangay Health Center</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-teal"><i class="fa-solid fa-phone"></i></span>
                            <span><?php echo $contactPhone; ?></span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-teal"><i class="fa-solid fa-envelope"></i></span>
                            <span><?php echo $contactEmail; ?></span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-orange"><i class="fa-solid fa-clock"></i></span>
                            <span>Monday – Friday: 8:00 AM – 5:00 PM</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white text-slate-800 rounded-2xl p-8 shadow-md border border-slate-200">
                    <h3 class="text-xl font-bold text-slate-900 mb-2">Ready to Get Started?</h3>
                    <p class="text-sm text-slate-600 mb-6">Access your patient records, book an appointment, or sign in as staff.</p>
                    <div class="space-y-3">
                        <?php if ($dashboardUrl): ?>
                            <a href="<?php echo $dashboardUrl; ?>" class="w-full flex items-center justify-center gap-2 py-3 px-5 rounded-xl bg-teal hover:bg-teal-700 text-white font-semibold transition">
                                <i class="fa-solid fa-gauge-high"></i>
                                Go to Dashboard
                            </a>
                        <?php else: ?>
                            <button type="button" onclick="openAuthModal('login')" class="w-full flex items-center justify-center gap-2 py-3 px-5 rounded-xl bg-teal hover:bg-teal-700 text-white font-semibold transition">
                                <i class="fa-solid fa-right-to-bracket"></i>
                                Sign In to Your Account
                            </button>
                            <button type="button" onclick="openAuthModal('register')" class="w-full flex items-center justify-center gap-2 py-3 px-5 rounded-xl bg-orange hover:bg-orange-600 text-white font-semibold transition">
                                <i class="fa-solid fa-user-plus"></i>
                                Register as a New Patient
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 text-slate-600 py-8 px-4 text-sm">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-heart-pulse text-teal"></i>
                <span class="font-semibold text-slate-900"><?php echo $systemName; ?></span>
            </div>
            <p class="text-xs text-slate-500">&copy; <?php echo date('Y'); ?> <?php echo $barangayName; ?>. All rights reserved.</p>
        </div>
    </footer>

    <!-- Login Modal -->
    <div id="login-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" onclick="if(event.target===this) closeAuthModals()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 sm:p-8 relative border border-slate-200">
            <button type="button" onclick="closeAuthModals()" class="absolute top-4 right-4 w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition" aria-label="Close">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>

            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-teal text-white mb-3">
                    <i class="fa-solid fa-heart-pulse text-xl"></i>
                </div>
                <h2 class="text-xl font-bold text-slate-900">Sign in to your account</h2>
                <p class="text-xs text-slate-500 mt-1"><?php echo $barangayName; ?></p>
            </div>

            <?php if ($loginError): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($loginError); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($registerSuccess): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-4 flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($registerSuccess); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php" class="space-y-4">
                <input type="hidden" name="action" value="login">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-solid fa-envelope text-sm"></i></span>
                        <input type="email" name="email" required value="<?php echo isset($_POST['email']) && ($_POST['action'] ?? '') === 'login' ? htmlspecialchars($_POST['email']) : ''; ?>" placeholder="you@example.com" class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal focus:border-teal">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-solid fa-lock text-sm"></i></span>
                        <input id="login-password" type="password" name="password" required placeholder="••••••••" class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal focus:border-teal">
                        <button type="button" onclick="togglePassword('login-password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                            <i class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-teal hover:bg-teal-700 text-white font-semibold text-sm shadow-sm transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Sign In
                </button>
            </form>

            <p class="text-center text-xs text-slate-500 mt-5">
                Don't have an account?
                <button type="button" onclick="openAuthModal('register')" class="font-semibold text-orange hover:underline">Register here</button>
            </p>
        </div>
    </div>

    <!-- Sign Up Modal -->
    <div id="register-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto" onclick="if(event.target===this) closeAuthModals()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6 sm:p-8 relative border border-slate-200 my-8">
            <button type="button" onclick="closeAuthModals()" class="absolute top-4 right-4 w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition" aria-label="Close">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>

            <div class="text-center mb-5">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-orange text-white mb-3">
                    <i class="fa-solid fa-user-plus text-xl"></i>
                </div>
                <h2 class="text-xl font-bold text-slate-900">Patient Registration</h2>
                <p class="text-xs text-slate-500 mt-1">Create your account to book appointments and view records</p>
            </div>

            <?php if ($registerError): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($registerError); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php" class="space-y-3.5">
                <input type="hidden" name="action" value="register">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">First Name <span class="text-red-500">*</span></label>
                        <input type="text" name="first_name" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name <span class="text-red-500">*</span></label>
                        <input type="text" name="last_name" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                        <input type="email" name="email" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                        <input type="text" name="phone" placeholder="09XXXXXXXXX" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                        <select name="gender" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal bg-white">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Date of Birth</label>
                        <input type="date" name="date_of_birth" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                    <input type="text" name="address" placeholder="Purok / Street, Barangay" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password <span class="text-red-500">*</span></label>
                        <input type="password" name="password" required minlength="6" placeholder="Min. 6 characters" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
                        <input type="password" name="confirm_password" required minlength="6" placeholder="Repeat password" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal">
                    </div>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-orange hover:bg-orange-600 text-white font-semibold text-sm shadow-sm transition flex items-center justify-center gap-2 mt-2">
                    <i class="fa-solid fa-user-check"></i>
                    Create Account
                </button>
            </form>

            <p class="text-center text-xs text-slate-500 mt-5">
                Already have an account?
                <button type="button" onclick="openAuthModal('login')" class="font-semibold text-teal hover:underline">Sign in here</button>
            </p>
        </div>
    </div>

    <script>
        const menuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        if (menuBtn && mobileMenu) {
            menuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }

        function openAuthModal(type) {
            closeAuthModals();
            if (mobileMenu) mobileMenu.classList.add('hidden');
            const modal = document.getElementById(type + '-modal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeAuthModals() {
            ['login-modal', 'register-modal'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.add('hidden');
                    el.classList.remove('flex');
                }
            });
            document.body.classList.remove('overflow-hidden');
        }

        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAuthModals();
        });

        <?php if ($activeModal === 'login' || $activeModal === 'register'): ?>
        openAuthModal('<?php echo $activeModal; ?>');
        <?php endif; ?>
    </script>
</body>
</html>
