
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ImmuniCare — Child Vaccination Management System</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&family=Instrument+Sans:wght@400;600&family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">

  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

  <link rel="stylesheet" href="css/style.css">
</head>

<body>
  <div class="page-wrapper">

    <!-- Header -->
    <header class="site-header">
      <div class="header-inner">

        <a href="#home" class="brand-link">
          <span class="brand-icon">
            <span class="material-symbols-outlined filled-icon">health_and_safety</span>
          </span>

          <span class="brand-copy">
            <span class="brand-name">ImmuniCare</span>
            <span class="brand-subtitle">Ward Immunization Portal</span>
          </span>
        </a>

        <nav class="main-nav">
          <a href="#home" class="nav-link nav-link-active">Home</a>
          <a href="#about" class="nav-link">About</a>
        </nav>

      </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">

      <!-- Welcome Section -->
      <section id="home" class="home-section">

        <div class="hero-grid">

          <!-- Left Column -->
          <div class="welcome-column">

            <div class="welcome-copy">

              <div class="system-label">
                <span class="material-symbols-outlined">vaccines</span>
                <span>Child Vaccination Management System</span>
              </div>

              <h1>Welcome to ImmuniCare</h1>

              <p class="welcome-description">
                A unified ward platform for managing childhood immunization schedules, vaccine administration, and verified parent health records.
              </p>

            </div>

            <!-- Login Options -->
            <div class="portal-options">

              <p class="portal-heading">
                Select your ward portal to continue
              </p>

              <div class="portal-list">

                <!-- Admin Login -->
                <a href="admin/login.php" class="portal-card admin-card">

                  <span class="portal-card-content">

                    <span class="portal-icon admin-icon">
                      <span class="material-symbols-outlined">admin_panel_settings</span>
                    </span>

                    <span class="portal-text">
                      <span class="portal-title">Admin Login</span>
                      <span class="portal-description">
                        Ward administration, vaccine stock & staff oversight
                      </span>
                    </span>

                  </span>

                  <span class="material-symbols-outlined portal-arrow">
                    arrow_forward
                  </span>

                </a>

                <!-- Ward Login -->
                <a href="ward/login.php" class="portal-card ward-card">

                  <span class="portal-card-content">

                    <span class="portal-icon ward-icon">
                      <span class="material-symbols-outlined">local_hospital</span>
                    </span>

                    <span class="portal-text">
                      <span class="portal-title">Ward Login</span>
                      <span class="portal-description">
                        Pediatric ward clinicians, dose logging & patient check-in
                      </span>
                    </span>

                  </span>

                  <span class="material-symbols-outlined portal-arrow">
                    arrow_forward
                  </span>

                </a>

                <!-- Parent Login -->
                <a href="user/login.php" class="portal-card parent-card">

                  <span class="portal-card-content">

                    <span class="portal-icon parent-icon">
                      <span class="material-symbols-outlined">family_restroom</span>
                    </span>

                    <span class="portal-text">
                      <span class="portal-title">Parent Login</span>
                      <span class="portal-description">
                        View child immunization schedules & ward certificates
                      </span>
                    </span>

                  </span>

                  <span class="material-symbols-outlined portal-arrow">
                    arrow_forward
                  </span>

                </a>

              </div>
            </div>

          </div>

          <!-- Right Column -->
          <div class="visual-column">

            <div class="hero-image-frame">
              <img
                src="images/image1.avif"
                alt="Child vaccination"
                class="hero-image">
            </div>

            <div class="feature-list">

              <div class="feature-item">
                <span class="material-symbols-outlined feature-icon">verified_user</span>
                <span>Verified Records</span>
              </div>

              <div class="feature-item">
                <span class="material-symbols-outlined feature-icon">calendar_month</span>
                <span>Dose Scheduling</span>
              </div>

              <div class="feature-item">
                <span class="material-symbols-outlined feature-icon">clinical_notes</span>
                <span>Ward Sync</span>
              </div>

            </div>

          </div>

        </div>
      </section>

      <!-- About Section -->
      <section id="about" class="about-section">

        <div class="about-inner">

          <div class="about-intro">

            <h2>About ImmuniCare</h2>

            <p>
              Built for pediatric ward departments, ImmuniCare connects administrators, ward nurses, and parents around a single accurate child vaccination record.
            </p>

          </div>

          <div class="about-card-grid">

            <!-- Card 1 -->
            <article class="about-card">

              <header class="about-card-heading">

                <span class="material-symbols-outlined about-card-icon">
                  inventory_2
                </span>

                <h3>Ward Administration</h3>

              </header>

              <p>
                Oversee vaccine inventory, batch tracking, clinic schedules, and authorized staff across the ward.
              </p>

            </article>

            <!-- Card 2 -->
            <article class="about-card">

              <header class="about-card-heading">

                <span class="material-symbols-outlined about-card-icon">
                  medical_services
                </span>

                <h3>Pediatric Ward Care</h3>

              </header>

              <p>
                Record administered immunizations at the point of care and verify upcoming due dates during clinic visits.
              </p>

            </article>

            <!-- Card 3 -->
            <article class="about-card">

              <header class="about-card-heading">

                <span class="material-symbols-outlined parent-about-icon">
                  child_care
                </span>

                <h3>Parent Access</h3>

              </header>

              <p>
                Follow your child's immunization milestones, receive timely reminders, and access official ward records.
              </p>

            </article>

          </div>

        </div>
      </section>

    </main>

    <!-- Footer -->
    <footer class="site-footer">

      <div class="footer-inner">

        <p>© 2026 ImmuniCare</p>

        <p>Child Vaccination Management System</p>

      </div>

    </footer>

  </div>
</body>
</html>
