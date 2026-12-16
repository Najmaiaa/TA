<?php
define('LOVRA_HTML_PAGE', true);
require_once __DIR__ . '/api/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$sessionUser = getSessionUser($conn, $db_connected);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if (!$sessionUser) {
    header('Location: login.php');
    exit;
}

$userRole = strtolower(trim((string)($sessionUser['role'] ?? 'viewer')));
$isAdmin = ($userRole === 'admin');
$canOperate = in_array($userRole, ['admin', 'operator'], true);

header('Content-Type: text/html; charset=utf-8');
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>Lovra - Monitoring Lobster RAS</title>
  
  <!-- PWA & Mobile Meta Tags -->
  <meta name="theme-color" content="#2563eb">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Lovra">
  <link rel="manifest" href="manifest.json">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🦞</text></svg>">
  
  <!-- Google Fonts: Plus Jakarta Sans / Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./assets/css/style.css?v=20261130">
</head>
<body>

<div class="app-layout" id="app-layout" style="visibility: hidden;">
  
  <!-- =========================================================
       SIDEBAR NAVIGATION (Desktop & Tablet)
       ========================================================= -->
  <aside class="sidebar">
    <!-- Brand Logo: Lovra -->
    <a href="#dashboard" class="brand-logo" onclick="switchTab('dashboard')">
      <div class="brand-logo-icon">
        <img src="assets/img/LOVRA%20logo.png?v=20261129" alt="Logo LOVRA" width="54" height="35">
      </div>
      <span class="brand-name">Lovra</span>
    </a>

    <!-- Sidebar Navigation Links -->
    <ul class="nav-list">
      <li class="nav-item active" data-tab="dashboard" onclick="switchTab('dashboard')">
        <svg viewBox="0 0 24 24">
          <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
          <polyline points="9 22 9 12 15 12 15 22"/>
        </svg>
        <span>Dashboard</span>
      </li>
      <li class="nav-item" data-tab="monitoring" onclick="switchTab('monitoring')">
        <svg viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10"/>
          <polyline points="12 6 12 12 16 14"/>
        </svg>
        <span>Monitoring</span>
      </li>
      <?php if ($canOperate): ?>
      <li class="nav-item" data-tab="riwayat" onclick="switchTab('riwayat')">
        <svg viewBox="0 0 24 24">
          <line x1="8" y1="6" x2="21" y2="6"/>
          <line x1="8" y1="12" x2="21" y2="12"/>
          <line x1="8" y1="18" x2="21" y2="18"/>
          <line x1="3" y1="6" x2="3.01" y2="6"/>
          <line x1="3" y1="12" x2="3.01" y2="12"/>
          <line x1="3" y1="18" x2="3.01" y2="18"/>
        </svg>
        <span>Riwayat</span>
      </li>
      <?php endif; ?>
      <?php if ($isAdmin): ?>
      <li class="nav-item" data-tab="pengaturan" onclick="switchTab('pengaturan')">
        <svg viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="3"/>
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
        </svg>
        <span>Pengaturan</span>
      </li>
      <?php endif; ?>
      <li class="nav-item" data-tab="akun" onclick="switchTab('akun')">
        <svg viewBox="0 0 24 24">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
          <circle cx="12" cy="7" r="4"/>
        </svg>
        <span>Akun</span>
      </li>
    </ul>

    <div class="sidebar-footer">
      <button type="button" class="sidebar-logout-btn" onclick="logoutUser()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
          <polyline points="16 17 21 12 16 7"/>
          <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        <span>Keluar</span>
      </button>
      <div class="sidebar-platform-badge">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/>
          <line x1="8" y1="21" x2="16" y2="21"/>
          <line x1="12" y1="17" x2="12" y2="21"/>
        </svg>
        Web &amp; Mobile Ready
      </div>
    </div>
  </aside>

  <!-- =========================================================
       MAIN AREA
       ========================================================= -->
  <main class="main-wrapper">
    
    <!-- Top Header Bar -->
    <header class="top-header">
      <div class="header-title-container">
        <h1 class="page-main-title" id="page-heading">MONITORING LOVRA</h1>
      </div>

      <div class="header-actions">
        <?php if ($isAdmin): ?>
        <!-- Settings Icon -->
        <button class="icon-btn" id="header-settings-btn" title="Pengaturan Cepat" onclick="switchTab('pengaturan')">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
          </svg>
        </button>
        <?php endif; ?>

        <!-- Notification Bell with Red Badge -->
        <button class="icon-btn" title="Notifikasi Alert" onclick="showAlertModal()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
          </svg>
          <span class="badge-dot"></span>
        </button>

        <!-- User Profile Avatar -->
        <div class="user-avatar-btn" id="header-user-avatar" title="Profil Pengguna" onclick="switchTab('akun')">
          <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&auto=format&fit=crop&q=80" alt="Avatar">
        </div>

        <!-- Logout Button -->
        <button type="button" class="icon-btn" title="Keluar" onclick="logoutUser()" style="width:auto;padding:0 12px;font-size:12px;font-weight:700;">
            Logout
        </button>
      </div>
    </header>

    <!-- Main Content Body -->
    <div class="content-body">
      
      <!-- =========================================================
           VIEW 1: DASHBOARD (Identical to UI Mockup)
           ========================================================= -->
      <section id="view-dashboard" class="view-container active-view">
        
        <!-- Subheader Row -->
        <div class="subheader-row">
          <h2 class="subheader-title">MONITORING BUDIDAYA LOBSTER VERTIKAL RAS</h2>
          
          <div class="subheader-controls">
            <!-- Online Status Badge -->
            <div class="status-badge" id="online-badge">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M5 12.55a11 11 0 0 1 14.08 0"/>
                <path d="M1.42 9a16 16 0 0 1 21.16 0"/>
                <path d="M8.53 16.11a6 6 0 0 1 6.95 0"/>
                <circle cx="12" cy="20" r="1" fill="currentColor"/>
              </svg>
              <span id="update-timer-text">Menghubungkan ke database lovra...</span>
            </div>

            <div class="status-badge" style="background:#eff6ff;color:#1d4ed8;">
              <span>Sistem RAS LOVRA</span>
            </div>
          </div>
        </div>

        <!-- 3 Primary Metric Cards: Suhu, pH, TDS -->
        <div class="metrics-grid" style="margin-top: 20px;">
          
          <!-- Card 1: Suhu -->
          <div class="metric-card">
            <div class="metric-card-top">
              <span class="metric-title">Suhu</span>
              <div class="metric-icon-box">
                <!-- Thermometer Icon -->
                <svg viewBox="0 0 24 24">
                  <path d="M14 14.76V3.5a2.5 2.5 0 0 0-5 0v11.26a4.5 4.5 0 1 0 5 0z"/>
                </svg>
              </div>
            </div>
            <div class="metric-value-container">
              <div class="metric-value" id="val-suhu">23.8 ° C</div>
            </div>
            <div class="metric-card-bottom">
              <span class="metric-status-pill" id="status-suhu">Normal</span>
            </div>
          </div>

          <!-- Card 2: pH -->
          <div class="metric-card">
            <div class="metric-card-top">
              <span class="metric-title">pH</span>
              <div class="metric-icon-box">
                <!-- Beaker / Water Drop with PH Icon -->
                <svg viewBox="0 0 24 24">
                  <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                  <text x="12" y="16.5" font-size="6.5" font-family="sans-serif" font-weight="bold" text-anchor="middle" fill="#ffffff" stroke="none">PH</text>
                </svg>
              </div>
            </div>
            <div class="metric-value-container">
              <div class="metric-value" id="val-ph">7.4</div>
            </div>
            <div class="metric-card-bottom">
              <span class="metric-status-pill" id="status-ph">Normal</span>
            </div>
          </div>

          <!-- Card 3: TDS -->
          <div class="metric-card">
            <div class="metric-card-top">
              <span class="metric-title">TDS</span>
              <div class="metric-icon-box">
                <!-- Water Droplet Icon -->
                <svg viewBox="0 0 24 24">
                  <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                </svg>
              </div>
            </div>
            <div class="metric-value-container">
              <div class="metric-value" id="val-tds">345 ppm</div>
            </div>
            <div class="metric-card-bottom">
              <span class="metric-status-pill" id="status-tds">Normal</span>
            </div>
          </div>

        </div>

        <!-- Bottom Row: Riwayat Chart & Alert -->
        <div class="bottom-grid" style="margin-top: 24px;">
          
          <!-- Left Column: Riwayat (24 Jam Terakhir) -->
          <div class="chart-column">
            <div class="chart-header-row">
              <h3 class="section-title">Riwayat (24 Jam Terakhir)</h3>
              <div class="chart-param-tabs">
                <button class="chart-tab-btn active" onclick="setChartMetric('tds', this)">TDS</button>
                <button class="chart-tab-btn" onclick="setChartMetric('suhu', this)">Suhu</button>
                <button class="chart-tab-btn" onclick="setChartMetric('ph', this)">pH</button>
              </div>
            </div>

            <div class="chart-card">
              <div class="chart-wrapper" id="chart-container">
                <!-- SVG Area Chart generated dynamically -->
              </div>
            </div>
          </div>

          <!-- Right Column: Alert & Pagination -->
          <div class="alert-column">
            <h3 class="section-title">
              Alert
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
              </svg>
            </h3>

            <!-- Alert Box with Yellow Warning Triangle -->
            <div class="alert-card" id="alert-card">
              <div class="alert-warning-icon">
                <svg viewBox="0 0 24 24" fill="none">
                  <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" fill="#facc15" stroke="#ca8a04" stroke-width="1.5" stroke-linejoin="round"/>
                  <line x1="12" y1="9" x2="12" y2="13" stroke="#854d0e" stroke-width="2" stroke-linecap="round"/>
                  <circle cx="12" cy="17" r="1.2" fill="#854d0e"/>
                </svg>
              </div>
              <div class="alert-content">
                <div class="alert-text" id="alert-main-text">Memuat peringatan aktif...</div>
                <div class="alert-subtext" id="alert-time-text">Mengambil data dari tabel alerts database lovra.</div>
              </div>
            </div>

            <!-- Pagination: < Previous 1 2 3 4 Next > -->
            <div class="pagination-container">
              <button class="page-link-btn" id="btn-prev" onclick="prevAlertPage()" disabled>
                &lt; Previous
              </button>
              <button class="page-number-btn active" data-page="1" onclick="goToAlertPage(1)">1</button>
              <button class="page-number-btn" data-page="2" onclick="goToAlertPage(2)">2</button>
              <button class="page-number-btn" data-page="3" onclick="goToAlertPage(3)">3</button>
              <button class="page-number-btn" data-page="4" onclick="goToAlertPage(4)">4</button>
              <button class="page-link-btn" id="btn-next" onclick="nextAlertPage()">
                Next &gt;
              </button>
            </div>
          </div>

        </div>

      </section>

      <!-- =========================================================
           VIEW 2: MONITORING (Multi-Rack Vertical View)
           ========================================================= -->
      <section id="view-monitoring" class="view-container">
        <div class="info-card" style="margin-bottom: 24px;">
          <h3>Monitoring Detail Parameter Air</h3>
          <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
            Status kondisi air dan batas aman parameter dari tabel <code>sensor_readings</code> dan <code>parameter_settings</code>.
          </p>

          <div style="display:flex;align-items:center;gap:8px;margin-bottom:18px;font-size:12px;color:#64748b;">
            <span id="monitoring-api-dot" style="width:9px;height:9px;border-radius:50%;background:#94a3b8;"></span>
            <span id="monitoring-api-status">Menunggu data dari API...</span>
          </div>

          <div id="monitoring-rack-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;">
            <div style="background:#f8fafc;padding:20px;border-radius:14px;color:#64748b;font-size:13px;">
              Klik menu Monitoring untuk mengambil data sensor.
            </div>
          </div>

          <p id="monitoring-last-update" style="color:#94a3b8;font-size:11px;margin-top:18px;">
            Belum ada pembaruan.
          </p>
        </div>

        <div class="info-card">
          <h3><?= $canOperate ? 'Kontrol Valve RAS' : 'Status Valve RAS (Mode Lihat Saja)' ?></h3>
          <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 18px;">
            <?= $canOperate
              ? 'Pemantauan dan pengendalian status valve pada tabel <code>valve</code>.'
              : 'Anda masuk sebagai Viewer — status valve hanya dapat dipantau tanpa diubah.' ?>
          </p>
          <div id="monitoring-actuator-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;">
            <div style="background:#f8fafc;padding:20px;border-radius:14px;color:#64748b;font-size:13px;">
              Memuat status valve...
            </div>
          </div>
        </div>
      </section>

      <?php if ($canOperate): ?>
      <!-- =========================================================
           VIEW 3: RIWAYAT DATA (Charts 1 Minggu / 1 Bulan & Log Table)
           ========================================================= -->
      <section id="view-riwayat" class="view-container">
        <!-- Riwayat Long-Term Chart Card (1 Minggu / 1 Bulan) -->
        <div class="chart-card" style="margin-bottom: 24px;">
          <div class="chart-header-row" style="flex-wrap: wrap; gap: 12px;">
            <div>
              <h3 class="section-title" style="margin-bottom: 4px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" style="width: 20px; height: 20px;">
                  <line x1="18" y1="20" x2="18" y2="10"/>
                  <line x1="12" y1="20" x2="12" y2="4"/>
                  <line x1="6" y1="20" x2="6" y2="14"/>
                </svg>
                Grafik Tren Riwayat Sensor
              </h3>
              <p style="color: var(--text-muted); font-size: 13px;" id="history-chart-subtitle">
                Tren parameter air untuk periode 1 Minggu (7 Hari Terakhir)
              </p>
            </div>

            <!-- Period Range Selector: 1 Minggu | 1 Bulan | 24 Jam -->
            <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
              <div class="chart-param-tabs" id="history-range-tabs">
                <button class="chart-tab-btn active" onclick="setHistoryRange('7d', this)">1 Minggu</button>
                <button class="chart-tab-btn" onclick="setHistoryRange('30d', this)">1 Bulan</button>
                <button class="chart-tab-btn" onclick="setHistoryRange('24h', this)">24 Jam</button>
              </div>

              <!-- Metric Selector: Suhu | pH | TDS -->
              <div class="chart-param-tabs" id="history-metric-tabs">
                <button class="chart-tab-btn active" onclick="setHistoryMetric('suhu', this)">Suhu</button>
                <button class="chart-tab-btn" onclick="setHistoryMetric('ph', this)">pH</button>
                <button class="chart-tab-btn" onclick="setHistoryMetric('tds', this)">TDS</button>
              </div>
            </div>
          </div>

          <!-- Summary KPI Badges for Selected Period -->
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin: 18px 0;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px;">
              <div style="font-size: 12px; font-weight: 600; color: #64748b;">RATA-RATA</div>
              <div style="font-size: 20px; font-weight: 800; color: #1e3a8a; margin-top: 2px;" id="hist-kpi-avg">24.1 °C</div>
            </div>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px;">
              <div style="font-size: 12px; font-weight: 600; color: #64748b;">RENTANG MIN - MAX</div>
              <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px;" id="hist-kpi-range">23.6 - 25.4 °C</div>
            </div>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px;">
              <div style="font-size: 12px; font-weight: 600; color: #64748b;">JUMLAH DATA TEREKAM</div>
              <div style="font-size: 20px; font-weight: 800; color: #15803d; margin-top: 2px;" id="hist-kpi-stability">-</div>
            </div>
          </div>

          <!-- SVG Area Chart for History -->
          <div class="chart-wrapper" id="history-chart-container" style="height: 250px;">
            <!-- SVG rendered dynamically -->
          </div>
        </div>

        <!-- Log Table Card -->
        <div class="info-card">
          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
              <h3>Tabel Log Data Lengkap</h3>
              <p style="color: var(--text-muted); font-size: 13px;">Data pencatatan telemetri berkala dari rak budidaya.</p>
            </div>
            <button class="btn-primary" style="margin: 0; padding: 8px 16px;" onclick="exportLogData()">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle; margin-right:4px;">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/>
                <line x1="12" y1="15" x2="12" y2="3"/>
              </svg>
              Export CSV
            </button>
          </div>
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Tanggal</th>
                  <th>Suhu</th>
                  <th>pH</th>
                  <th>TDS</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="history-table-body">
                <!-- Injected via JavaScript -->
              </tbody>
            </table>
          </div>
        </div>
      </section>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
      <!-- =========================================================
           VIEW 4: PENGATURAN (Threshold Settings)
           ========================================================= -->
      <section id="view-pengaturan" class="view-container">
        <div class="info-card" style="margin-bottom: 24px;">
          <h3>Batas Ambang Aman Parameter (Global per Jenis Sensor)</h3>
          <p style="color: var(--text-muted); font-size: 14px;">
            Sistem otomatis memunculkan Alert bila nilai pembacaan sensor melampaui batas toleransi ini.
          </p>

          <form id="settings-form" onsubmit="saveSettings(event)" class="settings-form-grid">
            <div class="form-group">
              <label class="form-label" for="set-suhu-min">Suhu Min (°C)</label>
              <input type="number" step="0.1" id="set-suhu-min" class="form-input" value="24.0" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="set-suhu-max">Suhu Max (°C)</label>
              <input type="number" step="0.1" id="set-suhu-max" class="form-input" value="30.0" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="set-ph-min">pH Min</label>
              <input type="number" step="0.1" id="set-ph-min" class="form-input" value="6.5" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="set-ph-max">pH Max</label>
              <input type="number" step="0.1" id="set-ph-max" class="form-input" value="8.0" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="set-tds-min">TDS Min (ppm)</label>
              <input type="number" step="1" id="set-tds-min" class="form-input" value="0" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="set-tds-max">TDS Max (ppm)</label>
              <input type="number" step="1" id="set-tds-max" class="form-input" value="1000" required>
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
              <button type="submit" class="btn-primary">Simpan Pengaturan Global</button>
            </div>
          </form>
        </div>

        <div class="info-card">
          <h3>Pengaturan Ambang per Parameter</h3>
          <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 12px;">
            Sesuaikan batas minimum dan maksimum untuk masing-masing parameter pada tabel <code>parameter_settings</code>.
          </p>
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Parameter</th>
                  <th>Satuan</th>
                  <th>Min</th>
                  <th>Max</th>
                  <th>Diperbarui</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="sensor-settings-body">
                <tr><td colspan="6">Memuat daftar parameter...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
      <?php endif; ?>

      <!-- =========================================================
           VIEW 5: AKUN (Profile, Devices & Notification Logs)
           ========================================================= -->
      <section id="view-akun" class="view-container">
        <div class="info-card" style="margin-bottom: 24px;">
          <h3>Akun Pengelola RAS Lovra</h3>
          <div style="display: flex; align-items: center; gap: 20px; margin-top: 20px;">
            <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=160&auto=format&fit=crop&q=80" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;" alt="Avatar">
            <div>
              <h4 id="account-user-name" style="font-size: 18px; font-weight: 700;">-</h4>
              <p id="account-user-meta" style="color: var(--text-muted); font-size: 14px;">-</p>
              <span id="account-role-badge" class="sidebar-platform-badge" style="margin-top: 8px;">Memuat sesi...</span>
            </div>
          </div>
          <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 12px; flex-wrap: wrap;">
            <button class="btn-primary" style="margin-top: 0;" onclick="loadAccountData()">Sinkronkan Data</button>
            <button class="btn-danger" style="margin-top: 0;" onclick="logoutUser()">Keluar (Logout)</button>
          </div>
        </div>

        <div class="info-card" style="margin-bottom: 24px;">
          <h3>Status Valve Sistem RAS</h3>
          <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 12px;">
            Status aktuator dari tabel <code>valve</code> pada database <code>lovra</code>.
          </p>
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Nama Valve</th>
                  <th>Status</th>
                  <th>Terakhir Diubah</th>
                </tr>
              </thead>
              <tbody id="account-devices-body">
                <tr><td colspan="4">Memuat status valve...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="info-card">
          <h3>Riwayat Peringatan Terbaru</h3>
          <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 12px;">
            Riwayat peringatan sensor dari tabel <code>alerts</code>.
          </p>
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Parameter</th>
                  <th>Status</th>
                  <th>Nilai &amp; Pesan</th>
                </tr>
              </thead>
              <tbody id="account-notif-body">
                <tr><td colspan="4">Memuat riwayat peringatan...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

    </div>
  </main>
</div>

<!-- =========================================================
     MOBILE BOTTOM NAVIGATION (Smartphones)
     ========================================================= -->
<nav class="mobile-bottom-nav">
  <ul class="mobile-nav-items">
    <li class="mobile-nav-item active" data-tab="dashboard" onclick="switchTab('dashboard')">
      <svg viewBox="0 0 24 24">
        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      <span>Dashboard</span>
    </li>
    <li class="mobile-nav-item" data-tab="monitoring" onclick="switchTab('monitoring')">
      <svg viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="10"/>
        <polyline points="12 6 12 12 16 14"/>
      </svg>
      <span>Monitoring</span>
    </li>
    <?php if ($canOperate): ?>
    <li class="mobile-nav-item" data-tab="riwayat" onclick="switchTab('riwayat')">
      <svg viewBox="0 0 24 24">
        <line x1="8" y1="6" x2="21" y2="6"/>
        <line x1="8" y1="12" x2="21" y2="12"/>
        <line x1="8" y1="18" x2="21" y2="18"/>
        <line x1="3" y1="6" x2="3.01" y2="6"/>
        <line x1="3" y1="12" x2="3.01" y2="12"/>
        <line x1="3" y1="18" x2="3.01" y2="18"/>
      </svg>
      <span>Riwayat</span>
    </li>
    <?php endif; ?>
    <?php if ($isAdmin): ?>
    <li class="mobile-nav-item" data-tab="pengaturan" onclick="switchTab('pengaturan')">
      <svg viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="3"/>
        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
      </svg>
      <span>Pengaturan</span>
    </li>
    <?php endif; ?>
    <li class="mobile-nav-item" data-tab="akun" onclick="switchTab('akun')">
      <svg viewBox="0 0 24 24">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
      <span>Akun</span>
    </li>
  </ul>
</nav>

<!-- Alert Details Modal -->
<div class="modal-overlay" id="alert-modal" onclick="closeAlertModal(event)">
  <div class="modal-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h3 style="font-size: 18px; font-weight: 800; color: #1e3a8a;">Daftar Peringatan Aktif</h3>
      <button style="border: none; background: none; font-size: 20px; cursor: pointer; color: #94a3b8;" onclick="closeAlertModalDirect()">&times;</button>
    </div>
    <div style="display: flex; flex-direction: column; gap: 12px;" id="modal-alert-list">
      <!-- Populated via JS -->
    </div>
  </div>
</div>

<!-- =========================================================
     JAVASCRIPT: REACTIVITY, CHART, API, RESPONSIVENESS
     ========================================================= -->
<!-- JavaScript LOVRA dipisah berdasarkan fungsi agar mudah diedit. -->
<script src="assets/js/config.js"></script>
<script src="assets/js/api.js"></script>
<script src="assets/js/auth.js"></script>
<script src="assets/js/chart-utils.js"></script>
<script src="assets/js/dashboard.js"></script>
<script src="assets/js/monitoring.js"></script>
<script src="assets/js/history.js"></script>
<script src="assets/js/alerts.js"></script>
<script src="assets/js/settings.js"></script>
<script src="assets/js/account.js"></script>
<script src="assets/js/navigation.js"></script>
<script src="assets/js/app.js"></script>

</body>
</html>
