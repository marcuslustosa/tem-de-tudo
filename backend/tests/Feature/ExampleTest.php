<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_raiz_redireciona_para_a_pagina_inicial_do_app(): void
    {
        $this->get('/')->assertRedirect('/index.html');
    }
}
