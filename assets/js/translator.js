// ============================================
// TRANSLATOR MODULE - DeepL integracija
// ============================================

const Translator = (function () {

    const STORAGE_KEY = 'hss_lang';
    let currentLang = localStorage.getItem(STORAGE_KEY) || 'hr';

    // Selektori elemenata koji se prevode
    const SELECTORS = [
        'h1', 'h2', 'h3', 'h4', 'p',
        '.news-body h3', '.news-body p',
        '.card-competition h4',
        '.card-competition-row span',
        '.section-header h2',
        'nav a', 'footer',
        '.hero h1', '.hero h2', '.hero p', '.hero a',
        '.scrolling-wrapper a'
    ].join(', ');

    // Spremi originalne tekstove (jednom)
    const originalTexts = new WeakMap();

    function collectTexts(container) {
        const nodes = (container || document).querySelectorAll(SELECTORS);
        const items = [];

        nodes.forEach(el => {
            // Preskoči elemente s ikonama ili prazne
            const text = el.innerText?.trim();
            if (!text || text.length < 2) return;

            // Spremi original ako nije već
            if (!originalTexts.has(el)) {
                originalTexts.set(el, el.innerHTML);
            }

            items.push({ el, text: el.innerHTML }); // šaljemo innerHTML - DeepL čuva tagove
        });

        return items;
    }

    async function translateBatch(htmlTexts) {
        const response = await fetch('api/translate.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                texts: htmlTexts,
                target_lang: 'EN'
            })
        });

        if (!response.ok) throw new Error('Translate API error');
        const data = await response.json();
        return data.translations?.map(t => t.text) || [];
    }

    async function translateContainer(container) {
        const items = collectTexts(container);
        if (!items.length) return;

        // Batch - maksimalno 50 elemenata odjednom
        const BATCH = 50;
        for (let i = 0; i < items.length; i += BATCH) {
            const batch = items.slice(i, i + BATCH);
            try {
                const translated = await translateBatch(batch.map(b => b.text));
                batch.forEach((item, idx) => {
                    if (translated[idx]) {
                        item.el.innerHTML = translated[idx];
                    }
                });
            } catch (err) {
                console.warn('Prijevod batch greška:', err);
            }
        }
    }

    function restoreOriginals(container) {
        const nodes = (container || document).querySelectorAll(SELECTORS);
        nodes.forEach(el => {
            if (originalTexts.has(el)) {
                el.innerHTML = originalTexts.get(el);
            }
        });
    }

    function updateButton() {
        const btn = document.getElementById('lang-toggle-btn');
        if (!btn) return;
        if (currentLang === 'en') {
            btn.innerHTML = '🇭🇷 HR';
            btn.title = 'Prebaci na Hrvatski';
        } else {
            btn.innerHTML = '🇬🇧 EN';
            btn.title = 'Switch to English';
        }
    }

    async function toggle() {
        const btn = document.getElementById('lang-toggle-btn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '⏳';
        }

        if (currentLang === 'hr') {
            currentLang = 'en';
            localStorage.setItem(STORAGE_KEY, 'en');
            await translateContainer(document);
        } else {
            currentLang = 'hr';
            localStorage.setItem(STORAGE_KEY, 'hr');
            restoreOriginals(document);
        }

        updateButton();
        if (btn) btn.disabled = false;
    }

    // Intercept loadModule - prevodi i dinamički sadržaj
    function hookLoadModule() {
        const original = window.loadModule;
        window.loadModule = async function (file) {
            original(file); // učitaj normalno
            if (currentLang !== 'en') return;

            // Čekaj da se sadržaj učita
            const content = document.getElementById('content');
            if (!content) return;

            const observer = new MutationObserver(async (mutations, obs) => {
                // Provjeri da loading nije više aktivan
                const isLoading = content.querySelector('.fa-circle-notch');
                if (isLoading) return;

                obs.disconnect();
                await translateContainer(content);
            });

            observer.observe(content, { childList: true, subtree: true });

            // Timeout sigurnost
            setTimeout(() => observer.disconnect(), 5000);
        };
    }

    function init() {
        updateButton();
        hookLoadModule();

        // Ako je EN bio zapamćen - automatski prevedi
        if (currentLang === 'en') {
            document.addEventListener('DOMContentLoaded', () => {
                translateContainer(document);
            });
        }
    }

    return { init, toggle };
})();

document.addEventListener('DOMContentLoaded', () => Translator.init());