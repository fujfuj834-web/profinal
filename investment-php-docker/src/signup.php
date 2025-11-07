<?php
header('Content-Type: application/json');

$host = 'mysql_db';
$dbname = 'investment_app';
$username = 'user';
$password = 'password';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'signup') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $wallet = $_POST['wallet'] ?? '';
        $referral = $_POST['referral'] ?? '';

        if (!$name || !$email || !$password || !$wallet) {
            echo json_encode(['error' => 'All fields are required.']);
            exit;
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        try {
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, wallet, referral_code) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashedPassword, $wallet, $referral]);
            echo json_encode(['message' => 'Signup successful!']);
        } catch (PDOException $e) {
            echo json_encode(['error' => 'Signup failed: ' . $e->getMessage()]);
        }
    }

    if ($action === 'login') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) {
            echo json_encode(['error' => 'Email and password are required.']);
            exit;
        }
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            echo json_encode(['message' => 'Login successful!']);
        } else {
            echo json_encode(['error' => 'Invalid credentials.']);
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>InvestPro | Login & Signup</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #0B132B;
      color: #E0E0E0;
      font-family: 'Poppins', sans-serif;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .container-fluid {
      max-width: 1150px;
      background: #111c3d;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }
    .info {
      background: #0B132B;
      padding: 60px 40px;
      border-right: 2px solid #00BFA6;
    }
    .info h1 {
      color: #00BFA6;
      margin-bottom: 15px;
    }
    .chart-container {
      margin-top: 40px;
    }
    .auth-section {
      background: #0E1A3A;
      padding: 50px 40px;
    }
    .nav-tabs .nav-link {
      color: #aaa;
      border: none;
      border-bottom: 2px solid transparent;
      font-weight: 500;
    }
    .nav-tabs .nav-link.active {
      color: #FFD700;
      border-color: #FFD700;
      background: transparent;
    }
    .btn-primary {
      background-color: #FFD700;
      color: #0B132B;
      border: none;
      font-weight: 600;
    }
    .btn-primary:hover {
      background-color: #ffde4d;
    }
    .form-control {
      background: #1b2451;
      border: 1px solid #2b3470;
      color: #E0E0E0;
    }
    .form-control::placeholder {
      color: #aaa;
    }
    #result {
      text-align: center;
      margin-top: 10px;
      font-weight: 500;
    }
    /* Cookie consent bar */
    #cookieConsent {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: rgba(0, 0, 0, 0.9);
      color: #fff;
      padding: 15px;
      text-align: center;
      display: none;
      z-index: 9999;
    }
    #cookieConsent button {
      margin-left: 10px;
      background-color: #FFD700;
      border: none;
      color: #0B132B;
      padding: 6px 15px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
    }
  </style>
</head>
<body>

<div class="container-fluid row g-0">
  <!-- Left Info Panel -->
  <div class="col-md-6 info">
    <h1>InvestPro</h1>
    <p>Smart investing made simple.</p>
    <ul class="list-unstyled mt-4">
      <li><b>🔒 Bank-Level Security:</b> Multi-factor authentication and encrypted transactions.</li>
      <li><b>📈 High Returns:</b> Earn up to <b>50% monthly</b> on your investments.</li>
      <li><b>⚡ Instant Transactions:</b> Connect with TRC20 or Trust Wallet for lightning-fast deposits.</li>
    </ul>

    <div class="mt-5">
      <h5 class="text-warning">Portfolio Performance</h5>
      <canvas id="investmentChart" height="180"></canvas>
    </div>
  </div>

  <!-- Right Auth Section -->
  <div class="col-md-6 auth-section">
    <ul class="nav nav-tabs mb-4" id="authTabs">
      <li class="nav-item"><button class="nav-link active" id="login-tab">Login</button></li>
      <li class="nav-item"><button class="nav-link" id="signup-tab">Sign Up</button></li>
    </ul>

    <form id="loginForm">
      <h4 class="mb-3 text-center">Welcome Back</h4>
      <input type="email" name="email" class="form-control mb-3" placeholder="Email Address" required>
      <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
      <button type="submit" class="btn btn-primary w-100 py-2">Sign In</button>
    </form>

    <form id="signupForm" class="d-none">
      <h4 class="mb-3 text-center">Create Account</h4>
      <input type="text" name="name" class="form-control mb-3" placeholder="Full Name" required>
      <input type="email" name="email" class="form-control mb-3" placeholder="Email Address" required>
      <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
      <input type="text" name="wallet" class="form-control mb-3" placeholder="TRC20 Wallet Address" required>
      <input type="text" name="referral" class="form-control mb-3" placeholder="Referral Code (optional)">
      <button type="submit" class="btn btn-primary w-100 py-2">Sign Up</button>
    </form>

    <div id="result" class="mt-3 text-warning"></div>
  </div>
</div>

<!-- Cookie Consent -->
<div id="cookieConsent">
  🍪 This website uses cookies to ensure you get the best experience. 
  <button id="acceptCookies">Accept</button>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* === Auth Form Toggle === */
const loginForm = document.getElementById("loginForm");
const signupForm = document.getElementById("signupForm");
const result = document.getElementById("result");
const loginTab = document.getElementById("login-tab");
const signupTab = document.getElementById("signup-tab");

loginTab.addEventListener("click", () => {
  loginTab.classList.add("active");
  signupTab.classList.remove("active");
  loginForm.classList.remove("d-none");
  signupForm.classList.add("d-none");
  result.innerHTML = "";
});
signupTab.addEventListener("click", () => {
  signupTab.classList.add("active");
  loginTab.classList.remove("active");
  signupForm.classList.remove("d-none");
  loginForm.classList.add("d-none");
  result.innerHTML = "";
});

/* === Handle Login / Signup === */
async function submitForm(form, action) {
  const data = new FormData(form);
  data.append("action", action);
  const res = await fetch("signup.php", { method: "POST", body: data });
  const json = await res.json();
  result.style.color = json.error ? "#FF5A5F" : "#00BFA6";
  result.innerHTML = json.error ? "❌ " + json.error : "✅ " + json.message;
}
loginForm.addEventListener("submit", (e) => { e.preventDefault(); submitForm(loginForm, "login"); });
signupForm.addEventListener("submit", (e) => { e.preventDefault(); submitForm(signupForm, "signup"); });

/* === Portfolio Chart === */
const ctx = document.getElementById("investmentChart").getContext("2d");
new Chart(ctx, {
  type: "line",
  data: {
    labels: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul"],
    datasets: [{
      label: "Portfolio Growth",
      data: [1200, 1450, 1600, 1800, 2100, 2500, 2850],
      borderColor: "#FFD700",
      backgroundColor: "rgba(255, 215, 0, 0.2)",
      borderWidth: 2,
      fill: true,
      tension: 0.3
    }]
  },
  options: {
    plugins: { legend: { labels: { color: "#E0E0E0" } } },
    scales: {
      x: { ticks: { color: "#aaa" }, grid: { color: "#1b2451" } },
      y: { ticks: { color: "#aaa" }, grid: { color: "#1b2451" } }
    }
  }
});

/* === Cookie Consent === */
const cookieConsent = document.getElementById("cookieConsent");
const acceptCookies = document.getElementById("acceptCookies");
if (!localStorage.getItem("cookiesAccepted")) {
  cookieConsent.style.display = "block";
}
acceptCookies.addEventListener("click", () => {
  localStorage.setItem("cookiesAccepted", "true");
  cookieConsent.style.display = "none";
});
</script>
</body>
</html>
