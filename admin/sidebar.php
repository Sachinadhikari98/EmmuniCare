
<?php
// Shared Admin Sidebar

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

// Default active page
$activePage = $activePage ?? 'dashboard';

// Navigation items
$adminNavigation = [
    'dashboard' => [
        'label' => 'Overview',
        'icon' => 'dashboard',
        'url' => 'dashboard.php'
    ],
    'vaccines' => [
        'label' => 'Vaccine Management',
        'icon' => 'vaccines',
        'url' => 'vaccines.php'
    ],
    'wards' => [
        'label' => 'Ward Management',
        'icon' => 'local_hospital',
        'url' => 'wards.php'
    ],
    'appointments' => [
        'label' => 'Appointment Management',
        'icon' => 'calendar_month',
        'url' => 'appointments.php'
    ],
    'reports' => [
        'label' => 'Reports',
        'icon' => 'analytics',
        'url' => 'reports.php'
    ]
];
?>

<!-- Mobile Sidebar Backdrop -->
<div
    id="admin-shared-backdrop"
    class="admin-shared-backdrop"
    hidden>
</div>

<!-- Shared Admin Sidebar -->
<aside
    id="admin-shared-sidebar"
    class="stitch-sidebar admin-shared-sidebar"
    aria-label="Admin sidebar">

    <!-- Sidebar Top -->
    <div class="stitch-sidebar-top">

        <!-- Brand -->
        <div class="stitch-brand">

            <a href="../index.php" class="stitch-brand-link">

                <span class="stitch-brand-icon">
                    <span class="material-symbols-outlined">
                        health_and_safety
                    </span>
                </span>

                <span class="stitch-brand-text">
                    <strong>ImmuniCare</strong>
                    <small>System Admin</small>
                </span>

            </a>

            <!-- Mobile Close Button -->
            <button
                type="button"
                id="admin-shared-close"
                class="admin-shared-close"
                aria-label="Close navigation">

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <!-- Navigation -->
        <nav class="stitch-navigation" aria-label="Admin navigation">

            <?php foreach ($adminNavigation as $key => $item): ?>

                <a
                    href="<?php echo htmlspecialchars($item['url']); ?>"
                    class="stitch-nav-link admin-shared-nav-link <?php echo $activePage === $key ? 'active' : ''; ?>"
                    <?php echo $activePage === $key ? 'aria-current="page"' : ''; ?>>

                    <span class="material-symbols-outlined">
                        <?php echo htmlspecialchars($item['icon']); ?>
                    </span>

                    <span>
                        <?php echo htmlspecialchars($item['label']); ?>
                    </span>

                </a>

            <?php endforeach; ?>

        </nav>

    </div>

    <!-- Sidebar Bottom -->
    <div class="stitch-sidebar-bottom">

        <!-- Admin Profile -->
        <div class="stitch-admin-profile">

            <span class="material-symbols-outlined">
                person
            </span>

            <div>
                <strong>
                    <?php echo htmlspecialchars($adminName); ?>
                </strong>

                <small>System Administrator</small>
            </div>

        </div>

        <!-- Logout -->
        <a href="logout.php" class="stitch-nav-link stitch-logout">

            <span class="material-symbols-outlined">
                logout
            </span>

            <span>Sign Out</span>

        </a>

    </div>

</aside>
