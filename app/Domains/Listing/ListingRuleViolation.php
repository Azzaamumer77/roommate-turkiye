<?php

namespace App\Domains\Listing;

use RuntimeException;

/** A business rule refused a change. The message is a translation key under "rule.". */
final class ListingRuleViolation extends RuntimeException {}
