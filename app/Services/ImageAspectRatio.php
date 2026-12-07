<?php

namespace App\Services;

use HTMLPurifier_AttrDef;

class ImageAspectRatio extends HTMLPurifier_AttrDef
{
    public function validate($string, $config, $context): string|false
    {
        if (! preg_match('/\A([1-9][0-9]{0,3})\s*\/\s*([1-9][0-9]{0,3})\z/', trim($string), $dimensions)) {
            return false;
        }

        return "{$dimensions[1]} / {$dimensions[2]}";
    }
}
