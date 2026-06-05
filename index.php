<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// Already logged in? Redirect to dashboard
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    $map = ['admin'=>'admin/dashboard.php','lecturer'=>'lecturer/dashboard.php','student'=>'student/dashboard.php'];
    header('Location: ' . ($map[$_SESSION['role']] ?? 'login.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>QRAttend — Smart Attendance Management System</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:        #040d18;
      --surface:   #071425;
      --card:      #0b1e30;
      --border:    #112840;
      --accent:    #00d4ff;
      --accent2:   #0077ff;
      --gold:      #f0c040;
      --text:      #e8f4ff;
      --muted:     #6a90b0;
      --danger:    #ff4d6a;
      --success:   #00e5a0;
      --radius:    14px;
      --shadow:    0 8px 40px rgba(0,80,160,.35);
    }

    html { scroll-behavior: smooth; }

    body {
      background: var(--bg);
      color: var(--text);
      font-family: 'DM Sans', sans-serif;
      font-size: 16px;
      line-height: 1.65;
      overflow-x: hidden;
    }

    /* ── NOISE OVERLAY ── */
    body::before {
      content: '';
      position: fixed; inset: 0; z-index: 0;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.75' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='200' height='200' filter='url(%23n)' opacity='.04'/%3E%3C/svg%3E");
      pointer-events: none;
    }

    /* ── NAVBAR ── */
    nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 100;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 5%;
      height: 68px;
      background: rgba(4,13,24,.85);
      backdrop-filter: blur(18px);
      border-bottom: 1px solid var(--border);
    }

    .nav-logo {
      display: flex; align-items: center; gap: 10px;
      font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.25rem;
      color: var(--accent); text-decoration: none; letter-spacing: -.5px;
    }
    .nav-logo span { color: var(--text); }

    .logo-icon {
      width: 36px; height: 36px;
      background: linear-gradient(135deg, var(--accent2), var(--accent));
      border-radius: 9px;
      display: grid; place-items: center;
    }
    .logo-icon svg { width: 20px; height: 20px; fill: #fff; }

    nav ul { list-style: none; display: flex; gap: 2rem; }
    nav ul a {
      color: var(--muted); text-decoration: none; font-size: .9rem; font-weight: 500;
      transition: color .2s;
    }
    nav ul a:hover { color: var(--accent); }

    .btn-login {
      background: linear-gradient(135deg, var(--accent2), var(--accent));
      color: #fff; border: none; padding: .55rem 1.4rem;
      border-radius: 50px; font-size: .875rem; font-weight: 600;
      cursor: pointer; transition: transform .2s, box-shadow .2s;
      font-family: 'DM Sans', sans-serif;
    }
    .btn-login:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,212,255,.3); }

    /* ── HERO ── */
    .hero {
      position: relative; min-height: 100vh;
      display: flex; flex-direction: column;
      align-items: center; justify-content: center;
      text-align: center;
      padding: 100px 5% 60px;
      overflow: hidden;
    }

    .hero-glow {
      position: absolute; top: -120px; left: 50%; transform: translateX(-50%);
      width: 700px; height: 700px; border-radius: 50%;
      background: radial-gradient(circle, rgba(0,119,255,.18) 0%, transparent 65%);
      pointer-events: none;
    }
    .hero-glow2 {
      position: absolute; bottom: -80px; right: -100px;
      width: 500px; height: 500px; border-radius: 50%;
      background: radial-gradient(circle, rgba(0,212,255,.1) 0%, transparent 65%);
      pointer-events: none;
    }

    .badge {
      display: inline-flex; align-items: center; gap: 7px;
      background: rgba(0,212,255,.1); border: 1px solid rgba(0,212,255,.25);
      color: var(--accent); font-size: .8rem; font-weight: 600;
      padding: .35rem 1rem; border-radius: 50px; margin-bottom: 1.5rem;
      letter-spacing: .5px; text-transform: uppercase;
    }
    .badge span { width: 7px; height: 7px; border-radius: 50%; background: var(--accent); animation: pulse 1.8s infinite; }

    @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.7)} }

    .hero h1 {
      font-family: 'Syne', sans-serif; font-weight: 800;
      font-size: clamp(2.4rem, 6vw, 4.2rem); line-height: 1.1;
      letter-spacing: -1.5px; max-width: 820px;
    }
    .hero h1 em { font-style: normal; color: var(--accent); }

    .hero p {
      margin-top: 1.2rem; color: var(--muted); font-size: 1.1rem;
      max-width: 560px; font-weight: 300;
    }

    .hero-cta {
      display: flex; gap: 1rem; margin-top: 2.5rem; flex-wrap: wrap; justify-content: center;
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--accent2), var(--accent));
      color: #fff; border: none; padding: .85rem 2.2rem;
      border-radius: 50px; font-size: 1rem; font-weight: 600;
      cursor: pointer; transition: transform .2s, box-shadow .25s;
      font-family: 'DM Sans', sans-serif; letter-spacing: .2px;
    }
    .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(0,119,255,.4); }

    .btn-ghost {
      background: transparent; color: var(--text);
      border: 1.5px solid var(--border); padding: .85rem 2.2rem;
      border-radius: 50px; font-size: 1rem; font-weight: 500;
      cursor: pointer; transition: border-color .2s, color .2s;
      font-family: 'DM Sans', sans-serif;
    }
    .btn-ghost:hover { border-color: var(--accent); color: var(--accent); }

    /* ── QR ANIMATION ── */
    .qr-visual {
      margin-top: 4rem; position: relative; display: inline-block;
    }
    .qr-ring {
      width: 220px; height: 220px; border-radius: 28px;
      border: 2px solid rgba(0,212,255,.3);
      display: grid; place-items: center;
      position: relative;
      box-shadow: 0 0 60px rgba(0,212,255,.15), inset 0 0 40px rgba(0,119,255,.08);
      animation: float 4s ease-in-out infinite;
    }
    @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }

    .qr-ring::before {
      content: ''; position: absolute; inset: -8px;
      border-radius: 34px;
      border: 1.5px solid transparent;
      border-top-color: var(--accent);
      border-right-color: var(--accent);
      animation: spin 4s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    .qr-inner {
      width: 160px; height: 160px; background: #fff;
      border-radius: 14px; display: grid; place-items: center; overflow: hidden;
    }

    /* SVG QR code pattern */
    .qr-inner svg { width: 140px; height: 140px; }

    .scan-line {
      position: absolute; left: 20px; right: 20px; height: 2px;
      background: linear-gradient(90deg, transparent, var(--accent), transparent);
      animation: scan 2.5s ease-in-out infinite;
      box-shadow: 0 0 12px var(--accent);
    }
    @keyframes scan {
      0%   { top: 30px; opacity: 0; }
      10%  { opacity: 1; }
      90%  { opacity: 1; }
      100% { top: 190px; opacity: 0; }
    }

    /* ── STATS ── */
    .stats {
      display: flex; gap: 2.5rem; justify-content: center; flex-wrap: wrap;
      margin-top: 3rem; padding-top: 2.5rem;
      border-top: 1px solid var(--border);
    }
    .stat { text-align: center; }
    .stat-num {
      font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.9rem;
      color: var(--accent); letter-spacing: -1px;
    }
    .stat-label { font-size: .8rem; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; }

    /* ── SECTION ── */
    section { padding: 100px 5%; position: relative; }
    .section-label {
      font-size: .75rem; font-weight: 700; letter-spacing: 2px;
      text-transform: uppercase; color: var(--accent); margin-bottom: .6rem;
    }
    .section-title {
      font-family: 'Syne', sans-serif; font-weight: 800;
      font-size: clamp(1.8rem, 4vw, 2.8rem); letter-spacing: -1px;
      line-height: 1.15;
    }
    .section-sub { color: var(--muted); margin-top: .7rem; max-width: 500px; font-size: 1rem; }

    /* ── FEATURES ── */
    #features { background: var(--surface); }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.5rem; margin-top: 3rem;
    }

    .feature-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 2rem;
      transition: transform .25s, border-color .25s, box-shadow .25s;
    }
    .feature-card:hover {
      transform: translateY(-6px);
      border-color: rgba(0,212,255,.35);
      box-shadow: 0 12px 40px rgba(0,80,160,.3);
    }

    .feature-icon {
      width: 52px; height: 52px; border-radius: 13px;
      display: grid; place-items: center; margin-bottom: 1.2rem;
      font-size: 1.5rem;
    }
    .ic-blue  { background: rgba(0,119,255,.15); }
    .ic-cyan  { background: rgba(0,212,255,.13); }
    .ic-gold  { background: rgba(240,192,64,.12); }
    .ic-green { background: rgba(0,229,160,.12); }
    .ic-red   { background: rgba(255,77,106,.12); }
    .ic-purple{ background: rgba(150,80,255,.12); }

    .feature-card h3 {
      font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.1rem;
      margin-bottom: .5rem;
    }
    .feature-card p { color: var(--muted); font-size: .9rem; line-height: 1.6; }

    /* ── HOW IT WORKS ── */
    .steps { display: flex; flex-direction: column; gap: 1.5rem; margin-top: 3rem; max-width: 700px; }

    .step {
      display: flex; gap: 1.5rem; align-items: flex-start;
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 1.6rem;
      transition: border-color .2s;
    }
    .step:hover { border-color: rgba(0,212,255,.3); }

    .step-num {
      flex-shrink: 0; width: 44px; height: 44px; border-radius: 50%;
      background: linear-gradient(135deg, var(--accent2), var(--accent));
      display: grid; place-items: center;
      font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1rem;
      color: #fff;
    }
    .step h4 { font-family: 'Syne', sans-serif; font-weight: 700; margin-bottom: .3rem; }
    .step p  { color: var(--muted); font-size: .9rem; }

    /* ── ROLES ── */
    #roles { background: var(--surface); }

    .roles-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1.5rem; margin-top: 3rem;
    }

    .role-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 2rem; text-align: center;
      transition: transform .25s, box-shadow .25s;
    }
    .role-card:hover { transform: translateY(-5px); box-shadow: var(--shadow); }

    .role-avatar {
      font-size: 2.5rem; margin-bottom: 1rem;
      width: 70px; height: 70px; border-radius: 50%;
      background: var(--bg); display: grid; place-items: center; margin: 0 auto 1rem;
      border: 2px solid var(--border);
    }
    .role-card h3 { font-family: 'Syne', sans-serif; font-weight: 700; margin-bottom: .5rem; }
    .role-card p  { color: var(--muted); font-size: .875rem; }

    /* ── FOOTER ── */
    footer {
      background: var(--surface); border-top: 1px solid var(--border);
      padding: 3rem 5%; text-align: center;
    }
    footer p { color: var(--muted); font-size: .85rem; }
    footer strong { color: var(--accent); }

    /* ── MODAL ── */
    .modal-overlay {
      display: none; position: fixed; inset: 0; z-index: 999;
      background: rgba(2,8,16,.75);
      backdrop-filter: blur(12px);
      align-items: center; justify-content: center;
    }
    .modal-overlay.open { display: flex; }

    .modal {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 20px;
      width: min(460px, 92vw);
      padding: 2.5rem;
      position: relative;
      box-shadow: 0 30px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(0,212,255,.08);
      animation: slideUp .35s cubic-bezier(.34,1.56,.64,1);
    }
    @keyframes slideUp { from{opacity:0;transform:translateY(40px)} to{opacity:1;transform:translateY(0)} }

    .modal-close {
      position: absolute; top: 1rem; right: 1rem;
      width: 34px; height: 34px; border-radius: 50%;
      background: var(--surface); border: 1px solid var(--border);
      color: var(--muted); font-size: 1.1rem; cursor: pointer;
      display: grid; place-items: center; transition: color .2s, background .2s;
    }
    .modal-close:hover { color: var(--text); background: var(--border); }

    .modal-logo {
      display: flex; align-items: center; gap: 10px;
      margin-bottom: 1.8rem;
    }
    .modal-logo .logo-icon { width: 40px; height: 40px; border-radius: 10px; }
    .modal-logo span {
      font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.2rem;
      color: var(--accent);
    }

    .modal h2 {
      font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.6rem;
      letter-spacing: -.5px; margin-bottom: .3rem;
    }
    .modal-sub { color: var(--muted); font-size: .9rem; margin-bottom: 2rem; }

    /* TABS */
    .tab-bar {
      display: flex; background: var(--surface); border-radius: 10px;
      padding: 4px; margin-bottom: 1.8rem; border: 1px solid var(--border);
    }
    .tab-btn {
      flex: 1; padding: .5rem;
      border: none; background: transparent;
      color: var(--muted); border-radius: 7px;
      font-family: 'DM Sans', sans-serif; font-size: .875rem; font-weight: 600;
      cursor: pointer; transition: background .2s, color .2s;
    }
    .tab-btn.active { background: linear-gradient(135deg, var(--accent2), var(--accent)); color: #fff; }

    .tab-panel { display: none; }
    .tab-panel.active { display: block; }

    .form-group { margin-bottom: 1.2rem; }
    .form-group label {
      display: block; font-size: .8rem; font-weight: 600;
      color: var(--muted); text-transform: uppercase; letter-spacing: .8px;
      margin-bottom: .45rem;
    }
    .form-group input, .form-group select {
      width: 100%; background: var(--surface);
      border: 1.5px solid var(--border); color: var(--text);
      padding: .75rem 1rem; border-radius: 10px;
      font-family: 'DM Sans', sans-serif; font-size: .95rem;
      transition: border-color .2s, box-shadow .2s;
      outline: none;
    }
    .form-group input:focus, .form-group select:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(0,212,255,.12);
    }
    .form-group select option { background: var(--card); }

    .input-icon { position: relative; }
    .input-icon span {
      position: absolute; left: .9rem; top: 50%; transform: translateY(-50%);
      font-size: 1rem; pointer-events: none;
    }
    .input-icon input { padding-left: 2.6rem; }

    .btn-submit {
      width: 100%; padding: .9rem;
      background: linear-gradient(135deg, var(--accent2), var(--accent));
      border: none; border-radius: 10px; color: #fff;
      font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1rem;
      cursor: pointer; transition: transform .2s, box-shadow .2s;
      margin-top: .5rem; letter-spacing: .3px;
    }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,119,255,.4); }

    .form-footer {
      text-align: center; margin-top: 1.3rem;
      font-size: .85rem; color: var(--muted);
    }
    .form-footer a { color: var(--accent); text-decoration: none; }
    .form-footer a:hover { text-decoration: underline; }

    .divider {
      display: flex; align-items: center; gap: .8rem;
      margin: 1.3rem 0; color: var(--muted); font-size: .8rem;
    }
    .divider::before, .divider::after {
      content: ''; flex: 1; height: 1px; background: var(--border);
    }

    .alert-error {
      display: none; background: rgba(255,77,106,.1);
      border: 1px solid rgba(255,77,106,.3);
      color: #ff8fa0; border-radius: 8px; padding: .7rem 1rem;
      font-size: .875rem; margin-bottom: 1rem;
    }
    .alert-error.show { display: block; }

    /* ── RESPONSIVE ── */
    @media (max-width: 600px) {
      nav ul { display: none; }
      .hero h1 { font-size: 2rem; }
      .stats { gap: 1.5rem; }
    }
  </style>
</head>
<body>

<!-- ══ NAVBAR ══ -->
<nav>
  <a href="#" class="nav-logo">
    <div class="logo-icon">
      <svg viewBox="0 0 24 24"><path d="M3 3h6v6H3zm2 2v2h2V5zm8-2h6v6h-6zm2 2v2h2V5zM3 13h6v6H3zm2 2v2h2v-2zm13-2h2v2h-2zm-4 0h2v2h-2zm2 4h2v4h-2zm-2 2h2v2h-2zm4-2h-2v2h2v2h-2v2h4v-6h-2z"/></svg>
    </div>
    QRAttend<span>.sys</span>
  </a>
  <ul>
    <li><a href="#features">Features</a></li>
    <li><a href="#howitworks">How It Works</a></li>
    <li><a href="#roles">Roles</a></li>
  </ul>
  <button class="btn-login" onclick="openModal()">Login →</button>
</nav>

<!-- ══ HERO ══ -->
<section class="hero">
  <div class="hero-glow"></div>
  <div class="hero-glow2"></div>

  <div class="badge">
    <span></span> QR-Powered Attendance System
  </div>

  <h1>Attendance Tracking,<br/><em>Reimagined with QR</em></h1>
  <p>A computerized attendance management system that leverages QR code technology for fast, accurate, and paperless record-keeping.</p>

  <div class="hero-cta">
    <button class="btn-primary" onclick="openModal()">Get Started — Login</button>
    <a href="#features"><button class="btn-ghost">Explore Features</button></a>
  </div>

  <div class="qr-visual">
    <div class="qr-ring">
      <div class="qr-inner">
        <!-- QR-like SVG pattern -->
        <svg viewBox="0 0 140 140" xmlns="http://www.w3.org/2000/svg">
          <!-- Top-left finder -->
          <rect x="8"  y="8"  width="42" height="42" rx="5" fill="#0a0a0a"/>
          <rect x="14" y="14" width="30" height="30" rx="3" fill="#fff"/>
          <rect x="20" y="20" width="18" height="18" rx="2" fill="#0077ff"/>
          <!-- Top-right finder -->
          <rect x="90" y="8"  width="42" height="42" rx="5" fill="#0a0a0a"/>
          <rect x="96" y="14" width="30" height="30" rx="3" fill="#fff"/>
          <rect x="102"y="20" width="18" height="18" rx="2" fill="#0077ff"/>
          <!-- Bottom-left finder -->
          <rect x="8"  y="90" width="42" height="42" rx="5" fill="#0a0a0a"/>
          <rect x="14" y="96" width="30" height="30" rx="3" fill="#fff"/>
          <rect x="20" y="102"width="18" height="18" rx="2" fill="#0077ff"/>
          <!-- Data modules -->
          <rect x="58" y="8"  width="6" height="6" fill="#0a0a0a"/>
          <rect x="66" y="8"  width="6" height="6" fill="#0a0a0a"/>
          <rect x="74" y="8"  width="6" height="6" fill="#0a0a0a"/>
          <rect x="66" y="16" width="6" height="6" fill="#0a0a0a"/>
          <rect x="58" y="24" width="6" height="6" fill="#0a0a0a"/>
          <rect x="74" y="24" width="6" height="6" fill="#0a0a0a"/>
          <rect x="58" y="58" width="6" height="6" fill="#0a0a0a"/>
          <rect x="66" y="58" width="6" height="6" fill="#0a0a0a"/>
          <rect x="74" y="58" width="6" height="6" fill="#0a0a0a"/>
          <rect x="58" y="66" width="6" height="6" fill="#0a0a0a"/>
          <rect x="74" y="66" width="6" height="6" fill="#0a0a0a"/>
          <rect x="66" y="74" width="6" height="6" fill="#0a0a0a"/>
          <rect x="82" y="66" width="6" height="6" fill="#0a0a0a"/>
          <rect x="90" y="58" width="6" height="6" fill="#0a0a0a"/>
          <rect x="90" y="66" width="6" height="6" fill="#0a0a0a"/>
          <rect x="82" y="82" width="6" height="6" fill="#0a0a0a"/>
          <rect x="90" y="82" width="6" height="6" fill="#0a0a0a"/>
          <rect x="98" y="90" width="6" height="6" fill="#0a0a0a"/>
          <rect x="106"y="82" width="6" height="6" fill="#0a0a0a"/>
          <rect x="114"y="90" width="6" height="6" fill="#0a0a0a"/>
          <rect x="106"y="106"width="6" height="6" fill="#0a0a0a"/>
          <rect x="114"y="114"width="6" height="6" fill="#0a0a0a"/>
          <rect x="58" y="90" width="6" height="6" fill="#0a0a0a"/>
          <rect x="66" y="82" width="6" height="6" fill="#0a0a0a"/>
          <rect x="74" y="90" width="6" height="6" fill="#0a0a0a"/>
          <rect x="58" y="106"width="6" height="6" fill="#0a0a0a"/>
          <rect x="74" y="106"width="6" height="6" fill="#0a0a0a"/>
          <rect x="8"  y="58" width="6" height="6" fill="#0a0a0a"/>
          <rect x="16" y="66" width="6" height="6" fill="#0a0a0a"/>
          <rect x="24" y="58" width="6" height="6" fill="#0a0a0a"/>
          <rect x="32" y="66" width="6" height="6" fill="#0a0a0a"/>
          <rect x="40" y="58" width="6" height="6" fill="#0a0a0a"/>
          <rect x="8"  y="74" width="6" height="6" fill="#0a0a0a"/>
          <rect x="40" y="74" width="6" height="6" fill="#0a0a0a"/>
          <rect x="24" y="74" width="6" height="6" fill="#0a0a0a"/>
        </svg>
      </div>
      <div class="scan-line"></div>
    </div>
  </div>

  <div class="stats">
    <div class="stat"><div class="stat-num">99%</div><div class="stat-label">Accuracy</div></div>
    <div class="stat"><div class="stat-num">&lt;2s</div><div class="stat-label">Scan Time</div></div>
    <div class="stat"><div class="stat-num">100%</div><div class="stat-label">Paperless</div></div>
    <div class="stat"><div class="stat-num">Real-Time</div><div class="stat-label">Reports</div></div>
  </div>
</section>

<!-- ══ FEATURES ══ -->
<section id="features">
  <div class="section-label">Core Capabilities</div>
  <div class="section-title">Everything You Need<br/>for Modern Attendance</div>
  <p class="section-sub">From QR scanning to analytics — a complete digital attendance solution.</p>

  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon ic-blue">📷</div>
      <h3>QR Code Scanning</h3>
      <p>Each student or staff receives a unique QR code. One scan registers presence instantly — no queues, no paperwork.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon ic-cyan">⚡</div>
      <h3>Real-Time Recording</h3>
      <p>Attendance is recorded live in the database the moment a QR code is scanned, ensuring accuracy and immediacy.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon ic-gold">📊</div>
      <h3>Analytics & Reports</h3>
      <p>Generate detailed attendance reports by class, date range, or individual. Export to PDF or Excel at any time.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon ic-green">🔐</div>
      <h3>Role-Based Access</h3>
      <p>Separate dashboards for Admins, Lecturers, and Students. Each role sees only what they need.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon ic-red">🔔</div>
      <h3>Absence Alerts</h3>
      <p>Automated notifications alert coordinators when attendance falls below configured thresholds.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon ic-purple">🗄️</div>
      <h3>Centralized Database</h3>
      <p>MySQL-backed storage keeps all records safe, searchable, and accessible from any authorized device.</p>
    </div>
  </div>
</section>

<!-- ══ HOW IT WORKS ══ -->
<section id="howitworks">
  <div class="section-label">Process</div>
  <div class="section-title">How It Works</div>
  <p class="section-sub">Four simple steps from registration to verified attendance.</p>

  <div class="steps">
    <div class="step">
      <div class="step-num">1</div>
      <div>
        <h4>Admin Registers Users</h4>
        <p>The administrator enrolls students and staff, assigning each a unique QR code tied to their profile.</p>
      </div>
    </div>
    <div class="step">
      <div class="step-num">2</div>
      <div>
        <h4>Lecturer Opens Attendance Session</h4>
        <p>At the start of a class or event, the lecturer activates a session for the specific course and time slot.</p>
      </div>
    </div>
    <div class="step">
      <div class="step-num">3</div>
      <div>
        <h4>Student Scans QR Code</h4>
        <p>Students present their QR code — printed or on their device — to the scanner. Attendance is logged instantly.</p>
      </div>
    </div>
    <div class="step">
      <div class="step-num">4</div>
      <div>
        <h4>Reports Generated Automatically</h4>
        <p>The system compiles attendance data in real time. Reports are available immediately after the session ends.</p>
      </div>
    </div>
  </div>
</section>

<!-- ══ ROLES ══ -->
<section id="roles">
  <div class="section-label">User Roles</div>
  <div class="section-title">Three Portals,<br/>One System</div>
  <p class="section-sub">Tailored dashboards for every stakeholder in the institution.</p>

  <div class="roles-grid">
    <div class="role-card">
      <div class="role-avatar">🛡️</div>
      <h3>Administrator</h3>
      <p>Manages users, generates QR codes, configures courses, views all reports, and controls system settings.</p>
    </div>
    <div class="role-card">
      <div class="role-avatar">📚</div>
      <h3>Lecturer</h3>
      <p>Opens and closes attendance sessions, views class attendance summaries, and flags absentees.</p>
    </div>
    <div class="role-card">
      <div class="role-avatar">🎓</div>
      <h3>Student</h3>
      <p>Accesses personal attendance records, views their QR code, and checks attendance percentages per course.</p>
    </div>
  </div>
</section>

<!-- ══ FOOTER ══ -->
<footer>
  <p style="font-family:'Syne',sans-serif; font-weight:700; font-size:1.1rem; margin-bottom:.4rem;">
    QRAttend<strong>.sys</strong>
  </p>
  <p>Design and Implementation of a Computerized Attendance Management System Using QR Code</p>
  <p style="margin-top:1rem;">© <?php echo date('Y'); ?> — Built with PHP & MySQL &nbsp;·&nbsp; All Rights Reserved</p>
</footer>

<!-- ══ LOGIN MODAL ══ -->
<div class="modal-overlay" id="modalOverlay" onclick="closeOnOverlay(event)">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <button class="modal-close" onclick="closeModal()" aria-label="Close">✕</button>

    <div class="modal-logo">
      <div class="logo-icon">
        <svg viewBox="0 0 24 24" fill="white" width="20" height="20"><path d="M3 3h6v6H3zm2 2v2h2V5zm8-2h6v6h-6zm2 2v2h2V5zM3 13h6v6H3zm2 2v2h2v-2zm13-2h2v2h-2zm-4 0h2v2h-2zm2 4h2v4h-2zm-2 2h2v2h-2zm4-2h-2v2h2v2h-2v2h4v-6h-2z"/></svg>
      </div>
      <span>QRAttend</span>
    </div>

    <h2 id="modal-title">Welcome Back</h2>
    <p class="modal-sub">Sign in to access your attendance portal</p>

    <div class="tab-bar">
      <button class="tab-btn active" onclick="switchTab('login', this)">Login</button>
      <button class="tab-btn" onclick="switchTab('forgot', this)">Forgot Password</button>
    </div>

    <!-- LOGIN TAB -->
    <div class="tab-panel active" id="tab-login">
      <div class="alert-error" id="loginError">Invalid credentials. Please try again.</div>

      <form method="POST" action="login.php">
        <input type="hidden" name="form_action" value="login"/>
        <input type="hidden" name="csrf_token"  value="<?php echo htmlspecialchars($csrf); ?>"/>
        <div class="form-group">
          <label>Role</label>
          <select name="role" required>
            <option value="" disabled selected>Select your role…</option>
            <option value="admin">Administrator</option>
            <option value="lecturer">Lecturer</option>
            <option value="student">Student</option>
          </select>
        </div>

        <div class="form-group">
          <label>Email / Staff ID</label>
          <div class="input-icon">
            <span>✉</span>
            <input type="text" name="username" placeholder="you@institution.edu" required autocomplete="username"/>
          </div>
        </div>

        <div class="form-group">
          <label>Password</label>
          <div class="input-icon">
            <span>🔒</span>
            <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password"/>
          </div>
        </div>

        <button type="submit" class="btn-submit">Sign In →</button>
      </form>

      <div class="form-footer">
        <a href="#" onclick="switchTab('forgot', document.querySelectorAll('.tab-btn')[1])">Forgot your password?</a>
      </div>
    </div>

    <!-- FORGOT PASSWORD TAB -->
    <div class="tab-panel" id="tab-forgot">
      <form method="POST" action="login.php">
        <input type="hidden" name="form_action" value="forgot"/>
        <input type="hidden" name="csrf_token"  value="<?php echo htmlspecialchars($csrf); ?>"/>
        <div class="form-group">
          <label>Registered Email</label>
          <div class="input-icon">
            <span>✉</span>
            <input type="email" name="email" placeholder="you@institution.edu" required autocomplete="email"/>
          </div>
        </div>

        <button type="submit" class="btn-submit">Send Reset Link →</button>
      </form>

      <div class="form-footer">
        Remember your password?
        <a href="#" onclick="switchTab('login', document.querySelectorAll('.tab-btn')[0])">Back to Login</a>
      </div>
    </div>

    <div class="divider">secure connection</div>
    <p style="text-align:center;font-size:.75rem;color:var(--muted);">
      🔐 256-bit SSL encrypted &nbsp;·&nbsp; Session secured
    </p>
  </div>
</div>

<script>
  /* ── MODAL ── */
  function openModal() {
    document.getElementById('modalOverlay').classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeModal() {
    document.getElementById('modalOverlay').classList.remove('open');
    document.body.style.overflow = '';
  }
  function closeOnOverlay(e) {
    if (e.target === document.getElementById('modalOverlay')) closeModal();
  }
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

  /* ── TABS ── */
  function switchTab(name, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-' + name).classList.add('active');
  }

  /* ── INTERSECTION ANIMATIONS ── */
  const observer = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.style.opacity = '1';
        e.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: .1 });

  document.querySelectorAll('.feature-card, .step, .role-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'opacity .5s ease, transform .5s ease';
    observer.observe(el);
  });
</script>
</body>
</html>