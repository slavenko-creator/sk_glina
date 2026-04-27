<?php
// /var/www/html/hss-web/generate_key.php
echo "Tvoj CSRF ključ: " . bin2hex(random_bytes(32));
echo "\n\nStavi ovo u config.php kao 'csrf_key'";