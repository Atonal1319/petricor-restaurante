<?php
$offerCategories = [
    ['name' => 'Entradas', 'description' => 'Opciones para comenzar y compartir.'],
    ['name' => 'Tostas', 'description' => 'Jamón serrano o salmón.'],
    ['name' => 'Yakimeshi', 'description' => 'Arrachera, pollo, camarón o mixto.'],
    ['name' => 'Teppanyaki', 'description' => 'Arrachera, pollo, camarón o mixto.'],
    ['name' => 'Ensaladas', 'description' => 'Fresa, Mango y Petricor.'],
    ['name' => 'Guarniciones', 'description' => 'Consulta las opciones extra.'],
    ['name' => 'Pastas', 'description' => 'Udon, Spaguetti boloñegsa y fusilli.'],
    ['name' => 'Platos fuertes', 'description' => 'Salmón, arrachera y camarones.'],
    ['name' => 'Rollos salados', 'description' => 'Philadelphia, California, Empanizado y Salmón.'],
    ['name' => 'Rollos dulces', 'description' => 'Piña, Fresa y Mango.'],
    ['name' => 'Snacks', 'description' => 'Hamburguesas, alitas y papas.'],
    ['name' => 'Conos', 'description' => 'Cangrejo, camarón o surimi.'],
    ['name' => 'Paquetes', 'description' => 'Pregunta por los paquetes disponibles.'],
    ['name' => 'Bebidas', 'description' => 'Bebidas frías, calientes y de mixología.'],
];
$offerCategories = array_values(array_filter(
    $offerCategories,
    static fn (array $category): bool => array_filter(
        $dishes,
        static fn (array $dish): bool => $dish['categoria'] === $category['name']
            && (int) $dish['disponible'] === 1
    ) !== []
));
$offerGridColumns = max(1, min(count($offerCategories), 2));
$offerGridColumnsWide = max(1, min(count($offerCategories), 4));
?>
<section class="home-hero">
    <img class="hero-art" src="/assets/images/petricor-plato.jpg" alt="Platillo fotografiado por Restaurante Petricor y publicado en su perfil de Google Maps" fetchpriority="high">
    <div class="hero-shade"></div>
    <div class="container home-hero-content">
        <p class="eyebrow"><span class="eyebrow-line"></span> Ciudad Serdán · Puebla</p>
        <h1>Petricor<br><em>Restaurante.</em></h1>
        <p class="hero-copy">Un lugar para disfrutar algo diferente, compartir la mesa y hacer espacio para un momento especial.</p>
        <div class="hero-actions">
            <a class="button" href="/?page=menu">Conoce la propuesta <span aria-hidden="true">↗</span></a>
            <a class="text-link light-link" href="https://share.google/wEEAMPa3m1ZNdeIJH" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
        </div>
        <div class="hero-note">
            <span class="hero-note-mark">✳</span>
            <span>Desayunos, comidas<br><strong>y opciones para compartir.</strong></span>
        </div>
    </div>
    <a class="hero-scroll" href="#bienvenida"><span></span> Descubre Petricor</a>
    <div class="hero-index">01 <span>/</span> 01</div>
</section>

<section class="welcome-section" id="bienvenida">
    <div class="container welcome-grid">
        <div class="welcome-visual petricor-brand-visual">
            <img src="/assets/images/petricor-perfil.jpg" alt="Identidad gráfica de Petricor Restaurante" loading="lazy">
            <span class="section-number">01</span>
        </div>
        <div class="welcome-copy">
            <p class="eyebrow"><span class="eyebrow-line"></span> Sobre Petricor</p>
            <h2>Un lugar para<br><em>encontrarse.</em></h2>
            <p>La idea es sencilla: ofrecer un espacio donde cada visita tenga su propio plan. Un desayuno en familia, una salida en pareja o una comida para compartir con amigos.</p>
            <h3>Sabores para elegir a tu manera.</h3>
            <p>En la carta conviven yakimeshi y teppanyaki, ensaladas, pastas, platos fuertes, rollos salados y dulces, además de snacks. También hay desayunos y paquetes; consulta directamente las opciones y precios vigentes.</p>
            <blockquote class="welcome-quote">Un buen momento también se sirve a la mesa.</blockquote>
            <a class="text-link" href="/?page=story">Conoce nuestra propuesta <span aria-hidden="true">⟶</span></a>
        </div>
    </div>
</section>

<section class="home-categories petricor-offers">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow"><span class="eyebrow-line"></span> Una carta variada</p>
                <h2>¿Qué se te<br><em>antoja hoy?</em></h2>
            </div>
            <div class="section-heading-aside">
                <p>La oferta incluye desayunos, comidas y opciones para compartir. Confirma la carta y los precios directamente con el restaurante.</p>
                <a class="text-link" href="/?page=menu">Ver información del menú <span aria-hidden="true">⟶</span></a>
            </div>
        </div>
        <div class="petricor-offer-grid" style="--offer-grid-columns: <?= $offerGridColumns ?>; --offer-grid-columns-wide: <?= $offerGridColumnsWide ?>;">
            <?php foreach ($offerCategories as $index => $category): ?>
                <?php
                $categoryTarget = $category['name'] === 'Bebidas'
                    ? 'bebidas'
                    : 'menu-category-' . strtolower(str_replace(' ', '-', $category['name']));
                ?>
                <a class="petricor-offer-card" href="/?page=menu#<?= h($categoryTarget) ?>">
                    <span class="petricor-offer-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <strong><?= h($category['name']) ?></strong>
                    <span><?= h($category['description']) ?></span>
                    <span class="home-category-arrow" aria-hidden="true">↗</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="experience-teaser home-atmosphere petricor-atmosphere">
    <div class="container experience-teaser-inner">
        <div>
            <p class="eyebrow"><span class="eyebrow-line"></span> Para cada ocasión</p>
            <h2>De un desayuno<br>a una <em>buena sobremesa.</em></h2>
        </div>
        <div class="experience-teaser-aside">
            <p>Ven en pareja, con la familia o con amigos. Para conocer los paquetes disponibles, sus detalles y precios, pregunta directamente al equipo.</p>
            <a class="text-link light-link" href="/?page=experiences">Desayunos y reuniones <span aria-hidden="true">⟶</span></a>
        </div>
    </div>
</section>

<section class="signature-section" id="especialidades">
    <div class="container petricor-menu-callout">
        <div>
            <p class="eyebrow"><span class="eyebrow-line"></span> De la cocina de Petricor</p>
            <h2>Una mesa,<br><em>muchas posibilidades.</em></h2>
            <p>Rollos, preparaciones con arroz, platos fuertes, pastas y más. La carta completa cambia según las opciones vigentes del restaurante; consúltala antes de ordenar.</p>
            <a class="button" href="tel:+522454522325">Llamar para menú y precios <span aria-hidden="true">↗</span></a>
        </div>
        <figure class="petricor-menu-photo">
            <img src="/assets/images/petricor-plato.jpg" alt="Platillo fotografiado por Restaurante Petricor" loading="lazy">
            <figcaption>Fotografía publicada por Restaurante Petricor en su ficha de Google Maps.</figcaption>
        </figure>
    </div>
</section>

<section class="home-metrics petricor-highlights">
    <div class="container">
        <p class="eyebrow"><span class="eyebrow-line"></span> Encuentra tu favorito</p>
        <div class="home-metrics-grid">
            <article class="home-metric"><strong>Desayunos</strong><span>Opciones para comenzar el día</span></article>
            <article class="home-metric"><strong>Comidas</strong><span>Variedad para distintos gustos</span></article>
            <article class="home-metric"><strong>Rollos</strong><span>Alternativas saladas y dulces</span></article>
            <article class="home-metric"><strong>Paquetes</strong><span>Consulta qué está disponible</span></article>
        </div>
    </div>
</section>

<section class="home-gallery" id="galeria">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow"><span class="eyebrow-line"></span> Restaurante Petricor</p>
                <h2>Un momento<br><em>para compartir.</em></h2>
            </div>
            <div class="section-heading-aside">
                <p>Estamos en el Centro de Serdán, Puebla. Consulta la ubicación y planea tu visita.</p>
                <a class="text-link" href="/?page=contact">Ver contacto y ubicación <span aria-hidden="true">⟶</span></a>
            </div>
        </div>
        <div class="petricor-gallery-feature">
            <div>
                <span>Visítanos</span>
                <strong>C. 5 Pte. 105<br>Centro de Serdán</strong>
                <a class="text-link light-link" href="https://share.google/wEEAMPa3m1ZNdeIJH" target="_blank" rel="noopener noreferrer">Abrir en Google Maps <span aria-hidden="true">↗</span></a>
                <a class="text-link light-link" href="https://www.facebook.com/profile.php?id=61566990253664&amp;sk=photos" target="_blank" rel="noopener noreferrer">Visitar Facebook <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <div class="home-gallery-grid" aria-label="Fotografías publicadas por Petricor Restaurante">
            <figure class="gallery-frame gallery-frame-tall">
                <img src="/assets/images/petricor-publicacion-plato.jpg" alt="Platillo servido en mesa, en una fotografía publicada por Petricor Restaurante" loading="lazy">
                <figcaption><span>Publicación oficial</span>Un platillo de Petricor</figcaption>
            </figure>
            <figure class="gallery-frame">
                <img src="/assets/images/petricor-publicacion-pastas.jpg" alt="Dos platos de pasta junto a la identidad de Petricor Restaurante" loading="lazy">
                <figcaption><span>Publicación oficial</span>Preparaciones de la casa</figcaption>
            </figure>
            <figure class="gallery-frame">
                <img src="/assets/images/petricor-publicacion-bebida.jpg" alt="Bebida con fruta en una fotografía publicada por Petricor Restaurante" loading="lazy">
                <figcaption><span>Publicación oficial</span>Una bebida para acompañar</figcaption>
            </figure>
            <figure class="gallery-frame">
                <img src="/assets/images/petricor-facebook-04.jpg" alt="Interior del restaurante Petricor" loading="lazy">
                <figcaption><span>Ambiente oficial</span>El espacio de Petricor</figcaption>
            </figure>
            <figure class="gallery-frame">
                <img src="/assets/images/petricor-facebook-05.jpg" alt="Vista del interior de Petricor Restaurante" loading="lazy">
                <figcaption><span>Ambiente oficial</span>Para compartir tu momento</figcaption>
            </figure>
            <figure class="gallery-frame">
                <img src="/assets/images/photography/interior.jpg" alt="Referencia visual de ambiente contemporáneo para hospitalidad" loading="lazy">
                <figcaption><span>Referencia visual</span>Atmosfera para disfrutar</figcaption>
            </figure>
        </div>
    </div>
</section>

<section class="home-conversions">
    <div class="container home-conversions-grid">
        <article class="home-conversion-card home-conversion-reservation">
            <p class="eyebrow"><span class="eyebrow-line"></span> Planea tu visita</p>
            <h2>¿Nos vemos <em>pronto?</em></h2>
            <p>C. 5 Pte. 105, Centro de Serdán, 75520 Cdad. Serdán, Pue.</p>
            <a class="button" href="/?page=reservation">Solicitar reservación <span aria-hidden="true">↗</span></a>
        </article>
        <article class="home-conversion-card home-conversion-order">
            <p class="eyebrow"><span class="eyebrow-line"></span> Atención directa</p>
            <h2>Pregunta por<br><em>la carta vigente.</em></h2>
            <p>Consulta desayunos, paquetes, disponibilidad y precios directamente con Petricor.</p>
            <a class="button button-outline-dark" href="tel:+522454522325">Llamar al restaurante <span aria-hidden="true">↗</span></a>
        </article>
    </div>
</section>
