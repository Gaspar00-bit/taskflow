<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TaskFlow — Entrar</title>
<link rel="stylesheet" href="<?= BASE_URL ?: '' ?>/css/style.css">
</head>
<body class="auth-body">

<div class="auth-scene">
    <div class="auth-deco">
        <div class="deco-ring r1"></div>
        <div class="deco-ring r2"></div>
        <div class="deco-ring r3"></div>
        <div class="deco-label">TaskFlow</div>
        <p class="deco-tagline">Organize. Priorize. Conclua.</p>
    </div>

    <div class="auth-panel">
        <div class="auth-logo">TF</div>

        <div class="auth-tabs">
            <button class="tab-btn active" data-tab="login">Entrar</button>
            <button class="tab-btn" data-tab="register">Registar</button>
        </div>

        <!-- LOGIN -->
        <form id="loginForm" class="auth-form active" novalidate>
            <div class="field-group">
                <label for="login_email">E-mail</label>
                <input type="email" id="login_email" name="email" placeholder="o_teu@email.com" required autocomplete="email">
            </div>
            <div class="field-group">
                <label for="login_password">Senha</label>
                <div class="input-eye">
                    <input type="password" id="login_password" name="password" placeholder="••••••••" required autocomplete="current-password">
                    <button type="button" class="eye-btn" data-target="login_password">👁</button>
                </div>
            </div>
            <div class="form-error" id="loginError"></div>
            <button type="submit" class="btn-primary">
                <span class="btn-text">Entrar</span>
                <span class="btn-loader hidden">●●●</span>
            </button>
        </form>

        <!-- REGISTER -->
        <form id="registerForm" class="auth-form" novalidate>
            <div class="field-group">
                <label for="reg_name">Nome completo</label>
                <input type="text" id="reg_name" name="name" placeholder="O teu nome" required autocomplete="name">
            </div>
            <div class="field-group">
                <label for="reg_email">E-mail</label>
                <input type="email" id="reg_email" name="email" placeholder="o_teu@email.com" required autocomplete="email">
            </div>
            <div class="field-group">
                <label for="reg_password">Senha</label>
                <div class="input-eye">
                    <input type="password" id="reg_password" name="password" placeholder="Mín. 6 caracteres" required autocomplete="new-password">
                    <button type="button" class="eye-btn" data-target="reg_password">👁</button>
                </div>
            </div>
            <div class="form-error" id="registerError"></div>
            <button type="submit" class="btn-primary">
                <span class="btn-text">Criar conta</span>
                <span class="btn-loader hidden">●●●</span>
            </button>
        </form>
    </div>
</div>

<script>
  window.APP_BASE_URL = '<?= BASE_URL ?>';
</script>
<script src="<?= BASE_URL ?: '' ?>/js/auth.js"></script>
</body>
</html>
