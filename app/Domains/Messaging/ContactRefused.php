<?php

namespace App\Domains\Messaging;

use RuntimeException;

/** The message is the key of the translated reason: inquiry.{message}. */
final class ContactRefused extends RuntimeException {}
