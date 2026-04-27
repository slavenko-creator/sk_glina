document.addEventListener('DOMContentLoaded', function(){
    console.log('Header.js: DOM učitano - inicijalizacija');
    
    // Provjeri postoji li hamburger gumb i mobilna navigacija
    const hamburger = document.getElementById('hamburgerBtn');
    const mobileNav = document.getElementById('mobileNav');
    
    // Ako elementi ne postoje, izađi iz funkcije (ne radi ništa)
    if (!hamburger || !mobileNav) {
        console.log('Header.js: Hamburger meni elementi ne postoje na ovoj stranici');
        return;
    }
    
    console.log('Header.js: Inicijaliziram hamburger meni');
    
    // Postavi početno stanje - sakriveno
    mobileNav.style.display = 'none';
    
    // Dodaj event listener na hamburger gumb
    hamburger.addEventListener('click', function(e){
        e.preventDefault(); // Spriječi bilo kakav defaultni click
        e.stopPropagation(); // Spriječi propagaciju eventa
        
        console.log('Header.js: Hamburger kliknut');
        
        if(mobileNav.style.display === 'flex'){
            mobileNav.style.display = 'none';
            document.body.style.overflow = ''; // Vrati scroll
            console.log('Header.js: Zatvaram meni');
        } else {
            mobileNav.style.display = 'flex';
            mobileNav.style.flexDirection = 'column';
            document.body.style.overflow = 'hidden'; // Spriječi scroll tijela
            console.log('Header.js: Otvaram meni');
        }
    });
    
    // Zatvori meni klikom izvan njega (opcionalno)
    document.addEventListener('click', function(e) {
        // Ako je meni otvoren i klik nije na hamburger niti na mobileNav
        if (mobileNav.style.display === 'flex' && 
            !mobileNav.contains(e.target) && 
            !hamburger.contains(e.target)) {
            mobileNav.style.display = 'none';
            document.body.style.overflow = '';
            console.log('Header.js: Zatvaram meni - klik izvan');
        }
    });
    
    // Zatvori meni na resize ako je prozor veći od 768px (opcionalno)
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (window.innerWidth > 768 && mobileNav.style.display === 'flex') {
                mobileNav.style.display = 'none';
                document.body.style.overflow = '';
                console.log('Header.js: Zatvaram meni - resize');
            }
        }, 250);
    });
    
    console.log('Header.js: Inicijalizacija završena');
});