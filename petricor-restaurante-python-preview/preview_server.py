#!/usr/bin/env python3
"""
Servidor de previsualización local para Petricor Restaurante (sin XAMPP/PHP/MySQL).
Sirve los recursos originales de ../petricor-restaurante/public/assets y renderiza
las vistas con los datos del catálogo de scripts/seed.php en memoria.
"""
import html
import mimetypes
import os
import secrets
import urllib.parse
from datetime import datetime
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path

_BASE_PARENT = Path(__file__).resolve().parent.parent
if (_BASE_PARENT / "public").is_dir() and (_BASE_PARENT / "src" / "views").is_dir():
    REPO_DIR = _BASE_PARENT
else:
    REPO_DIR = _BASE_PARENT / "petricor-restaurante"
PUBLIC_DIR = REPO_DIR / "public"
VIEWS_DIR = REPO_DIR / "src" / "views"


def h(val) -> str:
    if val is None:
        return ""
    return html.escape(str(val), quote=True)


CATEGORY_NAMES = [
    "Entradas",
    "Tostas",
    "Yakimeshi",
    "Teppanyaki",
    "Ensaladas",
    "Guarniciones",
    "Pastas",
    "Platos fuertes",
    "Rollos salados",
    "Rollos dulces",
    "Snacks",
    "Conos",
    "Desayunos",
    "Paquetes",
    "Bebidas",
]

CATEGORIES = [
    {"id": idx, "nombre": name, "activa": 1}
    for idx, name in enumerate(CATEGORY_NAMES, start=1)
]

CATEGORY_DESCRIPTIONS = {
    "Entradas": "Opciones para comenzar y compartir.",
    "Tostas": "Jamón serrano o salmón con pan, aderezo y aguacate.",
    "Yakimeshi": "Preparaciones con arrachera, pollo, camarón o mixtas.",
    "Teppanyaki": "Preparaciones con arrachera, pollo, camarón o mixtas.",
    "Ensaladas": "Ensaladas Fresa, Mango y Petricor.",
    "Guarniciones": "Opciones al horno o salteadas; $45 por guarnición extra.",
    "Pastas": "Udon, Spaguetti boloñegsa y fusilli.",
    "Platos fuertes": "Salmón a la plancha, arrachera y camarones.",
    "Rollos salados": "Philadelphia, California, Empanizado y Salmón.",
    "Rollos dulces": "Piña, Fresa y Mango.",
    "Snacks": "Hamburguesas, alitas y papas.",
    "Conos": "Conos de cangrejo, camarón o surimi.",
    "Desayunos": "Consulta las opciones y paquetes vigentes.",
    "Paquetes": "Pregunta por los paquetes disponibles.",
    "Bebidas": "Consulta las bebidas disponibles.",
}

OFFER_CATEGORIES = [
    {"name": "Entradas", "description": "Opciones para comenzar y compartir."},
    {"name": "Tostas", "description": "Jamón serrano o salmón."},
    {"name": "Yakimeshi", "description": "Arrachera, pollo, camarón o mixto."},
    {"name": "Teppanyaki", "description": "Arrachera, pollo, camarón o mixto."},
    {"name": "Ensaladas", "description": "Fresa, Mango y Petricor."},
    {"name": "Guarniciones", "description": "Consulta las opciones extra."},
    {"name": "Pastas", "description": "Udon, Spaguetti boloñegsa y fusilli."},
    {"name": "Platos fuertes", "description": "Salmón, arrachera y camarones."},
    {"name": "Rollos salados", "description": "Philadelphia, California, Empanizado y Salmón."},
    {"name": "Rollos dulces", "description": "Piña, Fresa y Mango."},
    {"name": "Snacks", "description": "Hamburguesas, alitas y papas."},
    {"name": "Conos", "description": "Cangrejo, camarón o surimi."},
    {"name": "Desayunos y paquetes", "description": "Consulta opciones y precios."},
    {"name": "Bebidas", "description": "Pregunta por las bebidas disponibles."},
]

RAW_DISHES = [
    ("Entradas", "Kushiagues de plátano (4 pzas)", "Rellenos de queso crema y empanizados.", 99),
    ("Entradas", "Brochetas de queso Gouda (6 pzas)", "Brochetas empanizadas.", 99),
    ("Tostas", "Tosta de jamón serrano (3 pzas)", "Pan, aderezo y aguacate.", 110),
    ("Tostas", "Tosta de salmón", "Pan, aderezo y aguacate.", 120),
    ("Yakimeshi", "Yakimeshi de arrachera", "Calabaza, cebolla y zanahoria.", 120),
    ("Yakimeshi", "Yakimeshi de pollo", "Calabaza, cebolla y zanahoria.", 120),
    ("Yakimeshi", "Yakimeshi de camarón", "Calabaza, cebolla y zanahoria.", 120),
    ("Yakimeshi", "Yakimeshi mixto", "Calabaza, cebolla y zanahoria.", 150),
    ("Teppanyaki", "Teppanyaki de arrachera", "Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.", 120),
    ("Teppanyaki", "Teppanyaki de pollo", "Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.", 120),
    ("Teppanyaki", "Teppanyaki de camarón", "Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.", 120),
    ("Teppanyaki", "Teppanyaki mixto", "Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.", 150),
    ("Ensaladas", "Ensalada Fresa", "Manzana verde, arándanos, queso de cabra, jamón serrano, lechugas y aceite de oliva.", 99),
    ("Ensaladas", "Ensalada Mango", "Almendra fileteada tostada, nuez tostada, lechugas, jícama y espinacas.", 99),
    ("Ensaladas", "Ensalada Petricor", "Lechugas, jitomate, aguacate, queso panela y atún.", 99),
    ("Guarniciones", "Papa al horno gratinada (extra)", "Guarnición extra.", 45),
    ("Guarniciones", "Calabaza al horno gratinada (extra)", "Guarnición extra.", 45),
    ("Guarniciones", "Verduras salteadas a la mantequilla (extra)", "Guarnición extra.", 45),
    ("Platos fuertes", "Salmón a la plancha", "", 180),
    ("Platos fuertes", "Arrachera a la plancha", "", 160),
    ("Platos fuertes", "Camarones al mojo y mantequilla", "", 155),
    ("Snacks", "Hamburguesa clásica", "", 70),
    ("Snacks", "Hamburguesa de arrachera", "", 110),
    ("Snacks", "Hamburguesa Petricor", "Incluye papas.", 155),
    ("Snacks", "Alitas", "", 70),
    ("Snacks", "Papas a la francesa", "Queso amarillo, catsup y salsa Valentina.", 70),
    ("Pastas", "Udon", "Aderezo, zanahoria y cebollín. Aderezo dulce o salado.", 120),
    ("Pastas", "Spaguetti boloñegsa", "", 99),
    ("Pastas", "Fusilli", "Salami, pepperoni y salsa de tomate.", 99),
    ("Rollos salados", "Philadelphia", "Cangrejo, pepino, queso crema y aguacate.", 120),
    ("Rollos salados", "California", "Surimi, pepino, aguacate, queso crema y ajonjolí.", 115),
    ("Rollos salados", "Empanizado", "Arrachera, queso crema, pepino y aguacate.", 120),
    ("Rollos salados", "Salmón", "Aguacate, cebollín, queso crema y surimi.", 135),
    ("Rollos dulces", "Piña", "Queso crema y piña caramelizada.", 120),
    ("Rollos dulces", "Fresa", "Surimi, queso crema y mermelada de fresa.", 120),
    ("Rollos dulces", "Mango", "Surimi, queso crema y mango.", 120),
    ("Conos", "Cono de cangrejo", "Arroz, queso crema y pepino.", 60),
    ("Conos", "Cono de camarón", "Arroz, queso crema y pepino.", 60),
    ("Conos", "Cono de surimi", "Arroz, queso crema y pepino.", 60),
]

DISHES = [
    {
        "id": idx,
        "nombre": nombre,
        "categoria": cat,
        "descripcion": desc,
        "precio": float(precio),
        "costo_estimado": round(float(precio) * 0.35, 2),
        "disponible": 1,
    }
    for idx, (cat, nombre, desc, precio) in enumerate(RAW_DISHES, start=1)
]

DISH_VISUALS = {
    "Kushiagues de plátano (4 pzas)": ("/assets/images/dishes/kushiagues.jpg", "Referencia visual"),
    "Brochetas de queso Gouda (6 pzas)": ("/assets/images/dishes/gouda-brochetas.jpg", "Referencia visual"),
    "Tosta de jamón serrano (3 pzas)": ("/assets/images/dishes/tosta-serrano.jpg", "Referencia visual"),
    "Tosta de salmón": ("/assets/images/dishes/tosta-salmon.jpg", "Referencia visual"),
    "Yakimeshi de arrachera": ("/assets/images/dishes/yakimeshi-arrachera.jpg", "Referencia visual"),
    "Yakimeshi de pollo": ("/assets/images/dishes/yakimeshi-pollo.jpg", "Referencia visual"),
    "Yakimeshi de camarón": ("/assets/images/dishes/yakimeshi-camaron.jpg", "Referencia visual"),
    "Yakimeshi mixto": ("/assets/images/dishes/yakimeshi-mixto.jpg", "Referencia visual"),
    "Teppanyaki de arrachera": ("/assets/images/dishes/teppanyaki-arrachera.jpg", "Referencia visual"),
    "Teppanyaki de pollo": ("/assets/images/dishes/teppanyaki-pollo.jpg", "Referencia visual"),
    "Teppanyaki de camarón": ("/assets/images/dishes/teppanyaki-camaron.jpg", "Referencia visual"),
    "Teppanyaki mixto": ("/assets/images/dishes/teppanyaki-mixto.jpg", "Referencia visual"),
    "Ensalada Fresa": ("/assets/images/dishes/ensalada-fresa.jpg", "Referencia visual"),
    "Ensalada Mango": ("/assets/images/dishes/ensalada-mango.jpg", "Referencia visual"),
    "Ensalada Petricor": ("/assets/images/dishes/ensalada-petricor.jpg", "Referencia visual"),
    "Papa al horno gratinada (extra)": ("/assets/images/dishes/papa-horno.jpg", "Referencia visual"),
    "Calabaza al horno gratinada (extra)": ("/assets/images/dishes/calabaza-horno.jpg", "Referencia visual"),
    "Verduras salteadas a la mantequilla (extra)": ("/assets/images/dishes/verduras.jpg", "Referencia visual"),
    "Salmón a la plancha": ("/assets/images/dishes/salmon-plancha.jpg", "Referencia visual"),
    "Arrachera a la plancha": ("/assets/images/dishes/arrachera-plancha.jpg", "Referencia visual"),
    "Camarones al mojo y mantequilla": ("/assets/images/dishes/camarones-mantequilla.jpg", "Referencia visual"),
    "Hamburguesa clásica": ("/assets/images/dishes/hamburguesa-clasica.jpg", "Referencia visual"),
    "Hamburguesa de arrachera": ("/assets/images/dishes/hamburguesa-arrachera.jpg", "Referencia visual"),
    "Hamburguesa Petricor": ("/assets/images/dishes/hamburguesa-petricor.jpg", "Referencia visual"),
    "Alitas": ("/assets/images/dishes/alitas.jpg", "Referencia visual"),
    "Papas a la francesa": ("/assets/images/dishes/papas-francesa.jpg", "Referencia visual"),
    "Udon": ("/assets/images/dishes/udon.jpg", "Referencia visual"),
    "Spaguetti boloñegsa": ("/assets/images/dishes/spaguetti.jpg", "Referencia visual"),
    "Fusilli": ("/assets/images/dishes/fusilli.jpg", "Referencia visual"),
    "Philadelphia": ("/assets/images/dishes/rollo-philadelphia.jpg", "Referencia visual"),
    "California": ("/assets/images/dishes/rollo-california.jpg", "Referencia visual"),
    "Empanizado": ("/assets/images/dishes/rollo-empanizado.jpg", "Referencia visual"),
    "Salmón": ("/assets/images/dishes/rollo-salmon.jpg", "Referencia visual"),
    "Piña": ("/assets/images/dishes/rollo-pina.jpg", "Referencia visual"),
    "Fresa": ("/assets/images/dishes/rollo-fresa.jpg", "Referencia visual"),
    "Mango": ("/assets/images/dishes/rollo-mango.jpg", "Referencia visual"),
    "Cono de cangrejo": ("/assets/images/dishes/cono-cangrejo.jpg", "Referencia visual"),
    "Cono de camarón": ("/assets/images/dishes/cono-camaron.jpg", "Referencia visual"),
    "Cono de surimi": ("/assets/images/dishes/cono-surimi.jpg", "Referencia visual"),
}

INGREDIENTS = [
    {"id": 1, "nombre": "Salmón fresco", "unidad": "kg", "stock": 6.5, "stock_minimo": 2.0, "costo_unitario": 380.0},
    {"id": 2, "nombre": "Arrachera", "unidad": "kg", "stock": 9.0, "stock_minimo": 3.0, "costo_unitario": 295.0},
    {"id": 3, "nombre": "Camarón limpio", "unidad": "kg", "stock": 4.0, "stock_minimo": 2.0, "costo_unitario": 310.0},
    {"id": 4, "nombre": "Arroz para sushi", "unidad": "kg", "stock": 14.0, "stock_minimo": 4.0, "costo_unitario": 58.0},
    {"id": 5, "nombre": "Queso crema", "unidad": "kg", "stock": 2.0, "stock_minimo": 2.5, "costo_unitario": 145.0},
    {"id": 6, "nombre": "Aguacate", "unidad": "kg", "stock": 5.5, "stock_minimo": 2.0, "costo_unitario": 75.0},
    {"id": 7, "nombre": "Alga nori", "unidad": "paquete", "stock": 8.0, "stock_minimo": 3.0, "costo_unitario": 90.0},
    {"id": 8, "nombre": "Pasta Udon", "unidad": "kg", "stock": 4.5, "stock_minimo": 1.5, "costo_unitario": 115.0},
]

RESERVATIONS = [
    {
        "id": 1,
        "fecha_hora": "2026-11-30 14:30:00",
        "nombre_cliente": "Sofía Morales",
        "email_cliente": "sofia@example.test",
        "telefono": "245 100 2030",
        "personas": 4,
        "notas": "Mesa familiar cerca de la ventana.",
        "estado": "solicitada",
    },
    {
        "id": 2,
        "fecha_hora": "2026-12-01 19:00:00",
        "nombre_cliente": "Carlos Hernández",
        "email_cliente": "carlos@example.test",
        "telefono": "245 200 4050",
        "personas": 2,
        "notas": "Cena en pareja.",
        "estado": "confirmada",
    },
]

ORDERS = [
    {
        "id": 1,
        "usuario_id": 2,
        "cliente": "Cliente Demo",
        "creado_en": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "total": 300.0,
        "estado": "nuevo",
        "items": [
            {"cantidad": 1, "precio_unitario": 180.0, "nombre": "Salmón a la plancha"},
            {"cantidad": 1, "precio_unitario": 120.0, "nombre": "Philadelphia"},
        ],
    }
]

MOVEMENTS = [
    {
        "creado_en": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "ingrediente": "Salmón fresco",
        "tipo": "entrada",
        "cantidad": 3.0,
        "unidad": "kg",
        "nota": "Compra matutina",
        "usuario": "Administrador",
    }
]

PAYMENTS = [
    {"id": 1, "pedido_id": 1, "metodo": "tarjeta", "importe": 300.0}
]

CURRENT_STATE = {
    "user": None,
    "flash": None,
    "csrf": secrets.token_hex(32),
}

PAGE_TITLES = {
    "home": "Restaurante en Ciudad Serdán",
    "menu": "Menú",
    "story": "Sobre Petricor",
    "experiences": "Desayunos y reuniones",
    "contact": "Ubicación y contacto",
    "reservation": "Reservaciones",
    "login": "Iniciar sesión",
    "register": "Crear cuenta",
    "account": "Mi cuenta",
    "reservations": "Reservaciones",
    "orders": "Pedidos",
    "menu_admin": "Administrar menú",
    "inventory": "Inventario",
    "reports": "Reportes",
}

PAGE_DESCRIPTIONS = {
    "home": "Conoce Petricor Restaurante en Ciudad Serdán, Puebla: desayunos, rollos, yakimeshi, teppanyaki y opciones para compartir.",
    "menu": "Consulta la oferta de Petricor Restaurante y pregunta por la carta y los precios vigentes.",
    "story": "Conoce la propuesta de Petricor Restaurante en Ciudad Serdán, Puebla.",
    "experiences": "Conoce las opciones de desayuno, paquetes y reuniones de Petricor Restaurante.",
    "contact": "Dirección, teléfono, correo de reservaciones y enlaces oficiales de Petricor Restaurante.",
    "reservation": "Registra una solicitud de reservación para Petricor Restaurante en Ciudad Serdán.",
}

PRIVATE_PAGES = {"account", "reservations", "orders", "menu_admin", "inventory", "reports"}
STAFF_ROLES = {"administrador", "gerente", "mesero", "cocinero"}


def csrf_token() -> str:
    return CURRENT_STATE["csrf"]


def render_static_view(page: str) -> str:
    view_path = VIEWS_DIR / f"{page}.php"
    if view_path.is_file():
        return view_path.read_text(encoding="utf-8")
    return ""


def render_home() -> str:
    cards = []
    for idx, cat in enumerate(OFFER_CATEGORIES, start=1):
        has_dishes = any(
            d["categoria"] == cat["name"] and int(d["disponible"]) == 1 for d in DISHES
        )
        cat_target = (
            "menu-category-" + cat["name"].lower().replace(" ", "-")
            if has_dishes
            else "menu-catalog"
        )
        cards.append(
            f'<a class="petricor-offer-card" href="/?page=menu#{h(cat_target)}">'
            f'<span class="petricor-offer-number">{idx:02d}</span>'
            f'<strong>{h(cat["name"])}</strong>'
            f'<span>{h(cat["description"])}</span>'
            f'<span class="home-category-arrow" aria-hidden="true">↗</span>'
            f'</a>'
        )
    cards_html = "\n".join(cards)
    return f"""<section class="home-hero">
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
        <div class="petricor-offer-grid">
            {cards_html}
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
</section>"""


def render_menu(user) -> str:
    available = [d for d in DISHES if int(d["disponible"]) == 1]
    menu_categories = [
        c for c in CATEGORIES if any(d["categoria"] == c["nombre"] for d in available)
    ]

    tabs = [
        f'<button class="menu-filter active" type="button" data-menu-filter="all" aria-pressed="true">'
        f'Todo <span>{len(available)}</span></button>'
    ]
    for cat in menu_categories:
        cnt = sum(1 for d in available if d["categoria"] == cat["nombre"])
        tabs.append(
            f'<button class="menu-filter" type="button" data-menu-filter="{h(cat["nombre"])}" aria-pressed="false">'
            f'{h(cat["nombre"])} <span>{cnt}</span></button>'
        )

    sections = []
    for idx, cat in enumerate(menu_categories, start=1):
        cat_dishes = [d for d in available if d["categoria"] == cat["nombre"]]
        slug = cat["nombre"].lower().replace(" ", "-")
        desc = CATEGORY_DESCRIPTIONS.get(cat["nombre"], "Consulta disponibilidad con el restaurante.")
        count_label = "platillo" if len(cat_dishes) == 1 else "platillos"
        cards = []
        for dish in cat_dishes:
            img, img_label = DISH_VISUALS.get(
                dish["nombre"], ("/assets/images/petricor-plato.jpg", "Fotografía de Petricor")
            )
            search_str = f'{dish["nombre"]} {dish["descripcion"]} {dish["categoria"]}'.lower()
            desc_html = f'<p>{h(dish["descripcion"])}</p>' if dish["descripcion"] else ""
            if user and user["role"] == "cliente":
                action_html = (
                    f'<form method="post" action="/?page=orders" class="quick-order">'
                    f'<input type="hidden" name="csrf" value="{h(csrf_token())}">'
                    f'<input type="hidden" name="action" value="place_order">'
                    f'<input type="hidden" name="tipo" value="recoger">'
                    f'<label class="sr-only" for="menu-qty-{dish["id"]}">Cantidad de {h(dish["nombre"])}</label>'
                    f'<input id="menu-qty-{dish["id"]}" type="number" name="items[{dish["id"]}]" value="1" min="1" max="20">'
                    f'<button class="text-link" type="submit">Pedir <span aria-hidden="true">↗</span></button>'
                    f'</form>'
                )
            else:
                action_html = '<a class="text-link menu-order-link" href="/?page=login">Inicia sesión para pedir <span aria-hidden="true">↗</span></a>'

            cards.append(
                f'<article class="menu-item-card" data-menu-item data-category="{h(dish["categoria"])}" data-search="{h(search_str)}">'
                f'<figure class="menu-item-image">'
                f'<img src="{h(img)}" alt="Referencia visual de {h(dish["nombre"])}" loading="lazy">'
                f'<span class="menu-item-number">{dish["id"]:02d}</span>'
                f'<span class="menu-image-caption">{h(img_label)}</span>'
                f'</figure>'
                f'<div class="menu-item-copy">'
                f'<div class="signature-meta"><span>{h(dish["categoria"])}</span><span>Consulta disponibilidad</span></div>'
                f'<h3>{h(dish["nombre"])}</h3>'
                f'{desc_html}'
                f'<div class="menu-item-bottom">'
                f'<strong>${dish["precio"]:,.2f} <small>MXN</small></strong>'
                f'{action_html}'
                f'</div></div></article>'
            )
        sections.append(
            f'<section class="menu-category-section" id="menu-category-{h(slug)}" data-menu-section data-category="{h(cat["nombre"])}">'
            f'<header class="menu-category-heading">'
            f'<span class="menu-category-index">{idx:02d}</span>'
            f'<div><h2>{h(cat["nombre"])}</h2><p>{h(desc)}</p></div>'
            f'<span class="menu-category-count">{len(cat_dishes)} {count_label}</span>'
            f'</header>'
            f'<div class="menu-catalog-grid">{"".join(cards)}</div>'
            f'</section>'
        )

    return f"""<section class="page-hero menu-page-hero">
    <img class="page-hero-art" src="/assets/images/petricor-plato.jpg" alt="" fetchpriority="high">
    <div class="container page-hero-content">
        <p class="eyebrow"><span class="eyebrow-line"></span> Petricor Restaurante · Ciudad Serdán</p>
        <h1>Encuentra tu<br><em>próximo antojo.</em></h1>
        <p>Desayunos, comidas, rollos y opciones para compartir.</p>
        <div class="menu-hero-bottom">
            <a class="button" href="#menu-catalog">Conoce la oferta <span aria-hidden="true">↓</span></a>
            <span class="page-hero-footnote">Consulta directamente la carta y los precios vigentes</span>
        </div>
    </div>
</section>

<section class="menu-intro">
    <div class="container menu-intro-inner">
        <p>Variedad para<br><em>distintos momentos.</em></p>
        <div>
            <p>Esta carta muestra los platillos y precios transcritos de la información compartida por el equipo. Desayunos, paquetes y bebidas se consultan directamente; confirma vigencia, ingredientes y disponibilidad con el restaurante.</p>
            <a href="tel:+522454522325" class="text-link">Llamar al 245 452 2325 <span aria-hidden="true">⟶</span></a>
        </div>
    </div>
</section>

<section class="menu-browser" id="menu-catalog">
    <div class="container">
        <div class="menu-toolbar">
            <div class="menu-tabs" role="group" aria-label="Filtrar por categoría">
                {"".join(tabs)}
            </div>
            <label class="menu-search">
                <span class="sr-only">Buscar platillo</span>
                <input type="search" id="menu-search" placeholder="Buscar en la carta" autocomplete="off">
                <span aria-hidden="true">⌕</span>
            </label>
        </div>
        <p class="menu-results" id="menu-results" role="status">{len(available)} platillos disponibles</p>
        <div class="menu-sections">
            {"".join(sections)}
        </div>
        <p class="menu-empty" id="menu-empty" hidden>No encontramos platillos con ese filtro. Prueba otra búsqueda.</p>
    </div>
</section>

<section class="allergen-note">
    <div class="container allergen-note-inner">
        <span class="allergen-symbol">!</span>
        <p>¿Tienes alergias o restricciones alimentarias? <strong>Consulta los ingredientes directamente con el restaurante antes de ordenar.</strong></p>
        <a href="tel:+522454522325" class="text-link">Llamar <span aria-hidden="true">⟶</span></a>
    </div>
</section>"""


def render_reservation(user) -> str:
    today = datetime.now().strftime("%Y-%m-%d")
    options = "".join(
        f'<option value="{i}">{i} {"persona" if i == 1 else "personas"}</option>'
        for i in range(1, 21)
    )
    name = h(user["name"]) if user else ""
    email = h(user["email"]) if user else ""
    return f"""<section class="section">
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
        <form method="post" class="form-card form-grid">
            <div class="form-card-heading full">
                <span>Tu visita</span>
                <p>Completa tus datos y preferencias.</p>
            </div>
            <input type="hidden" name="csrf" value="{h(csrf_token())}">
            <input type="hidden" name="action" value="reservation">
            <label>Nombre completo<input name="nombre" required minlength="3" maxlength="120" autocomplete="name" value="{name}"></label>
            <label>Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="email" value="{email}"></label>
            <label>Teléfono de contacto<input type="tel" name="telefono" required maxlength="25" autocomplete="tel"></label>
            <label>Fecha de visita<input type="date" name="fecha" required min="{today}"></label>
            <label>Hora solicitada<input type="time" name="hora" required></label>
            <label>Número de personas<select name="personas" required>{options}</select></label>
            <label class="full">Notas para recibirte<textarea name="notas" maxlength="300" rows="3" placeholder="Alergias, celebración u otra preferencia"></textarea></label>
            <button class="button full" type="submit">Solicitar reservación <span aria-hidden="true">↗</span></button>
            <p class="form-hint full">Tus datos se guardan en memoria en este servidor de previsualización. Para confirmar, contacta directamente al restaurante.</p>
        </form>
    </div>
</section>"""


def render_login() -> str:
    return f"""<section class="section">
    <div class="container auth-wrap">
        <p class="eyebrow">Acceso seguro · Previsualización Python</p>
        <h1 class="page-title">Iniciar sesión</h1>
        <form method="post" class="form-card">
            <input type="hidden" name="csrf" value="{h(csrf_token())}">
            <input type="hidden" name="action" value="login">
            <label>Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="username" value="cliente.demo@example.test"></label>
            <label>Contraseña<input type="password" name="password" required autocomplete="current-password" value="PetricorDemo26!"></label>
            <label>Rol de prueba (solo preview)
                <select name="demo_role">
                    <option value="administrador">Administrador (acceso completo)</option>
                    <option value="cliente">Cliente (pedidos y reservas)</option>
                    <option value="gerente">Gerente</option>
                    <option value="mesero">Mesero</option>
                    <option value="cocinero">Cocinero</option>
                </select>
            </label>
            <button class="button" type="submit">Entrar</button>
            <p>¿Primera visita? <a href="/?page=register">Crea una cuenta</a>.</p>
        </form>
    </div>
</section>"""


def render_register() -> str:
    return f"""<section class="section">
    <div class="container auth-wrap">
        <p class="eyebrow">Únete a la mesa</p>
        <h1 class="page-title">Crear cuenta de cliente</h1>
        <form method="post" class="form-card">
            <input type="hidden" name="csrf" value="{h(csrf_token())}">
            <input type="hidden" name="action" value="register">
            <label>Nombre completo<input type="text" name="nombre" required minlength="3" maxlength="120" autocomplete="name"></label>
            <label>Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="email"></label>
            <label>Teléfono<input type="tel" name="telefono" maxlength="25" autocomplete="tel"></label>
            <label>Contraseña (mínimo 12 caracteres)<input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
            <button class="button" type="submit">Crear cuenta</button>
        </form>
    </div>
</section>"""


def render_account(user) -> str:
    return f"""<section class="section">
    <div class="container">
        <p class="eyebrow">Cuenta personal</p>
        <h1 class="page-title">Hola, {h(user["name"])}</h1>
        <p>Sesión iniciada como <strong>{h(user["role"])}</strong> · {h(user["email"])}</p>
        <div class="account-links">
            <a class="button" href="/?page=orders">Consultar pedidos</a>
            <a class="button button-outline-dark" href="/?page=reservation">Solicitar reservación</a>
        </div>
    </div>
</section>"""


def render_orders(user) -> str:
    is_staff = user["role"] in STAFF_ROLES
    eyebrow = "Operación" if is_staff else "Tu cuenta"
    visible = ORDERS if is_staff else [o for o in ORDERS if o["usuario_id"] == user["id"]]
    empty_html = "<p>Aún no hay pedidos registrados.</p>" if not visible else ""
    next_map = {
        "nuevo": [("preparacion", "Preparación"), ("cancelado", "Cancelar")],
        "preparacion": [("listo", "Listo"), ("cancelado", "Cancelar")],
        "listo": [("entregado", "Entregado"), ("cancelado", "Cancelar")],
    }
    rows = []
    for order in visible:
        items_html = "".join(
            f'<div>{int(it["cantidad"])} × {h(it["nombre"])}</div>' for it in order["items"]
        )
        next_states = next_map.get(order["estado"], [])
        if is_staff and next_states:
            opts = "".join(f'<option value="{h(v)}">{h(lbl)}</option>' for v, lbl in next_states)
            action_cell = (
                f'<form method="post" class="row-form">'
                f'<input type="hidden" name="csrf" value="{h(csrf_token())}">'
                f'<input type="hidden" name="action" value="order_status">'
                f'<input type="hidden" name="id" value="{int(order["id"])}">'
                f'<select name="estado" aria-label="Nuevo estado">{opts}</select>'
                f'<button class="button button-small" type="submit">Actualizar</button>'
                f'</form>'
            )
        else:
            action_cell = ""
        rows.append(
            f'<tr>'
            f'<td>#{int(order["id"])}</td>'
            f'<td>{h(order.get("cliente") or "Cliente")}</td>'
            f'<td>{h(order["creado_en"])}</td>'
            f'<td>{items_html}</td>'
            f'<td>${float(order["total"]):,.2f}</td>'
            f'<td><span class="status">{h(order["estado"])}</span></td>'
            f'<td>{action_cell}</td>'
            f'</tr>'
        )
    return f"""<section class="section">
    <div class="container">
        <p class="eyebrow">{eyebrow}</p>
        <h1 class="page-title">Pedidos</h1>
        {empty_html}
        <div class="table-wrap">
            <table>
                <thead><tr><th>Pedido</th><th>Cliente</th><th>Creado</th><th>Detalle</th><th>Total</th><th>Estado</th><th>Acción</th></tr></thead>
                <tbody>{"".join(rows)}</tbody>
            </table>
        </div>
    </div>
</section>"""


def render_reservations() -> str:
    next_map = {
        "solicitada": [("confirmada", "Confirmar"), ("cancelada", "Cancelar")],
        "confirmada": [("completada", "Completar"), ("cancelada", "Cancelar")],
    }
    rows = []
    for res in RESERVATIONS:
        next_states = next_map.get(res["estado"], [])
        if next_states:
            opts = "".join(f'<option value="{h(v)}">{h(lbl)}</option>' for v, lbl in next_states)
            action_cell = (
                f'<form method="post" class="row-form">'
                f'<input type="hidden" name="csrf" value="{h(csrf_token())}">'
                f'<input type="hidden" name="action" value="reservation_status">'
                f'<input type="hidden" name="id" value="{int(res["id"])}">'
                f'<select name="estado">{opts}</select>'
                f'<button class="button button-small" type="submit">Guardar</button>'
                f'</form>'
            )
        else:
            action_cell = ""
        rows.append(
            f'<tr>'
            f'<td>{h(res["fecha_hora"])}</td>'
            f'<td>{h(res["nombre_cliente"])}</td>'
            f'<td><a href="mailto:{h(res["email_cliente"])}">{h(res["email_cliente"])}</a><br>{h(res["telefono"])}</td>'
            f'<td>{int(res["personas"])}</td>'
            f'<td>{h(res["notas"])}</td>'
            f'<td><span class="status">{h(res["estado"])}</span></td>'
            f'<td>{action_cell}</td>'
            f'</tr>'
        )
    if not rows:
        rows.append('<tr><td colspan="7">No hay solicitudes todavía.</td></tr>')
    return f"""<section class="section">
    <div class="container">
        <p class="eyebrow">Atención al cliente</p>
        <h1 class="page-title">Solicitudes de reservación</h1>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha</th><th>Cliente</th><th>Contacto</th><th>Personas</th><th>Notas</th><th>Estado</th><th>Actualizar</th></tr></thead>
                <tbody>{"".join(rows)}</tbody>
            </table>
        </div>
    </div>
</section>"""


def render_menu_admin() -> str:
    cat_opts = "".join(f'<option value="{c["id"]}">{h(c["nombre"])}</option>' for c in CATEGORIES)
    cat_id_by_name = {c["nombre"]: c["id"] for c in CATEGORIES}
    cards = []
    for dish in DISHES:
        cid = cat_id_by_name.get(dish["categoria"], 1)
        status_txt = "Disponible" if int(dish["disponible"]) else "Pausado"
        toggle_txt = "Pausar venta" if int(dish["disponible"]) else "Volver a publicar"
        cards.append(
            f'<article class="menu-card">'
            f'<span class="menu-category">{h(dish["categoria"])} · {status_txt}</span>'
            f'<h3>{h(dish["nombre"])}</h3>'
            f'<p>{h(dish["descripcion"])}</p>'
            f'<form method="post" class="form-grid compact">'
            f'<input type="hidden" name="csrf" value="{h(csrf_token())}">'
            f'<input type="hidden" name="action" value="save_dish">'
            f'<input type="hidden" name="id" value="{dish["id"]}">'
            f'<label>Precio<input type="number" name="precio" value="{dish["precio"]}" min="0" step="0.01" required></label>'
            f'<label>Costo<input type="number" name="costo" value="{dish["costo_estimado"]}" min="0" step="0.01" required></label>'
            f'<input type="hidden" name="nombre" value="{h(dish["nombre"])}">'
            f'<input type="hidden" name="descripcion" value="{h(dish["descripcion"])}">'
            f'<input type="hidden" name="categoria_id" value="{cid}">'
            f'<button class="button button-small full" type="submit">Guardar cambios</button>'
            f'</form>'
            f'<form method="post">'
            f'<input type="hidden" name="csrf" value="{h(csrf_token())}">'
            f'<input type="hidden" name="action" value="toggle_dish">'
            f'<input type="hidden" name="id" value="{dish["id"]}">'
            f'<button class="button button-outline-dark button-small" type="submit">{toggle_txt}</button>'
            f'</form>'
            f'</article>'
        )
    return f"""<section class="section">
    <div class="container">
        <p class="eyebrow">Administración</p>
        <h1 class="page-title">Menú y disponibilidad</h1>
        <form method="post" class="form-card form-grid dish-editor">
            <input type="hidden" name="csrf" value="{h(csrf_token())}">
            <input type="hidden" name="action" value="save_dish">
            <label>Platillo<input name="nombre" required maxlength="120"></label>
            <label>Categoría<select name="categoria_id" required>{cat_opts}</select></label>
            <label>Precio de venta<input type="number" name="precio" min="0" step="0.01" required></label>
            <label>Costo estimado<input type="number" name="costo" min="0" step="0.01" required></label>
            <label class="full">Descripción<textarea name="descripcion" required maxlength="300" rows="2"></textarea></label>
            <button class="button full" type="submit">Agregar platillo</button>
        </form>
        <div class="menu-grid admin-menu-grid">{"".join(cards)}</div>
    </div>
</section>"""


def render_inventory() -> str:
    ing_rows = []
    for ing in INGREDIENTS:
        low = ing["stock"] <= ing["stock_minimo"]
        badge_cls = "status-warning" if low else ""
        badge_txt = "Reponer" if low else "Disponible"
        ing_rows.append(
            f'<tr>'
            f'<td>{h(ing["nombre"])}</td>'
            f'<td>{ing["stock"]:g} {h(ing["unidad"])}</td>'
            f'<td>{ing["stock_minimo"]:g} {h(ing["unidad"])}</td>'
            f'<td>${ing["costo_unitario"]:,.2f}</td>'
            f'<td><span class="status {badge_cls}">{badge_txt}</span></td>'
            f'<td>'
            f'<form method="post" class="row-form">'
            f'<input type="hidden" name="csrf" value="{h(csrf_token())}">'
            f'<input type="hidden" name="action" value="adjust_stock">'
            f'<input type="hidden" name="id" value="{ing["id"]}">'
            f'<select name="tipo"><option value="entrada">Entrada +</option><option value="ajuste">Fijar existencia</option></select>'
            f'<input type="number" name="cantidad" min="0.001" step="0.001" required aria-label="Cantidad">'
            f'<input type="text" name="nota" maxlength="255" placeholder="Nota">'
            f'<button class="button button-small" type="submit">Registrar</button>'
            f'</form></td></tr>'
        )
    mov_rows = [
        f'<tr><td>{h(m["creado_en"])}</td><td>{h(m["ingrediente"])}</td><td>{h(m["tipo"])}</td>'
        f'<td>{m["cantidad"]:g} {h(m["unidad"])}</td><td>{h(m["nota"])}</td><td>{h(m.get("usuario") or "Sistema")}</td></tr>'
        for m in MOVEMENTS
    ] or ['<tr><td colspan="6">Sin movimientos registrados.</td></tr>']
    return f"""<section class="section">
    <div class="container">
        <p class="eyebrow">Control de insumos</p>
        <h1 class="page-title">Inventario de cocina</h1>
        <p>Los ingresos y ajustes quedan asociados a un usuario y registrados en el historial.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ingrediente</th><th>Existencia</th><th>Mínimo</th><th>Costo / unidad</th><th>Estado</th><th>Registrar movimiento</th></tr></thead>
                <tbody>{"".join(ing_rows)}</tbody>
            </table>
        </div>
        <h2 class="subheading">Movimientos recientes</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha</th><th>Ingrediente</th><th>Tipo</th><th>Cantidad</th><th>Nota</th><th>Usuario</th></tr></thead>
                <tbody>{"".join(mov_rows)}</tbody>
            </table>
        </div>
    </div>
</section>"""


def render_reports() -> str:
    total_sales = sum(p["importe"] for p in PAYMENTS)
    low_stock = sum(1 for i in INGREDIENTS if i["stock"] <= i["stock_minimo"])
    pending_res = sum(1 for r in RESERVATIONS if r["estado"] == "solicitada")
    sales_by_dish = {}
    for order in ORDERS:
        if order["estado"] == "cancelado":
            continue
        for item in order["items"]:
            entry = sales_by_dish.setdefault(item["nombre"], {"unidades": 0, "venta": 0.0})
            entry["unidades"] += int(item["cantidad"])
            entry["venta"] += int(item["cantidad"]) * float(item["precio_unitario"])
    top_dishes = sorted(sales_by_dish.items(), key=lambda kv: kv[1]["unidades"], reverse=True)[:5]
    top_rows = [
        f'<tr><td>{h(name)}</td><td>{data["unidades"]}</td><td>${data["venta"]:,.2f} MXN</td></tr>'
        for name, data in top_dishes
    ] or ['<tr><td colspan="3">Aún no hay ventas.</td></tr>']
    return f"""<section class="section">
    <div class="container">
        <p class="eyebrow">Control de gestión</p>
        <h1 class="page-title">Resumen de operación</h1>
        <div class="stats-grid report-stats">
            <article><strong>${total_sales:,.2f}</strong><span>cobrado hoy (MXN)</span></article>
            <article><strong>${total_sales:,.2f}</strong><span>cobrado este mes (MXN)</span></article>
            <article><strong>{low_stock}</strong><span>insumos por reponer</span></article>
            <article><strong>{pending_res}</strong><span>reservaciones por confirmar</span></article>
        </div>
        <h2 class="subheading">Platillos con más unidades en los últimos 30 días</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Platillo</th><th>Unidades</th><th>Venta registrada</th></tr></thead>
                <tbody>{"".join(top_rows)}</tbody>
            </table>
        </div>
        <h2 class="subheading">Registrar pago de pedido</h2>
        <form method="post" class="form-card payment-form">
            <input type="hidden" name="csrf" value="{h(csrf_token())}">
            <input type="hidden" name="action" value="record_payment">
            <label>ID del pedido<input type="number" name="pedido_id" min="1" required></label>
            <label>Método<select name="metodo"><option value="efectivo">Efectivo</option><option value="tarjeta">Tarjeta (registro manual)</option><option value="transferencia">Transferencia</option></select></label>
            <button class="button" type="submit">Registrar pago</button>
            <p class="form-hint">Este registro es interno y no procesa cobros electrónicos.</p>
        </form>
    </div>
</section>"""


def render_layout(page: str, body: str, user, flash=None, error=None) -> str:
    title = PAGE_TITLES.get(page, "Petricor Restaurante")
    desc = PAGE_DESCRIPTIONS.get(page, "Petricor Restaurante en Ciudad Serdán, Puebla.")
    robots = '<meta name="robots" content="noindex, nofollow">' if page in PRIVATE_PAGES else ""

    nav_user = []
    if user:
        first_name = user["name"].split(" ")[0]
        nav_user.append(f'<a class="account-link" href="/?page=account">Hola, {h(first_name)}</a>')
        if user["role"] in STAFF_ROLES:
            nav_user.append('<a class="staff-link" href="/?page=orders">Pedidos</a>')
        if user["role"] in {"administrador", "gerente", "mesero"}:
            nav_user.append('<a class="staff-link" href="/?page=reservations">Reservas</a>')
        if user["role"] in {"administrador", "gerente"}:
            nav_user.append('<a class="staff-link" href="/?page=menu_admin">Gestión</a>')
            nav_user.append('<a class="staff-link" href="/?page=reports">Reportes</a>')
        if user["role"] in {"administrador", "gerente", "cocinero"}:
            nav_user.append('<a class="staff-link" href="/?page=inventory">Inventario</a>')
        nav_user.append(
            f'<form method="post" class="inline-form logout-form">'
            f'<input type="hidden" name="csrf" value="{h(csrf_token())}">'
            f'<input type="hidden" name="action" value="logout">'
            f'<button class="nav-logout" type="submit">Salir</button>'
            f'</form>'
        )
    else:
        nav_user.append('<a class="login-link" href="/?page=login">Ingresar</a>')

    error_html = f'<div class="container notice error" role="alert">{h(error)}</div>' if error else ""
    flash_html = (
        f'<div class="container notice {h(flash.get("type", "success"))}" role="status">{h(flash.get("message", ""))}</div>'
        if flash
        else ""
    )

    def current(p: str) -> str:
        return ' aria-current="page"' if page == p else ""

    year = datetime.now().year
    return f"""<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{h(desc)}">
    {robots}
    <meta name="theme-color" content="#181113">
    <title>{h(title)} · Petricor Restaurante</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="/assets/css/site.css">
</head>
<body class="page-{h(page)}">
<a class="skip-link" href="#main">Saltar al contenido</a>
<div class="topline">
    <div class="container topline-inner">
        <span>Ciudad Serdán, Puebla <span aria-hidden="true">·</span> Petricor Restaurante</span>
        <a href="tel:+522454522325">245 452 2325 <span aria-hidden="true">↗</span></a>
    </div>
</div>
<header class="site-header">
    <nav class="nav container" aria-label="Navegación principal">
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="nav-links" aria-label="Abrir navegación">
            <span></span><span></span>
        </button>
        <a class="brand" href="/" aria-label="Petricor Restaurante, inicio">
            <img class="brand-mark" src="/assets/images/petricor-perfil.jpg" width="48" height="48" alt="">
            <span class="brand-name">Petricor <span>Restaurante</span></span>
        </a>
        <div class="nav-actions">
            <a class="nav-action" href="/?page=menu">La carta</a>
            <a class="button button-small nav-reserve" href="/?page=reservation">Reservar mesa <span aria-hidden="true">↗</span></a>
        </div>
        <div class="nav-links" id="nav-links">
            <a href="/?page=menu"{current("menu")}>La carta</a>
            <a href="/?page=story"{current("story")}>Sobre Petricor</a>
            <a href="/?page=experiences"{current("experiences")}>Desayunos y reuniones</a>
            <a href="/?page=contact"{current("contact")}>Visítanos</a>
            {"".join(nav_user)}
            <a class="button button-small nav-reserve" href="/?page=reservation">Reservar mesa <span aria-hidden="true">↗</span></a>
            <div class="nav-quick-contact">
                <span>C. 5 Pte. 105 · Centro de Serdán</span>
                <a href="tel:+522454522325">245 452 2325</a>
                <a href="mailto:restaurantepetricor55@gmail.com">Correo de reservaciones</a>
                <a href="https://share.google/wEEAMPa3m1ZNdeIJH" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
            </div>
            <p class="nav-overlay-note" aria-hidden="true">Petricor Restaurante<br><em>Un lugar para compartir.</em></p>
        </div>
    </nav>
</header>

{error_html}
{flash_html}

<main id="main">
{body}
</main>

<footer>
    <div class="container footer-main">
        <div class="footer-brand">
            <a class="brand" href="/">
                <img class="brand-mark" src="/assets/images/petricor-perfil.jpg" width="48" height="48" alt="">
                <span class="brand-name">Petricor <span>Restaurante</span></span>
            </a>
            <p>Desayunos, comidas y sabores para compartir en Ciudad Serdán.</p>
            <span>Miguel Perez Mora · Propietario</span>
        </div>
        <div class="footer-column">
            <h2>Explora</h2>
            <a href="/?page=menu">La carta</a>
            <a href="/?page=story">Sobre Petricor</a>
            <a href="/?page=experiences">Desayunos y reuniones</a>
            <a href="/?page=reservation">Reservaciones</a>
        </div>
        <div class="footer-column">
            <h2>Horario</h2>
            <span>Lunes: 11:00 a. m.–6:00 p. m.</span>
            <span>Martes a domingo: 9:00 a. m.–9:00 p. m.</span>
            <a href="tel:+522454522325">245 452 2325</a>
        </div>
        <div class="footer-column">
            <h2>Contacto y ubicación</h2>
            <span>C. 5 Pte. 105, Centro de Serdán</span>
            <span>75520 Cdad. Serdán, Pue.</span>
            <a href="tel:+522454522325">245 452 2325</a>
            <a href="https://share.google/wEEAMPa3m1ZNdeIJH" target="_blank" rel="noopener noreferrer">Abrir en Google Maps ↗</a>
            <a href="https://www.facebook.com/profile.php?id=61566990253664&amp;sk=photos" target="_blank" rel="noopener noreferrer">Facebook ↗</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© {year} Petricor Restaurante</span>
        <span>Confirma precios y disponibilidad con el restaurante.</span>
        <a href="/?page=contact">Contacto</a>
    </div>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>"""


class PreviewHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        parsed = urllib.parse.urlparse(self.path)
        if parsed.path.startswith("/assets/"):
            asset_file = (PUBLIC_DIR / parsed.path.lstrip("/")).resolve()
            if asset_file.is_file() and str(asset_file).startswith(str(PUBLIC_DIR.resolve())):
                ctype, _ = mimetypes.guess_type(str(asset_file))
                self.send_response(200)
                self.send_header("Content-Type", ctype or "application/octet-stream")
                self.end_headers()
                self.wfile.write(asset_file.read_bytes())
                return
            self.send_error(404)
            return

        qs = urllib.parse.parse_qs(parsed.query)
        page = qs.get("page", ["home"])[0]
        user = CURRENT_STATE["user"]

        if page in PRIVATE_PAGES and not user:
            self.send_response(302)
            self.send_header("Location", "/?page=login")
            self.end_headers()
            return

        error = None
        if page == "home":
            body = render_home()
        elif page == "menu":
            body = render_menu(user)
        elif page in ("story", "experiences", "contact"):
            body = render_static_view(page)
        elif page == "reservation":
            body = render_reservation(user)
        elif page == "login":
            body = render_login()
        elif page == "register":
            body = render_register()
        elif page == "account":
            body = render_account(user)
        elif page == "orders":
            body = render_orders(user)
        elif page == "reservations":
            body = render_reservations()
        elif page == "menu_admin":
            body = render_menu_admin()
        elif page == "inventory":
            body = render_inventory()
        elif page == "reports":
            body = render_reports()
        else:
            page = "home"
            error = "La página solicitada no existe."
            body = render_home()

        flash = CURRENT_STATE["flash"]
        CURRENT_STATE["flash"] = None
        full_html = render_layout(page, body, user, flash=flash, error=error)

        self.send_response(200)
        self.send_header("Content-Type", "text/html; charset=utf-8")
        self.end_headers()
        self.wfile.write(full_html.encode("utf-8"))

    def do_POST(self):
        length = int(self.headers.get("Content-Length", "0"))
        raw = self.rfile.read(length).decode("utf-8")
        form = urllib.parse.parse_qs(raw)
        action = form.get("action", [""])[0]

        redirect_to = "/"
        if action in ("login", "register"):
            email = form.get("email", ["cliente.demo@example.test"])[0]
            name = form.get("nombre", ["Cliente Demo"])[0] if action == "register" else "Usuario Demo"
            role = form.get("demo_role", ["cliente" if action == "register" else "administrador"])[0]
            CURRENT_STATE["user"] = {"id": 2, "name": name, "email": email, "role": role}
            CURRENT_STATE["flash"] = {"message": f"Bienvenido, {name} ({role}).", "type": "success"}
            redirect_to = "/?page=account"
        elif action == "logout":
            CURRENT_STATE["user"] = None
            redirect_to = "/"
        elif action == "reservation":
            RESERVATIONS.insert(0, {
                "id": len(RESERVATIONS) + 1,
                "fecha_hora": f"{form.get('fecha', ['2026-12-01'])[0]} {form.get('hora', ['14:00'])[0]}:00",
                "nombre_cliente": form.get("nombre", ["Cliente"])[0],
                "email_cliente": form.get("email", ["cliente@example.test"])[0],
                "telefono": form.get("telefono", ["245 000 0000"])[0],
                "personas": int(form.get("personas", ["2"])[0]),
                "notas": form.get("notas", [""])[0],
                "estado": "solicitada",
            })
            CURRENT_STATE["flash"] = {
                "message": "La solicitud quedó registrada. Contacta al restaurante para confirmar disponibilidad; este formulario no envía correo.",
                "type": "success",
            }
            redirect_to = "/?page=reservation"
        elif action == "place_order":
            for k, v in form.items():
                if k.startswith("items[") and k.endswith("]"):
                    did = int(k[6:-1])
                    qty = int(v[0])
                    dish = next((d for d in DISHES if d["id"] == did), None)
                    if dish:
                        oid = len(ORDERS) + 1
                        ORDERS.insert(0, {
                            "id": oid,
                            "usuario_id": (CURRENT_STATE["user"] or {}).get("id", 2),
                            "cliente": (CURRENT_STATE["user"] or {}).get("name", "Cliente"),
                            "creado_en": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                            "total": dish["precio"] * qty,
                            "estado": "nuevo",
                            "items": [{"cantidad": qty, "precio_unitario": dish["precio"], "nombre": dish["nombre"]}],
                        })
                        CURRENT_STATE["flash"] = {"message": f"Pedido #{oid} recibido.", "type": "success"}
            redirect_to = "/?page=orders"
        elif action == "order_status":
            oid = int(form.get("id", ["0"])[0])
            st = form.get("estado", ["preparacion"])[0]
            for o in ORDERS:
                if o["id"] == oid:
                    o["estado"] = st
            CURRENT_STATE["flash"] = {"message": "Estado del pedido actualizado.", "type": "success"}
            redirect_to = "/?page=orders"
        elif action == "reservation_status":
            rid = int(form.get("id", ["0"])[0])
            st = form.get("estado", ["confirmada"])[0]
            for r in RESERVATIONS:
                if r["id"] == rid:
                    r["estado"] = st
            CURRENT_STATE["flash"] = {"message": "Estado de reservación actualizado.", "type": "success"}
            redirect_to = "/?page=reservations"
        elif action == "toggle_dish":
            did = int(form.get("id", ["0"])[0])
            for d in DISHES:
                if d["id"] == did:
                    d["disponible"] = 0 if d["disponible"] else 1
            CURRENT_STATE["flash"] = {"message": "Disponibilidad actualizada.", "type": "success"}
            redirect_to = "/?page=menu_admin"
        elif action == "save_dish":
            did = form.get("id", [None])[0]
            if did:
                for d in DISHES:
                    if d["id"] == int(did):
                        d["precio"] = float(form.get("precio", [d["precio"]])[0])
                        d["costo_estimado"] = float(form.get("costo", [d["costo_estimado"]])[0])
            else:
                cid = int(form.get("categoria_id", ["1"])[0])
                cname = next((c["nombre"] for c in CATEGORIES if c["id"] == cid), "Entradas")
                DISHES.append({
                    "id": len(DISHES) + 1,
                    "nombre": form.get("nombre", ["Nuevo platillo"])[0],
                    "categoria": cname,
                    "descripcion": form.get("descripcion", [""])[0],
                    "precio": float(form.get("precio", ["100"])[0]),
                    "costo_estimado": float(form.get("costo", ["35"])[0]),
                    "disponible": 1,
                })
            CURRENT_STATE["flash"] = {"message": "Platillo guardado.", "type": "success"}
            redirect_to = "/?page=menu_admin"
        elif action == "adjust_stock":
            iid = int(form.get("id", ["0"])[0])
            tipo = form.get("tipo", ["entrada"])[0]
            cant = float(form.get("cantidad", ["1"])[0])
            nota = form.get("nota", [""])[0]
            for ing in INGREDIENTS:
                if ing["id"] == iid:
                    ing["stock"] = (ing["stock"] + cant) if tipo == "entrada" else cant
                    MOVEMENTS.insert(0, {
                        "creado_en": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                        "ingrediente": ing["nombre"],
                        "tipo": tipo,
                        "cantidad": cant,
                        "unidad": ing["unidad"],
                        "nota": nota,
                        "usuario": (CURRENT_STATE["user"] or {}).get("name", "Administrador"),
                    })
            CURRENT_STATE["flash"] = {"message": "Inventario actualizado y movimiento registrado.", "type": "success"}
            redirect_to = "/?page=inventory"
        elif action == "record_payment":
            pid = int(form.get("pedido_id", ["1"])[0])
            metodo = form.get("metodo", ["efectivo"])[0]
            order = next((o for o in ORDERS if o["id"] == pid), None)
            if order:
                PAYMENTS.append({"id": len(PAYMENTS) + 1, "pedido_id": pid, "metodo": metodo, "importe": order["total"]})
                CURRENT_STATE["flash"] = {"message": "Pago registrado.", "type": "success"}
            redirect_to = "/?page=reports"

        self.send_response(303)
        self.send_header("Location", redirect_to)
        self.end_headers()


if __name__ == "__main__":
    port = int(os.environ.get("PORT", "8080"))
    server = HTTPServer(("127.0.0.1", port), PreviewHandler)
    print(f"Servidor de previsualización de Petricor listo en http://127.0.0.1:{port}", flush=True)
    server.serve_forever()
