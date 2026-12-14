<?php

/*
 * Rules per publisher type. They are product settings, not legal advice: whether
 * a type may lawfully advertise (tenants in particular) still needs a lawyer.
 *   enabled              people can choose this type and publish with it
 *   requires_verification listings need a staff-verified publisher first
 */
$rules = fn (string $type) => [
    'enabled' => (bool) env('PUBLISHER_'.strtoupper($type).'_ENABLED', true),
    'requires_verification' => (bool) env('PUBLISHER_'.strtoupper($type).'_VERIFY', false),
];

return [
    'owner' => $rules('owner'),
    'tenant' => $rules('tenant'),
    'agent' => $rules('agent'),
    'provider' => $rules('provider'),
];
