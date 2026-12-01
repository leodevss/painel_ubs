<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Trava de segurança: os testes só rodam no banco de testes.
     * Com a configuração em cache (php artisan optimize), o Laravel ignora o phpunit.xml
     * e os testes cairiam no banco de produção.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $database = $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if ($app->configurationIsCached() || $database !== 'painel_ubs_test') {
            throw new RuntimeException(
                "Testes bloqueados: banco \"{$database}\" não é o de testes. Rode \"php artisan config:clear\" antes de \"./vendor/bin/pest\"."
            );
        }

        return $app;
    }
}
