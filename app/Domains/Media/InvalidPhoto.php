<?php

namespace App\Domains\Media;

use RuntimeException;

/** The message is the key of the translated reason: media.{message}. */
final class InvalidPhoto extends RuntimeException {}
