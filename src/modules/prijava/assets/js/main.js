// src/modules/prijava/assets/js/main.js

// Zajedničke funkcije za sve korake
function __(text) {
    // Ovo se koristi za prijevode u JS-u
    // Za sada vraća isti tekst
    return text;
}

// Event listener za tabove (ako nisu uključeni u view)
document.addEventListener('DOMContentLoaded', function() {
    // Ako postoje tabovi, osiguraj da prvi bude aktivan
    let tabs = document.querySelectorAll('.tab');
    if (tabs.length > 0 && !document.querySelector('.tab.active')) {
        tabs[0].classList.add('active');
        let contentId = tabs[0].getAttribute('onclick')?.match(/'([^']+)'/)?.[1];
        if (contentId) {
            document.getElementById('tab-' + contentId)?.classList.add('active');
        }
    }
});