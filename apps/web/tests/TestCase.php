<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // As views usam @vite; no CI do Pest os assets não são construídos (o job
        // que mede acessibilidade é quem roda `npm run build`). Sem isto, todo
        // teste que renderiza tela morre em "Vite manifest not found".
        $this->withoutVite();
    }
}
