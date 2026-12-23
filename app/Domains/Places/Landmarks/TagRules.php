<?php

namespace App\Domains\Places\Landmarks;

/** "Any rule may match; within a rule every tag must match" (same idea as the place categories). A value of '*' means the tag may have any value. */
final class TagRules
{
    /**
     * @param  list<array<string, string|list<string>>>  $rules
     * @param  array<string, string>  $tags
     */
    public static function match(array $rules, array $tags): bool
    {
        foreach ($rules as $rule) {
            foreach ($rule as $key => $expected) {
                if (! isset($tags[$key]) || ($expected !== '*' && ! in_array($tags[$key], (array) $expected, true))) {
                    continue 2;
                }
            }

            return true;
        }

        return false;
    }
}
