<?php
require_once __DIR__ . '/idioma.php';
require_once __DIR__ . '/auth.php';
$currentUser = auth_current_user($pdo);

$categories = $pdo->query("
  SELECT DISTINCT c.id_categoria, c.nome_categoria
  FROM CATEGORIA c
  JOIN ITEM_EMENTA i ON i.id_categoria = c.id_categoria
  WHERE i.disponivel = 1
  ORDER BY c.nome_categoria
")->fetchAll();

$items = $pdo->query("
  SELECT i.id_categoria, i.nome_item, i.descricao, i.preco_atual
  FROM ITEM_EMENTA i
  WHERE i.disponivel = 1
  ORDER BY i.id_categoria, i.nome_item
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($siteLanguage, ENT_QUOTES, 'UTF-8') ?>">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?= site_t('Início - Gobbi', 'Home - Gobbi') ?></title>
  <meta name="description" content="">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <!-- =======================================================
  * Template Name: Restaurantly
  * Template URL: https://bootstrapmade.com/restaurantly-restaurant-template/
  * Updated: Aug 07 2024 with Bootstrap v5.3.3
  * Author: BootstrapMade.com
  * License: https://bootstrapmade.com/license/
  ======================================================== -->
</head>

<body class="index-page">

  <header id="header" class="header fixed-top">

    <div class="topbar d-flex align-items-center">
      <div class="container d-flex justify-content-center justify-content-md-between">
        <div class="contact-info d-flex align-items-center">
          <i class="bi bi-envelope d-flex align-items-center"><a href="mailto:restaurantgobbi@email.com">restaurantgobbi@email.com</a></i>
          <i class="bi bi-phone d-flex align-items-center ms-4"><a href="tel:+351974663137">974663137</a></i>
        </div>
        <div class="languages d-flex align-items-center">
          <?php site_language_switcher(); ?>
        </div>
      </div>
    </div><!-- End Top Bar -->

    <div class="branding d-flex align-items-cente">

      <div class="container position-relative d-flex align-items-center justify-content-between">
        <a href="index.php" class="logo d-flex align-items-center me-auto me-xl-0">
          <!-- Uncomment the line below if you also wish to use an image logo -->
          <!-- <img src="assets/img/logo.png" alt=""> -->
          <h1 class="sitename">Gobbi</h1>
        </a>

        <nav id="navmenu" class="navmenu">
          <ul>
            <li><a href="#hero" class="active"><?= site_t('Início', 'Home') ?><br></a></li>
            <li><a href="#about"><?= site_t('Sobre', 'About') ?></a></li>
            <li><a href="#menu"><?= site_t('Ementa', 'Menu') ?></a></li>
            <li><a href="#specials"><?= site_t('Especialidades', 'Specials') ?></a></li>
            <li><a href="#events"><?= site_t('Eventos', 'Events') ?></a></li>
            <li><a href="#chefs"><?= site_t('Equipa', 'Chefs') ?></a></li>
            <li><a href="#gallery"><?= site_t('Galeria', 'Gallery') ?></a></li>
            <li>
              <a href="conta.php">
                <?= $currentUser !== null
                  ? site_t('Minha conta', 'My account') . ' (' . htmlspecialchars($currentUser['nome'], ENT_QUOTES, 'UTF-8') . ')'
                  : site_t('Entrar / criar conta', 'Sign in / register') ?>
              </a>
            </li>
            <li class="dropdown"><a href="#"><span>Dropdown</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
              <ul>
                <li><a href="#"><?= site_t('Opção 1', 'Dropdown 1') ?></a></li>
                <li class="dropdown"><a href="#"><span><?= site_t('Mais opções', 'More options') ?></span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
                  <ul>
                    <li><a href="#"><?= site_t('Opção detalhada 1', 'Deep Dropdown 1') ?></a></li>
                    <li><a href="#"><?= site_t('Opção detalhada 2', 'Deep Dropdown 2') ?></a></li>
                    <li><a href="#"><?= site_t('Opção detalhada 3', 'Deep Dropdown 3') ?></a></li>
                    <li><a href="#"><?= site_t('Opção detalhada 4', 'Deep Dropdown 4') ?></a></li>
                    <li><a href="#"><?= site_t('Opção detalhada 5', 'Deep Dropdown 5') ?></a></li>
                  </ul>
                </li>
                <li><a href="#"><?= site_t('Opção 2', 'Dropdown 2') ?></a></li>
                <li><a href="#"><?= site_t('Opção 3', 'Dropdown 3') ?></a></li>
                <li><a href="#"><?= site_t('Opção 4', 'Dropdown 4') ?></a></li>
              </ul>
            </li>
            <?php if ($currentUser !== null && !empty($currentUser['eh_admin'])): ?>
              <li><a href="admin-reservas.php"><?= site_t('Reservas', 'Bookings') ?></a></li>
            <?php endif; ?>
            <li><a href="#contact"><?= site_t('Contacto', 'Contact') ?></a></li>
          </ul>
          <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
        </nav>

        <a class="btn-book-a-table d-none d-xl-block" href="#book-a-table"><?= site_t('Reservar mesa', 'Book a Table') ?></a>

      </div>

    </div>

  </header>

  <main class="main">

    <!-- Hero Section -->
    <section id="hero" class="hero section dark-background">

      <img src="assets/img/hero-bg.jpg" alt="" data-aos="fade-in">

      <div class="container">
        <div class="row">
          <div class="col-lg-8 d-flex flex-column align-items-center align-items-lg-start">
            <h2 data-aos="fade-up" data-aos-delay="100"><?= site_t('Bem-vindo ao', 'Welcome to') ?> <span>Gobbi</span></h2>
            <p data-aos="fade-up" data-aos-delay="200"><?= site_t('A servir boa comida há mais de 18 anos!', 'Delivering great food for more than 18 years!') ?></p>
            <div class="d-flex mt-4" data-aos="fade-up" data-aos-delay="300">
              <a href="#menu" class="cta-btn"><?= site_t('Ver ementa', 'Our Menu') ?></a>
              <a href="#book-a-table" class="cta-btn"><?= site_t('Reservar mesa', 'Book a Table') ?></a>
            </div>
          </div>
          <div class="col-lg-4 d-flex align-items-center justify-content-center mt-5 mt-lg-0">
            <a href="assets/video/gobbi-intro.mp4" class="glightbox pulsating-play-btn" data-type="video" aria-label="<?= site_t('Reproduzir vídeo do restaurante', 'Play restaurant video') ?>"></a>
          </div>
        </div>
      </div>

    </section><!-- /Hero Section -->

    <!-- About Section -->
    <section id="about" class="about section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4">
          <div class="col-lg-6 order-1 order-lg-2">
            <img src="assets/img/about.jpg" class="img-fluid about-img" alt="">
          </div>
          <div class="col-lg-6 order-2 order-lg-1 content">
            <h3><?= site_t('Sobre o Gobbi', 'About Gobbi') ?></h3>
            <p class="fst-italic"><strong><?= site_t(
              'Onde a tradição encontra a modernidade, no coração de Aveiro.',
              'Where tradition meets modernity, in the heart of Aveiro.'
            ) ?></strong></p>
            <p><?= site_t(
              'Bem-vindo ao Gobbi, um espaço pensado para celebrar a boa mesa e o prazer de estar à volta dela. A nossa cozinha respeita as raízes e os sabores autênticos da gastronomia tradicional, reinventando-os com um toque contemporâneo, criativo e atual.',
              'Welcome to Gobbi, a place designed to celebrate good food and the pleasure of gathering around the table. Our kitchen respects the roots and authentic flavours of traditional cuisine, reimagining them with a contemporary, creative and fresh touch.'
            ) ?></p>
            <p><?= site_t(
              'Num ambiente descontraído, vibrante e social, o Gobbi é o ponto de encontro ideal para partilhar momentos, brindar com amigos ou desfrutar de uma refeição memorável em boa companhia. Sente-se, relaxe e deixe-se surpreender.',
              'In a relaxed, vibrant and social atmosphere, Gobbi is the perfect place to share moments, raise a glass with friends or enjoy a memorable meal in good company. Sit back, relax and let us surprise you.'
            ) ?></p>
          </div>
        </div>

      </div>

    </section><!-- /About Section -->

    <!-- Why Us Section -->
    <section id="why-us" class="why-us section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('PORQUÊ NÓS', 'WHY US') ?></h2>
        <p><?= site_t('Porque escolher o nosso restaurante', 'Why Choose Our Restaurant') ?></p>
      </div><!-- End Section Title -->

      <div class="container">

        <div class="row gy-4">

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
            <div class="card-item">
              <span>01</span>
              <h4><a href="" class="stretched-link">Lorem Ipsum</a></h4>
              <p>Ulamco laboris nisi ut aliquip ex ea commodo consequat. Et consectetur ducimus vero placeat</p>
            </div>
          </div><!-- Card Item -->

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="200">
            <div class="card-item">
              <span>02</span>
              <h4><a href="" class="stretched-link">Repellat Nihil</a></h4>
              <p>Dolorem est fugiat occaecati voluptate velit esse. Dicta veritatis dolor quod et vel dire leno para dest</p>
            </div>
          </div><!-- Card Item -->

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="300">
            <div class="card-item">
              <span>03</span>
              <h4><a href="" class="stretched-link">Ad ad velit qui</a></h4>
              <p>Molestiae officiis omnis illo asperiores. Aut doloribus vitae sunt debitis quo vel nam quis</p>
            </div>
          </div><!-- Card Item -->

        </div>

      </div>

    </section><!-- /Why Us Section -->

    <!-- Menu Section -->
    <section id="menu" class="menu section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('Ementa', 'Menu') ?></h2>
        <p><?= site_t('Consulte a nossa ementa', 'Explore our menu') ?></p>
      </div><!-- End Section Title -->

      <div class="container isotope-layout" data-default-filter="*" data-layout="masonry" data-sort="original-order">

        <div class="row" data-aos="fade-up" data-aos-delay="100">
          <div class="col-lg-12 d-flex justify-content-center">
            <ul class="menu-filters isotope-filters">
              <li data-filter="*" class="filter-active"><?= site_t('Todos', 'All') ?></li>
              <?php foreach ($categories as $category): ?>
                <li data-filter=".filter-category-<?= (int) $category['id_categoria'] ?>">
                  <?= htmlspecialchars(site_category_name($category['nome_categoria']), ENT_QUOTES, 'UTF-8') ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div><!-- Menu Filters -->

        <div class="row isotope-container" data-aos="fade-up" data-aos-delay="200">

          <?php if ($items): ?>
            <?php foreach ($items as $item): ?>
              <div class="col-lg-6 menu-item isotope-item filter-category-<?= (int) $item['id_categoria'] ?>">
                <div class="menu-content">
                  <a href="#">
                    <?= htmlspecialchars(site_menu_text($item['nome_item']), ENT_QUOTES, 'UTF-8') ?>
                  </a>
                  <span><?= number_format((float) $item['preco_atual'], 2, ',', '.') ?> €</span>
                </div>
                <div class="menu-ingredients">
                  <?= htmlspecialchars(site_menu_text($item['descricao'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="text-center"><?= site_t('Não existem itens disponíveis na ementa.', 'There are no menu items available.') ?></p>
          <?php endif; ?>

        </div><!-- Menu Container -->

      </div>

    </section><!-- /Menu Section -->

    <!-- Specials Section -->
    <section id="specials" class="specials section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('Especialidades', 'Specials') ?></h2>
        <p><?= site_t('Conheça as nossas especialidades', 'Discover our specials') ?></p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row">
          <div class="col-lg-3">
            <ul class="nav nav-tabs flex-column">
              <li class="nav-item">
                <a class="nav-link active show" data-bs-toggle="tab" href="#specials-tab-1"><?= site_t('Pataniscas de bacalhau', 'Codfish fritters') ?></a>
              </li>
              <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#specials-tab-2"><?= site_t('Sopa da casa', 'House soup') ?></a>
              </li>
              <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#specials-tab-3"><?= site_t('Bife à Gobbi', 'Gobbi steak') ?></a>
              </li>
            </ul>
          </div>
          <div class="col-lg-9 mt-4 mt-lg-0">
            <div class="tab-content">
              <div class="tab-pane active show" id="specials-tab-1">
                <div class="row">
                  <div class="col-lg-12 details">
                    <h3><?= site_t('Pataniscas de bacalhau', 'Codfish fritters') ?></h3>
                    <p class="fst-italic"><?= site_t(
                      'Douradas por fora e macias por dentro, estas pataniscas de bacalhau trazem à mesa um clássico português, cheio de sabor e feito para partilhar.',
                      'Golden and crisp on the outside, tender on the inside, these cod fritters bring a much-loved Portuguese classic to the table, full of flavour and made for sharing.'
                    ) ?></p>
                  </div>
                </div>
              </div>
              <div class="tab-pane" id="specials-tab-2">
                <div class="row">
                  <div class="col-lg-12 details">
                    <h3><?= site_t('Sopa da casa', 'House soup') ?></h3>
                    <p class="fst-italic"><?= site_t(
                      'Uma sopa reconfortante, preparada à maneira da casa. Simples, saborosa e perfeita para começar uma refeição com o aconchego da cozinha portuguesa.',
                      'Comforting house soup, made in our own style. Simple, flavourful and the perfect way to begin a meal with a taste of Portuguese home cooking.'
                    ) ?></p>
                  </div>
                </div>
              </div>
              <div class="tab-pane" id="specials-tab-3">
                <div class="row">
                  <div class="col-lg-12 details">
                    <h3><?= site_t('Bife à Gobbi', 'Gobbi steak') ?></h3>
                    <p class="fst-italic"><?= site_t(
                      'O nosso bife da casa combina carne suculenta e sabores marcantes, numa especialidade preparada para tornar qualquer refeição num momento especial.',
                      'Our signature steak pairs tender meat with bold flavours, a house favourite made to turn any meal into a special occasion.'
                    ) ?></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>

    </section><!-- /Specials Section -->

    <!-- Events Section -->
    <section id="events" class="events section">

      <img class="slider-bg" src="assets/img/events-bg.jpg" alt="" data-aos="fade-in">

      <div class="container">

        <div class="swiper init-swiper" data-aos="fade-up" data-aos-delay="100">
          <script type="application/json" class="swiper-config">
            {
              "loop": true,
              "speed": 600,
              "autoplay": {
                "delay": 5000
              },
              "slidesPerView": "auto",
              "pagination": {
                "el": ".swiper-pagination",
                "type": "bullets",
                "clickable": true
              }
            }
          </script>
          <div class="swiper-wrapper">

            <div class="swiper-slide">
              <div class="row gy-4 event-item">
                <div class="col-lg-6">
                  <img src="assets/img/events-slider/events-slider-1.jpg" class="img-fluid" alt="">
                </div>
                <div class="col-lg-6 pt-4 pt-lg-0 content">
                  <h3><?= site_t('Festas de aniversário', 'Birthday Parties') ?></h3>
                  <div class="price">
                    <p><span>$189</span></p>
                  </div>
                  <p class="fst-italic">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore
                    magna aliqua.
                  </p>
                  <ul>
                    <li><i class="bi bi-check2-circle"></i> <span>Ullamco laboris nisi ut aliquip ex ea commodo consequat.</span></li>
                    <li><i class="bi bi-check2-circle"></i> <span>Duis aute irure dolor in reprehenderit in voluptate velit.</span></li>
                    <li><i class="bi bi-check2-circle"></i> <span>Ullamco laboris nisi ut aliquip ex ea commodo consequat.</span></li>
                  </ul>
                  <p>
                    Ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate
                    velit esse cillum dolore eu fugiat nulla pariatur
                  </p>
                </div>
              </div>
            </div><!-- End Slider item -->

            <div class="swiper-slide">
              <div class="row gy-4 event-item">
                <div class="col-lg-6">
                  <img src="assets/img/events-slider/events-slider-2.jpg" class="img-fluid" alt="">
                </div>
                <div class="col-lg-6 pt-4 pt-lg-0 content">
                  <h3><?= site_t('Festas privadas', 'Private Parties') ?></h3>
                  <div class="price">
                    <p><span>$290</span></p>
                  </div>
                  <p class="fst-italic">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore
                    magna aliqua.
                  </p>
                  <ul>
                    <li><i class="bi bi-check2-circle"></i> <span>Ullamco laboris nisi ut aliquip ex ea commodo consequat.</span></li>
                    <li><i class="bi bi-check2-circle"></i> <span>Duis aute irure dolor in reprehenderit in voluptate velit.</span></li>
                    <li><i class="bi bi-check2-circle"></i> <span>Ullamco laboris nisi ut aliquip ex ea commodo consequat.</span></li>
                  </ul>
                  <p>
                    Ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate
                    velit esse cillum dolore eu fugiat nulla pariatur
                  </p>
                </div>
              </div>
            </div><!-- End Slider item -->

            <div class="swiper-slide">
              <div class="row gy-4 event-item">
                <div class="col-lg-6">
                  <img src="assets/img/events-slider/events-slider-3.jpg" class="img-fluid" alt="">
                </div>
                <div class="col-lg-6 pt-4 pt-lg-0 content">
                  <h3><?= site_t('Festas personalizadas', 'Custom Parties') ?></h3>
                  <div class="price">
                    <p><span>$99</span></p>
                  </div>
                  <p class="fst-italic">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore
                    magna aliqua.
                  </p>
                  <ul>
                    <li><i class="bi bi-check2-circle"></i> <span>Ullamco laboris nisi ut aliquip ex ea commodo consequat.</span></li>
                    <li><i class="bi bi-check2-circle"></i> <span>Duis aute irure dolor in reprehenderit in voluptate velit.</span></li>
                    <li><i class="bi bi-check2-circle"></i> <span>Ullamco laboris nisi ut aliquip ex ea commodo consequat.</span></li>
                  </ul>
                  <p>
                    Ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate
                    velit esse cillum dolore eu fugiat nulla pariatur
                  </p>
                </div>
              </div>
            </div><!-- End Slider item -->

          </div>
          <div class="swiper-pagination"></div>
        </div>

      </div>

    </section><!-- /Events Section -->

    <!-- Book A Table Section -->
    <section id="book-a-table" class="book-a-table section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('RESERVAS', 'RESERVATION') ?></h2>
        <p><?= site_t('Reservar mesa', 'Book a Table') ?></p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <form action="forms/book-a-table.php" method="post" role="form" class="php-email-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
          <div class="row gy-4">
            <div class="col-lg-4 col-md-6">
              <input type="text" name="name" class="form-control" id="name" placeholder="<?= site_t('O seu nome', 'Your Name') ?>" required="">
            </div>
            <div class="col-lg-4 col-md-6">
              <input type="email" class="form-control" name="email" id="email" placeholder="<?= site_t('O seu e-mail', 'Your Email') ?>" required="">
            </div>
            <div class="col-lg-4 col-md-6">
              <input type="text" class="form-control" name="phone" id="phone" placeholder="<?= site_t('O seu telefone', 'Your Phone') ?>" required="">
            </div>
            <div class="col-lg-4 col-md-6">
              <input type="date" name="date" class="form-control" id="date" required="">
            </div>
            <div class="col-lg-4 col-md-6">
              <input type="time" class="form-control" name="time" id="time" required="">
            </div>
            <div class="col-lg-4 col-md-6">
              <input type="number" class="form-control" name="people" id="people" placeholder="<?= site_t('Número de pessoas', 'Number of people') ?>" min="1" max="100" required="">
            </div>
          </div>

          <div class="form-group mt-3">
            <textarea class="form-control" name="message" rows="5" placeholder="<?= site_t('Mensagem (opcional)', 'Message (optional)') ?>"></textarea>
          </div>

          <div class="text-center mt-3">
            <div class="loading"><?= site_t('A enviar...', 'Loading') ?></div>
            <div class="error-message"></div>
            <div class="sent-message"><?= site_t('Pedido de reserva enviado. Entraremos em contacto para confirmar. Obrigado!', 'Your booking request was sent. We will contact you to confirm. Thank you!') ?></div>
            <button type="submit"><?= site_t('Reservar mesa', 'Book a Table') ?></button>
          </div>
        </form><!-- End Reservation Form -->

      </div>

    </section><!-- /Book A Table Section -->

    <!-- Testimonials Section -->
    <section id="testimonials" class="testimonials section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('Testemunhos', 'Testimonials') ?></h2>
        <p><?= site_t('O que dizem sobre nós', "What they're saying about us") ?></p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="swiper init-swiper" data-speed="600" data-delay="5000" data-breakpoints="{ &quot;320&quot;: { &quot;slidesPerView&quot;: 1, &quot;spaceBetween&quot;: 40 }, &quot;1200&quot;: { &quot;slidesPerView&quot;: 3, &quot;spaceBetween&quot;: 40 } }">
          <script type="application/json" class="swiper-config">
            {
              "loop": true,
              "speed": 600,
              "autoplay": {
                "delay": 5000
              },
              "slidesPerView": "auto",
              "pagination": {
                "el": ".swiper-pagination",
                "type": "bullets",
                "clickable": true
              },
              "breakpoints": {
                "320": {
                  "slidesPerView": 1,
                  "spaceBetween": 40
                },
                "1200": {
                  "slidesPerView": 3,
                  "spaceBetween": 20
                }
              }
            }
          </script>
          <div class="swiper-wrapper">

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span><?= site_t(
                    'O equilíbrio perfeito entre comida tradicional com sabor caseiro e um espaço super moderno e acolhedor. Fomos jantar com um grupo de amigos e o ambiente é fantástico para conviver sem pressas. Vamos voltar de certeza!',
                    'The perfect balance between traditional, home-style food and a wonderfully modern, welcoming space. We went for dinner with a group of friends and the atmosphere is fantastic for enjoying time together without rushing. We will definitely be back!'
                  ) ?></span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <h3>— Mariana S.</h3>
              </div>
            </div><!-- End testimonial item -->

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span><?= site_t(
                    'Uma excelente surpresa em Aveiro. Os pratos têm aquele conforto da cozinha tradicional, mas com uma apresentação e um toque contemporâneo que fazem toda a diferença. Atendimento impecável e muito simpático.',
                    'A wonderful surprise in Aveiro. The dishes have the comforting feel of traditional cooking, with a presentation and contemporary touch that make all the difference. Impeccable and very friendly service.'
                  ) ?></span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <h3>— Tiago M.</h3>
              </div>
            </div><!-- End testimonial item -->

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span><?= site_t(
                    'O Gobbi tornou-se o nosso ponto de encontro favorito. Ótima comida, ambiente vibrante mas super confortável, e uma seleção de vinhos que acompanha tudo na perfeição. Recomendo vivamente para quem quer comer bem e passar um bom bocado.',
                    'Gobbi has become our favourite meeting place. Great food, a vibrant yet very comfortable atmosphere, and a wine selection that pairs perfectly with everything. I highly recommend it to anyone who wants to eat well and have a great time.'
                  ) ?></span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <h3>— Catarina R.</h3>
              </div>
            </div><!-- End testimonial item -->

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span><?= site_t(
                    'Comida deliciosa, doses generosas e um espaço com uma energia muito boa. Nota-se o cuidado nos ingredientes e no serviço. Sem dúvida um dos melhores sítios para jantar em Aveiro neste momento.',
                    'Delicious food, generous portions, and a place with great energy. You can tell there is care in the ingredients and service. Without a doubt, one of the best places for dinner in Aveiro right now.'
                  ) ?></span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <h3>— João P.</h3>
              </div>
            </div><!-- End testimonial item -->

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span><?= site_t(
                    'Ambiente descontraído, moderno e com ótimo atendimento. Pedimos vários pratos para partilhar e estava tudo divinal — sabores autênticos com um toque diferente. Perfeito tanto para um jantar a dois como para ir com amigos.',
                    'A relaxed, modern atmosphere and excellent service. We ordered several dishes to share and everything was divine — authentic flavours with a different touch. Perfect for a date or a meal with friends.'
                  ) ?></span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <h3>— Sofia L.</h3>
              </div>
            </div><!-- End testimonial item -->

          </div>
          <div class="swiper-pagination"></div>
        </div>

      </div>

    </section><!-- /Testimonials Section -->

    <!-- Gallery Section -->
    <section id="gallery" class="gallery section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('Galeria', 'Gallery') ?></h2>
        <p><?= site_t('Algumas fotografias do nosso restaurante', 'Some photos from our restaurant') ?></p>
      </div><!-- End Section Title -->

      <div class="container-fluid" data-aos="fade-up" data-aos-delay="100">

        <div class="row g-0">

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-1.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-1.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-2.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-2.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-3.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-3.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-4.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-4.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-5.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-5.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-6.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-6.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-7.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-7.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

          <div class="col-lg-3 col-md-4">
            <div class="gallery-item">
              <a href="assets/img/gallery/gallery-8.jpg" class="glightbox" data-gallery="images-gallery">
                <img src="assets/img/gallery/gallery-8.jpg" alt="" class="img-fluid">
              </a>
            </div>
          </div><!-- End Gallery Item -->

        </div>

      </div>

    </section><!-- /Gallery Section -->

    <!-- Chefs Section -->
    <section id="chefs" class="chefs section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('Equipa', 'Our Team') ?></h2>
        <p><?= site_t('Conheça a nossa equipa', 'Meet our team') ?></p>
      </div><!-- End Section Title -->

      <div class="container">

        <div class="row gy-4">

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
            <div class="member">
              <img src="assets/img/chefs/chefs-1.jpg" class="img-fluid" alt="">
              <div class="member-info">
                <div class="member-info-content">
                  <h4>Walter White</h4>
                  <span><?= site_t('Chefe de cozinha', 'Head Chef') ?></span>
                </div>
                <div class="social">
                  <a href=""><i class="bi bi-twitter-x"></i></a>
                  <a href=""><i class="bi bi-facebook"></i></a>
                  <a href=""><i class="bi bi-instagram"></i></a>
                  <a href=""><i class="bi bi-linkedin"></i></a>
                </div>
              </div>
            </div>
          </div><!-- End Team Member -->

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="200">
            <div class="member">
              <img src="assets/img/chefs/chefs-2.jpg" class="img-fluid" alt="">
              <div class="member-info">
                <div class="member-info-content">
                  <h4>Sarah Jhonson</h4>
                  <span><?= site_t('Pasteleira', 'Pastry Chef') ?></span>
                </div>
                <div class="social">
                  <a href=""><i class="bi bi-twitter-x"></i></a>
                  <a href=""><i class="bi bi-facebook"></i></a>
                  <a href=""><i class="bi bi-instagram"></i></a>
                  <a href=""><i class="bi bi-linkedin"></i></a>
                </div>
              </div>
            </div>
          </div><!-- End Team Member -->

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="300">
            <div class="member">
              <img src="assets/img/chefs/chefs-3.jpg" class="img-fluid" alt="">
              <div class="member-info">
                <div class="member-info-content">
                  <h4>William Anderson</h4>
                  <span><?= site_t('Cozinheiro', 'Cook') ?></span>
                </div>
                <div class="social">
                  <a href=""><i class="bi bi-twitter-x"></i></a>
                  <a href=""><i class="bi bi-facebook"></i></a>
                  <a href=""><i class="bi bi-instagram"></i></a>
                  <a href=""><i class="bi bi-linkedin"></i></a>
                </div>
              </div>
            </div>
          </div><!-- End Team Member -->

        </div>

      </div>

    </section><!-- /Chefs Section -->

    <!-- Contact Section -->
    <section id="contact" class="contact section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2><?= site_t('Contacto', 'Contact') ?></h2>
        <p><?= site_t('Fale connosco', 'Contact Us') ?></p>
      </div><!-- End Section Title -->

      <div class="mb-5" data-aos="fade-up" data-aos-delay="200">
        <iframe style="border:0; width: 100%; height: 400px;" src="https://www.google.com/maps?q=Glic%C3%ADnias%20Plaza%2C%20Aveiro%2C%20Portugal&amp;output=embed" frameborder="0" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div><!-- End Google Maps -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4">

          <div class="col-lg-4">
            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="300">
              <i class="bi bi-geo-alt flex-shrink-0"></i>
              <div>
                <h3><?= site_t('Localização', 'Location') ?></h3>
                <p>Glicínias Plaza, Aveiro, Portugal</p>
              </div>
            </div><!-- End Info Item -->

            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="400">
              <i class="bi bi-telephone flex-shrink-0"></i>
              <div>
                <h3><?= site_t('Horário', 'Opening Hours') ?></h3>
                <p><?= site_t('Segunda-feira a sábado', 'Monday-Saturday') ?>:<br>11:00 - 23:00</p>
              </div>
            </div><!-- End Info Item -->

            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="400">
              <i class="bi bi-telephone flex-shrink-0"></i>
              <div>
                <h3><?= site_t('Telefone', 'Call Us') ?></h3>
                <p><a href="tel:+351974663137">974663137</a></p>
              </div>
            </div><!-- End Info Item -->

            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="500">
              <i class="bi bi-envelope flex-shrink-0"></i>
              <div>
                <h3><?= site_t('E-mail', 'Email Us') ?></h3>
                <p><a href="mailto:restaurantgobbi@email.com">restaurantgobbi@email.com</a></p>
              </div>
            </div><!-- End Info Item -->

          </div>

          <div class="col-lg-8">
            <form action="forms/contact.php" method="post" class="php-email-form" data-aos="fade-up" data-aos-delay="200">
              <div class="row gy-4">

                <div class="col-md-6">
                  <input type="text" name="name" class="form-control" placeholder="<?= site_t('O seu nome', 'Your Name') ?>" required="">
                </div>

                <div class="col-md-6 ">
                  <input type="email" class="form-control" name="email" placeholder="<?= site_t('O seu e-mail', 'Your Email') ?>" required="">
                </div>

                <div class="col-md-12">
                  <input type="text" class="form-control" name="subject" placeholder="<?= site_t('Assunto', 'Subject') ?>" required="">
                </div>

                <div class="col-md-12">
                  <textarea class="form-control" name="message" rows="6" placeholder="<?= site_t('Mensagem', 'Message') ?>" required=""></textarea>
                </div>

                <div class="col-md-12 text-center">
                  <div class="loading"><?= site_t('A enviar...', 'Loading') ?></div>
                  <div class="error-message"></div>
                  <div class="sent-message"><?= site_t('A sua mensagem foi enviada. Obrigado!', 'Your message has been sent. Thank you!') ?></div>

                  <button type="submit"><?= site_t('Enviar mensagem', 'Send Message') ?></button>
                </div>

              </div>
            </form>
          </div><!-- End Contact Form -->

        </div>

      </div>

    </section><!-- /Contact Section -->

  </main>

  <footer id="footer" class="footer">

    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.php" class="logo d-flex align-items-center">
            <span class="sitename">Gobbi</span>
          </a>
          <div class="footer-contact pt-3">
            <p>Glicínias Plaza</p>
            <p>Aveiro, Portugal</p>
            <p class="mt-3"><strong><?= site_t('Telefone:', 'Phone:') ?></strong> <a href="tel:+351974663137">974663137</a></p>
            <p><strong><?= site_t('E-mail:', 'Email:') ?></strong> <a href="mailto:restaurantgobbi@email.com">restaurantgobbi@email.com</a></p>
          </div>
          <div class="social-links d-flex mt-4">
            <a href=""><i class="bi bi-twitter-x"></i></a>
            <a href=""><i class="bi bi-facebook"></i></a>
            <a href=""><i class="bi bi-instagram"></i></a>
            <a href=""><i class="bi bi-linkedin"></i></a>
          </div>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4><?= site_t('Ligações úteis', 'Useful Links') ?></h4>
          <ul>
            <li><a href="#hero"><?= site_t('Início', 'Home') ?></a></li>
            <li><a href="#about"><?= site_t('Sobre nós', 'About us') ?></a></li>
            <li><a href="#menu"><?= site_t('Ementa', 'Menu') ?></a></li>
            <li><a href="#book-a-table"><?= site_t('Reservas', 'Bookings') ?></a></li>
            <li><a href="#contact"><?= site_t('Contacto', 'Contact') ?></a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4><?= site_t('Serviços', 'Our Services') ?></h4>
          <ul>
            <li><a href="#book-a-table"><?= site_t('Reservas de mesa', 'Table bookings') ?></a></li>
            <li><a href="#menu"><?= site_t('Ementa', 'Menu') ?></a></li>
            <li><a href="#events"><?= site_t('Eventos privados', 'Private events') ?></a></li>
            <li><a href="#contact"><?= site_t('Contacte-nos', 'Contact us') ?></a></li>
            <li><a href="#gallery"><?= site_t('Galeria', 'Gallery') ?></a></li>
          </ul>
        </div>

        <div class="col-lg-4 col-md-12 footer-newsletter">
          <h4><?= site_t('Newsletter', 'Our Newsletter') ?></h4>
          <p><?= site_t('Subscreva a newsletter para receber novidades sobre os nossos produtos e serviços!', 'Subscribe to our newsletter for the latest news about our products and services!') ?></p>
          <form action="forms/newsletter.php" method="post" class="php-email-form">
            <div class="newsletter-form"><input type="email" name="email" placeholder="<?= site_t('O seu e-mail', 'Your email') ?>"><input type="submit" value="<?= site_t('Subscrever', 'Subscribe') ?>"></div>
            <div class="loading"><?= site_t('A enviar...', 'Loading') ?></div>
            <div class="error-message"></div>
            <div class="sent-message"><?= site_t('A sua subscrição foi enviada. Obrigado!', 'Your subscription request has been sent. Thank you!') ?></div>
          </form>
        </div>

      </div>
    </div>

    <div class="container copyright text-center mt-4">
      <p>© <span><?= site_t('Direitos de autor', 'Copyright') ?></span> <strong class="px-1 sitename">Gobbi</strong> <span><?= site_t('Todos os direitos reservados', 'All Rights Reserved') ?></span></p>
      <div class="credits">
        <!-- All the links in the footer should remain intact. -->
        <!-- You can delete the links only if you've purchased the pro version. -->
        <!-- Licensing information: https://bootstrapmade.com/license/ -->
        <!-- Purchase the pro version with working PHP/AJAX contact form: [buy-url] -->
        <?= site_t('Criado por', 'Designed by') ?> <a href="https://bootstrapmade.com/">BootstrapMade</a> <?= site_t('Distribuído por', 'Distributed by') ?> <a href="https://themewagon.com" target="_blank">ThemeWagon</a>
      </div>
    </div>

  </footer>

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
  <script src="assets/vendor/isotope-layout/isotope.pkgd.min.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

</body>

</html>