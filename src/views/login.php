<section class="section">
    <div class="container auth-wrap">
        <p class="eyebrow">Acceso seguro</p>
        <h1 class="page-title">Iniciar sesión</h1>
        <form method="post" class="form-card">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="login">
            <label>Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="username"></label>
            <label>Contraseña<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="button" type="submit">Entrar</button>
            <p>¿Primera visita? <a href="/?page=register">Crea una cuenta</a>.</p>
        </form>
    </div>
</section>
