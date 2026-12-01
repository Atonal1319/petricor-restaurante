<section class="section">
    <div class="container auth-wrap">
        <p class="eyebrow">Únete a la mesa</p>
        <h1 class="page-title">Crear cuenta de cliente</h1>
        <form method="post" class="form-card" data-validate="register">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="register">
            <label>Nombre completo<input type="text" name="nombre" required minlength="3" maxlength="120" autocomplete="name"></label>
            <label>Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="email"></label>
            <label>Teléfono<input type="tel" name="telefono" maxlength="25" autocomplete="tel"></label>
            <label>Contraseña (mínimo 12 caracteres)
                <span class="password-field">
                    <input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-toggle-password aria-pressed="false">Mostrar</button>
                </span>
                <span class="form-hint" data-password-meter>0 / 12–72 caracteres</span>
            </label>
            <p class="form-feedback" data-form-feedback role="alert" hidden></p>
            <button class="button" type="submit">Crear cuenta</button>
            <p>¿Ya tienes cuenta? <a href="/?page=login">Inicia sesión</a>.</p>
        </form>
    </div>
</section>
