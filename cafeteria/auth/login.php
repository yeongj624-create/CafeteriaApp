<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>La Crema — Iniciar Sesión</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>

  * { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --cafe-dark:   #1a0c04;
    --cafe-brown:  #3d1f0a;
    --cafe-mid:    #6b3a1f;
    --cafe-gold:   #c8923a;
    --cafe-cream:  #f5efe6;
    --cafe-light:  #fdf8f3;
    --text-main:   #1a0c04;
    --text-muted:  #9b7c64;
  }

  body {
    min-height: 100vh;
    display: flex;
    font-family: 'DM Sans', sans-serif;
    background: var(--cafe-cream);
  }

  /* ── Panel izquierdo — decorativo ── */
  .panel-left {
    width: 52%;
    position: relative;
    overflow: hidden;
    background: var(--cafe-dark);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 48px;
  }

  .panel-left::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
      radial-gradient(ellipse 80% 60% at 30% 40%, rgba(200,146,58,.18) 0%, transparent 70%),
      radial-gradient(ellipse 60% 80% at 70% 70%, rgba(107,58,31,.4) 0%, transparent 65%);
  }

  /* Patrón de granos de café en el fondo */
  .panel-left::after {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
      radial-gradient(circle 2px at 15% 20%, rgba(200,146,58,.35) 0%, transparent 100%),
      radial-gradient(circle 1px at 45% 12%, rgba(200,146,58,.25) 0%, transparent 100%),
      radial-gradient(circle 3px at 72% 30%, rgba(200,146,58,.2)  0%, transparent 100%),
      radial-gradient(circle 1px at 88% 18%, rgba(200,146,58,.3)  0%, transparent 100%),
      radial-gradient(circle 2px at 25% 55%, rgba(200,146,58,.2)  0%, transparent 100%),
      radial-gradient(circle 1px at 60% 48%, rgba(200,146,58,.25) 0%, transparent 100%),
      radial-gradient(circle 2px at 10% 75%, rgba(200,146,58,.3)  0%, transparent 100%),
      radial-gradient(circle 3px at 50% 80%, rgba(200,146,58,.15) 0%, transparent 100%),
      radial-gradient(circle 1px at 80% 65%, rgba(200,146,58,.25) 0%, transparent 100%),
      radial-gradient(circle 2px at 35% 90%, rgba(200,146,58,.2)  0%, transparent 100%);
  }

  /* Taza SVG grande decorativa */
  .deco-cup {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -56%);
    width: 320px;
    opacity: .07;
    z-index: 1;
  }

  .panel-left-content {
    position: relative;
    z-index: 2;
  }

  .panel-tagline {
    font-family: 'Playfair Display', serif;
    font-size: 38px;
    font-weight: 700;
    color: #fff;
    line-height: 1.15;
    margin-bottom: 16px;
    letter-spacing: -.5px;
  }

  .panel-tagline span {
    color: var(--cafe-gold);
  }

  .panel-sub {
    font-size: 14px;
    color: rgba(255,255,255,.45);
    font-weight: 300;
    letter-spacing: .5px;
  }

  .panel-divider {
    width: 48px;
    height: 2px;
    background: var(--cafe-gold);
    margin-bottom: 20px;
    border-radius: 2px;
  }

  /* ── Panel derecho — formulario ── */
  .panel-right {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 48px 56px;
    background: var(--cafe-light);
  }

  .login-box {
    width: 100%;
    max-width: 380px;
    animation: fadeUp .6s ease both;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  /* Logo */
  .logo-wrap {
    text-align: center;
    margin-bottom: 40px;
  }

  .logo-icon {
    width: 72px;
    height: 72px;
    background: var(--cafe-brown);
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
    box-shadow: 0 8px 24px rgba(61,31,10,.22);
  }

  .logo-icon svg {
    width: 42px;
    height: 42px;
  }

  /* 
    Si tienes un logo real (ej: assets/img/logo.png), 
    reemplaza el <div class="logo-icon"> por:
    <img src="../assets/img/logo.png" alt="La Crema" class="logo-img">
    Y añade: .logo-img { width:72px; height:72px; object-fit:contain; }
  */

  .logo-name {
    font-family: 'Playfair Display', serif;
    font-size: 26px;
    font-weight: 700;
    color: var(--cafe-dark);
    letter-spacing: -.3px;
  }

  .logo-name span {
    color: var(--cafe-gold);
  }

  .logo-subtitle {
    font-size: 12px;
    color: var(--text-muted);
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-top: 2px;
  }

  /* Título formulario */
  .form-heading {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    color: var(--text-main);
    margin-bottom: 6px;
  }

  .form-sub {
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 32px;
  }

  /* Campos */
  .field {
    margin-bottom: 18px;
  }

  .field label {
    display: block;
    font-size: 12px;
    font-weight: 500;
    color: var(--cafe-mid);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 7px;
  }

  .input-wrap {
    position: relative;
  }

  .input-wrap svg {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: var(--text-muted);
    pointer-events: none;
  }

  .field input {
    width: 100%;
    padding: 13px 14px 13px 40px;
    border: 1.5px solid #e2d8cf;
    border-radius: 10px;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    background: #fff;
    color: var(--text-main);
    transition: border-color .2s, box-shadow .2s;
    outline: none;
  }

  .field input::placeholder { color: #c4b5a5; }

  .field input:focus {
    border-color: var(--cafe-gold);
    box-shadow: 0 0 0 3px rgba(200,146,58,.12);
  }

  /* Botón */
  .btn-login {
    width: 100%;
    padding: 14px;
    background: var(--cafe-brown);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 500;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    letter-spacing: .3px;
    margin-top: 8px;
    position: relative;
    overflow: hidden;
    transition: background .2s, transform .1s, box-shadow .2s;
    box-shadow: 0 4px 14px rgba(61,31,10,.25);
  }

  .btn-login::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,.08) 0%, transparent 60%);
  }

  .btn-login:hover {
    background: var(--cafe-mid);
    box-shadow: 0 6px 20px rgba(61,31,10,.3);
    transform: translateY(-1px);
  }

  .btn-login:active { transform: translateY(0); }

  /* Mensaje de error */
  .error-msg {
    background: #fff0f0;
    border: 1px solid #fcc;
    color: #b00;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 13px;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* Footer del form */
  .form-footer {
    text-align: center;
    margin-top: 28px;
    font-size: 12px;
    color: var(--text-muted);
  }

  /* ── Responsive ── */
  @media (max-width: 768px) {
    body { flex-direction: column; }
    .panel-left {
      width: 100%;
      min-height: 180px;
      padding: 32px 28px 28px;
      justify-content: flex-end;
    }
    .deco-cup { width: 180px; }
    .panel-tagline { font-size: 26px; }
    .panel-right { padding: 36px 24px; }
  }

</style>
</head>
<body>

<!-- ── Panel izquierdo ── -->
<div class="panel-left">

  <!-- Taza decorativa SVG grande -->
  <svg class="deco-cup" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M30 70h120l-15 90H45L30 70Z" fill="white"/>
    <path d="M150 85 Q180 85 180 110 Q180 135 150 135" stroke="white" stroke-width="8" fill="none" stroke-linecap="round"/>
    <ellipse cx="90" cy="68" rx="60" ry="12" fill="white"/>
    <path d="M65 45 Q70 30 75 45" stroke="white" stroke-width="4" fill="none" stroke-linecap="round"/>
    <path d="M85 38 Q90 20 95 38" stroke="white" stroke-width="4" fill="none" stroke-linecap="round"/>
    <path d="M105 45 Q110 30 115 45" stroke="white" stroke-width="4" fill="none" stroke-linecap="round"/>
  </svg>

  <div class="panel-left-content">
    <div class="panel-divider"></div>
    <div class="panel-tagline">
      El sabor que<br>
      <span>inspira</span> cada<br>
      momento.
    </div>
    <div class="panel-sub">Sistema de gestión interno · La Crema</div>
  </div>
</div>

<!-- ── Panel derecho ── -->
<div class="panel-right">
  <div class="login-box">

    <!-- Logo -->
    <div class="logo-wrap">
      <img src="../assets/img/logo.jpeg" alt="La Crema" style="width:72px;height:72px;object-fit:contain;">
      <div class="logo-name">La <span>Crema</span></div>
      <div class="logo-subtitle">Cafetería</div>
    </div>

    <div class="form-heading">Bienvenido de vuelta</div>
    <div class="form-sub">Ingresa tus credenciales para continuar</div>

    <!-- Mensaje de error (PHP lo activa si hay error en validar.php) -->
    <?php if (isset($_GET['error'])): ?>
    <div class="error-msg">
      <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a7 7 0 100 14A7 7 0 008 1zm-.75 3.5h1.5v4.5h-1.5V4.5zm0 5.5h1.5v1.5h-1.5V10z"/></svg>
      Usuario o contraseña incorrectos. Intenta de nuevo.
    </div>
    <?php endif; ?>

    <form action="validar.php" method="POST">

      <div class="field">
        <label for="usuario">Usuario</label>
        <div class="input-wrap">
          <!-- Ícono persona -->
          <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
            <circle cx="8" cy="5" r="3"/>
            <path d="M2 14c0-3.314 2.686-5 6-5s6 1.686 6 5" stroke-linecap="round"/>
          </svg>
          <input
            type="text"
            id="usuario"
            name="usuario"
            placeholder="Ingresa tu usuario"
            autocomplete="username"
            required
          >
        </div>
      </div>

      <div class="field">
        <label for="clave">Contraseña</label>
        <div class="input-wrap">
          <!-- Ícono candado -->
          <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
            <rect x="3" y="7" width="10" height="8" rx="1.5"/>
            <path d="M5 7V5a3 3 0 016 0v2" stroke-linecap="round"/>
          </svg>
          <input
            type="password"
            id="clave"
            name="clave"
            placeholder="Ingresa tu contraseña"
            autocomplete="current-password"
            required
          >
        </div>
      </div>

      <button type="submit" class="btn-login">
        Ingresar al sistema
      </button>

    </form>

    <div class="form-footer">
      ☕ Sistema de gestión · La Crema &copy; <?= date('Y') ?>
    </div>

  </div>
</div>

</body>
</html>