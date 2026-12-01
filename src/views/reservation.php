<section class="section">
    <div class="container reservation-page">
        <div>
            <p class="eyebrow"><span class="eyebrow-line"></span> Tu próxima visita</p>
            <h1 class="page-title">Guardamos un lugar <em>para ti.</em></h1>
            <p>Deja tus datos y el momento que prefieres. El formulario registra la solicitud en este sitio, pero no envía una notificación al restaurante ni confirma la reserva.</p>
            <div class="reservation-details">
                <div><span>Dirección</span><strong>C. 5 Pte. 105, Centro de Serdán</strong></div>
                <div><span>Confirmación</span><strong>Llama al 245 452 2325</strong></div>
                <div><span>Correo de reservaciones</span><a href="mailto:restaurantepetricor55@gmail.com">restaurantepetricor55@gmail.com</a></div>
            </div>
            <p class="reservation-policy-note">Para confirmar directamente, llama o escribe al restaurante. No se envían correos automáticos desde esta aplicación.</p>
            <figure class="reservation-photo">
                <img src="/assets/images/petricor-plato.jpg" alt="Fotografía de comida publicada por Restaurante Petricor" loading="lazy">
                <figcaption>Fotografía publicada por Petricor Restaurante</figcaption>
            </figure>
        </div>
        <form method="post" class="form-card form-grid" data-validate="reservation">
            <div class="form-card-heading full">
                <span>Tu visita</span>
                <p>Completa tus datos y preferencias.</p>
            </div>
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="reservation">
            <label>Nombre completo<input name="nombre" required minlength="3" maxlength="120" autocomplete="name" value="<?= h($user['name'] ?? '') ?>"></label>
            <label>Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="email" value="<?= h($user['email'] ?? '') ?>"></label>
            <label>Teléfono de contacto<input type="tel" name="telefono" required maxlength="25" autocomplete="tel"></label>
            <label>Fecha de visita<input type="date" name="fecha" required min="<?= h(date('Y-m-d')) ?>"></label>
            <label>Hora solicitada<input type="time" name="hora" required></label>
            <label>Número de personas<select name="personas" required><?php for ($i = 1; $i <= 20; $i++): ?><option value="<?= $i ?>"><?= $i ?> <?= $i === 1 ? 'persona' : 'personas' ?></option><?php endfor; ?></select></label>
            <label class="full">Notas para recibirte<textarea name="notas" maxlength="300" rows="3" placeholder="Alergias, celebración u otra preferencia"></textarea></label>
            <p class="form-feedback full" data-form-feedback role="alert" hidden></p>
            <button class="button full" type="submit">Solicitar reservación <span aria-hidden="true">↗</span></button>
            <p class="form-hint full">Tus datos se guardan en la base de datos de este sitio para gestionar la solicitud. Para confirmar, contacta directamente al restaurante.</p>
        </form>
    </div>
</section>
