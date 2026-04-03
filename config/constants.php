<?php
declare(strict_types=1);

/**
 * Backwards-compatible constants loader.
 *
 * All core configuration, paths, URLs and environment settings now live in
 * config/config.php. This file simply ensures that config is loaded wherever
 * older code still requires constants.php directly.
 */

require_once __DIR__ . '/config.php';

