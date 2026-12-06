<?php

namespace Padam87\SymfonyFormVueBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

class Padam87SymfonyFormVueBundle extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
