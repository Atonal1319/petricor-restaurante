<section class="section">
    <div class="container">
        <p class="eyebrow">Cuenta personal</p>
        <h1 class="page-title">Hola, <?= h($user['name']) ?></h1>
        <p>Sesión iniciada como <strong><?= h($user['role']) ?></strong> · <?= h($user['email']) ?></p>
        <div class="account-links">
            <a class="button" href="/?page=orders">Consultar pedidos</a>
            <a class="button button-outline-dark" href="/?page=reservation">Solicitar reservación</a>
        </div>
    </div>
</section>
