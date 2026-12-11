<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\adms\Helpers\GenerateLog;
use PHPUnit\Framework\TestCase;

final class GenerateLogRedactionTest extends TestCase
{
    public function testOmiteSenhaTokenEFormulario(): void
    {
        $contexto = GenerateLog::redigirContexto([
            'username' => 'rafael',
            'password' => 'segredo',
            'csrf_token' => 'abc',
        ]);

        self::assertSame('rafael', $contexto['username']);
        self::assertSame('[omitido]', $contexto['password']);
        self::assertSame('[omitido]', $contexto['csrf_token']);
    }

    public function testOmiteFormularioCompletoEPostAninhado(): void
    {
        $campos = [];
        for ($i = 0; $i < 9; $i++) {
            $campos['campo_' . $i] = 'valor';
        }

        $grande = GenerateLog::redigirContexto($campos);
        self::assertSame('[omitido]', $grande['formulario']);
        self::assertCount(9, $grande['campos']);

        $aninhado = GenerateLog::redigirContexto([
            'POST' => [
                'training_id' => 3,
                'password' => 'nao-gravar',
            ],
        ]);
        self::assertSame('[omitido]', $aninhado['POST']['formulario']);
    }
}
