<header>
    <div class="header-top">
        <a href="index.php" class="logo-link">
            <img src="assets/logo.png" alt="HSS logo" class="logo-main">
            <span class="site-title">Hrvatski streličarski savez</span>
        </a>

        <!-- Hamburger meni (logo2) -->
        <button class="hamburger" id="hamburgerBtn">
            <img src="assets/logo2.jpg" alt="Meni" class="logo2">
        </button>
    </div>

    <!-- Dropdown navigacija -->
    <nav id="mobileNav" class="mobile-nav">
        <div class="nav-container">
            <a onclick="loadModule('about.php')">O Savezu</a>
            <a onclick="loadModule('vijesti.php')">Vijesti</a>
            <a onclick="loadModule('kalendar.php')">Kalendar</a>
            <a onclick="loadModule('rekordi.php')">Rekordi</a>
            <a onclick="loadModule('reprezentacija.php')">Reprezentacija</a>
            <a onclick="loadModule('klubovi.php')">Klubovi</a>
            <a onclick="loadModule('galerija.php')">Galerija</a>
            <a onclick="loadModule('info.php')">Info</a>
            <a onclick="loadModule('dokumenti.php')">Dokumenti</a>
            <a onclick="loadModule('arhiva.php')">Arhiva</a>
            <a onclick="loadModule('sponzori.php')">Sponzori</a>
            <a onclick="loadModule('prijava.php')">Prijava</a>
        </div>
    </nav>
</header>
