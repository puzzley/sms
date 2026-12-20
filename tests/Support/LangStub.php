<?php

namespace Puzzley\SMS\Tests\Support;

class LangStub
{
    public static function addNamespace($namespace, $hint)
    {
        return true;
    }

    public static function get($key, array $replace = [], $locale = null)
    {
        return $key;
    }
}
