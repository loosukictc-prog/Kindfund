<?php
/**
 * This file is kept for reference only.
 * For production setup, use the CLI setup script:
 *
 *   php setup.php
 *
 * The web-based installer has been removed for security.
 * setup.php is CLI-only and cannot be accessed via browser.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
echo "Use: php setup.php" . PHP_EOL;
