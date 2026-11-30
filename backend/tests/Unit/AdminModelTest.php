<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AdminModelTest extends TestCase
{
    public function test_model_admin_carrega_sem_imprimir_o_codigo_fonte(): void
    {
        $this->expectOutputString('');

        $this->assertTrue(class_exists(\App\Models\Admin::class));
    }
}
