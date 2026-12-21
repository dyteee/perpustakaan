<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Perpustakaan Digital — SMKN 1 Ketapang</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/html5-qrcode.min.js"></script>
<script>
if (typeof Html5Qrcode === 'undefined') {
    document.write('<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"><\/script>');
}
</script>
<script src="assets/JsBarcode.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ============================================================
   DESIGN TOKENS — BIRU LAUT & DOMINAN PUTIH
   ============================================================ */
:root {
  --navy:      #0284c7;
  --navy2:     #0284c7;
  --gold:      #0284c7;
  --gold-lt:   #38bdf8;
  --cream:     #ffffff;
  --white:     #ffffff;
  --gray:      #64748b;
  --gray-lt:   #f1f5f9;
  --danger:    #ef4444;
  --success:   #10b981;
  --text:      #0f172a;
  --radius:    14px;
  --shadow:    0 4px 20px rgba(2,132,199,.06);
  --shadow-lg: 0 16px 40px rgba(2,132,199,.1);
  --sidebar-w: 260px;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

html, body {
  height: 100%;
  font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  background: #f8fafc;
  color: #0f172a;
  overflow-x: hidden;
}

::-webkit-scrollbar { width: 6px; }
::-webkit-scrollbar-track { background: var(--gray-lt); }
::-webkit-scrollbar-thumb { background: #bae6fd; border-radius: 3px; }

/* ============================================================
   PAGE SYSTEM
   ============================================================ */
.page { display: none; }
.page.aktif { display: block; }

/* ============================================================
   LOGIN PAGE — BIRU LAUT SOFT & DOMINAN PUTIH
   ============================================================ */
#loginPage {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: radial-gradient(circle at 50% 15%, #ffffff 0%, #f0f9ff 45%, #e0f2fe 100%);
  justify-content: center;
  align-items: center;
  overflow: hidden;
}
#loginPage.aktif { display: flex; }

/* Layered soft ocean atmospheric background */
#loginPage::before {
  content: '';
  position: absolute; inset: 0;
  background:
    radial-gradient(ellipse 80% 60% at 15% 20%, rgba(186,230,253,.35) 0%, transparent 60%),
    radial-gradient(ellipse 70% 70% at 85% 75%, rgba(224,242,254,.45) 0%, transparent 60%),
    radial-gradient(ellipse 50% 50% at 50% 50%, rgba(56,189,248,.12) 0%, transparent 70%);
  animation: bgPulse 10s ease-in-out infinite alternate;
}
@keyframes bgPulse { from { opacity: 1; } to { opacity: .85; } }

/* Subtle dot grid */
#loginPage::after {
  content: '';
  position: absolute; inset: 0;
  background-image: radial-gradient(#bae6fd 0.75px, transparent 0.75px);
  background-size: 24px 24px;
  opacity: 0.45;
  pointer-events: none;
}

/* ---- PARTICLES ---- */
.particles-canvas {
  position: absolute; inset: 0; z-index: 1; pointer-events: none;
}

/* ---- WRAP ---- */
.login-wrap {
  position: relative; z-index: 2;
  width: 100%; max-width: 430px; padding: 16px;
}

/* ---- BRAND (logo + title) ---- */
.login-brand {
  text-align: center; margin-bottom: 24px;
  animation: fadeUp .8s ease both;
}

/* Logo ring — frame melingkar putih bersih */
.login-logo-ring {
  display: inline-flex; align-items: center; justify-content: center;
  width: 96px; height: 96px; border-radius: 50%;
  background: #ffffff;
  border: 2px solid #bae6fd;
  box-shadow:
    0 0 0 6px rgba(224,242,254,.6),
    0 8px 24px rgba(2,132,199,.12);
  margin-bottom: 14px;
  animation: logoPulse 4s ease-in-out infinite alternate;
  position: relative;
}
.login-logo-ring::before {
  content: '';
  position: absolute; inset: -6px;
  border-radius: 50%;
  border: 1px solid rgba(186,230,253,.5);
}
@keyframes logoPulse {
  from { box-shadow: 0 0 0 6px rgba(224,242,254,.5), 0 8px 24px rgba(2,132,199,.1); }
  to   { box-shadow: 0 0 0 8px rgba(186,230,253,.7), 0 12px 30px rgba(2,132,199,.16); }
}

.login-brand h1 {
  font-family: 'DM Sans', -apple-system, sans-serif;
  font-size: 22px; font-weight: 800; color: #0f172a;
  letter-spacing: -.3px; line-height: 1.25; margin: 0;
}
.login-brand p {
  font-size: 11px; color: #0284c7;
  letter-spacing: 2px; text-transform: uppercase; margin-top: 5px; font-weight: 700;
}

/* ---- CARD — DOMINAN PUTIH & BERSIH ---- */
.login-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  overflow: hidden;
  animation: fadeUp .8s .2s ease both;
  box-shadow: 0 20px 40px -10px rgba(0,0,0,.15), 0 4px 12px rgba(2,132,199,.08);
}

/* accent strip di atas card */
.login-card-strip {
  height: 4px;
  background: linear-gradient(90deg, #38bdf8, #0284c7, #0369a1);
}

.login-card-body { padding: 28px 30px; }

/* ---- ROLE INDICATOR (badge saat pilih role) ---- */
.role-badge {
  display: none; align-items: center; gap: 6px;
  font-size: 11px; letter-spacing: 1px; text-transform: uppercase;
  color: #0369a1; margin-bottom: 18px;
  padding: 6px 12px; border-radius: 20px;
  background: #f0f9ff; border: 1px solid #bae6fd;
  font-weight: 700;
  animation: fadeUp .3s ease;
}
.role-badge.show { display: flex; }
.role-dot { width: 6px; height: 6px; border-radius: 50%; background: #0284c7; flex-shrink: 0; }

/* ---- FORM GROUPS ---- */
.form-group { margin-bottom: 16px; }
.form-group label {
  display: block; font-size: 11px; font-weight: 700;
  letter-spacing: 1.2px; text-transform: uppercase;
  color: #475569; margin-bottom: 7px;
}
.form-group select,
.form-group input {
  width: 100%; padding: 12px 14px;
  border: 1.5px solid #cbd5e1;
  border-radius: 10px; background: #ffffff;
  color: #0f172a; font-family: 'DM Sans', sans-serif;
  font-size: 14px; transition: border-color .2s, box-shadow .2s;
  outline: none; appearance: none;
}
.form-group select option { background: #ffffff; color: #0f172a; }
.form-group select:focus,
.form-group input:focus {
  border-color: #0284c7;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(2,132,199,.15);
}
.form-group input::placeholder { color: #94a3b8; }

/* ---- PASSWORD WRAPPER ---- */
.pw-wrap { position: relative; }
.pw-wrap input { padding-right: 44px !important; }
.pw-toggle {
  position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
  background: none; border: none; cursor: pointer; padding: 4px;
  color: #94a3b8; transition: color .2s; line-height: 1;
  display: flex; align-items: center;
}
.pw-toggle:hover { color: #0284c7; }

/* ---- CAPS LOCK ---- */
.caps-warn {
  font-size: 11px; color: #d97706; margin-top: 5px;
  display: none; align-items: center; gap: 4px;
}
.caps-warn.show { display: flex; }

/* ---- DIVIDER ---- */
.login-divider {
  border: none; border-top: 1px solid #f1f5f9;
  margin: 18px 0;
}

/* ---- BUTTON — BIRU LAUT SOFT ---- */
.btn-login {
  width: 100%; padding: 14px;
  background: linear-gradient(135deg, #0284c7, #0ea5e9);
  border: none; border-radius: 11px;
  font-family: 'DM Sans', sans-serif; font-size: 13px;
  font-weight: 700; letter-spacing: 1px; text-transform: uppercase;
  color: #ffffff; cursor: pointer;
  transition: transform .2s, box-shadow .2s, background .2s;
  box-shadow: 0 4px 16px rgba(2,132,199,.25);
  position: relative; overflow: hidden;
}
.btn-login:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(2,132,199,.35);
  background: linear-gradient(135deg, #0369a1, #0284c7);
}
.btn-login:active { transform: translateY(0); box-shadow: 0 3px 10px rgba(2,132,199,.2); }

/* Loading state */
.btn-login.loading {
  opacity: .85; cursor: not-allowed; pointer-events: none;
}
.btn-login.loading::after {
  content: '';
  position: absolute; left: -60%; top: 0; width: 40%; height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,.4), transparent);
  animation: shimmer 1.2s infinite;
}
@keyframes shimmer { to { left: 120%; } }

/* ---- ERROR ---- */
.login-error {
  margin-top: 14px; padding: 10px 14px;
  background: rgba(217,79,61,.18); border: 1px solid rgba(217,79,61,.35);
  border-radius: 9px; color: #fca5a5; font-size: 13px; display: none;
  align-items: center; gap: 8px;
}
.login-error.show { display: flex; animation: shake .4s ease; }

@keyframes shake {
  0%,100% { transform: translateX(0); }
  20%      { transform: translateX(-6px); }
  40%      { transform: translateX(6px); }
  60%      { transform: translateX(-4px); }
  80%      { transform: translateX(4px); }
}

/* ---- QUOTE ---- */
.login-quote {
  text-align: center; margin: 18px 0 0;
  font-size: 11px; color: #64748b;
  font-style: italic; letter-spacing: .3px; line-height: 1.7;
}

/* ---- CLOCK ---- */
.login-clock {
  position: fixed; bottom: 24px; left: 28px; z-index: 10;
  color: #64748b; font-size: 12px; letter-spacing: .5px;
  animation: fadeUp 1s .6s ease both; line-height: 1.6;
}
.login-clock .clock-time {
  font-size: 22px; font-weight: 500; color: #0284c7;
  font-variant-numeric: tabular-nums; letter-spacing: 3px; display: block;
}

/* ---- VERSION ---- */
.login-version {
  position: fixed; bottom: 24px; right: 28px; z-index: 10;
  color: #94a3b8; font-size: 11px; letter-spacing: .5px;
  animation: fadeUp 1s .7s ease both;
}

/* ============================================================
   NAVBAR (untuk Guru & Siswa)
   ============================================================ */
#navbar {
  display: none; position: sticky; top: 0; z-index: 500;
  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  box-shadow: 0 2px 10px rgba(0,0,0,.03);
}
#navbar.aktif { display: block; }

.nav-inner {
  max-width: 1200px; margin: 0 auto; padding: 0 24px;
  height: 64px; display: flex; align-items: center; justify-content: space-between;
}
.nav-brand { display: flex; align-items: center; gap: 12px; }
.nav-brand .dot {
  width: 36px; height: 36px; border-radius: 10px;
  background: linear-gradient(135deg, #0284c7, #38bdf8);
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; flex-shrink: 0; color: #fff;
}
.nav-brand-text strong { display: block; font-family: 'DM Sans', sans-serif; font-size: 14px; color: #0f172a; font-weight: 700; }
.nav-brand-text span { font-size: 11px; color: #0284c7; letter-spacing: .5px; font-weight: 600; }

.nav-right { display: flex; align-items: center; gap: 10px; }
.nav-user {
  font-size: 13px; color: #334155; font-weight: 500;
  padding: 6px 14px; border-radius: 20px;
  background: #f0f9ff; border: 1px solid #bae6fd;
  display: flex; align-items: center; gap: 6px;
}
.nav-user .dot-role { width: 8px; height: 8px; border-radius: 50%; background: #0284c7; display: inline-block; }
.btn-nav {
  padding: 7px 16px; border-radius: 8px; font-size: 12px; font-weight: 600;
  font-family: 'DM Sans', sans-serif; cursor: pointer; transition: all .2s;
  border: 1.5px solid; letter-spacing: .3px;
}
.btn-nav-outline { background: #ffffff; border-color: #cbd5e1; color: #475569; }
.btn-nav-outline:hover { background: #f0f9ff; border-color: #0284c7; color: #0284c7; }
.btn-nav-danger { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
.btn-nav-danger:hover { background: #fee2e2; border-color: #f87171; }

/* ============================================================
   ADMIN LAYOUT — SIDEBAR
   ============================================================ */
#adminLayout {
  display: none;
  min-height: 100vh;
}
#adminLayout.aktif { display: flex; }

/* SIDEBAR — DOMINAN PUTIH, SOFT SEA BLUE & BISA DI-SCROLL */
.sidebar {
  width: var(--sidebar-w);
  height: 100vh;
  max-height: 100vh;
  bottom: 0;
  background: #ffffff;
  border-right: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0;
  z-index: 600;
  box-shadow: 2px 0 16px rgba(0,0,0,.03);
  transition: transform .3s ease;
  overflow-y: auto;
  overflow-x: hidden;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 #f8fafc;
}
.sidebar::-webkit-scrollbar {
  width: 5px;
}
.sidebar::-webkit-scrollbar-track {
  background: #f8fafc;
}
.sidebar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
}
.sidebar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

.sidebar-brand {
  flex-shrink: 0;
  padding: 22px 20px 18px;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  align-items: center;
  gap: 12px;
}
.sidebar-brand .sb-dot {
  width: 40px; height: 40px; border-radius: 12px;
  background: linear-gradient(135deg, #0284c7, #38bdf8);
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; flex-shrink: 0;
  color: #fff;
  box-shadow: 0 4px 12px rgba(2,132,199,.2);
}
.sidebar-brand-text strong {
  display: block; font-family: 'DM Sans', sans-serif;
  font-size: 14px; font-weight: 700; color: #0f172a; line-height: 1.3;
}
.sidebar-brand-text span { font-size: 11px; color: #0284c7; font-weight: 600; letter-spacing: .5px; }

.sidebar-user {
  flex-shrink: 0;
  padding: 12px 14px;
  margin: 12px 14px 6px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  display: flex; align-items: center; gap: 10px;
}
.sb-avatar {
  width: 38px; height: 38px; border-radius: 50%;
  background: linear-gradient(135deg, #0284c7, #38bdf8);
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; flex-shrink: 0;
  border: 2px solid #bae6fd;
  color: #fff;
}
.sb-user-info strong { display: block; font-size: 13px; color: #0f172a; font-weight: 700; }
.sb-user-info span { font-size: 10px; color: #0284c7; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }

.sidebar-nav {
  flex: 1 0 auto;
  padding: 8px 0 24px;
}

.sb-section-label {
  padding: 14px 20px 6px;
  font-size: 10px; font-weight: 700; letter-spacing: 1.5px;
  text-transform: uppercase; color: #94a3b8;
}

.sb-item {
  display: flex; align-items: center; gap: 12px;
  padding: 10px 20px;
  font-size: 13px; font-weight: 500;
  color: #475569;
  cursor: pointer; transition: all .2s;
  border-left: 3px solid transparent;
  text-decoration: none;
  background: none; border-right: none; border-top: none; border-bottom: none;
  width: 100%; text-align: left; font-family: 'DM Sans', sans-serif;
}
.sb-item:hover {
  color: #0284c7; background: #f0f9ff;
  border-left-color: #38bdf8;
}
.sb-item.active {
  color: #0284c7; background: #e0f2fe;
  border-left-color: #0284c7;
  font-weight: 700;
}
.sb-item::before {
  content: '';
  width: 5px; height: 5px;
  border-radius: 50%;
  background: #cbd5e1;
  flex-shrink: 0;
  transition: background .2s;
}
.sb-item.active::before { background: #0284c7; }
.sb-item:hover::before { background: #0284c7; }
.sb-item.danger::before { background: rgba(239,68,68,.6); }

.sb-item.danger { color: #ef4444; }
.sb-item.danger:hover { color: #dc2626; background: #fef2f2; border-left-color: #ef4444; }

.sidebar-footer {
  flex-shrink: 0;
  margin-top: auto;
  padding: 16px 20px;
  border-top: 1px solid #f1f5f9;
  font-size: 11px; color: #94a3b8; text-align: center;
  background: #ffffff;
}

/* ADMIN MAIN CONTENT */
.admin-main {
  margin-left: var(--sidebar-w);
  flex: 1;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* ADMIN TOPBAR — DOMINAN PUTIH */
.admin-topbar {
  background: var(--white);
  border-bottom: 1px solid #e2e8f0;
  padding: 0 32px;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky; top: 0; z-index: 400;
  box-shadow: 0 1px 4px rgba(0,0,0,.03);
}
.topbar-title {
  font-family: 'DM Sans', sans-serif;
  font-size: 18px; font-weight: 800; color: #0f172a;
}
.topbar-right { display: flex; align-items: center; gap: 12px; }
.topbar-badge {
  padding: 4px 12px; border-radius: 20px; font-size: 11px;
  font-weight: 700; letter-spacing: .8px; text-transform: uppercase;
  background: #e0f2fe; border: 1px solid #bae6fd;
  color: #0369a1;
}

/* ADMIN CONTENT WRAPPER */
.admin-content {
  padding: 32px;
  flex: 1;
}

/* Sub-pages dalam admin */
.admin-subpage { display: none; }
.admin-subpage.aktif { display: block; }

/* Mobile sidebar toggle */
.sb-toggle {
  display: none;
  position: fixed; top: 16px; left: 16px; z-index: 700;
  width: 42px; height: 42px; border-radius: 10px;
  background: #0284c7; border: none; color: white;
  font-size: 20px; cursor: pointer; align-items: center; justify-content: center;
  box-shadow: var(--shadow);
}
.sb-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.5); z-index: 590;
}

/* ============================================================
   PAGE LAYOUT & HERO — BIRU LAUT SEGAR
   ============================================================ */
.page-content { max-width: 1200px; margin: 0 auto; padding: 32px 24px 60px; }

.page-hero {
  background: #ffffff;
  border-radius: 20px;
  padding: 30px 36px;
  margin-bottom: 24px;
  position: relative;
  overflow: hidden;
  border: 1.5px solid #e0f2fe;
  box-shadow: 0 4px 20px rgba(2, 132, 199, 0.05);
}
.page-hero::before {
  content: ''; position: absolute; right: -40px; top: -40px;
  width: 260px; height: 260px; border-radius: 50%;
  background: radial-gradient(circle, rgba(224, 242, 254, 0.75) 0%, transparent 70%);
  pointer-events: none;
}
.page-hero::after {
  content: ''; position: absolute; left: 35%; bottom: -30px;
  width: 190px; height: 190px; border-radius: 50%;
  background: radial-gradient(circle, rgba(240, 249, 255, 0.9) 0%, transparent 70%);
  pointer-events: none;
}
.hero-eyebrow {
  font-size: 11px; letter-spacing: 2px; text-transform: uppercase;
  color: #0284c7; font-weight: 700; margin-bottom: 8px;
}
.page-hero h2 {
  font-family: 'DM Sans', sans-serif;
  font-size: 26px; font-weight: 800;
  color: #0f172a; margin-bottom: 6px;
}
.page-hero p { font-size: 14px; color: #64748b; }
.page-hero p strong { color: #0284c7; font-weight: 700; }
.hero-badge {
  display: inline-block; margin-top: 14px; padding: 6px 16px;
  background: #f0f9ff; border: 1px solid #bae6fd;
  border-radius: 20px; font-size: 12px; color: #0284c7; font-weight: 600;
}

/* ============================================================
   STAT CARDS
   ============================================================ */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 16px; margin-bottom: 28px;
}
.stat-card {
  background: var(--white); border-radius: var(--radius);
  padding: 22px 24px; box-shadow: 0 2px 8px rgba(0,0,0,.02);
  border: 1px solid #e2e8f0;
  position: relative; overflow: hidden; transition: transform .25s, box-shadow .25s, border-color .25s;
}
.stat-card:hover { transform: translateY(-3px); border-color: #bae6fd; box-shadow: 0 8px 24px rgba(2,132,199,.1); }
.stat-card::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
  background: linear-gradient(90deg, #0284c7, #38bdf8);
  border-radius: 2px 2px 0 0;
}
.stat-icon { font-size: 24px; margin-bottom: 10px; display: block; }
.stat-num { font-size: 32px; font-weight: 800; font-family: 'DM Sans', sans-serif; color: #0f172a; line-height: 1; margin-bottom: 4px; }
.stat-label { font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 1.2px; }

/* ============================================================
   SECTION CARDS
   ============================================================ */
.section-card {
  background: var(--white); border-radius: var(--radius);
  padding: 28px; margin-bottom: 20px;
  box-shadow: 0 2px 8px rgba(0,0,0,.02); border: 1px solid #e2e8f0;
}
.section-head {
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 22px; padding-bottom: 16px;
  border-bottom: 1px solid #f1f5f9;
}
.section-head .icon {
  width: 40px; height: 40px; border-radius: 10px;
  background: linear-gradient(135deg, #0284c7, #38bdf8);
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; flex-shrink: 0;
  color: #fff;
}
.section-head h3 { font-family: 'DM Sans', sans-serif; font-size: 18px; font-weight: 800; color: #0f172a; }
.section-head p { font-size: 12px; color: #64748b; margin-top: 2px; }

/* ============================================================
   FORM CONTROLS
   ============================================================ */
.field-group { margin-bottom: 16px; }
.field-group label {
  display: block; font-size: 12px; font-weight: 600;
  letter-spacing: .8px; text-transform: uppercase; color: var(--navy2); margin-bottom: 6px;
}
.field-group input,
.field-group select,
.field-group textarea {
  width: 100%; padding: 11px 14px;
  border: 1.5px solid #dde3ee; border-radius: 9px;
  font-family: 'DM Sans', sans-serif; font-size: 14px;
  color: var(--text); background: var(--white);
  transition: border-color .2s, box-shadow .2s; outline: none; appearance: none;
}
.field-group input:focus, .field-group select:focus {
  border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2,132,199,.15);
}
.field-group input[type="file"] { padding: 8px 14px; background: var(--gray-lt); cursor: pointer; }
.field-note { font-size: 11px; color: var(--gray); margin-top: 5px; }

/* ============================================================
   BUTTONS — SOFT SEA BLUE & DOMINAN PUTIH
   ============================================================ */
.btn {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 10px 20px; border: none; border-radius: 9px;
  font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 600;
  cursor: pointer; transition: all .2s; letter-spacing: .3px;
  text-decoration: none; line-height: 1;
}
.btn-primary { background: linear-gradient(135deg, #0284c7, #0ea5e9); color: var(--white); box-shadow: 0 4px 12px rgba(2,132,199,.2); }
.btn-primary:hover { background: linear-gradient(135deg, #0369a1, #0284c7); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(2,132,199,.3); }
.btn-gold { background: #f0f9ff; border: 1.5px solid #bae6fd; color: #0369a1; font-weight: 700; box-shadow: 0 2px 8px rgba(2,132,199,.06); }
.btn-gold:hover { background: #0284c7; color: #ffffff; border-color: #0284c7; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(2,132,199,.2); }
.btn-danger { background: linear-gradient(135deg, var(--danger), #e57369); color: var(--white); }
.btn-danger:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(217,79,61,.35); }
.btn-outline { background: #ffffff; border: 1.5px solid #cbd5e1; color: #334155; }
.btn-outline:hover { background: #f8fafc; border-color: #0284c7; color: #0284c7; }
.btn-sm { padding: 7px 14px; font-size: 12px; }
.btn-xs { padding: 5px 11px; font-size: 11px; }
.btn-group { display: flex; gap: 10px; flex-wrap: wrap; }

/* ============================================================
   NOTIF
   ============================================================ */
#notifArea { margin-bottom: 16px; }
.notif {
  padding: 13px 18px; border-radius: 10px; font-size: 13px; font-weight: 500;
  display: flex; align-items: center; gap: 10px; animation: slideIn .3s ease;
}
.notif-success { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; }
.notif-danger  { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; }
.notif-warning { background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; }
@keyframes slideIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

/* ============================================================
   BOOK CARDS
   ============================================================ */
.book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 20px; }
.book-card {
  background: var(--white); border-radius: var(--radius); overflow: hidden;
  box-shadow: 0 4px 16px rgba(10,31,68,.05); border: 1px solid #e2e8f0;
  transition: transform .25s, box-shadow .25s, border-color .25s; display: flex; flex-direction: column;
}
.book-card:hover { transform: translateY(-4px); border-color: #bae6fd; box-shadow: 0 12px 30px rgba(2,132,199,.12); }
.book-cover {
  height: 190px;
  background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
  display: flex; align-items: center; justify-content: center;
  font-size: 52px; position: relative; overflow: hidden;
}
.book-cover::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 60%, rgba(0,0,0,.25)); }
.book-cover img { width: 100%; height: 100%; object-fit: cover; }
.book-badge {
  display: inline-block; padding: 3px 9px; border-radius: 20px;
  font-size: 10px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase;
  background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; margin-bottom: 8px;
}
.book-body { padding: 16px; flex: 1; display: flex; flex-direction: column; }
.book-title {
  font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700;
  color: #0f172a; margin-bottom: 5px; line-height: 1.35;
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; line-clamp: 2; overflow: hidden;
}
.book-author { font-size: 12px; color: var(--gray); margin-bottom: 8px; }
.book-meta {
  display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--gray);
  flex-wrap: wrap;
  margin-top: auto; padding-top: 10px; border-top: 1px solid var(--gray-lt); margin-bottom: 12px;
}
.book-actions { display: flex; gap: 6px; flex-wrap: nowrap; }
.book-actions .btn {
  flex: 1;
  justify-content: center;
  padding: 9px 6px;
  font-size: 12px;
  font-weight: 700;
  min-width: 0;
  white-space: nowrap;
}

/* ============================================================
   TABLE — DOMINAN PUTIH & HEADER SOFT BLUE
   ============================================================ */
.data-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
.data-table thead th {
  background: #f8fafc; color: #0369a1; padding: 12px 16px;
  text-align: left; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;
  border-bottom: 2px solid #e2e8f0;
}
.data-table thead th:first-child { border-radius: 10px 0 0 10px; }
.data-table thead th:last-child  { border-radius: 0 10px 10px 0; }
.data-table tbody td { padding: 13px 16px; border-bottom: 1px solid var(--gray-lt); vertical-align: middle; color: var(--text); }
.data-table tbody tr:last-child td { border-bottom: none; }
.data-table tbody tr { transition: background .15s; }
.data-table tbody tr:hover td { background: rgba(10,31,68,.03); }
.tbl-scroll { overflow-x: auto; border-radius: 10px; border: 1px solid #dde3ee; }

/* ============================================================
   SEARCH BAR
   ============================================================ */
.search-wrap { position: relative; flex: 1; max-width: 320px; }
.search-wrap input {
  width: 100%; padding: 10px 14px 10px 40px; border: 1.5px solid #dde3ee;
  border-radius: 9px; font-family: 'DM Sans', sans-serif; font-size: 13px;
  color: var(--text); background: var(--white); outline: none; transition: border-color .2s, box-shadow .2s;
}
.search-wrap input:focus { border-color: var(--navy2); box-shadow: 0 0 0 3px rgba(18,40,89,.1); }
.search-wrap::before { content: ''; position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 14px; pointer-events: none; }

/* ============================================================
   FILTER CHIPS
   ============================================================ */
.chip-group { display: flex; flex-wrap: wrap; gap: 7px; }
.chip {
  padding: 5px 14px; border-radius: 20px; font-size: 12px; font-weight: 600;
  cursor: pointer; border: 1.5px solid #dde3ee; background: var(--white); color: var(--gray); transition: all .2s;
}
.chip:hover { border-color: var(--navy2); color: var(--navy2); }
.chip.active { background: var(--navy); border-color: var(--navy); color: var(--white); }

/* ============================================================
   CHART
   ============================================================ */
.chart-wrap { position: relative; height: 240px; }

/* ============================================================
   PROFILE CARD
   ============================================================ */
.profile-banner {
  background: #ffffff;
  border: 1.5px solid #e0f2fe;
  border-radius: var(--radius); padding: 24px 30px;
  display: flex; align-items: center; gap: 20px;
  margin-bottom: 24px; position: relative; overflow: hidden;
  box-shadow: 0 4px 20px rgba(2,132,199,.06);
}
.profile-banner::after {
  content: ''; position: absolute; right: -30px; top: -30px;
  width: 200px; height: 200px; border-radius: 50%;
  background: radial-gradient(circle, rgba(14,165,233,.08) 0%, transparent 70%);
}
.profile-avatar {
  width: 64px; height: 64px; border-radius: 50%;
  background: linear-gradient(135deg, #0284c7, #38bdf8);
  display: flex; align-items: center; justify-content: center;
  font-size: 28px; flex-shrink: 0; border: 3px solid #e0f2fe;
}
.profile-info { flex: 1; }
.profile-name { font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
.profile-role-tag {
  display: inline-block; padding: 3px 12px; border-radius: 20px;
  font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;
  background: #e0f2fe; border: 1px solid #bae6fd; color: #0369a1;
}
.profile-school { font-size: 12px; color: #64748b; margin-top: 5px; }

/* ============================================================
   HISTORY LIST
   ============================================================ */
.history-list { list-style: none; }
.history-item {
  display: flex; align-items: flex-start; gap: 12px;
  padding: 12px 0; border-bottom: 1px solid var(--gray-lt); font-size: 13px;
}
.history-item:last-child { border-bottom: none; }
.history-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--gold); margin-top: 4px; flex-shrink: 0; }

/* ============================================================
   ABOUT PAGE
   ============================================================ */
.about-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
.about-item {
  background: var(--white); border-radius: var(--radius); padding: 24px;
  box-shadow: var(--shadow); border: 1px solid rgba(10,31,68,.06);
}
.about-item .icon { display: none; }
.about-item h4 { font-family: 'Playfair Display', serif; font-size: 15px; font-weight: 700; color: var(--navy); margin-bottom: 10px; }
.about-item p, .about-item li { font-size: 13px; color: var(--gray); line-height: 1.6; }
.about-item ul { padding-left: 18px; }
.about-item li + li { margin-top: 4px; }

/* ============================================================
   UPLOAD PROGRESS
   ============================================================ */
.upload-progress { display: none; margin: 12px 0; }
.progress-bar-wrap { height: 6px; background: var(--gray-lt); border-radius: 3px; overflow: hidden; }
.progress-bar-fill {
  height: 100%; background: linear-gradient(90deg, var(--gold), var(--gold-lt));
  border-radius: 3px; animation: progressPulse 1.5s ease-in-out infinite; width: 70%;
}
@keyframes progressPulse { 0% { opacity: 1; } 50% { opacity: .6; } 100% { opacity: 1; } }
.progress-label { font-size: 12px; color: var(--gray); margin-bottom: 6px; }

/* ============================================================
   BADGE / PILL
   ============================================================ */
.pill { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: .5px; }
.pill-navy    { background: #e0f2fe; color: #0369a1; }
.pill-gold    { background: #e0f2fe; color: #0284c7; }
.pill-success { background: #ecfdf5; color: #065f46; }
.pill-danger  { background: #fef2f2; color: #991b1b; }

/* ============================================================
   FOOTER
   ============================================================ */
.page-footer { text-align: center; padding: 20px 0 8px; font-size: 12px; color: var(--gray); border-top: 1px solid var(--gray-lt); margin-top: 40px; }

/* ============================================================
   ANIMATIONS
   ============================================================ */
@keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.fade-up   { animation: fadeUp .5s ease both; }
.fade-up-2 { animation: fadeUp .5s .1s ease both; }
.fade-up-3 { animation: fadeUp .5s .2s ease both; }

/* ============================================================
   EMPTY STATE
   ============================================================ */
.empty-state { text-align: center; padding: 48px 24px; color: var(--gray); }
.empty-state .emoji { font-size: 48px; margin-bottom: 12px; }
.empty-state p { font-size: 14px; }

/* ============================================================
   LOADING SPINNER
   ============================================================ */
.spinner {
  width: 20px; height: 20px; border: 2px solid rgba(255,255,255,.3);
  border-top-color: var(--white); border-radius: 50%;
  animation: spin .6s linear infinite; display: inline-block;
}
@keyframes spin { to { transform: rotate(360deg); } }

  /* ============================================================
     TECH PRELOADER CSS — SOFT SEA BLUE
     ============================================================ */
  #techPreloader {
    position: fixed; inset: 0; z-index: 99999;
    background: #ffffff;
    display: flex; align-items: center; justify-content: center;
    transition: opacity 0.6s cubic-bezier(0.8, 0, 0.2, 1), visibility 0.6s;
    font-family: 'DM Sans', -apple-system, sans-serif;
    overflow: hidden;
  }
  #techPreloader.hide { opacity: 0; visibility: hidden; pointer-events: none; }
  .tech-preloader-bg {
    position: absolute; inset: 0;
    background-image: 
      linear-gradient(rgba(2, 132, 199, 0.05) 1px, transparent 1px),
      linear-gradient(90deg, rgba(2, 132, 199, 0.05) 1px, transparent 1px);
    background-size: 30px 30px;
    opacity: 0.8;
  }
  .tech-content {
    position: relative; z-index: 2;
    display: flex; flex-direction: column; align-items: center;
  }
  .tech-logo-wrapper {
    position: relative; width: 130px; height: 130px;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 24px;
  }
  .tech-logo {
    position: relative; z-index: 3;
    height: 64px;
    filter: drop-shadow(0 0 16px rgba(56, 189, 248, 0.35));
    animation: techPulse 2s infinite alternate;
  }
  .tech-ring {
    position: absolute; inset: 0;
    border-radius: 50%; border: 2px solid transparent;
  }
  .tech-ring.outer-ring {
    border-top-color: #38bdf8; border-bottom-color: #0284c7;
    animation: techSpin 3s linear infinite;
    box-shadow: 0 0 15px rgba(2,132,199,0.15) inset, 0 0 15px rgba(56,189,248,0.2);
  }
  .tech-ring.inner-ring {
    inset: 14px;
    border-left-color: rgba(56,189,248,0.6); border-right-color: rgba(2,132,199,0.6);
    animation: techSpin 2s linear infinite reverse;
  }
  .tech-loading-text {
    color: #0284c7; font-size: 14px; font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 16px;
  }
  .tech-cursor {
    display: inline-block; width: 8px; height: 15px;
    background: #0284c7; margin-left: 2px;
    animation: techBlink 1s step-end infinite;
  }
  .tech-progress-bar {
    width: 240px; height: 4px;
    background: #e0f2fe;
    border-radius: 99px; overflow: hidden;
    position: relative;
  }
  .tech-progress-fill {
    position: absolute; left: 0; top: 0; bottom: 0;
    background: linear-gradient(90deg, #38bdf8, #0284c7); width: 0%;
    box-shadow: 0 0 10px #38bdf8;
    transition: width 0.1s linear;
  }
  @keyframes techSpin { 100% { transform: rotate(360deg); } }
  @keyframes techPulse { 0% { opacity: 0.85; transform: scale(0.96); } 100% { opacity: 1; transform: scale(1.04); } }
  @keyframes techBlink { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }

/* ============================================================
   MODAL & NOTIF
   ============================================================ */
.modal-overlay {
  position: fixed; inset: 0; z-index: 10005;
  background: rgba(10,31,68,.6); backdrop-filter: blur(4px);
  display: flex; align-items: center; justify-content: center;
  opacity: 0; pointer-events: none; transition: opacity .25s;
}
.modal-overlay.show { opacity: 1; pointer-events: all; }
.modal-box {
  background: var(--white); border-radius: 16px; padding: 32px;
  width: 360px; max-width: 90vw; transform: scale(.9); transition: transform .25s;
  text-align: center; box-shadow: var(--shadow-lg);
}
.modal-overlay.show .modal-box { transform: scale(1); }
.modal-icon { font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 8px; letter-spacing:.5px; text-transform:uppercase; }
.modal-title { font-family: 'Playfair Display', serif; font-size: 18px; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
.modal-body  { font-size: 13px; color: var(--gray); margin-bottom: 24px; }
.modal-actions { display: flex; gap: 10px; justify-content: center; }

.sb-notif-badge {
  display: inline-flex; align-items: center; justify-content: center;
  min-width: 20px; height: 20px; padding: 0 5px;
  border-radius: 10px;
  background: var(--danger);
  color: white;
  font-size: 11px; font-weight: 700;
  line-height: 1;
  animation: badgePop .3s ease;
}
.sb-notif-badge.hidden { display: none; }

/* ============================================================
   NOTIFIKASI PEMINJAMAN (BELL)
   ============================================================ */
.notif-bell-wrap {
  position: relative;
  display: inline-flex;
  align-items: center;
}
.notif-bell-btn {
  width: 38px; height: 38px;
  border-radius: 10px;
  border: 1.5px solid #e2e8f0;
  background: #f8fafc;
  color: #0284c7;
  font-size: 18px;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  transition: all .2s;
  position: relative;
}
.notif-bell-btn:hover {
  background: #f0f9ff;
  border-color: #0284c7;
}
.notif-bell-badge {
  position: absolute;
  top: -6px; right: -6px;
  width: 20px; height: 20px;
  border-radius: 50%;
  background: var(--danger);
  color: white;
  font-size: 11px; font-weight: 700;
  display: flex; align-items: center; justify-content: center;
  border: 2px solid var(--white);
  animation: badgePop .3s ease;
  line-height: 1;
}
.notif-bell-badge.hidden { display: none; }
@keyframes badgePop {
  0% { transform: scale(0); }
  70% { transform: scale(1.2); }
  100% { transform: scale(1); }
}
.notif-panel {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 340px;
  background: var(--white);
  border-radius: 14px;
  box-shadow: 0 16px 40px rgba(2,132,199,.12), 0 2px 8px rgba(0,0,0,.04);
  border: 1px solid #e2e8f0;
  z-index: 9999;
  overflow: hidden;
  transform-origin: top right;
  animation: panelIn .2s ease;
  display: none;
}
.notif-panel.show { display: block; }
@keyframes panelIn {
  from { opacity: 0; transform: scale(.95) translateY(-6px); }
  to   { opacity: 1; transform: scale(1)  translateY(0); }
}
.notif-panel-head {
  padding: 14px 18px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  display: flex; align-items: center; justify-content: space-between;
}
.notif-panel-head h4 {
  font-family: 'DM Sans', sans-serif;
  font-size: 14px; font-weight: 700;
  color: #0f172a; margin: 0;
}
.notif-panel-head span {
  font-size: 11px; color: #0284c7;
  cursor: pointer; letter-spacing: .5px; font-weight: 600;
}
.notif-panel-head span:hover { text-decoration: underline; color: #0369a1; }
.notif-panel-body { max-height: 320px; overflow-y: auto; }
.notif-item {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--gray-lt);
  transition: background .15s;
  cursor: pointer;
}
.notif-item:last-child { border-bottom: none; }
.notif-item:hover { background: #f8fafc; }
.notif-item.unread { background: #f0f9ff; border-left: 3px solid #0284c7; }
.notif-item.unread:hover { background: #e0f2fe; }
.notif-dot {
  width: 8px; height: 8px; border-radius: 50%;
  background: #0284c7; flex-shrink: 0; margin-top: 5px;
}
.notif-item.read .notif-dot { background: #cbd5e1; }
.notif-item-content { flex: 1; min-width: 0; }
.notif-item-title {
  font-size: 13px; font-weight: 700; color: #0f172a;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.notif-item-sub {
  font-size: 11px; color: var(--gray); margin-top: 2px; line-height: 1.4;
}
.notif-item-time {
  font-size: 10px; color: #94a3b8;
  flex-shrink: 0; margin-top: 2px; white-space: nowrap;
}
.notif-empty {
  text-align: center; padding: 32px 16px; color: var(--gray); font-size: 13px;
}
.notif-empty .em { font-size: 28px; display: block; margin-bottom: 8px; }
.notif-panel-foot {
  padding: 10px 16px;
  border-top: 1px solid var(--gray-lt);
  text-align: center;
}
.notif-panel-foot button {
  font-size: 12px; font-weight: 700; color: #0284c7;
  background: none; border: none; cursor: pointer; padding: 4px 8px;
  border-radius: 6px; transition: background .15s;
}
.notif-panel-foot button:hover { background: #f0f9ff; }

/* ============================================================
   PRINT STYLES
   ============================================================ */
@media print {
  .sidebar, .admin-topbar, .btn-group, .no-print { display: none !important; }
  .admin-main { margin-left: 0 !important; }
  body { background: white; }
  .section-card { box-shadow: none; border: 1px solid #ddd; }
}

/* ============================================================
   IMPORT MASSAL (Excel/CSV)
   ============================================================ */
.import-card {
  background: #fff;
  border: 1.5px solid #e2e8f0;
  border-radius: 14px;
  padding: 24px 28px;
  margin-top: 20px;
}
.import-card-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 18px; flex-wrap: wrap; gap: 10px;
}
.import-card-title {
  font-family: 'DM Sans', sans-serif;
  font-size: 15px; font-weight: 700; color: #0f172a;
  display: flex; align-items: center; gap: 8px;
}
.import-card-title .badge-import {
  font-size: 10px; font-weight: 700;
  background: #e0f2fe;
  color: #0369a1; padding: 2px 10px; border-radius: 20px;
  letter-spacing: .5px; text-transform: uppercase; border: 1px solid #bae6fd;
}
.import-drop-zone {
  border: 2px dashed #bae6fd; border-radius: 10px;
  padding: 28px 20px; text-align: center; background: #f8fafc;
  transition: border-color .2s, background .2s; cursor: pointer; position: relative;
}
.import-drop-zone.drag-over { border-color: #0284c7; background: #f0f9ff; }
.import-drop-zone input[type=file] {
  position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
}
.import-drop-icon { font-size: 32px; margin-bottom: 8px; }
.import-drop-text { font-size: 13px; color: var(--gray); }
.import-drop-text strong { color: #0284c7; }
.import-drop-hint { font-size: 11px; color: var(--gray); margin-top: 4px; opacity: .8; }
.import-file-chosen {
  display: none; align-items: center; gap: 10px;
  padding: 10px 14px; background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 8px; margin-top: 12px; font-size: 13px; color: #0369a1;
}
.import-file-chosen.show { display: flex; }
.import-file-chosen .file-name {
  flex: 1; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.import-file-chosen .btn-clear-file {
  background: none; border: none; color: var(--danger); cursor: pointer; font-size: 16px; padding: 0 4px; line-height: 1;
}
.import-actions { display: flex; align-items: center; gap: 12px; margin-top: 16px; flex-wrap: wrap; }
.btn-import-submit {
  padding: 10px 24px;
  background: linear-gradient(135deg, #0284c7, #0ea5e9);
  border: none; border-radius: 10px; color: white;
  font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 700;
  cursor: pointer; transition: .2s; display: flex; align-items: center; gap: 8px;
}
.btn-import-submit:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(2,132,199,.25); }
.btn-import-submit:disabled { opacity: .55; cursor: not-allowed; transform: none; }
.btn-template {
  padding: 9px 18px; background: #ffffff;
  border: 1.5px solid #cbd5e1; border-radius: 10px;
  color: #334155; font-family: 'DM Sans', sans-serif;
  font-size: 12px; font-weight: 600; cursor: pointer;
  text-decoration: none; transition: .2s; display: flex; align-items: center; gap: 6px;
}
.btn-template:hover { border-color: #0284c7; background: #f0f9ff; color: #0284c7; }
.import-progress { display: none; margin-top: 14px; }
.import-progress.show { display: block; }
.import-progress-bar-wrap {
  height: 6px; background: #e2e8f0;
  border-radius: 99px; overflow: hidden; margin-bottom: 8px;
}
.import-progress-bar {
  height: 100%; background: linear-gradient(90deg, #38bdf8, #0284c7);
  border-radius: 99px; animation: importAnim 1.4s ease-in-out infinite; width: 40%;
}
@keyframes importAnim { 0% { margin-left: -40%; } 100% { margin-left: 100%; } }
.import-result { display: none; margin-top: 14px; border-radius: 10px; padding: 14px 18px; font-size: 13px; }
.import-result.show { display: block; }
.import-result.ok { background: #d1fae5; border: 1px solid #6ee7b7; color: #065f46; }
.import-result.err { background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; }
.import-result-title { font-weight: 700; margin-bottom: 6px; font-size: 14px; }
.import-stat-row { display: flex; gap: 18px; flex-wrap: wrap; margin-bottom: 8px; }
.import-stat { text-align: center; }
.import-stat strong { display: block; font-size: 20px; font-weight: 800; }
.import-stat span { font-size: 10px; text-transform: uppercase; letter-spacing: .5px; opacity: .8; }
.import-error-list { margin-top: 8px; max-height: 130px; overflow-y: auto; font-size: 12px; opacity: .85; }
.import-error-list li { margin-bottom: 3px; }
.import-col-hint {
  background: rgba(10,31,68,.04); border-radius: 8px; padding: 12px 16px;
  font-size: 12px; color: var(--gray); margin-bottom: 16px;
  border: 1px solid rgba(10,31,68,.07);
}
.import-col-hint strong { color: var(--navy); }
.import-col-hint code {
  background: rgba(10,31,68,.08); border-radius: 4px;
  padding: 1px 6px; font-size: 11px; font-family: monospace;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
  .page-content { padding: 20px 14px 48px; }
  .page-hero { padding: 24px 20px; }
  .page-hero h2 { font-size: 22px; }
  .nav-inner { padding: 0 14px; }
  .book-grid { grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; }
  .profile-banner { flex-direction: column; text-align: center; }
  .section-card { padding: 20px 16px; }
  .btn { padding: 9px 16px; }
  
  /* Mobile sidebar */
  .sidebar {
    transform: translateX(-100%);
  }
  .sidebar.open {
    transform: translateX(0);
  }
  .sb-overlay.show { display: block; }
  .sb-toggle { display: flex; }
  .admin-main { margin-left: 0; }
  .admin-topbar { padding: 0 16px 0 68px; }
  .admin-content { padding: 20px 16px; }
}

/* ============================================================
   DARK MODE
   ============================================================ */

/* ============================================================
   ULASAN BINTANG
   ============================================================ */
.star { transition: color .15s; color: #d1d5db; user-select:none; }
.star.aktif { color: #f59e0b; }
.star:hover { color: #f59e0b; }

/* ============================================================
   NOTIF JATUH TEMPO (banner di halaman user)
   ============================================================ */
.banner-jatuh-tempo {
  background: linear-gradient(135deg, #fff3cd, #fef9e7);
  border: 1.5px solid #f59e0b;
  border-radius: 12px;
  padding: 12px 16px;
  margin-bottom: 16px;
  font-size: 13px;
  color: #92400e;
  display: flex;
  align-items: flex-start;
  gap: 10px;
}
.banner-jatuh-tempo .banner-icon { font-size: 18px; flex-shrink:0; }

/* ============================================================
   DENDA TABLE
   ============================================================ */
.pill-lunas { background: #d1fae5; color: #065f46; }
.pill-belum { background: #fee2e2; color: #991b1b; }
</style>
<!-- Google Identity Services -->
<script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body>

  <!-- ============================================================
       TECH PRELOADER
       ============================================================ -->
  <div id="techPreloader">
    <div class="tech-preloader-bg"></div>
    <div class="tech-content">
      <div class="tech-logo-wrapper">
        <div class="tech-ring outer-ring"></div>
        <div class="tech-ring inner-ring"></div>
        <img src="assets/logo.png" alt="Logo" class="tech-logo">
      </div>
      <div class="tech-loading-text">
        <span class="tech-prefix">> </span>
        <span class="tech-typewriter">MEMUAT SISTEM PERPUSTAKAAN DIGITAL...</span>
        <span class="tech-cursor">_</span>
      </div>
      <div class="tech-progress-bar">
        <div class="tech-progress-fill"></div>
      </div>
    </div>
  </div>
  <script>
  // Failsafe darurat: jamin preloader logo tertutup dalam maks 1.5 detik
  setTimeout(function() {
    var p = document.getElementById("techPreloader");
    if (p) {
      p.classList.add("hide");
      setTimeout(function() { if (p && p.parentNode) p.parentNode.removeChild(p); }, 500);
    }
  }, 1500);
  </script>

<!-- ============================================================
     LOGIN PAGE
     ============================================================ -->
<section id="loginPage">
  <!-- Animated particles -->
  <canvas class="particles-canvas" id="particlesCanvas"></canvas>

  <div class="login-wrap">
    <div class="login-brand">
      <!-- Logo dengan cincin/frame -->
      <div class="login-logo-ring">
        <img src="assets/logo.png" height="78px">
      </div>
      <h1>Perpustakaan Digital<br>SMKN 1 Ketapang</h1>
      <p>Sistem Informasi Terpadu</p>
    </div>

    <div class="login-card">
      <!-- Accent strip atas card -->
      <div class="login-card-strip"></div>

      <div class="login-card-body">
        <!-- Role badge (muncul saat pilih role) -->
        <div class="role-badge" id="roleBadge">
          <span class="role-dot"></span>
          <span id="roleBadgeText">—</span>
        </div>

        <div class="form-group">
          <label>Masuk Sebagai</label>
          <select id="role" onchange="updateRoleBadge(this.value)">
            <option value="">— Pilih Peran —</option>
            <option value="admin">Administrator</option>
            <option value="guru">Guru</option>
            <option value="siswa">Siswa</option>
          </select>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input id="email" type="email" placeholder="Masukkan email Anda" autocomplete="email">
        </div>
        <div class="form-group">
          <label>Password</label>
          <div class="pw-wrap">
            <input id="password" type="password" placeholder="Masukkan password"
              onkeydown="if(event.key==='Enter')login()"
              onkeyup="cekCapsLock(event)" autocomplete="current-password">
            <button type="button" class="pw-toggle" onclick="togglePassword()" title="Tampilkan/Sembunyikan Password">
              <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <div class="caps-warn" id="capsWarn">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L2 20h20L12 2zm0 3.5L19.5 19h-15L12 5.5zM11 10v4h2v-4h-2zm0 6v2h2v-2h-2z"/></svg>
            Caps Lock sedang aktif
          </div>
        </div>

        <hr class="login-divider">

        <button class="btn-login" onclick="login()" id="btnLogin">Masuk ke Sistem</button>

        <div style="text-align: center; margin: 16px 0;">
          <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Atau</span>
        </div>

        <div id="g_id_onload"
             data-client_id="239911979652-j4cbamumqe6ej694u2enfe064rn3jmck.apps.googleusercontent.com"
             data-context="signin"
             data-ux_mode="popup"
             data-callback="handleGoogleResponse"
             data-auto_prompt="false">
        </div>

        <div class="g_id_signin"
             data-type="standard"
             data-shape="rectangular"
             data-theme="outline"
             data-text="signin_with"
             data-size="large"
             data-logo_alignment="left"
             style="display: flex; justify-content: center; width: 100%; margin-bottom: 8px;">
        </div>

        <div class="login-error" id="loginError">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
          <span id="loginErrorMsg"></span>
        </div>

        <p class="login-quote">"Buku adalah jendela dunia — membacanya membuka segalanya."</p>
      </div>
    </div>
  </div>

  <!-- Real-time clock pojok kiri bawah -->
  <div class="login-clock">
    <span class="clock-time" id="clockTime">00:00:00</span>
    <span id="clockDate"></span>
  </div>

  <!-- Version tag pojok kanan bawah -->
  <div class="login-version">v2.0 · 2026</div>
</section>

<!-- ============================================================
     NAVBAR (Guru & Siswa)
     ============================================================ -->
<nav id="navbar">
  <div class="nav-inner">
    <div class="nav-brand">
      <img src="assets/logo.png" height="40px" >
      <div class="nav-brand-text">
        <strong>Perpustakaan Digital</strong>
        <span>SMKN 1 Ketapang</span>
      </div>
    </div>
    <div class="nav-right">
      <div class="nav-user">
        <span class="dot-role"></span>
        <span id="namaUserLogin">—</span>
      </div>
      <button class="btn-nav btn-nav-outline" onclick="bukaAbout()">Tentang</button>
      <button class="btn-nav btn-nav-danger" onclick="konfirmasiLogout()">Keluar</button>
    </div>
  </div>
</nav>

<!-- ============================================================
     ADMIN LAYOUT — SIDEBAR
     ============================================================ -->
<div id="adminLayout">
  <!-- Mobile toggle -->
  <button class="sb-toggle" onclick="toggleSidebar()"></button>
  <div class="sb-overlay" id="sbOverlay" onclick="closeSidebar()"></div>

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="sb-dot"><img src="assets/logo.png" height="45px"></div>
      <div class="sidebar-brand-text">
        <strong>Perpustakaan Digital</strong>
        <span>SMKN 1 Ketapang</span>
      </div>
    </div>

    <div class="sidebar-user">
      <img src="assets/default-avatar.svg" height="40px" id="sbAvatarAdmin" style="border-radius:50%;object-fit:cover;width:40px;height:40px;border:1px solid rgba(255,255,255,0.2)">
      <div class="sb-user-info">
        <strong id="sbNamaAdmin">Admin</strong>
        <span>Rahmad hidayat</span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="sb-section-label">Menu Utama</div>
      <button class="sb-item active" id="sb-dashboard" onclick="adminNav('dashboard')">
        Dashboard
      </button>
      <button class="sb-item" id="sb-scanner" onclick="adminNav('scanner')">
        Scanner Sirkulasi
      </button>
      <button class="sb-item" id="sb-buku" onclick="adminNav('buku')">
        Koleksi Buku
      </button>
      <button class="sb-item" id="sb-cetak-barcode" onclick="window.open('cetak_label_buku.php','_blank')">
        Cetak Barcode Buku
      </button>
      <button class="sb-item" id="sb-cetak-barcode-siswa" onclick="window.open('cetak_kartu_siswa.php','_blank')">
        Cetak Barcode Siswa
      </button>

      <div class="sb-section-label">Kelola Data</div>
      <button class="sb-item" id="sb-tambah-buku" onclick="adminNav('tambah-buku')">
        Tambah Buku
      </button>
      <button class="sb-item" id="sb-tambah-anggota" onclick="adminNav('tambah-anggota')">
        Kelola Anggota
      </button>

      <div class="sb-section-label">Peminjaman</div>
      <button class="sb-item" id="sb-peminjaman" onclick="adminNav('peminjaman')">
        
      Data Peminjaman
      </button>

      <div class="sb-section-label">Laporan</div>
      <button class="sb-item" id="sb-denda" onclick="adminNav('denda')">
        Denda
      </button>
      <button class="sb-item" id="sb-statistik" onclick="adminNav('statistik')">
        Statistik & Grafik
      </button>
      <button class="sb-item" id="sb-riwayat" onclick="adminNav('riwayat')">
        Riwayat Bacaan
      </button>
      <button class="sb-item" id="sb-kunjungan" onclick="adminNav('kunjungan')">
        Log Kunjungan
      </button>
      <button class="sb-item" id="sb-laporan-bulanan" onclick="adminNav('laporan-bulanan')">
        Laporan Bulanan
      </button>

      <div class="sb-section-label">Sistem</div>
      <button class="sb-item" id="sb-tentang" onclick="adminNav('tentang')">
        Tentang
      </button>
      <button class="sb-item danger" onclick="konfirmasiLogout()">
        Keluar
      </button>
    </nav>

    <div class="sidebar-footer">© 2026 Perpustakaan Digital SMKN 1 Ketapang</div>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-title" id="adminTopbarTitle">Dashboard</div>
      <div class="topbar-right">
        <!-- NOTIFIKASI BELL -->
        <div class="notif-bell-wrap" id="notifBellWrap">
          <button class="notif-bell-btn" onclick="toggleNotifPanel()" title="Notifikasi Peminjaman">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <span class="notif-bell-badge hidden" id="notifBadge">0</span>
          </button>
          <!-- PANEL NOTIFIKASI -->
          <div class="notif-panel" id="notifPanel">
            <div class="notif-panel-head">
              <h4>Notifikasi Peminjaman</h4>
              <span onclick="tandaiSemuaNotifDibaca()">Tandai semua dibaca</span>
            </div>
            <div class="notif-panel-body" id="notifPanelBody">
              <div class="notif-empty">Belum ada notifikasi.</div>
            </div>
            <div class="notif-panel-foot">
              <button onclick="adminNav('peminjaman');closeNotifPanel()">Lihat Semua Data Peminjaman →</button>
            </div>
          </div>
        </div>
        <span class="topbar-badge">Administrator</span>
        <span id="tanggalAdminTopbar" style="font-size:12px;color:var(--gray)"></span>
      </div>
    </div>

    <div class="admin-content">
      <div id="notifArea"></div>

      <!-- ========== SUB-PAGE: DASHBOARD ========== -->
      <div class="admin-subpage aktif" id="sp-dashboard">
        <div class="page-hero">
          <div class="hero-eyebrow">Administrator</div>
          <h2>Dashboard Pengelola</h2>
          <p>Selamat datang kembali, <strong id="sapaAdmin" style="color:#0284c7;font-weight:700"></strong>. Kelola sistem perpustakaan digital Anda.</p>
          <span class="hero-badge"><span id="tanggalAdmin"></span></span>
        </div>

        <div class="profile-banner fade-up-2">
          <div style="position:relative;flex-shrink:0">
            <img src="assets/default-avatar.svg" id="avatarAdmin" style="border-radius:50%;object-fit:cover;width:80px;height:80px;border:3px solid #e0f2fe">
            <button onclick="bukaModalFoto()" style="position:absolute;bottom:0;right:0;background:#0284c7;color:#fff;border:none;border-radius:50%;width:28px;height:28px;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 5px rgba(2,132,199,.3)" title="Ganti Foto Profil">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
            </button>
          </div>
          <div class="profile-info">
            <div class="profile-name" id="profilNamaAdmin">—</div>
            <div class="profile-role-tag">Rahmad Hidayat</div>
            <div class="profile-school">SMKN 1 Ketapang — Kalimantan Barat</div>
          </div>
        </div>

        <div class="stats-grid fade-up-3">
          <div class="stat-card">
            <div class="stat-num" id="totalBukuAdmin">0</div>
            <div class="stat-label">Total Koleksi</div>
          </div>
          <div class="stat-card">
            <div class="stat-num" id="totalBacaAdmin">0</div>
            <div class="stat-label">Total Dibaca</div>
          </div>
          <div class="stat-card">
            <div class="stat-num" id="totalRiwayat">0</div>
            <div class="stat-label">Riwayat Sesi</div>
          </div>
          <div class="stat-card" style="cursor:pointer" onclick="adminNav('peminjaman')">
            <div class="stat-num" id="totalDipinjam" style="color:#0284c7">0</div>
            <div class="stat-label">Sedang Dipinjam</div>
          </div>
          <div class="stat-card" style="cursor:pointer" onclick="adminNav('peminjaman')">
            <div class="stat-num" id="totalTerlambat" style="color:var(--danger)">0</div>
            <div class="stat-label">Terlambat</div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-card fade-up">
          <div class="section-head">
            <div class="icon" style="width:40px;height:40px;border-radius:10px;background:#e0f2fe;border:1px solid #bae6fd;color:#0284c7;display:flex;align-items:center;justify-content:center">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </div>
            <div><h3>Aksi Cepat & Scanner</h3><p>Pintasan transaksi dan fitur utama</p></div>
          </div>
          <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:14px">
            <button class="btn btn-primary" onclick="adminNav('scanner')" style="justify-content:center;padding:16px;background:#0284c7;border-color:#0284c7;font-weight:700">
              Buka Scanner Sirkulasi
            </button>
            <button class="btn btn-gold" onclick="window.open('cetak_label_buku.php','_blank')" style="justify-content:center;padding:16px;font-weight:700;background:#f0f9ff;border:1.5px solid #0284c7;color:#0284c7">
              Cetak Barcode Buku
            </button>
            <button class="btn btn-outline" onclick="adminNav('tambah-buku')" style="justify-content:center;padding:16px">
              Tambah Buku
            </button>
            <button class="btn btn-outline" onclick="adminNav('tambah-anggota')" style="justify-content:center;padding:16px">
              Kelola Anggota
            </button>
            <button class="btn btn-outline" onclick="adminNav('peminjaman')" style="justify-content:center;padding:16px">
              Data Peminjaman
            </button>
            <button class="btn btn-outline" onclick="adminNav('statistik')" style="justify-content:center;padding:16px">
              Lihat Statistik
            </button>
          </div>
        </div>

        <!-- WIDGET SCANNER SIRKULASI CEPAT DI DASHBOARD -->
        <div class="section-card fade-up" style="border: 2px solid #bae6fd; background: linear-gradient(180deg, #ffffff 0%, #f0f9ff 100%);">
          <div class="section-head" style="margin-bottom:14px;border-bottom:1px solid #e0f2fe;padding-bottom:12px;display:flex;justify-content:space-between;align-items:center">
            <div style="display:flex;align-items:center;gap:12px">
              <div style="width:44px;height:44px;border-radius:12px;background:#e0f2fe;border:1px solid #bae6fd;color:#0284c7;display:flex;align-items:center;justify-content:center">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" y1="12" x2="17" y2="12"/></svg>
              </div>
              <div>
                <h3 style="color:#0369a1;font-size:17px;font-weight:800;margin:0">Scanner Sirkulasi Cepat</h3>
                <p style="margin:2px 0 0;font-size:12px;color:#64748b">Scan Barcode / QR Code Buku atau Kartu Anggota untuk proses kilat</p>
              </div>
            </div>
            <div style="display:flex;gap:6px">
              <button id="btnDashModeKembali" class="btn btn-primary" onclick="setDashScanMode('kembali')" style="padding:6px 14px;font-size:12px">Mode Pengembalian (1-Scan)</button>
              <button id="btnDashModePinjam" class="btn btn-outline" onclick="setDashScanMode('pinjam')" style="padding:6px 14px;font-size:12px">Mode Peminjaman</button>
            </div>
          </div>

          <div style="display:grid;grid-template-columns:1fr auto;gap:12px;margin-bottom:12px">
            <div style="position:relative">
              <input type="text" id="dashScanInput" placeholder="Arahkan scanner ke Barcode buku (contoh: BK-000016-01 atau scan eksemplar buku)..." style="width:100%;padding:14px 18px;font-size:14px;border:2px solid #0284c7;border-radius:10px;outline:none;background:#fff;font-family:'JetBrains Mono',monospace;box-shadow:0 2px 8px rgba(2,132,199,0.1)" onkeydown="if(event.key==='Enter')prosesScanInputDash()">
              <button onclick="prosesScanInputDash()" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:#0284c7;color:#fff;border:none;border-radius:8px;padding:8px 16px;cursor:pointer;font-weight:700;font-size:12px">Proses Scan</button>
            </div>
            <button class="btn btn-outline" onclick="toggleDashCamera()" id="btnDashCam" style="display:flex;align-items:center;gap:6px;padding:0 18px;border-color:#0284c7;color:#0284c7">
              Buka Kamera
            </button>
          </div>

          <div id="dashCameraBox" style="display:none;background:#000;border-radius:12px;overflow:hidden;margin-bottom:14px;padding:10px;text-align:center">
            <div id="dashCameraPreview" style="max-width:480px;margin:0 auto;border-radius:8px;overflow:hidden"></div>
            <div style="margin-top:8px;display:flex;justify-content:center;align-items:center;gap:8px;flex-wrap:wrap">
              <button onclick="toggleDashCamera()" class="btn btn-danger btn-xs" style="padding:6px 14px">Tutup Kamera</button>
              <label class="btn btn-success btn-xs" style="background:#10b981;color:#fff;border:none;cursor:pointer;padding:6px 14px;font-weight:700">
                Foto Kamera HP
                <input type="file" accept="image/*" capture="environment" style="display:none" onchange="scanFromFileDash(event)">
              </label>
              <label class="btn btn-outline btn-xs" style="background:#fff;cursor:pointer;padding:6px 12px">
                Unggah File
                <input type="file" accept="image/*" style="display:none" onchange="scanFromFileDash(event)">
              </label>
            </div>
          </div>

          <div id="dashScanResult" style="display:none;padding:16px;background:#fff;border-radius:12px;border:1px solid #bae6fd;box-shadow:0 4px 12px rgba(0,0,0,0.03)">
            <!-- Diisi secara dinamis oleh JavaScript -->
          </div>
        </div>
      </div>

      <!-- ========== SUB-PAGE: SCANNER SIRKULASI WORKSTATION ========== -->
      <div class="admin-subpage" id="sp-scanner">
        <div class="page-hero">
          <div class="hero-eyebrow">Sirkulasi Otomatis</div>
          <h2>Workstation Scanner Sirkulasi</h2>
          <p>Pencatatan peminjaman & pengembalian buku dengan Barcode & QR Code Scanner (Kamera & USB Hardware Scanner).</p>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px">
          <!-- KOLOM KIRI: SCANNER & INPUT -->
          <div class="section-card" style="margin:0">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;border-bottom:1px solid var(--border);padding-bottom:10px">
              <div style="display:flex;align-items:center;gap:8px">
                <strong style="font-size:15px">Pemindai Barcode / QR</strong>
              </div>
              <div style="display:flex;gap:6px">
                <button class="btn btn-outline btn-xs" id="btnToggleKioskCam" onclick="toggleKioskCamera()">Buka Kamera</button>
                <button class="btn btn-outline btn-xs" onclick="toggleKioskAudio()" id="btnKioskAudio" title="Suara Beep">Suara ON</button>
              </div>
            </div>

            <div style="display:flex;gap:8px;margin-bottom:14px">
              <button id="btnKioskModeKembali" class="btn btn-primary" onclick="setKioskMode('kembali')" style="flex:1;justify-content:center;padding:10px">
                Mode Pengembalian (1-Scan)
              </button>
              <button id="btnKioskModePinjam" class="btn btn-outline" onclick="setKioskMode('pinjam')" style="flex:1;justify-content:center;padding:10px">
                Mode Peminjaman
              </button>
            </div>

            <!-- VIEWPORT KAMERA -->
            <div id="kioskCameraBox" style="display:none;background:#090d16;border-radius:12px;overflow:hidden;padding:12px;margin-bottom:14px;text-align:center">
              <div id="kioskCameraView" style="max-width:440px;margin:0 auto;border-radius:8px;overflow:hidden"></div>
              <div style="display:flex;justify-content:center;align-items:center;gap:8px;margin-top:10px;flex-wrap:wrap">
                <select id="kioskCamSelect" onchange="restartKioskCameraWithDeviceId(this.value)" style="padding:6px 10px;border-radius:6px;border:1px solid #334155;background:#1e293b;color:#fff;font-size:11px"></select>
                <button onclick="toggleKioskCamera()" class="btn btn-danger btn-xs">Tutup Kamera</button>
                <label class="btn btn-success btn-xs" style="background:#10b981;color:#fff;border:none;cursor:pointer;padding:6px 12px;font-weight:700">
                  Foto Kamera HP
                  <input type="file" accept="image/*" capture="environment" style="display:none" onchange="scanFromFileKiosk(event)">
                </label>
                <label class="btn btn-outline btn-xs" style="background:#fff;cursor:pointer;padding:6px 12px">
                  Pilih File
                  <input type="file" accept="image/*" style="display:none" onchange="scanFromFileKiosk(event)">
                </label>
              </div>
            </div>

            <!-- INPUT FIELD FOR USB SCANNER -->
            <div style="margin-bottom:12px">
              <label style="display:block;font-size:11px;font-weight:700;color:var(--gray);text-transform:uppercase;margin-bottom:6px">
                Input Barcode / QR Code (USB Scanner Otomatis):
              </label>
              <div style="display:flex;gap:8px">
                <input type="text" id="kioskScanInput" placeholder="Arahkan scanner ke kode buku atau ketik kode..." style="flex:1;padding:12px 16px;border:2px solid #0284c7;border-radius:8px;outline:none;font-family:'JetBrains Mono',monospace;font-size:14px" onkeydown="if(event.key==='Enter')prosesScanKiosk()">
                <button class="btn btn-primary" onclick="prosesScanKiosk()" style="padding:0 20px">Scan</button>
                <button type="button" class="btn btn-outline" onclick="bukaModalCariBukuManual()" style="display:inline-flex;align-items:center;gap:6px;padding:0 14px;border-color:#0284c7;color:#0284c7;background:#fff;font-weight:700;border-radius:8px;cursor:pointer" title="Cari buku secara manual dengan ketik judul dan pilih stok eksemplar">
                  <span>📖</span> Cari Buku Manual
                </button>
              </div>
              <small style="color:#64748b;font-size:11px;display:block;margin-top:4px">
                Scanner barcode fisik USB akan otomatis membaca kode, atau klik <strong>"Cari Buku Manual"</strong> untuk mencari berdasarkan judul dan memilih nomor eksemplar.
              </small>
            </div>

            <!-- PINJAM MODE: MEMBER FIELD -->
            <div id="kioskMemberInputGroup" style="display:none;background:#f8fafc;border:1.5px solid #bae6fd;border-radius:10px;padding:14px;margin-top:12px">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                <label style="font-size:12px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:0.3px">
                  Identitas Siswa yang Meminjam Buku:
                </label>
                <span style="font-size:11px;color:#0284c7;font-weight:600">Scan Kartu / NISN</span>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <input type="text" id="kioskMemberInput" placeholder="Ketik Nama, NISN, atau scan barcode kartu siswa..." style="flex:1;min-width:200px;padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:8px;outline:none;font-size:13px" onkeydown="if(event.key==='Enter')lookupKioskMember()">
                <button type="button" class="btn btn-primary" onclick="lookupKioskMember()" style="padding:10px 16px;background:#0284c7;color:#fff;font-weight:700;border:none;border-radius:8px;cursor:pointer">
                  Cari
                </button>
                <button type="button" class="btn btn-outline" onclick="bukaScanKameraSiswa('kioskMemberInput')" style="display:inline-flex;align-items:center;gap:6px;padding:10px 14px;border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700;border-radius:8px;cursor:pointer" title="Scan barcode kartu siswa menggunakan kamera">
                  <span>📷</span> Scan Kartu
                </button>
                <button type="button" class="btn btn-outline" onclick="bukaModalTemukanSiswa('kioskMemberInput')" style="display:inline-flex;align-items:center;gap:6px;padding:10px 14px;border-color:#0284c7;color:#0284c7;background:#fff;font-weight:700;border-radius:8px;cursor:pointer" title="Cari data siswa dari daftar lengkap">
                  <span>🔍</span> Temukan Siswa
                </button>
              </div>
              <div style="font-size:11px;color:#64748b;margin-top:6px">
                💡 Arahkan barcode kartu siswa (<code>2026-XXXXXX</code>) ke scanner USB atau klik <strong>"Scan Kartu"</strong> / <strong>"Temukan Siswa"</strong>.
              </div>
            </div>

            <!-- KEMBALI MODE: RETURNER FIELD -->
            <div id="kioskReturnerInputGroup" style="background:#f8fafc;border:1.5px solid #bae6fd;border-radius:10px;padding:14px;margin-top:12px">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                <label style="font-size:12px;font-weight:800;color:#0369a1;text-transform:uppercase;letter-spacing:0.3px">
                  Identitas Siswa yang Mengembalikan Buku:
                </label>
                <span style="font-size:11px;color:#0284c7;font-weight:600">Scan Kartu / NISN</span>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <input type="text" id="kioskReturnerInput" placeholder="Ketik Nama, NISN, atau scan barcode kartu siswa pengembali..." style="flex:1;min-width:200px;padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:8px;outline:none;font-size:13px" onkeydown="if(event.key==='Enter')lookupKioskReturner()">
                <button type="button" class="btn btn-primary" onclick="lookupKioskReturner()" style="padding:10px 16px;background:#0284c7;color:#fff;font-weight:700;border:none;border-radius:8px;cursor:pointer" title="Cari data siswa dan muat semua buku yang sedang ia pinjam">
                  Cari / Muat Buku
                </button>
                <button type="button" class="btn btn-outline" onclick="bukaScanKameraSiswa('kioskReturnerInput')" style="display:inline-flex;align-items:center;gap:6px;padding:10px 14px;border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700;border-radius:8px;cursor:pointer" title="Scan barcode kartu siswa menggunakan kamera">
                  <span>📷</span> Scan Kartu
                </button>
                <button type="button" class="btn btn-outline" onclick="bukaModalTemukanSiswa('kioskReturnerInput')" style="display:inline-flex;align-items:center;gap:6px;padding:10px 14px;border-color:#0284c7;color:#0284c7;background:#fff;font-weight:700;border-radius:8px;cursor:pointer" title="Cari data siswa dari daftar lengkap">
                  <span>🔍</span> Temukan Siswa
                </button>
              </div>
              <div style="font-size:11px;color:#64748b;margin-top:6px">
                💡 Scan kartu siswa (<code>2026-XXXXXX</code>) atau pilih siswa dari <strong>"Temukan Siswa"</strong> untuk langsung menampilkan semua buku yang sedang dipinjam siswa tersebut.
              </div>
            </div>
          </div>

          <!-- KOLOM KANAN: HASIL DETEKSI & AKSI -->
          <div class="section-card" style="margin:0;display:flex;flex-direction:column;justify-content:space-between">
            <div>
              <div style="border-bottom:1px solid var(--border);padding-bottom:10px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center">
                <strong style="font-size:15px">Informasi Transaksi Sirkulasi</strong>
                <span id="kioskModeBadge" class="pill" style="background:#e0f2fe;color:#0369a1;font-weight:700">MODE PENGEMBALIAN</span>
              </div>

              <!-- CARD BUKU TERDETEKSI -->
              <div id="kioskBookCard" style="border:1.5px dashed #cbd5e1;border-radius:10px;padding:16px;text-align:center;color:#64748b;background:#f8fafc;margin-bottom:14px">
                <div style="font-weight:600;font-size:14px;margin-bottom:4px">Belum Ada Buku Discan</div>
                <div style="font-size:12px">Scan barcode atau masukkan kode buku di kolom sebelah kiri.</div>
              </div>

              <!-- CARD ANGGOTA TERDETEKSI -->
              <div id="kioskMemberCard" style="display:none;border:1.5px solid #bae6fd;border-radius:10px;padding:12px 14px;background:#f0f9ff;margin-bottom:14px">
                <!-- Diisi data anggota -->
              </div>

              <!-- STATUS / PERINGATAN / DENDA -->
              <div id="kioskAlertBox" style="display:none;padding:12px 16px;border-radius:8px;font-size:13px;margin-bottom:14px"></div>
            </div>

            <!-- TOMBOL AKSI UTAMA -->
            <div id="kioskActionContainer" style="padding-top:14px;border-top:1px solid var(--border)">
              <button id="btnKioskSubmit" class="btn btn-primary" onclick="submitKioskAction()" style="width:100%;justify-content:center;padding:14px;font-size:15px;font-weight:700" disabled>
                Menunggu Scan Buku...
              </button>
            </div>
          </div>
        </div>

        <!-- RIWAYAT SCAN HARI INI -->
        <div class="section-card">
          <div class="section-head" style="display:flex;justify-content:space-between;align-items:center">
            <div>
              <h3>Aktivitas Sirkulasi Scanner Sesi Ini</h3>
              <p>Log pencatatan pinjam & kembali yang baru saja discan</p>
            </div>
            <button class="btn btn-outline btn-xs" onclick="bersihkanLogScanner()">Bersihkan Log</button>
          </div>
          <div style="overflow-x:auto">
            <table class="data-table" id="tabelLogScanner">
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Jenis</th>
                  <th>Kode Buku</th>
                  <th>Judul Buku</th>
                  <th>Peminjam / Anggota</th>
                  <th>Status / Denda</th>
                </tr>
              </thead>
              <tbody id="bodyLogScanner">
                <tr>
                  <td colspan="6" style="text-align:center;padding:24px;color:var(--gray)">Belum ada aktivitas scan pada sesi ini.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ========== SUB-PAGE: KOLEKSI BUKU ========== -->
      <div class="admin-subpage" id="sp-buku">
        <div class="page-hero">
          <div class="hero-eyebrow">Kelola Buku</div>
          <h2>Koleksi Buku</h2>
          <p>Semua buku dalam sistem perpustakaan digital.</p>
        </div>

        <div class="section-card" id="tabelCetakWrap">
          <div class="section-head">
            <div><h3>Daftar Koleksi Buku</h3><p>Semua buku dalam sistem</p></div>
          </div>
          <div style="display:flex; align-items:center; gap:14px; margin-bottom:16px; flex-wrap:wrap">
            <button class="btn btn-outline btn-sm no-print" onclick="window.open('cetak_label_buku.php','_blank')" style="border-color:#0284c7;color:#0284c7;font-weight:700">
              Cetak Semua Barcode Buku
            </button>
            <div class="search-wrap no-print" style="margin-left:auto">
              <input type="text" id="searchAdmin" placeholder="Cari judul atau penulis..." oninput="renderAdmin()">
            </div>
          </div>
          <div class="tbl-scroll">
            <table class="data-table" id="tabelCetak">
              <thead>
                <tr>
                  <th>No</th><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Stok</th><th>Dibaca</th><th>Tanggal</th><th class="no-print">Aksi</th>
                </tr>
              </thead>
              <tbody id="tabelBuku"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ========== SUB-PAGE: TAMBAH BUKU ========== -->
      <div class="admin-subpage" id="sp-tambah-buku">
        <div class="page-hero">
          <div class="hero-eyebrow">Kelola Buku</div>
          <h2>Tambah Buku Baru</h2>
          <p>Unggah koleksi buku PDF ke perpustakaan digital SMKN 1 Ketapang.</p>
        </div>

        <div class="section-card fade-up">
          <div class="section-head">
            <div>
              <h3>Form Tambah Buku</h3>
              <p>Isi detail buku dan unggah file PDF</p>
            </div>
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 20px">
            <div class="field-group">
              <label>Judul Buku <span style="color:var(--danger)">*</span></label>
              <input id="judul" type="text" placeholder="Nama judul buku">
            </div>
            <div class="field-group">
              <label>Nama Penulis <span style="color:var(--danger)">*</span></label>
              <input id="penulis" type="text" placeholder="Nama penulis">
            </div>
            <div class="field-group">
              <label>Kategori</label>
              <select id="kategori">
                <option value="Umum">Umum</option>
                <option value="Pelajaran">Pelajaran</option>
                <option value="Fiksi">Fiksi</option>
                <option value="Referensi">Referensi</option>
                <option value="Sains">Sains</option>
                <option value="Sejarah">Sejarah</option>
                <option value="Agama">Agama</option>
              </select>
            </div>
            <div class="field-group">
              <label>Stok Awal <span style="color:var(--danger)">*</span></label>
              <input id="stokBuku" type="number" min="1" value="1" placeholder="Jumlah stok buku tersedia">
              <p class="field-note">Jumlah fisik buku yang dapat dipinjam</p>
            </div>
            <div class="field-group">
              <label>ISBN <span style="color:var(--gray)">(opsional)</span></label>
              <input id="isbn" type="text" placeholder="Nomor ISBN buku">
            </div>
            <div class="field-group">
              <label>Tahun Terbit <span style="color:var(--gray)">(opsional)</span></label>
              <input id="tahunTerbit" type="number" min="1900" max="2099" placeholder="Tahun terbit">
            </div>
            <div class="field-group">
              <label>Penerbit <span style="color:var(--gray)">(opsional)</span></label>
              <input id="penerbit" type="text" placeholder="Nama penerbit">
            </div>
            <div class="field-group">
              <label>Cover Buku <span style="color:var(--gray)">(opsional)</span></label>
              <input type="file" id="coverFile" accept="image/*">
            </div>
          </div>
          <div class="field-group">
            <label>File PDF <span style="color:var(--danger)">*</span></label>
            <input type="file" id="pdfFile" accept="application/pdf">
            <p class="field-note">Format: PDF · Ukuran maksimal sesuai konfigurasi server</p>
          </div>
          <div id="previewCover" class="mb-2" style="margin-bottom:14px"></div>
          <div class="upload-progress" id="uploadProgress">
            <div class="progress-label">Mengunggah file, harap tunggu…</div>
            <div class="progress-bar-wrap"><div class="progress-bar-fill"></div></div>
          </div>
          <div class="btn-group">
            <button class="btn btn-gold" onclick="tambahBuku()"> Simpan Buku</button>
            <button class="btn btn-outline" onclick="adminNav('buku')">Lihat Koleksi</button>
          </div>
        </div>

        <!-- Import Massal Buku -->
        <div class="section-card fade-up">
          <div class="section-head">
            <div><h3>Import Buku dari Excel / CSV</h3><p>Tambah ratusan buku sekaligus dari file spreadsheet</p></div>
          </div>
          <div class="import-card" style="margin-top:0; border-radius:10px">
            <div class="import-card-header">
              <div class="import-card-title">
                Import Massal
                <span class="badge-import">Excel / CSV</span>
              </div>
            </div>
            <div class="import-col-hint">
              <strong>Format kolom (baris 1 = header, baris 2 dst = data):</strong><br>
              <code>judul</code> &nbsp;|&nbsp; <code>penulis</code> &nbsp;|&nbsp;
              <code>kategori</code> &nbsp;|&nbsp; <code>stok</code> (angka)<br>
              <span style="margin-top:4px;display:block">
                Catatan: File PDF tidak bisa diimpor massal — upload PDF per buku via form di atas setelah impor selesai.
                Format <strong>.csv</strong> langsung jalan tanpa library tambahan.
                Format <strong>.xlsx/.xls</strong> butuh PhpSpreadsheet (Composer).
              </span>
            </div>
            <div class="import-drop-zone" id="dropZoneBuku"
                 ondragover="dzDragOver(event,'dropZoneBuku')"
                 ondragleave="dzDragLeave('dropZoneBuku')"
                 ondrop="dzDrop(event,'fileBuku','dropZoneBuku','fileBukuChosen','fileBukuName')">
              <input type="file" id="fileBuku" accept=".csv,.xlsx,.xls"
                     onchange="onFileChange('fileBuku','fileBukuChosen','fileBukuName')">
              <div class="import-drop-text"><strong>Klik atau seret file ke sini</strong></div>
              <div class="import-drop-hint">.csv — maks 20 MB</div>
            </div>
            <div class="import-file-chosen" id="fileBukuChosen">
              <span class="file-name" id="fileBukuName">—</span>
              <button class="btn-clear-file" onclick="clearFile('fileBuku','fileBukuChosen','fileBukuName')">✕</button>
            </div>
            <div class="import-actions">
              <button class="btn-import-submit" id="btnImportBuku" onclick="doImportBuku()">
                 Mulai Import
              </button>
            </div>
            <div class="import-progress" id="progressBuku">
              <div class="import-progress-bar-wrap"><div class="import-progress-bar"></div></div>
              <div style="font-size:12px;color:var(--gray);text-align:center">Sedang memproses data…</div>
            </div>
            <div class="import-result" id="resultBuku"></div>
          </div>
        </div>
      </div>

      <!-- ========== SUB-PAGE: TAMBAH ANGGOTA ========== -->
      <div class="admin-subpage" id="sp-tambah-anggota">
        <div class="page-hero">
          <div class="hero-eyebrow">Kelola Anggota</div>
          <h2>Tambah Anggota</h2>
          <p>Buat akun pengguna baru untuk guru atau siswa di sistem perpustakaan.</p>
        </div>

        <div class="section-card fade-up">
          <div class="section-head">
            <div>
              <h3>Form Tambah Akun Pengguna</h3>
              <p>Isi data akun yang akan didaftarkan</p>
            </div>
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 20px; max-width:600px">
            <div class="field-group">
              <label>Peran Pengguna <span style="color:var(--danger)">*</span></label>
              <select id="regRole" onchange="toggleJurusanField()">
                <option value="">— Pilih Peran —</option>
                <option value="guru">Guru</option>
                <option value="siswa">Siswa</option>
              </select>
            </div>
            <div class="field-group">
              <label>Nama Lengkap <span style="color:var(--danger)">*</span></label>
              <input id="regUser" type="text" placeholder="Nama lengkap">
            </div>
            <div class="field-group" style="grid-column:1/-1">
              <label>Email <span style="color:var(--danger)">*</span></label>
              <input id="regEmail" type="email" placeholder="Alamat email">
            </div>
            <div class="field-group" id="fieldJurusan" style="display:none">
              <label>Bidang <span style="color:var(--danger)">*</span></label>
              <select id="regJurusan">
                <option value="">— Pilih Jurusan —</option>
                <option value="AK">AK (Akutansi)</option>
                <option value="MP">MP (Manajemen Perkantoran)</option>
                <option value="BD">BD (Bisnis Digital)</option>
                <option value="ULW">ULW (Usaha Layanan Wisata)</option>
                <option value="TKJ">TKJ (Teknik Komputer dan Jaringan)</option>
                <option value="PH">PH (Perhotelan)</option>
                <option value="LPB">LPB (Layanan Perbankan)</option>
                <option value="DKV">DKV (Desain Komunikasi Visual)</option>
                <option value="AKC">AKC (Asisten Keperawatan Cargiver)</option>
                <option value="KL">KL (Kuliner)</option>
                <option value="FKK">FKK (Farmasi Klinis dam Komunitas)</option>


                <option value="Guru">—</option>
              </select>
            </div>
            <div class="field-group" id="fieldKelas" style="display:none">
              <label>Kelas <span style="color:var(--danger)" id="kelasRequired">*</span></label>
              <input id="regKelas" type="text" placeholder="Kelas">
            </div>
            <div class="field-group" style="grid-column:1/-1">
              <label>Password <span style="color:var(--danger)">*</span></label>
              <input id="regPass" type="password" placeholder="Kata sandi">
            </div>
          </div>
          <div class="btn-group" style="margin-top:8px">
            <button class="btn btn-primary" onclick="register()"> Buat Akun</button>
            <button class="btn btn-outline" onclick="resetFormAnggota()">Reset</button>
          </div>
        </div>

        <!-- Reset Password -->
        <div class="section-card fade-up" style="border:1.5px solid #bae6fd">
          <div class="section-head">
            <div><h3>Reset Password Pengguna</h3><p>Gunakan jika anggota lupa password mereka</p></div>
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 20px; max-width:600px">
            <div class="field-group">
              <label>Email <span style="color:var(--danger)">*</span></label>
              <input id="resetEmail" type="email" placeholder="Email yang akan direset">
            </div>
            <div class="field-group">
              <label>Password Baru <span style="color:var(--danger)">*</span></label>
              <input id="resetPass" type="password" placeholder="Password baru">
            </div>
          </div>
          <div class="btn-group" style="margin-top:4px">
            <button class="btn btn-gold" onclick="resetPassword()">Reset Password</button>
            <button class="btn btn-outline" onclick="resetFormReset()">Bersihkan</button>
          </div>
          <div id="notifReset" style="margin-top:12px"></div>
        </div>

        <!-- Import Massal Anggota -->
        <div class="section-card fade-up" style="border:1.5px solid rgba(10,31,68,.12)">
          <div class="section-head">
            <div><h3>Import Anggota dari Excel / CSV</h3><p>Daftarkan ratusan ribu siswa/guru sekaligus dari file spreadsheet</p></div>
          </div>
          <div class="import-card" style="margin-top:0; border-radius:10px">
            <div class="import-card-header">
              <div class="import-card-title">
                Import Massal
                <span class="badge-import">Excel / CSV</span>
              </div>
            </div>
            <div class="import-col-hint">
              <strong>Format kolom (baris 1 = header, baris 2 dst = data):</strong><br>
              <code>username</code> &nbsp;|&nbsp; <code>password</code> &nbsp;|&nbsp;
              <code>role</code> (guru/siswa) &nbsp;|&nbsp;
              <code>jurusan</code> &nbsp;|&nbsp; <code>kelas</code> (opsional untuk guru)<br>
              <span style="margin-top:4px;display:block">
                Username yang sudah ada akan <strong>dilewati otomatis</strong> (tidak ditimpa).
                Format <strong>.csv</strong> langsung jalan tanpa library tambahan.
              </span>
            </div>
            <div class="import-drop-zone" id="dropZoneAnggota"
                 ondragover="dzDragOver(event,'dropZoneAnggota')"
                 ondragleave="dzDragLeave('dropZoneAnggota')"
                 ondrop="dzDrop(event,'fileAnggota','dropZoneAnggota','fileAnggotaChosen','fileAnggotaName')">
              <input type="file" id="fileAnggota" accept=".csv,.xlsx,.xls"
                     onchange="onFileChange('fileAnggota','fileAnggotaChosen','fileAnggotaName')">
              <div class="import-drop-text"><strong>Klik atau seret file ke sini</strong></div>
              <div class="import-drop-hint">.csv - maks 20 MB</div>
            </div>
            <div class="import-file-chosen" id="fileAnggotaChosen">
              <span class="file-name" id="fileAnggotaName">—</span>
              <button class="btn-clear-file" onclick="clearFile('fileAnggota','fileAnggotaChosen','fileAnggotaName')">✕</button>
            </div>
            <div class="import-actions">
              <button class="btn-import-submit" id="btnImportAnggota" onclick="doImportAnggota()">
                 Mulai Import
              </button>
            </div>
            <div class="import-progress" id="progressAnggota">
              <div class="import-progress-bar-wrap"><div class="import-progress-bar"></div></div>
              <div style="font-size:12px;color:var(--gray);text-align:center">Sedang memproses data…</div>
            </div>
            <div class="import-result" id="resultAnggota"></div>
          </div>
        </div>

        <!-- Daftar Anggota -->
        <div class="section-card fade-up">
          <div class="section-head" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px">
            <div>
              <h3>Daftar Seluruh Anggota</h3>
              <p>Kelola semua pengguna sistem & cetak kartu / barcode untuk sirkulasi</p>
            </div>
            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap">
              <a href="cetak_kartu_siswa.php" target="_blank" class="btn btn-outline" style="padding:6px 14px; border-color:#0284c7; color:#0284c7; background:#f0f9ff; font-weight:700; font-size:12px; display:inline-flex; align-items:center; gap:6px" title="Buka halaman cetak kartu dan barcode seluruh siswa">
                Cetak Barcode Siswa
              </a>
              <input type="text" id="searchAnggota" placeholder="Cari nama / NISN..." onkeyup="renderTabelAnggota()" style="padding:6px 12px; border:1px solid #ddd; border-radius:6px; font-size:13px">
              <select id="filterRoleAnggota" onchange="renderTabelAnggota()" style="padding:6px 12px; border:1px solid #ddd; border-radius:6px; font-size:13px">
                <option value="">Semua Peran</option>
                <option value="guru">Guru</option>
                <option value="siswa">Siswa</option>
                <option value="admin">Admin</option>
              </select>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table" style="font-size:13px">
              <thead>
                <tr>
                  <th>Profil</th>
                  <th>Username</th>
                  <th>Peran</th>
                  <th>Jurusan/Kelas</th>
                  <th style="text-align:right">Aksi</th>
                </tr>
              </thead>
              <tbody id="tabelDaftarAnggota">
                <tr><td colspan="5" style="text-align:center;color:var(--gray)">Memuat data...</td></tr>
              </tbody>
            </table>
          </div>
        </div>


        <!-- Info -->
        <div class="section-card fade-up-2">
          <div class="section-head">
            <div><h3>Panduan Tambah Anggota</h3><p>Informasi penting sebelum mendaftarkan akun</p></div>
          </div>
          <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px">
            <div style="padding:16px; background:var(--cream); border-radius:10px; border:1px solid #e8e4db">
              <div style="font-size:24px; margin-bottom:8px"></div>
              <strong style="font-size:13px; color:var(--navy); display:block; margin-bottom:4px">Akun Guru</strong>
              <p style="font-size:12px; color:var(--gray); line-height:1.6">Guru dapat mengakses koleksi buku dan membaca PDF. Akun guru dibuat oleh administrator.</p>
            </div>
            <div style="padding:16px; background:var(--cream); border-radius:10px; border:1px solid #e8e4db">
              <div style="font-size:24px; margin-bottom:8px"></div>
              <strong style="font-size:13px; color:var(--navy); display:block; margin-bottom:4px">Akun Siswa</strong>
              <p style="font-size:12px; color:var(--gray); line-height:1.6">Siswa dapat menelusuri dan membaca koleksi buku digital yang tersedia di perpustakaan.</p>
            </div>
            <div style="padding:16px; background:var(--cream); border-radius:10px; border:1px solid #e8e4db">
              <div style="font-size:24px; margin-bottom:8px"></div>
              <strong style="font-size:13px; color:var(--navy); display:block; margin-bottom:4px">Keamanan</strong>
              <p style="font-size:12px; color:var(--gray); line-height:1.6">Password akan dienkripsi secara otomatis. Gunakan kombinasi huruf dan angka yang kuat.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- ========== SUB-PAGE: KUNJUNGAN ========== -->
      <div class="admin-subpage" id="sp-kunjungan">
        <div class="page-hero">
          <div class="hero-eyebrow">Sistem</div>
          <h2>Log Kunjungan Harian</h2>
          <p>Melihat daftar pengguna yang baru saja login ke dalam sistem perpustakaan.</p>
        </div>
        <div class="section-card fade-up">
          <div class="section-head">
            <div><h3>Log Kunjungan Harian</h3><p>Daftar pengguna yang masuk ke sistem</p></div>
          </div>
          <div class="tbl-scroll">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Waktu Kunjung</th>
                  <th>Username</th>
                  <th>Peran</th>
                  <th>Bidang / Kelas</th>
                </tr>
              </thead>
              <tbody id="tabelLogKunjungan">
                <tr><td colspan="4" style="text-align:center;color:var(--gray);padding:24px">Memuat data...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <!-- ========== SUB-PAGE: STATISTIK ========== -->
      <div class="admin-subpage" id="sp-denda">
        <div class="section-hero" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
          <div>
            <h2 style="font-family:'Playfair Display',serif;font-size:22px;color:var(--navy)">Manajemen Denda</h2>
            <div style="font-size:13px;color:var(--gray);display:flex;align-items:center;gap:8px;margin-top:4px">
              <span>Denda keterlambatan pengembalian buku (<span id="labelTarifDenda" style="font-weight:700;color:#0284c7">Rp 1.000/hari</span>)</span>
              <button type="button" class="btn btn-outline btn-xs" onclick="bukaModalAturTarifDenda()" style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700;border-radius:6px;font-size:11px;cursor:pointer" title="Ubah tarif denda per hari">
                <span>✏️</span> Edit Denda
              </button>
            </div>
          </div>
        </div>
        <div style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap">
          <div class="stat-card" style="flex:1;min-width:140px">
            <div class="stat-label">Total Denda Belum Lunas</div>
            <div class="stat-num" id="totalDendaBelumLunas" style="color:var(--danger)">Rp 0</div>
          </div>
          <div class="stat-card" style="flex:1;min-width:140px">
            <div class="stat-label">Jumlah Kasus Denda</div>
            <div class="stat-num" id="jumlahKasusDenda">0</div>
          </div>
        </div>
        <div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap">
          <button class="btn btn-sm denda-filter-btn active" onclick="filterDenda('semua')" style="font-size:12px">Semua</button>
          <button class="btn btn-sm denda-filter-btn" onclick="filterDenda('belum_lunas')" style="font-size:12px;background:var(--danger);color:#fff">Belum Lunas</button>
          <button class="btn btn-sm denda-filter-btn" onclick="filterDenda('lunas')" style="font-size:12px;background:var(--success);color:#fff">Lunas</button>
          <a href="export_laporan.php?tipe=denda" class="btn btn-sm" style="font-size:12px;background:#6366f1;color:#fff;text-decoration:none" target="_blank">Export CSV</a>
        </div>
        <div class="section-card" style="overflow-x:auto">
          <table class="data-table">
            <thead><tr>
              <th>#</th><th>Nama</th><th>Buku</th><th>Tgl Pinjam</th>
              <th>Batas Kembali</th><th>Denda</th><th>Status</th><th>Aksi</th>
            </tr></thead>
            <tbody id="tabelDenda"></tbody>
          </table>
        </div>
      </div>

      <div class="admin-subpage" id="sp-statistik">
        <div class="page-hero">
          <div class="hero-eyebrow">Laporan</div>
          <h2>Statistik & Grafik</h2>
          <p>Analisis data pembacaan koleksi perpustakaan digital.</p>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px" class="chart-stat-grid">
          <div class="section-card">
            <div class="section-head">
              <div><h3>Grafik Pembacaan</h3><p>Popularitas buku koleksi</p></div>
            </div>
            <div class="chart-wrap"><canvas id="chartBuku"></canvas></div>
          </div>
          <div class="section-card">
            <div class="section-head">
              <div><h3>Statistik Koleksi</h3><p>Ringkasan data pembacaan</p></div>
            </div>
            <ul id="statistik" style="list-style:none;font-size:13px;color:var(--text)"></ul>
          </div>
        </div>

        <!-- Statistik lanjutan -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:16px">
          <div class="section-card">
            <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:12px">5 Buku Paling Dipinjam</h4>
            <ul id="bukuPopuler" style="list-style:none;font-size:12px;color:var(--text);display:flex;flex-direction:column;gap:6px"></ul>
          </div>
          <div class="section-card">
            <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:12px">5 Buku Paling Dibaca</h4>
            <ul id="bukuDibaca" style="list-style:none;font-size:12px;color:var(--text);display:flex;flex-direction:column;gap:6px"></ul>
          </div>
          <div class="section-card" style="grid-column:1/-1">
            <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:12px">Jurusan Paling Aktif Meminjam</h4>
            <ul id="jurusanAktif" style="list-style:none;font-size:12px;color:var(--text);display:flex;flex-direction:column;gap:6px"></ul>
          </div>
          <div class="section-card" style="grid-column:1/-1">
            <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:12px">Tren Kunjungan 7 Hari Terakhir</h4>
            <div class="chart-wrap" style="height:140px"><canvas id="chartTren"></canvas></div>
          </div>
        </div>

        <!-- Export Laporan -->
        <div class="section-card" style="margin-top:16px">
          <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:12px">Export Laporan CSV</h4>
          <div style="display:flex;gap:10px;flex-wrap:wrap">
            <div style="display:flex;flex-direction:column;gap:6px">
              <label style="font-size:11px;color:var(--gray)">Bulan</label>
              <select id="exportBulan" style="padding:6px 10px;border:1.5px solid #e2ddd5;border-radius:8px;font-size:13px">
                <option value="1">Januari</option><option value="2">Februari</option><option value="3">Maret</option>
                <option value="4">April</option><option value="5">Mei</option><option value="6">Juni</option>
                <option value="7">Juli</option><option value="8">Agustus</option><option value="9">September</option>
                <option value="10">Oktober</option><option value="11">November</option><option value="12">Desember</option>
              </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:6px">
              <label style="font-size:11px;color:var(--gray)">Tahun</label>
              <input type="number" id="exportTahun" value="2026" min="2020" max="2099" style="padding:6px 10px;border:1.5px solid #e2ddd5;border-radius:8px;font-size:13px;width:80px">
            </div>
            <div style="display:flex;flex-direction:column;gap:6px;justify-content:flex-end">
              <label style="font-size:11px;color:transparent">x</label>
              <div style="display:flex;gap:8px">
                <a id="btnExportPeminjaman" href="#" onclick="doExport('peminjaman')" class="btn btn-sm" style="background:var(--gold);color:var(--navy);text-decoration:none;font-size:12px">Peminjaman</a>
                <a id="btnExportKunjungan" href="#" onclick="doExport('kunjungan')" class="btn btn-sm" style="background:#6366f1;color:#fff;text-decoration:none;font-size:12px">Kunjungan</a>
                <a id="btnExportDenda" href="#" onclick="doExport('denda')" class="btn btn-sm" style="background:var(--danger);color:#fff;text-decoration:none;font-size:12px">Denda</a>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- ========== SUB-PAGE: LAPORAN BULANAN ========== -->
      <div class="admin-subpage" id="sp-laporan-bulanan">
        <div class="page-hero">
          <div class="hero-eyebrow">Laporan Perpustakaan</div>
          <h2>Laporan Bulanan</h2>
          <p>Statistik kunjungan anggota, peminjaman buku, dan tren aktivitas perpustakaan digital.</p>
          <div id="lbJudulBulan" style="margin-top:8px;font-size:13px;font-weight:700;color:#0284c7"></div>
        </div>

        <!-- Filter Bar -->
        <div class="section-card no-print" style="margin-bottom:22px;padding:16px 22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;border:1.5px solid #e0f2fe;background:#ffffff">
          <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:8px">
              <label style="font-size:12px;font-weight:700;color:#0f172a;text-transform:uppercase;letter-spacing:0.5px">Bulan</label>
              <select id="lbSelBulan" style="padding:8px 14px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:13px;outline:none;background:#fff;color:#0f172a;font-weight:600">
                <option value="1">Januari</option><option value="2">Februari</option>
                <option value="3">Maret</option><option value="4">April</option>
                <option value="5">Mei</option><option value="6">Juni</option>
                <option value="7">Juli</option><option value="8">Agustus</option>
                <option value="9">September</option><option value="10">Oktober</option>
                <option value="11">November</option><option value="12">Desember</option>
              </select>
            </div>
            <div style="display:flex;align-items:center;gap:8px">
              <label style="font-size:12px;font-weight:700;color:#0f172a;text-transform:uppercase;letter-spacing:0.5px">Tahun</label>
              <select id="lbSelTahun" style="padding:8px 14px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:13px;outline:none;background:#fff;color:#0f172a;font-weight:600"></select>
            </div>
            <button class="btn btn-primary" onclick="muatLaporanBulanan()" style="padding:8px 18px;font-size:13px;font-weight:700;background:#0284c7;border-color:#0284c7;color:#fff;display:inline-flex;align-items:center;gap:6px">
              Tampilkan Laporan
            </button>
          </div>
          <div style="display:flex;gap:8px">
            <button class="btn btn-outline" onclick="cetakLaporanBulanan()" style="padding:8px 16px;border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700;font-size:13px;display:inline-flex;align-items:center;gap:6px">
              Cetak Laporan
            </button>
          </div>
        </div>

        <!-- STAT CARDS (Biru laut dominan putih) -->
        <div class="stats-grid" id="lbStatGrid" style="margin-bottom:24px">
          <div class="stat-card" style="border-top:3px solid #0284c7">
            <div class="stat-num" id="lb_s1" style="color:#0284c7;font-size:28px;font-weight:800">—</div>
            <div class="stat-label">Total Peminjaman</div>
          </div>
          <div class="stat-card" style="border-top:3px solid #10b981">
            <div class="stat-num" id="lb_s2" style="color:#10b981;font-size:28px;font-weight:800">—</div>
            <div class="stat-label">Dikembalikan</div>
          </div>
          <div class="stat-card" style="border-top:3px solid #ef4444">
            <div class="stat-num" id="lb_s3" style="color:#ef4444;font-size:28px;font-weight:800">—</div>
            <div class="stat-label">Terlambat</div>
          </div>
          <div class="stat-card" style="border-top:3px solid #0284c7">
            <div class="stat-num" id="lb_s4" style="color:#0284c7;font-size:28px;font-weight:800">—</div>
            <div class="stat-label">Anggota Aktif</div>
          </div>
          <div class="stat-card" style="border-top:3px solid #0ea5e9">
            <div class="stat-num" id="lb_s5" style="font-size:15px;color:#0f172a;font-weight:700;padding-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">—</div>
            <div class="stat-label">Peminjam Terbanyak</div>
          </div>
          <div class="stat-card" style="border-top:3px solid #38bdf8">
            <div class="stat-num" id="lb_s6" style="font-size:14px;color:#0f172a;font-weight:700;line-height:1.3;padding-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">—</div>
            <div class="stat-label">Buku Terpopuler</div>
          </div>
        </div>

        <!-- CHARTS GRID -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px" class="chart-stat-grid">
          <!-- Grafik 1a: Kunjungan Siswa per Jurusan -->
          <div class="section-card">
            <div class="section-head" style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f1f5f9">
              <div>
                <h3 style="color:#0f172a;font-size:16px;font-weight:800">Kunjungan Siswa per Jurusan</h3>
                <p style="color:#64748b;font-size:12px">Anggota siswa paling banyak berkunjung · bulan ini</p>
              </div>
            </div>
            <div class="chart-wrap" id="lbWrapSiswa" style="height:280px;position:relative">
              <div class="state-box" style="display:flex;align-items:center;justify-content:center;height:100%;color:#64748b;font-size:13px">Memuat data...</div>
            </div>
            <div id="lbLegendSiswa" style="display:flex;flex-direction:column;gap:8px;margin-top:14px"></div>
          </div>

          <!-- Grafik 1b: Kunjungan Guru -->
          <div class="section-card">
            <div class="section-head" style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f1f5f9">
              <div>
                <h3 style="color:#0f172a;font-size:16px;font-weight:800">Kunjungan Guru</h3>
                <p style="color:#64748b;font-size:12px">Anggota guru paling banyak berkunjung · bulan ini</p>
              </div>
            </div>
            <div class="chart-wrap" id="lbWrapGuru" style="height:280px;position:relative">
              <div class="state-box" style="display:flex;align-items:center;justify-content:center;height:100%;color:#64748b;font-size:13px">Memuat data...</div>
            </div>
            <div id="lbLegendGuru" style="display:flex;flex-direction:column;gap:8px;margin-top:14px"></div>
          </div>

          <!-- Grafik 2: Kategori Buku Dipinjam (Doughnut) -->
          <div class="section-card">
            <div class="section-head" style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f1f5f9">
              <div>
                <h3 style="color:#0f172a;font-size:16px;font-weight:800">Kategori Buku Paling Banyak Dipinjam</h3>
                <p style="color:#64748b;font-size:12px">Distribusi peminjaman per kategori · bulan ini</p>
              </div>
            </div>
            <div class="chart-wrap" id="lbWrapKategori" style="height:280px;position:relative">
              <div class="state-box" style="display:flex;align-items:center;justify-content:center;height:100%;color:#64748b;font-size:13px">Memuat data...</div>
            </div>
            <div id="lbLegendKategori" style="display:flex;flex-direction:column;gap:8px;margin-top:14px"></div>
          </div>

          <!-- Grafik 3: Tren Harian (Line) -->
          <div class="section-card">
            <div class="section-head" style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f1f5f9">
              <div>
                <h3 style="color:#0f172a;font-size:16px;font-weight:800">Tren Peminjaman Harian</h3>
                <p style="color:#64748b;font-size:12px">Jumlah peminjaman per hari dalam bulan ini</p>
              </div>
            </div>
            <div class="chart-wrap" id="lbWrapTren" style="height:280px;position:relative">
              <div class="state-box" style="display:flex;align-items:center;justify-content:center;height:100%;color:#64748b;font-size:13px">Memuat data...</div>
            </div>
          </div>
        </div>
      </div>

      <!-- ========== SUB-PAGE: RIWAYAT ========== -->
      <div class="admin-subpage" id="sp-riwayat">
        <div class="page-hero">
          <div class="hero-eyebrow">Laporan</div>
          <h2>Riwayat Bacaan</h2>
          <p>Aktivitas membaca semua pengguna sistem perpustakaan.</p>
        </div>
        <div class="section-card no-print">
          <div class="section-head">
            <div><h3>Riwayat Aktivitas</h3><p>Log aktivitas membaca pengguna</p></div>
          </div>
          <div style="margin-bottom:14px">
            <button class="btn btn-danger btn-sm" onclick="hapusRiwayat()">Hapus Semua Riwayat</button>
          </div>
          <ul id="riwayat" class="history-list"></ul>
        </div>
      </div>

      <!-- ========== SUB-PAGE: PEMINJAMAN (ADMIN) ========== -->
      <div class="admin-subpage" id="sp-peminjaman">
        <div class="page-hero">
          <div class="hero-eyebrow">Kelola Peminjaman</div>
          <h2>Data Peminjaman Buku</h2>
          <p>Pantau seluruh aktivitas peminjaman dan pengembalian buku perpustakaan.</p>
        </div>

        <!-- Ringkasan cepat -->
        <div class="stats-grid fade-up-2" style="grid-template-columns:repeat(3,1fr);max-width:600px;margin-bottom:20px">
          <div class="stat-card" style="cursor:pointer" onclick="filterPeminjamanAdmin('semua')">
            <div class="stat-num" id="pinjamTotalAdmin" style="font-size:24px">0</div>
            <div class="stat-label">Total</div>
          </div>
          <div class="stat-card" style="cursor:pointer" onclick="filterPeminjamanAdmin('dipinjam')">
            <div class="stat-num" id="pinjamAktifAdmin" style="font-size:24px;color:var(--gold)">0</div>
            <div class="stat-label">Dipinjam</div>
          </div>
          <div class="stat-card" style="cursor:pointer" onclick="filterPeminjamanAdmin('terlambat')">
            <div class="stat-num" id="pinjamTerlambatAdmin" style="font-size:24px;color:var(--danger)">0</div>
            <div class="stat-label">Terlambat</div>
          </div>
        </div>

        <div class="section-card">
          <div class="section-head">
            <div><h3>Daftar Peminjaman</h3><p>Semua transaksi peminjaman buku</p></div>
          </div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px" class="no-print">
            <button class="btn btn-outline btn-sm pinjam-filter-btn active" onclick="filterPeminjamanAdmin('semua')">Semua</button>
            <button class="btn btn-outline btn-sm pinjam-filter-btn" onclick="filterPeminjamanAdmin('dipinjam')" style="border-color:var(--gold);color:var(--gold)">Dipinjam</button>
            <button class="btn btn-outline btn-sm pinjam-filter-btn" onclick="filterPeminjamanAdmin('terlambat')" style="border-color:var(--danger);color:var(--danger)">Terlambat</button>
            <button class="btn btn-outline btn-sm pinjam-filter-btn" onclick="filterPeminjamanAdmin('dikembalikan')" style="border-color:var(--success);color:var(--success)">Dikembalikan</button>
            <div class="search-wrap no-print" style="margin-left:auto">
              <input type="text" id="searchPeminjaman" placeholder="Cari nama / judul..." oninput="renderTabelPeminjaman()">
            </div>
          </div>
          <div class="tbl-scroll">
            <table class="data-table">
              <thead>
                <tr>
                  <th>No</th><th>Peminjam</th><th>Peran</th><th>Judul Buku</th>
                  <th>Tgl Pinjam</th><th>Batas Kembali</th><th>Status</th><th class="no-print">Aksi</th>
                </tr>
              </thead>
              <tbody id="tabelPeminjaman"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ========== SUB-PAGE: TENTANG ========== -->
      <div class="admin-subpage" id="sp-tentang">
        <div class="page-hero" style="text-align:center">
          <img src="assets/logo.png" height="100px">
          <div class="hero-eyebrow">Tentang Sistem</div>
          <h2>Perpustakaan Digital</h2>
          <p>SMKN 1 Ketapang — Kalimantan Barat</p>
          <span class="hero-badge">Sistem Informasi Perpustakaan Terpadu</span>
        </div>

        <div class="about-grid">
          <div class="about-item">
            <h4>Tentang Perpustakaan</h4>
            <p>Perpustakaan Digital SMKN 1 Ketapang hadir untuk memudahkan siswa dan guru dalam mengakses koleksi buku secara digital kapan saja dan di mana saja tanpa batas.</p>
          </div>
          <div class="about-item">
            <h4>Jam Operasional</h4>
            <p>Senin – Kamis: 07.00 – 15.45 WITA<br>Jumat: 07.00 – 11.00 WITA<br>Sabtu & Minggu: Tutup</p>
          </div>
          <div class="about-item">
            <h4>Kontak Kami</h4>
            <p>Jl. Wolter Monginsidi No.40, Baru, Kec. Benua Kayong, Kabupaten Ketapang, Kalimantan Barat<br><br> (0534) 31380</p>
          </div>
          <div class="about-item">
            <h4>Fitur Sistem</h4>
            <ul>
              <li>Akses buku PDF digital</li>
              <li>Manajemen koleksi buku</li>
              <li>Statistik pembacaan real-time</li>
              <li>Multi-role: Admin, Guru, Siswa</li>
              <li>Pencarian & filter kategori</li>
            </ul>
          </div>
        </div>
      </div>

      <div class="page-footer">© 2026 Perpustakaan Digital SMKN 1 Ketapang · Sistem Informasi Terpadu</div>
    </div><!-- /admin-content -->
  </main><!-- /admin-main -->
</div><!-- /adminLayout -->

<!-- ============================================================
     GURU PAGE
     ============================================================ -->
<section id="guruPage" class="page">
  <div class="page-content">
    <div class="page-hero fade-up">
      <div class="hero-eyebrow">Guru</div>
      <h2>Koleksi Buku Digital</h2>
      <p>Selamat datang, <strong id="sapaGuru" style="color:#0284c7;font-weight:700"></strong>. Temukan dan baca buku pilihan Anda.</p>
      <span class="hero-badge"><span id="tanggalGuru"></span></span>
    </div>
    <div class="profile-banner fade-up-2">
      <div style="position:relative;flex-shrink:0">
        <div class="profile-avatar" id="avatarGuru" style="font-size:28px;font-weight:700;color:#0284c7;overflow:hidden">G</div>
        <button onclick="bukaModalFoto()" style="position:absolute;bottom:0;right:-4px;background:#0284c7;color:#fff;border:none;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 5px rgba(2,132,199,.3)" title="Ganti Foto Profil">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
        </button>
      </div>
      <div class="profile-info">
        <div class="profile-name" id="profilNamaGuru">—</div>
        <div class="profile-role-tag">Guru</div>
        <div class="profile-school">SMKN 1 Ketapang — Kalimantan Barat</div>
        <button class="btn btn-outline btn-sm" onclick="lihatKartuAnggota()" style="margin-top:8px; padding:4px 12px; font-size:12px; border-radius:12px; color: #0284c7; border-color: #bae6fd; background: #f0f9ff"> Lihat Kartu Anggota</button>
      </div>
    </div>
    <div class="stats-grid fade-up-3">
      <div class="stat-card">
        <div class="stat-num" id="totalBukuGuru">0</div>
        <div class="stat-label">Total Koleksi</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" id="bukuDibacaGuru">0</div>
        <div class="stat-label">Sesi Baca Saya</div>
      </div>
      <div class="stat-card" style="cursor:pointer" onclick="document.getElementById('tabelPeminjamanGuru').scrollIntoView({behavior:'smooth'})">
        <div class="stat-num" id="pinjamAktifGuru" style="color:var(--gold)">0</div>
        <div class="stat-label">Sedang Dipinjam</div>
      </div>
      <div class="stat-card" style="cursor:pointer" onclick="document.getElementById('tabelPeminjamanGuru').scrollIntoView({behavior:'smooth'})">
        <div class="stat-num" id="terlambatGuru" style="color:var(--danger)">0</div>
        <div class="stat-label">Terlambat</div>
      </div>
    </div>
    <div class="section-card fade-up">
      <div class="section-head">
        <div><h3>Daftar Buku</h3><p>Filter dan cari koleksi perpustakaan</p></div>
      </div>
      <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:16px">
        <div class="search-wrap">
          <input type="text" id="searchGuru" placeholder="Cari judul atau penulis..." oninput="filterBuku('listBukuGuru',this.value)">
        </div>
        <div class="chip-group" id="filterKategoriGuru"></div>
      </div>
      <div class="book-grid" id="listBukuGuru"></div>
    </div>

    <!-- Peminjaman Saya (Guru) -->
    <div class="section-card fade-up" style="margin-top:0">
      <div class="section-head">
        <div><h3>Peminjaman Saya</h3><p>Buku yang sedang atau pernah dipinjam</p></div>
      </div>
      <div class="tbl-scroll">
        <table class="data-table">
          <thead>
            <tr><th>Judul Buku</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Status</th><th>Aksi</th></tr>
          </thead>
          <tbody id="tabelPeminjamanGuru"></tbody>
        </table>
      </div>
    </div>

    <!-- Riwayat Bacaan Saya (Guru) -->
    <div class="section-card fade-up">
      <div class="section-head" style="display:flex; justify-content:space-between; align-items:center">
        <div><h3>Riwayat Bacaan Saya</h3><p>Daftar buku yang pernah Anda baca</p></div>
        <button class="btn btn-danger btn-xs" onclick="hapusRiwayat()">Hapus Semua</button>
      </div>
      <ul id="riwayatGuru" class="history-list"></ul>

      <!-- TAB FAVORIT GURU -->
      <div class="section-hero" style="margin:28px 0 14px">
        <h3 style="font-size:16px;color:var(--navy);font-family:'Playfair Display',serif">Buku Favorit Saya</h3>
        <p style="font-size:12px;color:var(--gray)">Koleksi buku yang kamu simpan</p>
      </div>
      <div class="book-grid" id="listFavoritGuru"></div>
    </div>

    <div class="page-footer">© 2026 Perpustakaan Digital SMKN 1 Ketapang · Sistem Informasi Terpadu</div>
  </div>
</section>

<!-- ============================================================
     SISWA PAGE
     ============================================================ -->
<section id="siswaPage" class="page">
  <div class="page-content">
    <div class="page-hero fade-up">
      <div class="hero-eyebrow">Siswa</div>
      <h2>Ruang Baca Digital</h2>
      <p>Halo, <strong id="sapaSiswa" style="color:#0284c7;font-weight:700"></strong>! Ayo mulai membaca dan tingkatkan ilmu hari ini.</p>
      <span class="hero-badge"><span id="tanggalSiswa"></span></span>
    </div>
    <div class="profile-banner fade-up-2">
      <div style="position:relative;flex-shrink:0">
        <div class="profile-avatar" id="avatarSiswa" style="font-size:28px;font-weight:700;color:#0284c7;overflow:hidden">S</div>
        <button onclick="bukaModalFoto()" style="position:absolute;bottom:0;right:-4px;background:#0284c7;color:#fff;border:none;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 5px rgba(2,132,199,.3)" title="Ganti Foto Profil">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
        </button>
      </div>
      <div class="profile-info">
        <div class="profile-name" id="profilNamaSiswa">—</div>
        <div class="profile-role-tag">Siswa</div>
        <div class="profile-school">SMKN 1 Ketapang — Kalimantan Barat</div>
        <button class="btn btn-outline btn-sm" onclick="lihatKartuAnggota()" style="margin-top:8px; padding:4px 12px; font-size:12px; border-radius:12px; color: #0284c7; border-color: #bae6fd; background: #f0f9ff"> Lihat Kartu Anggota</button>
      </div>
    </div>
    <div class="stats-grid fade-up-3">
      <div class="stat-card">
        <div class="stat-num" id="totalBukuSiswa">0</div>
        <div class="stat-label">Total Koleksi</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" id="bukuDibacaSiswa">0</div>
        <div class="stat-label">Sesi Baca Saya</div>
      </div>
      <div class="stat-card" style="cursor:pointer" onclick="document.getElementById('tabelPeminjamanSiswa').scrollIntoView({behavior:'smooth'})">
        <div class="stat-num" id="pinjamAktifSiswa" style="color:var(--gold)">0</div>
        <div class="stat-label">Sedang Dipinjam</div>
      </div>
      <div class="stat-card" style="cursor:pointer" onclick="document.getElementById('tabelPeminjamanSiswa').scrollIntoView({behavior:'smooth'})">
        <div class="stat-num" id="terlambatSiswa" style="color:var(--danger)">0</div>
        <div class="stat-label">Terlambat</div>
      </div>
    </div>
    
    <div id="siswaBukuBaruNotif" style="display:none; background: linear-gradient(135deg, #d1fae5, #ecfdf5); border: 1.5px solid #10b981; border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; font-size: 13px; color: #047857; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.1);">
      <div style="flex: 1;">
        <strong style="display:block; margin-bottom: 2px;">Buku Baru Ditambahkan!</strong>
        <span>Ada koleksi buku baru minggu ini. Yuk, jadi yang pertama membacanya!</span>
      </div>
      <button onclick="document.getElementById('siswaBukuBaruNotif').style.display='none'" style="background:none; border:none; color:#047857; cursor:pointer; font-size:16px; padding: 4px;">✕</button>
    </div>

    <div class="section-card fade-up" id="siswaBukuOfTheWeekSection" style="display:none; background: #ffffff; border: 1.5px solid #bae6fd;">
      <div class="section-head" style="border-bottom: 1px solid #f1f5f9;">
        <div><h3 style="color: var(--navy);">Buku of the Week</h3><p style="color: var(--gray);">Buku terpopuler pilihan minggu ini</p></div>
      </div>
      <div class="book-grid" id="siswaBukuOfTheWeek" style="grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));"></div>
    </div>

    <div class="section-card fade-up">
      <div class="section-head">
        <div><h3>Daftar Buku</h3><p>Temukan buku favoritmu</p></div>
      </div>
      <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:16px">
        <div class="search-wrap">
          <input type="text" id="searchSiswa" placeholder="Cari judul atau penulis..." oninput="filterBuku('listBukuSiswa',this.value)">
        </div>
        <div class="chip-group" id="filterKategoriSiswa"></div>
      </div>
      <div class="book-grid" id="listBukuSiswa"></div>
    </div>

    <!-- Peminjaman Saya (Siswa) -->
    <div class="section-card fade-up" style="margin-top:0">
      <div class="section-head">
        <div><h3>Peminjaman Saya</h3><p>Buku yang sedang atau pernah dipinjam</p></div>
      </div>
      <div class="tbl-scroll">
        <table class="data-table">
          <thead>
            <tr><th>Judul Buku</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Status</th><th>Aksi</th></tr>
          </thead>
          <tbody id="tabelPeminjamanSiswa"></tbody>
        </table>
      </div>
    </div>

    <!-- Riwayat Bacaan Saya (Siswa) -->
    <div class="section-card fade-up">
      <div class="section-head" style="display:flex; justify-content:space-between; align-items:center">
        <div><h3>Riwayat Bacaan Saya</h3><p>Daftar buku yang pernah kamu baca</p></div>
        <button class="btn btn-danger btn-xs" onclick="hapusRiwayat()">Hapus Semua</button>
      </div>
      <ul id="riwayatSiswa" class="history-list"></ul>

      <!-- TAB FAVORIT SISWA -->
      <div class="section-hero" style="margin:28px 0 14px">
        <h3 style="font-size:16px;color:var(--navy);font-family:'Playfair Display',serif">Buku Favorit Saya</h3>
        <p style="font-size:12px;color:var(--gray)">Koleksi buku yang kamu simpan</p>
      </div>
      <div class="book-grid" id="listFavoritSiswa"></div>
    </div>

    <div class="page-footer">© 2026 Perpustakaan Digital SMKN 1 Ketapang · Sistem Informasi Terpadu</div>
  </div>
</section>

<!-- ============================================================
     ABOUT PAGE (Guru & Siswa)
     ============================================================ -->
<section id="aboutPage" class="page">
  <div class="page-content">
    <div class="page-hero fade-up" style="text-align:center">
      
      <div class="hero-eyebrow">Tentang Sistem</div>
      <h2>Perpustakaan Digital</h2>
      <p>SMKN 1 Ketapang — Kalimantan Barat</p>
      <span class="hero-badge">Sistem Informasi Perpustakaan Terpadu </span>
    </div>
    <div class="about-grid">
      <div class="about-item"><h4>Tentang Perpustakaan</h4><p>Perpustakaan Digital SMKN 1 Ketapang hadir untuk memudahkan siswa dan guru dalam mengakses koleksi buku secara digital kapan saja dan di mana saja.</p></div>
      <div class="about-item"><h4>Jam Operasional</h4><p>Senin – Kamis: 07.00 – 15.45 WITA<br>Jumat: 07.00 – 11.00 WITA<br>Sabtu & Minggu: Tutup</p></div>
      <div class="about-item"><h4>Kontak Kami</h4><p>Jl. Wolter Monginsidi No.40, Ketapang, Kalimantan Barat<br><br> (0534) 31380</p></div>
      <div class="about-item"><h4>Fitur Sistem</h4><ul><li>Akses buku PDF digital</li><li>Manajemen koleksi buku</li><li>Statistik pembacaan real-time</li><li>Multi-role: Admin, Guru, Siswa</li></ul></div>
    </div>
    <div style="text-align:center; margin-top:28px">
      <button class="btn btn-primary" onclick="kembaliDashboard()">← Kembali ke Dashboard</button>
    </div>
    <div class="page-footer">© 2026 Perpustakaan Digital SMKN 1 Ketapang · Sistem Informasi Terpadu</div>
  </div>
</section>

<!-- Modal Konfirmasi -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal-box">
    <div class="modal-icon" id="modalIcon"></div>
    <div class="modal-title" id="modalTitle">Konfirmasi</div>
    <div class="modal-body" id="modalBody">Apakah Anda yakin?</div>
    <div class="modal-actions">
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
      <button class="btn btn-danger" onclick="confirmModal()">Ya, Lanjutkan</button>
    </div>
  </div>
</div>

<!-- Modal Kelola Stok (Admin) -->
<div class="modal-overlay" id="modalStok" style="z-index:10001">
  <div class="modal-box" style="max-width:420px;width:94%">
    <div class="modal-title" id="stokModalJudul">Kelola Stok</div>
    <div style="font-size:13px;color:var(--gray);margin-bottom:16px" id="stokModalInfo">Stok saat ini: <strong id="stokSaatIni">—</strong></div>
    <input type="hidden" id="stokBukuId">
    <div style="display:grid;gap:12px;margin-bottom:20px">
      <div class="field-group" style="margin-bottom:0">
        <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600">Mode</label>
        <select id="stokMode" style="width:100%;padding:10px 12px;border:1.5px solid #e2ddd5;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);background:white;outline:none">
          <option value="tambah">Tambah Stok</option>
          <option value="set">Set Stok (ganti jumlah)</option>
        </select>
      </div>
      <div class="field-group" style="margin-bottom:0">
        <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600" id="stokJumlahLabel">Jumlah Tambahan</label>
        <input type="number" id="stokJumlah" min="0" value="1" style="width:100%;padding:10px 12px;border:1.5px solid #e2ddd5;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);outline:none">
      </div>
    </div>
    <div class="modal-actions">
      <button class="btn btn-outline" onclick="tutupModalStok()">Batal</button>
      <button class="btn btn-gold" onclick="simpanStok()">Simpan Stok</button>
    </div>
  </div>
</div>

<!-- Modal Ganti Password Siswa (Login Pertama Kali) -->
<div class="modal-overlay" id="modalGantiPassword" style="z-index:10006">
  <div class="modal-box" style="max-width:440px;width:92%;text-align:left;position:relative">
    <div style="text-align:center;margin-bottom:18px">
      <div style="width:60px;height:60px;margin:0 auto 12px;background:rgba(212,160,23,0.15);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px">
        🔐
      </div>
      <div class="modal-title" style="margin-bottom:6px;font-size:18px">Amankan Akun Anda</div>
      <p style="font-size:13px;color:var(--gray);line-height:1.5;margin:0">
        Ini adalah login pertama Anda. Demi keamanan akun perpustakaan Anda, silakan buat password baru (minimal 8 karakter).
      </p>
    </div>

    <div id="gpAlert" style="display:none;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:14px;line-height:1.4"></div>

    <form id="formGantiPassword" onsubmit="event.preventDefault(); submitGantiPassword();" style="display:grid;gap:12px">
      <div class="field-group" style="margin-bottom:0">
        <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600;display:block;margin-bottom:6px">
          Password Baru <span style="color:var(--danger)">*</span>
        </label>
        <div style="position:relative">
          <input type="password" id="gpNewPass" required minlength="8" placeholder="Minimal 8 karakter"
                 style="width:100%;padding:10px 40px 10px 12px;border:1.5px solid #e2ddd5;border-radius:9px;font-size:14px;outline:none;box-sizing:border-box"
                 oninput="cekKekuatanPassword()">
          <button type="button" onclick="togglePassField('gpNewPass', this)" 
                  style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:15px;padding:2px;line-height:1"
                  title="Tampilkan / Sembunyikan Password">
            👁️
          </button>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:5px;font-size:11px">
          <span id="gpStrengthText" style="color:var(--gray)">Panjang: <strong id="gpCharCount">0</strong> / min. 8 karakter</span>
          <span id="gpStrengthStatus" style="font-weight:600"></span>
        </div>
        <div style="height:4px;background:#e2ddd5;border-radius:2px;margin-top:4px;overflow:hidden">
          <div id="gpStrengthBar" style="height:100%;width:0;background:#e74c3c;transition:width 0.3s, background 0.3s"></div>
        </div>
      </div>

      <div class="field-group" style="margin-bottom:0">
        <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600;display:block;margin-bottom:6px">
          Konfirmasi Password Baru <span style="color:var(--danger)">*</span>
        </label>
        <div style="position:relative">
          <input type="password" id="gpConfirmPass" required minlength="8" placeholder="Ulangi password baru"
                 style="width:100%;padding:10px 40px 10px 12px;border:1.5px solid #e2ddd5;border-radius:9px;font-size:14px;outline:none;box-sizing:border-box"
                 oninput="cekKesesuaianPassword()">
          <button type="button" onclick="togglePassField('gpConfirmPass', this)" 
                  style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:15px;padding:2px;line-height:1"
                  title="Tampilkan / Sembunyikan Password">
            👁️
          </button>
        </div>
        <div id="gpMatchText" style="font-size:11px;color:var(--gray);margin-top:4px;display:none"></div>
      </div>

      <div class="modal-actions" style="margin-top:10px;display:flex;gap:10px">
        <button type="button" class="btn btn-outline" style="flex:1" onclick="tutupModalGantiPassword()">Nanti Saja</button>
        <button type="submit" id="btnSubmitGP" class="btn btn-gold" style="flex:2">Simpan Password</button>
      </div>
    </form>
  </div>
</div>

<script>

/* =========================================================
   LOGIN ENHANCEMENTS
   ========================================================= */

/* --- Role Badge --- */
function updateRoleBadge(val) {
  const badge = document.getElementById('roleBadge');
  const text  = document.getElementById('roleBadgeText');
  if (!badge || !text) return;
  const labels = { admin: ' Administrator', guru: ' Guru', siswa: ' Siswa' };
  if (val && labels[val]) {
    text.textContent = labels[val];
    badge.classList.add('show');
  } else {
    badge.classList.remove('show');
  }
}

/* --- Show/Hide Password --- */
function togglePassword() {
  const inp  = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.innerHTML = `
      <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/>
      <path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/>
      <line x1="1" y1="1" x2="23" y2="23"/>`;
  } else {
    inp.type = 'password';
    icon.innerHTML = `
      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
      <circle cx="12" cy="12" r="3"/>`;
  }
}

/* --- Caps Lock Warning --- */
function cekCapsLock(e) {
  const warn = document.getElementById('capsWarn');
  if (e.getModifierState && warn) {
    warn.classList.toggle('show', e.getModifierState('CapsLock'));
  }
}

/* --- Real-time Clock --- */
(function initClock() {
  const HARI  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  function tick() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2,'0');
    const m = String(now.getMinutes()).padStart(2,'0');
    const s = String(now.getSeconds()).padStart(2,'0');
    const tEl = document.getElementById('clockTime');
    const dEl = document.getElementById('clockDate');
    if (tEl) tEl.textContent = `${h}:${m}:${s}`;
    if (dEl) dEl.textContent = `${HARI[now.getDay()]}, ${now.getDate()} ${BULAN[now.getMonth()]} ${now.getFullYear()}`;
  }
  tick();
  setInterval(tick, 1000);
})();

/* --- Floating Particles Canvas --- */
(function initParticles() {
  const canvas = document.getElementById('particlesCanvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  let W, H, particles;

  function resize() {
    W = canvas.width  = window.innerWidth;
    H = canvas.height = window.innerHeight;
  }

  function makeParticle() {
    return {
      x: Math.random() * W,
      y: Math.random() * H,
      r: Math.random() * 1.6 + 0.3,
      dx: (Math.random() - 0.5) * 0.35,
      dy: -Math.random() * 0.45 - 0.15,
      alpha: Math.random() * 0.45 + 0.08,
    };
  }

  function init() { resize(); particles = Array.from({length: 70}, makeParticle); }

  function draw() {
    ctx.clearRect(0, 0, W, H);
    particles.forEach(p => {
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(56,189,248,${p.alpha})`;
      ctx.fill();
      p.x += p.dx; p.y += p.dy;
      if (p.y < -4 || p.x < -4 || p.x > W + 4) {
        p.x = Math.random() * W; p.y = H + 4;
        p.alpha = Math.random() * 0.45 + 0.08;
      }
    });
    requestAnimationFrame(draw);
  }

  window.addEventListener('resize', resize);
  init(); draw();
})();

</script>
<script>
if ("serviceWorker" in navigator) {
  navigator.serviceWorker.register("service-worker.js").catch(function(){});
}
</script>
<script src="script.js?v=11"></script>

<!-- PATCH: Update PDF & Cover -->
<div class="modal-overlay" id="modalUpdatePDF" style="z-index:10002">
  <div class="modal-box" style="max-width:420px;width:94%">
    <div class="modal-title">Update File PDF</div>
    <div style="font-size:13px;color:var(--gray);margin-bottom:4px">Buku:</div>
    <div style="font-size:14px;font-weight:700;color:var(--navy);margin-bottom:16px" id="updfJudul"></div>
    <input type="hidden" id="updfBukuId">
    <div style="margin-bottom:16px">
      <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600;display:block;margin-bottom:8px">File PDF Baru</label>
      <input type="file" id="updfFile" accept=".pdf" style="width:100%;padding:8px;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px">
    </div>
    <div id="updfNotif" style="margin-bottom:12px"></div>
    <div class="modal-actions">
      <button class="btn btn-outline" onclick="tutupUpdatePDF()">Batal</button>
      <button class="btn btn-primary" id="btnSimpanPDF" onclick="simpanUpdatePDF()">Simpan</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modalUpdateCover" style="z-index:10002">
  <div class="modal-box" style="max-width:420px;width:94%">
    <div class="modal-title">Update Cover Buku</div>
    <div style="font-size:13px;color:var(--gray);margin-bottom:4px">Buku:</div>
    <div style="font-size:14px;font-weight:700;color:var(--navy);margin-bottom:16px" id="ucvrJudul"></div>
    <input type="hidden" id="ucvrBukuId">
    <div style="margin-bottom:8px">
      <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600;display:block;margin-bottom:8px">File Cover (JPG/PNG/WEBP)</label>
      <input type="file" id="ucvrFile" accept="image/*" style="width:100%;padding:8px;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px" onchange="(function(){var f=document.getElementById('ucvrFile').files[0];var p=document.getElementById('ucvrPreview');if(f){var r=new FileReader();r.onload=function(e){p.innerHTML='<img src='+e.target.result+' style=height:80px;border-radius:8px;margin-top:8px>';};r.readAsDataURL(f);}else{p.innerHTML='';}})()">
    </div>
    <div id="ucvrPreview" style="text-align:center;margin-bottom:12px"></div>
    <div id="ucvrNotif" style="margin-bottom:12px"></div>
    <div class="modal-actions">
      <button class="btn btn-outline" onclick="tutupUpdateCover()">Batal</button>
      <button class="btn" id="btnSimpanCover" style="background:#0284c7;color:#fff;border:none;border-radius:8px;padding:10px 22px;font-size:14px;font-weight:700;cursor:pointer" onclick="simpanUpdateCover()">Simpan</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modalUpdateProfil" style="z-index:10002">
  <div class="modal-box" style="max-width:420px;width:94%">
    <div class="modal-title">Ganti Foto Profil</div>
    <div style="margin-bottom:8px;margin-top:16px">
      <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600;display:block;margin-bottom:8px">Pilih Foto (JPG/PNG/WEBP)</label>
      <input type="file" id="uprofFile" accept="image/*" style="width:100%;padding:8px;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px" onchange="(function(){var f=document.getElementById('uprofFile').files[0];var p=document.getElementById('uprofPreview');if(f){var r=new FileReader();r.onload=function(e){p.innerHTML='<img src='+e.target.result+' style=height:80px;width:80px;border-radius:50%;object-fit:cover;margin-top:8px;border:3px solid #bae6fd>';};r.readAsDataURL(f);}else{p.innerHTML='';}})()">
    </div>
    <div id="uprofPreview" style="text-align:center;margin-bottom:12px"></div>
    <div id="uprofNotif" style="margin-bottom:12px"></div>
    <div class="modal-actions">
      <button class="btn btn-outline" onclick="document.getElementById('modalUpdateProfil').classList.remove('show')">Batal</button>
      <button class="btn btn-gold" id="btnSimpanProfil" onclick="simpanFotoProfil()">Simpan Foto</button>
    </div>
  </div>
</div>

<script>
// Override renderAdmin - tambah tombol PDF & Cover
function renderAdmin() {
  var tabel = document.getElementById("tabelBuku");
  var stat  = document.getElementById("statistik");
  if (!tabel) return;
  var kw = (document.getElementById("searchAdmin") ? document.getElementById("searchAdmin").value : "").toLowerCase().trim();
  var filtered = kw === "" ? buku : buku.filter(function(b){
    return b.judul.toLowerCase().indexOf(kw) !== -1 || b.penulis.toLowerCase().indexOf(kw) !== -1;
  });
  tabel.innerHTML = "";
  if (stat) stat.innerHTML = "";
  if (filtered.length === 0) {
    tabel.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:32px;color:var(--gray)">Tidak ada buku ditemukan.</td></tr>';
    return;
  }
  filtered.forEach(function(b, i) {
    var tgl   = b.created_at ? b.created_at.split(" ")[0] : "—";
    var jBaca = parseInt(b.jumlah_baca) || 0;
    var stok  = parseInt(b.stok) || 0;
    var stokPill = stok > 0
      ? "<span class='pill' style='background:#d1fae5;color:#065f46'>" + stok + " buku</span>"
      : "<span class='pill' style='background:#fee2e2;color:#991b1b'>Habis</span>";
    if (stat) stat.innerHTML += '<li style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--gray-lt);font-size:13px"><span>'+esc(b.judul)+'</span><span class="pill pill-gold">'+jBaca+'x</span></li>';
    var bid = b.id;
    var tr = document.createElement('tr');
    tr.innerHTML =
      "<td style='color:var(--gray);font-size:12px'>"+(i+1)+"</td>"+
      "<td><strong>"+esc(b.judul)+"</strong></td>"+
      "<td style='color:var(--gray)'>"+esc(b.penulis)+"</td>"+
      "<td><span class='pill pill-navy'>"+esc(b.kategori||"Umum")+"</span></td>"+
      "<td>"+stokPill+"</td>"+
      "<td><span class='pill pill-gold'>"+jBaca+"×</span></td>"+
      "<td style='color:var(--gray);font-size:12px'>"+tgl+"</td>";
    var tdAksi = document.createElement('td');
    tdAksi.className = 'no-print';
    tdAksi.style.cssText = 'display:flex;gap:6px;flex-wrap:wrap';
    function makeBtn(label, cls, extraStyle, handler) {
      var btn = document.createElement('button');
      btn.className = cls;
      btn.textContent = label;
      if (extraStyle) btn.style.cssText = extraStyle;
      btn.onclick = handler;
      return btn;
    }
    tdAksi.appendChild(makeBtn('Baca',  'btn btn-primary btn-xs',  '', function(){ bacaBuku(b.file_pdf, bid); }));
    tdAksi.appendChild(makeBtn('Stok',  'btn btn-gold btn-xs',     '', function(){ bukaModalStok(bid, stok, b.judul); }));
    tdAksi.appendChild(makeBtn('PDF',   'btn btn-xs', 'background:#0ea5e9;color:#fff;border:none', function(){ updatePDF(bid); }));
    tdAksi.appendChild(makeBtn('Cover', 'btn btn-xs', 'background:#8b5cf6;color:#fff;border:none', function(){ updateCover(bid); }));
    tdAksi.appendChild(makeBtn('Hapus', 'btn btn-danger btn-xs',   '', function(){ hapusBukuDatabase(bid); }));
    tr.appendChild(tdAksi);
    tabel.appendChild(tr);
  });
}

function updatePDF(id) {
  var b = buku.find(function(x){ return x.id == id; });
  document.getElementById('updfBukuId').value = id;
  document.getElementById('updfJudul').textContent = b ? b.judul : '';
  document.getElementById('updfFile').value = '';
  document.getElementById('updfNotif').innerHTML = '';
  document.getElementById('modalUpdatePDF').classList.add('show');
}
function tutupUpdatePDF() { document.getElementById('modalUpdatePDF').classList.remove('show'); }
function simpanUpdatePDF() {
  var id = document.getElementById('updfBukuId').value;
  var file = document.getElementById('updfFile');
  var notif = document.getElementById('updfNotif');
  if (!file.files || !file.files.length) { notif.innerHTML = '<div class="notif notif-warning">Pilih file PDF dulu!</div>'; return; }
  var btn = document.getElementById('btnSimpanPDF');
  btn.disabled = true; btn.textContent = 'Mengunggah...';
  var fd = new FormData();
  fd.append('buku_id', id);
  fd.append('pdfFile', file.files[0]);
  fetch('update_pdf.php', {method:'POST', body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
      btn.disabled = false; btn.textContent = 'Simpan';
      notif.innerHTML = '<div class="notif notif-'+(d.status==='success'?'success':'danger')+'">'+d.message+'</div>';
      if (d.status==='success') setTimeout(function(){ tutupUpdatePDF(); muatDataBuku(); }, 1500);
    })
    .catch(function(){ btn.disabled=false; btn.textContent='Simpan'; notif.innerHTML='<div class="notif notif-danger">Gagal terhubung.</div>'; });
}

function updateCover(id) {
  var b = buku.find(function(x){ return x.id == id; });
  document.getElementById('ucvrBukuId').value = id;
  document.getElementById('ucvrJudul').textContent = b ? b.judul : '';
  document.getElementById('ucvrFile').value = '';
  document.getElementById('ucvrPreview').innerHTML = '';
  document.getElementById('ucvrNotif').innerHTML = '';
  document.getElementById('modalUpdateCover').classList.add('show');
}
function tutupUpdateCover() { document.getElementById('modalUpdateCover').classList.remove('show'); }
function simpanUpdateCover() {
  var id = document.getElementById('ucvrBukuId').value;
  var file = document.getElementById('ucvrFile');
  var notif = document.getElementById('ucvrNotif');
  if (!file.files || !file.files.length) { notif.innerHTML = '<div class="notif notif-warning">Pilih file gambar dulu!</div>'; return; }
  var btn = document.getElementById('btnSimpanCover');
  btn.disabled = true; btn.textContent = 'Mengunggah...';
  var fd = new FormData();
  fd.append('buku_id', id);
  fd.append('coverFile', file.files[0]);
  fetch('update_cover.php', {method:'POST', body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
      btn.disabled = false; btn.textContent = 'Simpan';
      notif.innerHTML = '<div class="notif notif-'+(d.status==='success'?'success':'danger')+'">'+d.message+'</div>';
      if (d.status==='success') setTimeout(function(){ tutupUpdateCover(); muatDataBuku(); }, 1500);
    })
    .catch(function(){ btn.disabled=false; btn.textContent='Simpan'; notif.innerHTML='<div class="notif notif-danger">Gagal terhubung.</div>'; });
}
</script>

<!-- Modal Kartu Anggota -->
<!-- MODAL ULASAN -->
<div class="modal-overlay" id="modalUlasan" style="z-index:10004">
  <div class="modal-box" style="max-width:520px;max-height:85vh;overflow-y:auto">
    <div style="font-size:17px;font-weight:700;color:var(--navy);margin-bottom:4px" id="ulasanJudul">Ulasan Buku</div>
    <div style="font-size:12px;color:var(--gray);margin-bottom:16px" id="ulasanSubjudul"></div>
    <input type="hidden" id="ulasanBukuId">
    <!-- Rating bintang -->
    <div style="margin-bottom:14px">
      <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600;display:block;margin-bottom:8px">Rating Anda</label>
      <div id="starRating" style="display:flex;gap:8px;font-size:28px;cursor:pointer">
        <span class="star" data-v="1" onclick="setRating(1)">☆</span>
        <span class="star" data-v="2" onclick="setRating(2)">☆</span>
        <span class="star" data-v="3" onclick="setRating(3)">☆</span>
        <span class="star" data-v="4" onclick="setRating(4)">☆</span>
        <span class="star" data-v="5" onclick="setRating(5)">☆</span>
      </div>
      <input type="hidden" id="ulasanRating" value="0">
    </div>
    <div style="margin-bottom:14px">
      <label style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gray);font-weight:600;display:block;margin-bottom:8px">Komentar <span style="color:var(--gray);font-weight:400;text-transform:none">(opsional)</span></label>
      <textarea id="ulasanKomentar" rows="3" placeholder="Tulis pendapat Anda tentang buku ini..." style="width:100%;padding:10px 12px;border:1.5px solid #e2ddd5;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13px;resize:vertical;outline:none"></textarea>
    </div>
    <div id="ulasanNotif" style="margin-bottom:10px"></div>
    <!-- Daftar ulasan -->
    <div style="border-top:1px solid var(--gray-lt);padding-top:14px;margin-top:4px">
      <div style="font-size:12px;font-weight:700;color:var(--navy);margin-bottom:10px" id="ulasanSummary"></div>
      <div id="listUlasan" style="display:flex;flex-direction:column;gap:10px;max-height:200px;overflow-y:auto"></div>
    </div>
    <div style="display:flex;gap:8px;margin-top:16px;justify-content:flex-end">
      <button class="btn" onclick="tutupModalUlasan()" style="background:var(--gray-lt);color:var(--text);border:none;border-radius:8px;padding:9px 18px;font-size:13px;cursor:pointer">Tutup</button>
      <button class="btn btn-gold" onclick="simpanUlasan()" id="btnSimpanUlasan">Simpan Ulasan</button>
    </div>
  </div>
</div>

<!-- MODAL ULASAN READONLY (untuk admin lihat semua ulasan) -->

<div class="modal-overlay" id="modalKartuAnggota" style="z-index:10003">
  <div class="modal-box" style="max-width:620px;width:96%;padding:0;background:transparent;box-shadow:none">
    <!-- Kartu ID 2-Sisi (Depan & Belakang) SMKN 1 Ketapang -->
    <div style="background:#f5f5f4; border-radius:12px; overflow:hidden; position:relative; color:#111827; box-shadow:0 14px 36px rgba(0,0,0,0.28); border:1px solid #cbd5e1; display:flex; flex-wrap:wrap">
      <!-- SISI DEPAN -->
      <div style="flex:1 1 280px; min-width:0; display:flex; flex-direction:column; background:#f5f5f4">
        <!-- Top Strip -->
        <div style="position:relative; height:20px; background:#f5f5f4; overflow:hidden">
          <div style="position:absolute; top:4px; left:-6px; width:104px; height:13px; background:#f97316; border-radius:0 999px 999px 0; display:flex; align-items:center; gap:5px; padding-left:12px">
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
          </div>
          <div style="position:absolute; top:3px; right:8px; width:88px; height:16px; background-image:radial-gradient(#9ca3af 1.4px, transparent 1.4px); background-size:7px 6px; opacity:0.7"></div>
        </div>

        <!-- Header Orange -->
        <div style="position:relative; background:#f97316; color:#ffffff; padding:12px 10px 10px; border-radius:0 0 10px 10px; text-align:center">
          <div style="position:absolute; top:0; left:-4px; width:52px; height:16px; background:#facc15; border-radius:0 999px 999px 0"></div>
          <div style="position:absolute; top:5px; left:54px; display:flex; gap:4px">
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
          </div>
          <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-top:4px; margin-bottom:4px">
            <img src="assets/logo-kalbar.svg" style="height:34px; width:auto; filter:drop-shadow(0 1px 3px rgba(0,0,0,0.22))">
            <img src="assets/logo.png" style="height:34px; width:auto; filter:drop-shadow(0 1px 3px rgba(0,0,0,0.22))">
          </div>
          <div style="font-size:13px; font-weight:800; letter-spacing:0.3px; text-transform:uppercase; color:#ffffff">SMK NEGERI 1 KETAPANG</div>
          <div style="font-size:6.5px; font-weight:600; color:#fff7ed; line-height:1.3; margin-top:3px; text-transform:uppercase">
            JALAN WOLTER MONGINSIDI NO.40, DESA BARU, BENUA KAYONG, KETAPANG.<br>
            KALIMANTAN BARAT | KODEPOS : 78821
          </div>
        </div>

        <!-- Body Kartu Depan -->
        <div style="padding:12px 16px 8px; display:flex; flex-direction:column; align-items:center; position:relative; flex:1">
          <div style="position:absolute; top:8px; left:6px; width:26px; height:26px; background-image:radial-gradient(#f97316 1.6px, transparent 1.6px); background-size:7px 7px"></div>
          <div style="font-size:13px; font-weight:800; letter-spacing:0.5px; color:#111827; text-transform:uppercase; margin-bottom:9px">KARTU PERPUSTAKAAN</div>

          <!-- Kotak Foto (kosong bersih jika belum ada foto) -->
          <div style="width:82px; height:100px; border:2px solid #f97316; margin-bottom:10px; overflow:hidden; background:#ffffff; display:flex; align-items:center; justify-content:center" id="kartuAvatar"></div>

          <!-- Info -->
          <table style="width:100%; border-collapse:collapse; font-size:10.5px; color:#111827; text-align:left">
            <tr>
              <td style="width:68px;font-weight:700;padding:2px 0;color:#1e293b">ID Anggota</td>
              <td style="width:10px;font-weight:700;text-align:center">:</td>
              <td style="font-weight:700;font-family:'JetBrains Mono',monospace;color:#ea580c" id="kartuId">2026-000000</td>
            </tr>
            <tr>
              <td style="font-weight:700;padding:2px 0;color:#1e293b">Nama</td>
              <td style="font-weight:700;text-align:center">:</td>
              <td style="font-weight:700;color:#0f172a" id="kartuNama">—</td>
            </tr>
            <tr>
              <td style="font-weight:700;padding:2px 0;color:#1e293b">NISN</td>
              <td style="font-weight:700;text-align:center">:</td>
              <td style="font-weight:700;color:#0f172a" id="kartuNisn">-</td>
            </tr>
            <tr>
              <td style="font-weight:700;padding:2px 0;color:#1e293b">Kelas</td>
              <td style="font-weight:700;text-align:center">:</td>
              <td style="font-weight:700;color:#0f172a" id="kartuJurusan">—</td>
            </tr>
          </table>
          <span id="kartuTtl" style="display:none">-</span>
          <span id="kartuPeran" style="display:none"></span>
          <span id="kartuTahun" style="display:none">2026</span>
        </div>

        <!-- Bottom Footer Accent -->
        <div style="position:relative; height:24px; background:#f5f5f4; overflow:hidden; margin-top:4px">
          <div style="position:absolute; left:8px; bottom:4px">
            <svg width="52" height="18" viewBox="0 0 56 20">
              <polygon points="0,0 10,0 18,10 10,20 0,20 8,10" fill="#facc15"/>
              <polygon points="14,0 24,0 32,10 24,20 14,20 22,10" fill="#fb923c"/>
              <polygon points="28,0 38,0 46,10 38,20 28,20 36,10" fill="#f97316"/>
            </svg>
          </div>
          <div style="position:absolute; left:0; bottom:0; width:36%; height:9px; background:#f97316; border-radius:0 4px 0 0"></div>
          <div style="position:absolute; left:36%; right:0; bottom:0; height:4px; background:#f97316"></div>
          <div style="position:absolute; right:6px; bottom:6px; width:28px; height:18px; background-image:radial-gradient(#f97316 1.5px, transparent 1.5px); background-size:7px 6px"></div>
        </div>
      </div>

      <!-- SISI BELAKANG -->
      <div style="flex:1 1 280px; min-width:0; display:flex; flex-direction:column; background:#f5f5f4; border-left:1.5px dashed #94a3b8">
        <!-- Top Strip -->
        <div style="position:relative; height:20px; background:#f5f5f4; overflow:hidden">
          <div style="position:absolute; top:4px; left:-6px; width:104px; height:13px; background:#f97316; border-radius:0 999px 999px 0; display:flex; align-items:center; gap:5px; padding-left:12px">
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
            <span style="width:5.5px;height:5.5px;border-radius:50%;background:#facc15;display:block"></span>
          </div>
          <div style="position:absolute; top:3px; right:8px; width:88px; height:16px; background-image:radial-gradient(#9ca3af 1.4px, transparent 1.4px); background-size:7px 6px; opacity:0.7"></div>
        </div>

        <!-- Header Orange -->
        <div style="position:relative; background:#f97316; color:#ffffff; padding:12px 10px 10px; border-radius:0 0 10px 10px; text-align:center">
          <div style="position:absolute; top:0; left:-4px; width:52px; height:16px; background:#facc15; border-radius:0 999px 999px 0"></div>
          <div style="position:absolute; top:5px; left:54px; display:flex; gap:4px">
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
            <span style="width:5px;height:5px;background:#facc15;transform:rotate(45deg);display:block"></span>
          </div>
          <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-top:4px; margin-bottom:4px">
            <img src="assets/logo-kalbar.svg" style="height:34px; width:auto; filter:drop-shadow(0 1px 3px rgba(0,0,0,0.22))">
            <img src="assets/logo.png" style="height:34px; width:auto; filter:drop-shadow(0 1px 3px rgba(0,0,0,0.22))">
          </div>
          <div style="font-size:13px; font-weight:800; letter-spacing:0.3px; text-transform:uppercase; color:#ffffff">SMK NEGERI 1 KETAPANG</div>
          <div style="font-size:6.5px; font-weight:600; color:#fff7ed; line-height:1.3; margin-top:3px; text-transform:uppercase">
            JALAN WOLTER MONGINSIDI NO.40, DESA BARU, BENUA KAYONG, KETAPANG.<br>
            KALIMANTAN BARAT | KODEPOS : 78821
          </div>
        </div>

        <!-- Body Kartu Belakang -->
        <div style="padding:12px 16px 8px; display:flex; flex-direction:column; justify-content:space-between; flex:1">
          <div>
            <div style="font-size:12px; font-weight:800; text-align:center; text-transform:uppercase; color:#111827; line-height:1.25; margin-bottom:8px">
              TATA TERTIB<br>PEMAKAIAN KARTU
            </div>
            <ul style="padding-left:14px; margin:0 0 10px; font-size:8.5px; line-height:1.45; color:#1e293b; text-align:left">
              <li style="margin-bottom:5px">Kartu ini merupakan identitas resmi anggota Perpustakaan SMK Negeri 1 Ketapang dan tidak dapat dipindahtangankan.</li>
              <li style="margin-bottom:5px">Kartu wajib dibawa dan ditunjukkan setiap kali berkunjung serta melakukan peminjaman dan pengembalian buku.</li>
              <li>Bagi yang menemukan kartu ini, harap mengembalikannya ke Perpustakaan SMK Negeri 1 Ketapang.</li>
            </ul>
          </div>

          <div style="background:#ffffff;border:1px solid #fed7aa;border-radius:8px;padding:8px 10px;width:100%;text-align:center;margin-top:auto">
            <svg id="kartuBarcodeSvg" style="width:100%;max-width:210px;height:46px;display:block;margin:0 auto"></svg>
            <div id="kartuBarcodeText" style="font-family:'JetBrains Mono',monospace;font-size:10px;font-weight:700;color:#111827;letter-spacing:2.5px;margin-top:3px">2026-000000</div>
          </div>
        </div>

        <!-- Footer Orange Kontak -->
        <div style="height:24px; background:#f97316; color:#ffffff; display:flex; align-items:center; justify-content:center; gap:14px; font-size:8px; font-weight:700; padding:0 10px; margin-top:4px">
          <span style="display:inline-flex;align-items:center;gap:4px">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.07 21 3 13.93 3 5a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.46.57 3.58a1 1 0 0 1-.25 1.01l-2.2 2.2z"/></svg>
            (0534) 31555
          </span>
          <span style="display:inline-flex;align-items:center;gap:4px">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
            smkn1ketapang.sch.id
          </span>
        </div>
      </div>
    </div>
    
    <!-- Aksi Bawah -->
    <div style="display:flex;justify-content:center;gap:10px;margin-top:14px">
      <button class="btn btn-outline" style="background:rgba(255,255,255,0.15); color:#fff; border-color:rgba(255,255,255,0.3)" onclick="document.getElementById('modalKartuAnggota').classList.remove('show')">Tutup</button>
      <button class="btn btn-primary" onclick="cetakKartuSiswaSatuan()" style="background:#f97316;color:#fff;border:none;font-weight:700">
        🖨️ Cetak Kartu
      </button>
    </div>
  </div>
</div>

<!-- MODAL TEMUKAN & PILIH SISWA -->
<div class="modal-overlay" id="modalTemukanSiswa" style="z-index:10005">
  <div class="modal-box" style="max-width:680px;width:95%;max-height:88vh;display:flex;flex-direction:column;padding:22px;border-radius:14px;box-shadow:0 20px 40px rgba(0,0,0,0.18)">
    
    <!-- Header Modal -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:1.5px solid #e2e8f0;padding-bottom:12px;margin-bottom:14px">
      <div>
        <div style="font-size:18px;font-weight:800;color:#0f172a;display:flex;align-items:center;gap:8px">
          <span>🔍</span> Temukan &amp; Pilih Data Siswa / Peminjam
        </div>
        <div style="font-size:12px;color:#64748b;margin-top:2px">
          Ketik Nama Siswa, NISN, Kelas, atau Jurusan untuk memilih otomatis
        </div>
      </div>
      <button type="button" onclick="tutupModalTemukanSiswa()" style="background:none;border:none;font-size:22px;color:#94a3b8;cursor:pointer;line-height:1;padding:2px 8px;border-radius:6px" title="Tutup">✕</button>
    </div>

    <!-- Filter & Search Bar -->
    <div style="display:flex;gap:10px;margin-bottom:12px;flex-wrap:wrap">
      <div style="flex:1;min-width:220px;position:relative">
        <input type="text" id="inputCariSiswa" placeholder="Ketik nama siswa, NISN, atau kelas (misal: XII TKJ)..." 
               style="width:100%;padding:10px 14px 10px 36px;border:1.5px solid #0284c7;border-radius:8px;outline:none;font-size:13px;box-shadow:0 0 0 2px rgba(2,132,199,0.1)"
               oninput="debounceCariSiswa()">
        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#0284c7;font-size:14px;pointer-events:none">🔍</span>
      </div>
      <select id="filterRoleSiswa" onchange="cariSiswaSekarang()" style="padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:13px;outline:none;background:#fff">
        <option value="">Semua (Siswa &amp; Guru)</option>
        <option value="siswa">Hanya Siswa</option>
        <option value="guru">Hanya Guru</option>
      </select>
      <button type="button" class="btn btn-outline" id="btnToggleCamModalSiswa" onclick="toggleCameraModalSiswa()" style="padding:10px 14px;border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700;display:inline-flex;align-items:center;gap:6px" title="Scan barcode siswa menggunakan kamera">
        <span>📷</span> Scan Barcode Siswa
      </button>
    </div>

    <!-- AREA KAMERA SCANNER DI DALAM MODAL TEMUKAN SISWA -->
    <div id="modalSiswaCameraWrap" style="display:none;background:#090d16;border-radius:10px;padding:12px;margin-bottom:12px;text-align:center">
      <div id="modalSiswaCameraView" style="max-width:320px;margin:0 auto;border-radius:8px;overflow:hidden"></div>
      <div style="display:flex;justify-content:center;gap:8px;margin-top:10px">
        <button type="button" class="btn btn-danger btn-xs" onclick="tutupCameraModalSiswa()">Tutup Kamera</button>
      </div>
      <div style="color:#94a3b8;font-size:11px;margin-top:6px">Arahkan barcode kartu siswa / NISN ke kotak kamera</div>
    </div>

    <!-- Info Status / Count -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:11px;color:#64748b">
      <span id="counterSiswaFound">Memuat data siswa...</span>
      <span style="font-weight:600;color:#0284c7">💡 Klik tombol "Pilih Siswa" untuk mengisi otomatis</span>
    </div>

    <!-- Container Hasil Pencarian (Scrollable) -->
    <div id="containerHasilSiswa" style="flex:1;overflow-y:auto;max-height:420px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;padding:8px">
      <!-- Diisi oleh renderHasilSiswa() -->
    </div>

    <!-- Footer Modal -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;border-top:1px solid #e2e8f0;padding-top:12px">
      <div style="font-size:12px;color:#64748b">
        Target Pengisian: <code id="lblTargetField" style="background:#e0f2fe;color:#0369a1;padding:2px 6px;border-radius:4px;font-weight:700">Peminjam Buku</code>
      </div>
      <button type="button" class="btn btn-outline" onclick="tutupModalTemukanSiswa()" style="padding:8px 18px">Tutup</button>
    </div>

  </div>
</div>

<!-- ========== MODAL CARI BUKU MANUAL & PILIH EKSEMPLAR ========== -->
<div class="modal-overlay" id="modalCariBukuManual" style="z-index:10006">
  <div class="modal-box" style="max-width:720px;width:95%;max-height:88vh;display:flex;flex-direction:column;padding:22px;border-radius:14px;box-shadow:0 20px 40px rgba(0,0,0,0.18)">
    
    <!-- Header Modal -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:1.5px solid #e2e8f0;padding-bottom:12px;margin-bottom:14px">
      <div>
        <div style="font-size:18px;font-weight:800;color:#0f172a;display:flex;align-items:center;gap:8px">
          <span>📖</span> Pencarian Buku Manual &amp; Pilih Stok Eksemplar
        </div>
        <div style="font-size:12px;color:#64748b;margin-top:2px">
          Ketik judul buku, tentukan nomor eksemplar yang tersedia, lalu masukkan ke transaksi sirkulasi
        </div>
      </div>
      <button type="button" onclick="tutupModalCariBukuManual()" style="background:none;border:none;font-size:22px;color:#94a3b8;cursor:pointer;line-height:1;padding:2px 8px;border-radius:6px" title="Tutup">✕</button>
    </div>

    <!-- Search Input -->
    <div style="position:relative;margin-bottom:12px">
      <input type="text" id="inputModalCariBuku" placeholder="Ketik judul buku, pengarang, atau nomor ISBN..." 
             style="width:100%;padding:11px 14px 11px 36px;border:1.5px solid #0284c7;border-radius:8px;outline:none;font-size:13px;box-shadow:0 0 0 2px rgba(2,132,199,0.1);box-sizing:border-box"
             oninput="debounceCariBukuModal()">
      <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#0284c7;font-size:14px;pointer-events:none">🔍</span>
    </div>

    <!-- Info Status / Count -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:11px;color:#64748b">
      <span id="counterBukuFound">Ketik judul untuk mulai mencari...</span>
      <span style="font-weight:600;color:#0284c7">💡 Pilih nomor eksemplar lalu klik "+ Masukkan"</span>
    </div>

    <!-- Container Hasil Pencarian (Scrollable) -->
    <div id="containerHasilBukuModal" style="flex:1;overflow-y:auto;max-height:420px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;padding:10px">
      <div style="padding:28px 16px;text-align:center;color:#64748b">
        <div style="font-size:28px;margin-bottom:6px">📚</div>
        <div style="font-size:13px;font-weight:600">Masukkan kata kunci judul buku di kolom atas</div>
      </div>
    </div>

    <!-- Footer Modal -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;border-top:1px solid #e2e8f0;padding-top:12px">
      <div style="font-size:12px;color:#64748b">
        Mode Scanner Aktif: <strong id="lblModalKioskMode" style="color:#0284c7">PEMINJAMAN</strong>
      </div>
      <button type="button" class="btn btn-outline" onclick="tutupModalCariBukuManual()" style="padding:8px 18px">Tutup</button>
    </div>

  </div>
</div>

<!-- ========== MODAL EDIT NOMINAL DENDA ========== -->
<div class="modal-overlay" id="modalEditNominalDenda" style="z-index:10007">
  <div class="modal-box" style="max-width:480px;width:95%;padding:22px;border-radius:14px;box-shadow:0 20px 40px rgba(0,0,0,0.18)">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid #e2e8f0;padding-bottom:12px;margin-bottom:16px">
      <div style="font-size:17px;font-weight:800;color:#0f172a;display:flex;align-items:center;gap:8px">
        <span>✏️</span> Edit Nominal Denda
      </div>
      <button type="button" onclick="tutupModalEditDenda()" style="background:none;border:none;font-size:20px;color:#94a3b8;cursor:pointer;line-height:1" title="Tutup">✕</button>
    </div>

    <input type="hidden" id="editDendaPinjamId">

    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;margin-bottom:14px;font-size:13px">
      <div style="margin-bottom:4px">Peminjam: <strong id="editDendaNama" style="color:#0f172a">-</strong></div>
      <div style="margin-bottom:4px">Buku: <span id="editDendaJudul" style="color:#475569">-</span></div>
      <div>Denda Saat Ini: <strong id="editDendaLama" style="color:#dc2626">Rp 0</strong></div>
    </div>

    <div style="margin-bottom:14px">
      <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:6px">Nominal Denda Baru (Rp):</label>
      <input type="number" id="inputNominalDendaBaru" min="0" step="500" placeholder="Contoh: 5000 (atau 0 untuk membebaskan)" 
             style="width:100%;padding:10px 14px;border:1.5px solid #0284c7;border-radius:8px;outline:none;font-size:16px;font-weight:800;box-sizing:border-box">
      
      <!-- Tombol Cepat -->
      <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap">
        <button type="button" class="btn btn-outline btn-xs" onclick="setNominalDendaCepat(0)" style="border-color:#10b981;color:#059669;background:#ecfdf5;font-weight:700">Rp 0 (Bebaskan)</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setNominalDendaCepat(1000)">Rp 1.000</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setNominalDendaCepat(2000)">Rp 2.000</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setNominalDendaCepat(5000)">Rp 5.000</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setNominalDendaCepat(10000)">Rp 10.000</button>
      </div>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:8px;border-top:1px solid #e2e8f0;padding-top:14px">
      <button type="button" class="btn btn-outline" onclick="tutupModalEditDenda()" style="padding:8px 16px">Batal</button>
      <button type="button" class="btn btn-primary" onclick="simpanEditNominalDenda()" style="padding:8px 20px;font-weight:700;background:#0284c7">Simpan Perubahan</button>
    </div>
  </div>
</div>

<!-- ========== MODAL ATUR TARIF DENDA PER HARI ========== -->
<div class="modal-overlay" id="modalAturTarifDenda" style="z-index:10008">
  <div class="modal-box" style="max-width:480px;width:95%;padding:22px;border-radius:14px;box-shadow:0 20px 40px rgba(0,0,0,0.18)">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid #e2e8f0;padding-bottom:12px;margin-bottom:16px">
      <div style="font-size:17px;font-weight:800;color:#0f172a;display:flex;align-items:center;gap:8px">
        <span>⚙️</span> Atur Besaran Tarif Denda
      </div>
      <button type="button" onclick="tutupModalAturTarifDenda()" style="background:none;border:none;font-size:20px;color:#94a3b8;cursor:pointer;line-height:1" title="Tutup">✕</button>
    </div>

    <div style="font-size:13px;color:#64748b;margin-bottom:14px">
      Tentukan besaran tarif denda keterlambatan pengembalian buku per hari yang diatur oleh admin.
    </div>

    <div style="margin-bottom:14px">
      <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:6px">Tarif Denda per Hari (Rp):</label>
      <input type="number" id="inputTarifDendaBaru" min="0" step="500" placeholder="1000" 
             style="width:100%;padding:10px 14px;border:1.5px solid #0284c7;border-radius:8px;outline:none;font-size:16px;font-weight:800;box-sizing:border-box">
      
      <!-- Tombol Pilihan Cepat -->
      <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap">
        <button type="button" class="btn btn-outline btn-xs" onclick="setTarifDendaCepat(0)" style="border-color:#10b981;color:#059669;background:#ecfdf5;font-weight:700">Rp 0 (Bebas)</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setTarifDendaCepat(500)">Rp 500</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setTarifDendaCepat(1000)">Rp 1.000</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setTarifDendaCepat(2000)">Rp 2.000</button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setTarifDendaCepat(5000)">Rp 5.000</button>
      </div>
    </div>

    <div style="margin-bottom:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px">
      <label style="display:flex;align-items:center;gap:8px;font-size:12px;color:#334155;cursor:pointer;margin:0">
        <input type="checkbox" id="checkUpdateActiveLoans" checked style="accent-color:#0284c7">
        <span>Terapkan dan hitung ulang pinjaman aktif yang terlambat saat ini</span>
      </label>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:8px;border-top:1px solid #e2e8f0;padding-top:14px">
      <button type="button" class="btn btn-outline" onclick="tutupModalAturTarifDenda()" style="padding:8px 16px">Batal</button>
      <button type="button" class="btn btn-primary" onclick="simpanTarifDenda()" style="padding:8px 20px;font-weight:700;background:#0284c7">Simpan Tarif</button>
    </div>
  </div>
</div>
</body>
</html>