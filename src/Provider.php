<?php

namespace ErnestDefoe\Salvage;

use ErnestDefoe\Salvage\Net\CurlTransport;
use ErnestDefoe\Salvage\Net\DnsResolver;
use ErnestDefoe\Salvage\Net\Resolver;
use ErnestDefoe\Salvage\Net\Transport;
use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Foundation\Config;

class Provider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->bind(Resolver::class, DnsResolver::class);
        $this->container->bind(Transport::class, fn ($container) => new CurlTransport(
            'Mozilla/5.0 (compatible; Salvage link checker; +'.$container->make(Config::class)->url().')'
        ));
    }
}
