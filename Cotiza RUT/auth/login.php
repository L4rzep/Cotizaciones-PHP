<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sistema de Cotizaciones</title>
    <link rel="icon" href="../Logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Script Tema UI -->
    <script src="../assets/theme.js"></script>
    <style>
        body { display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .login-card { width: 100%; max-width: 400px; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); background-color: #fff; border: none; }
        .brand-logo { font-size: 3rem; text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>

<!-- Botón de Tema Flotante para el Login -->
<div class="position-absolute top-0 end-0 p-3">
    <button id="theme-toggle" class="btn btn-sm btn-outline-secondary shadow-sm">🌗 Tema</button>
</div>

<div class="login-card">
    <div class="brand-logo">💸</div>
    <h4 class="text-center text-primary mb-4 fw-bold">Acceso al Sistema</h4>
    
    <!-- Alertas si hay error -->
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger" role="alert">
            ❌ <?php echo htmlspecialchars($_GET['error']); ?>
        </div>
    <?php endif; ?>
    <!-- Alertas si cerró sesión exitosamente -->
    <?php if(isset($_GET['logout'])): ?>
        <div class="alert alert-success" role="alert">
            ✅ Has cerrado sesión con éxito.
        </div>
    <?php endif; ?>

    <form action="auth.php" method="POST">
        <div class="mb-3">
            <label class="form-label text-muted">Correo Electrónico</label>
            <input type="email" name="email" class="form-control form-control-lg" required placeholder="admin@sistema.com" autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label text-muted">Contraseña</label>
            <input type="password" name="password" class="form-control form-control-lg" required placeholder="******">
        </div>
        <div class="d-grid">
            <button type="submit" class="btn btn-primary btn-lg fw-bold">Ingresar</button>
        </div>
    </form>
    <div class="text-center mt-4">
        <p class="text-muted small mb-0">CotizaRUT &copy; <?php echo date('Y'); ?></p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

