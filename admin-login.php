<?php
require 'config.php';
if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['uid'])) { header('Location: admin.php'); exit; }
$err = '';
if ($w = throttle_locked()) {
    $err = "Dherai choti galat bhayo. $w second pachhi feri try garnus.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username']);
    $st = $conn->prepare("SELECT id,password FROM users WHERE (username=? OR email=?) AND role='admin'");
    $st->bind_param('ss', $u, $u); $st->execute();
    $r = $st->get_result()->fetch_assoc();
    if ($r && password_verify($_POST['password'], $r['password'])) {
        session_regenerate_id(true); throttle_reset();
        $_SESSION['uid'] = $r['id']; $_SESSION['role'] = 'admin';
        track_login($conn, (int)$r['id']);
        header('Location: admin.php'); exit;
    }
    throttle_fail();
    $err = 'Admin username/email ya password milena.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin sign in — Pulse</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    *, *::before, *::after { box-sizing: border-box; }

    /* bg.php बाट आउने बाहिरी floating bar लुकाउन */
    body.auth.admin-auth > .now-playing,
    body.auth.admin-auth > .np,
    body.auth.admin-auth > .player-pill,
    body.auth.admin-auth > [class*="playing"] {
      display: none !important;
    }

    body.auth.admin-auth {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      color: #ffffff;
      background-color: #0b0722;
      background-image:
        radial-gradient(circle at 20% 25%, rgba(67, 42, 168, 0.55) 0%, transparent 52%),
        radial-gradient(circle at 80% 80%, rgba(108, 36, 176, 0.45) 0%, transparent 50%),
        linear-gradient(145deg, #130c36 0%, #090c1d 55%, #1d0d3d 100%);
    }

    /* Single Centered Admin Card */
    form.box.glass {
      position: relative;
      z-index: 10;
      width: 100%;
      max-width: 420px;
      margin: 0 auto;
      padding: 40px 36px;
      border-radius: 26px;
      background: linear-gradient(155deg, rgba(49, 34, 118, 0.72) 0%, rgba(23, 18, 56, 0.86) 55%, rgba(56, 22, 108, 0.84) 100%);
      border: 1px solid rgba(255, 255, 255, 0.16);
      box-shadow:
        0 28px 65px -12px rgba(4, 3, 18, 0.8),
        inset 0 1px 1px rgba(255, 255, 255, 0.22);
      backdrop-filter: blur(22px);
      -webkit-backdrop-filter: blur(22px);
    }

    form.box.glass .logo {
      display: flex;
      align-items: center;
      gap: 11px;
      font-size: 21px;
      font-weight: 800;
      color: #ffffff;
      margin-bottom: 18px;
    }

    form.box.glass .logo .dot {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      background: linear-gradient(135deg, #60a5fa 0%, #38bdf8 55%, #a78bfa 100%);
      box-shadow: 0 0 20px rgba(96, 165, 250, 0.65);
      display: inline-block;
    }

    form.box.glass .logo small {
      font-size: 16px;
      font-weight: 700;
      color: rgba(255, 255, 255, 0.55);
    }

    form.box.glass .tag {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 600;
      color: rgba(235, 240, 255, 0.9);
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.2);
      margin-bottom: 20px;
    }

    form.box.glass .tag .ic {
      width: 14px;
      height: 14px;
      color: #a5b4fc;
    }

    form.box.glass h1 {
      font-size: 30px;
      font-weight: 800;
      letter-spacing: -0.02em;
      margin: 0 0 6px;
      color: #ffffff;
    }

    form.box.glass > p.sub:first-of-type {
      font-size: 14px;
      color: rgba(226, 232, 255, 0.72);
      margin: 0 0 24px;
    }

    form.box.glass .err {
      padding: 11px 14px;
      border-radius: 12px;
      font-size: 13px;
      font-weight: 600;
      color: #fecaca;
      background: rgba(239, 68, 68, 0.18);
      border: 1px solid rgba(248, 113, 113, 0.38);
      margin: 0 0 14px;
    }

    form.box.glass .ok {
      padding: 11px 14px;
      border-radius: 12px;
      font-size: 13px;
      font-weight: 600;
      color: #a7f3d0;
      background: rgba(16, 185, 129, 0.18);
      border: 1px solid rgba(52, 211, 153, 0.38);
      margin: 0 0 14px;
    }

    form.box.glass input[name="username"],
    form.box.glass .field input[name="password"] {
      width: 100%;
      height: 48px;
      padding: 0 16px;
      border-radius: 14px;
      font-family: inherit;
      font-size: 14.5px;
      color: #ffffff;
      background: rgba(255, 255, 255, 0.06);
      border: 1.5px solid rgba(165, 180, 252, 0.32);
      outline: none;
      transition: all 0.2s ease;
    }

    form.box.glass input::placeholder {
      color: rgba(255, 255, 255, 0.4);
    }

    form.box.glass input:focus {
      background: rgba(255, 255, 255, 0.1);
      border-color: #818cf8;
      box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.24);
    }

    form.box.glass input[name="username"] {
      margin-bottom: 14px;
    }

    /* Password Box + Separated Show Button (Box lai chhudaina) */
    form.box.glass .field {
      position: relative !important;
      display: flex !important;
      align-items: center !important;
      gap: 14px !important;
      margin-bottom: 22px;
      width: 100%;
    }

    form.box.glass .field input {
      flex: 1 1 auto !important;
      width: auto !important;
      min-width: 0;
      margin: 0 !important;
    }

    form.box.glass .field .eye {
      position: static !important;
      transform: none !important;
      flex-shrink: 0;
      background: transparent;
      border: none;
      padding: 8px 4px;
      font-family: inherit;
      font-size: 13.5px;
      font-weight: 700;
      color: rgba(235, 240, 255, 0.8);
      cursor: pointer;
      transition: color 0.2s ease;
    }

    form.box.glass .field .eye:hover {
      color: #ffffff;
    }

    form.box.glass button.btn {
      width: 100%;
      height: 50px;
      border: none;
      border-radius: 999px;
      font-family: inherit;
      font-size: 15px;
      font-weight: 700;
      color: #070b19;
      background: linear-gradient(90deg, #818cf8 0%, #60a5fa 45%, #38bdf8 100%);
      box-shadow: 0 12px 26px -6px rgba(56, 189, 248, 0.45);
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      margin-bottom: 18px;
    }

    form.box.glass button.btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 16px 32px -6px rgba(56, 189, 248, 0.6);
    }

    form.box.glass p.sub:last-of-type {
      margin: 0;
      font-size: 13.5px;
    }

    form.box.glass p.sub:last-of-type a {
      color: #818cf8;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.2s ease;
    }

    form.box.glass p.sub:last-of-type a:hover {
      color: #a5b4fc;
    }
  </style>
</head>
<body class="auth admin-auth">
  <?php include 'bg.php'; ?>

  <form method="post" class="box glass">
    <div class="logo"><span class="dot"></span>Pulse <small>&nbsp;Admin</small></div>
    <span class="tag">
      <svg class="ic" viewBox="0 0 24 24" style="fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round">
        <path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/>
      </svg>
      Restricted area
    </span>
    <h1>Admin sign in</h1>
    <p class="sub">Authorised administrators matra.</p>

    <?php if (isset($_GET['created'])) echo '<p class="ok">Admin account bhayo ✓ ahile login garnus.</p>';
    if ($err) echo '<p class="err">' . h($err) . '</p>'; ?>

    <input name="username" placeholder="Admin username ya email" required autofocus>

    <div class="field">
      <input name="password" id="pw" type="password" placeholder="Password" required>
      <button type="button" class="eye" onclick="var p=document.getElementById('pw');var isPw=p.type==='password';p.type=isPw?'text':'password';this.textContent=isPw?'Hide':'Show';">Show</button>
    </div>

    <button class="btn">Sign in to dashboard</button>
    <p class="sub"><a href="login.php">← Listener login</a></p>
  </form>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('body > div, body > aside, body > footer').forEach(function (el) {
        if (el.textContent && el.textContent.includes('Now playing')) {
          el.style.display = 'none';
        }
      });
    });
  </script>
</body>
</html>