<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ImmuniCare — Child Vaccination Management System</title>
  <link rel="stylesheet" href="parent/style.css">
  <style>
    .home {
      max-width: 860px;
      margin: 0 auto;
      padding: 48px 20px
    }

    .home h1 {
      color: var(--teal);
      font-size: 40px
    }

    .home .card .btn {
      display: inline-block
    }
  </style>
</head>

<body>
  <div class="home">
    <h1>ImmuniCare</h1>
    <p>Keep your child's vaccinations on time. See the schedule, find your ward and book an appointment.</p>
    <div class="cards">
      <div class="card">
        <h2>Parents</h2>
        <p>Add your children and book vaccinations.</p>
        <a class="btn" href="parent/login.php">Sign in</a>
        <a href="parent/register.php">Create account</a>
      </div>
      <div class="card">
        <h2>Administrator</h2>
        <p>Manage vaccines, wards and reports.</p>
        <a class="btn" href="admin/dashboard.php">Open admin panel</a>
      </div>
    </div>
    <p>© <?= date('Y') ?> ImmuniCare</p>
  </div>
</body>

</html>