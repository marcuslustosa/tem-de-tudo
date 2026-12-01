<?php

namespace Tests\Feature;

use Tests\TestCase;

class CodigoMortoTest extends TestCase
{
    public function test_classes_que_nenhuma_rota_ou_tela_usa_foram_removidas(): void
    {
        foreach ([
            'App\Http\Controllers\InscricaoController',
            'App\Http\Controllers\ClienteController',
            'App\Http\Controllers\EmpresaPromocaoController',
            'App\Services\StreakService',
            'App\Services\CheckInService',
        ] as $classe) {
            $this->assertFalse(class_exists($classe), $classe);
        }
    }

    public function test_biblioteca_jwt_nao_e_mais_dependencia(): void
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertArrayNotHasKey('tymon/jwt-auth', $composer['require']);
        $this->assertFileDoesNotExist(config_path('jwt.php'));
        $this->assertStringNotContainsString('JWTSubject', (string) file_get_contents(app_path('Models/User.php')));
    }
}
