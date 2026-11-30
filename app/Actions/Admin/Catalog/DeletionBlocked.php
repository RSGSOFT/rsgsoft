<?php

namespace App\Actions\Admin\Catalog;

use RuntimeException;

/**
 * Thrown when a catalog record still has related rows; the message is shown to the admin.
 */
class DeletionBlocked extends RuntimeException {}
