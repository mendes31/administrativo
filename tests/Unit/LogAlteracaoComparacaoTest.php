<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\adms\Models\Services\LogAlteracaoService;
use PHPUnit\Framework\TestCase;

final class LogAlteracaoComparacaoTest extends TestCase
{
    public function testNuloVazioEZeroSaoDiferentes(): void
    {
        self::assertFalse(LogAlteracaoService::valoresDiferem(null, null));
        self::assertTrue(LogAlteracaoService::valoresDiferem(null, ''));
        self::assertTrue(LogAlteracaoService::valoresDiferem(null, 0));
        self::assertTrue(LogAlteracaoService::valoresDiferem('', 0));
        self::assertTrue(LogAlteracaoService::valoresDiferem(false, 0));
    }

    public function testInteiroETextoNumericoDoBancoContinuamIguais(): void
    {
        self::assertFalse(LogAlteracaoService::valoresDiferem(0, '0'));
        self::assertFalse(LogAlteracaoService::valoresDiferem(12, '12'));
        self::assertTrue(LogAlteracaoService::valoresDiferem('007', '7'));
    }

    public function testExclusaoGravaSnapshotAnteriorQuandoDepoisVemVazio(): void
    {
        $linhas = LogAlteracaoService::camposAlterados('DELETE', [
            'nome' => 'Ana',
            'ativo' => 0,
            'observacao' => null,
        ], []);

        $porCampo = [];
        foreach ($linhas as $linha) {
            $porCampo[$linha['campo']] = $linha;
        }

        self::assertSame('Ana', $porCampo['nome']['valor_anterior']);
        self::assertNull($porCampo['nome']['valor_novo']);
        self::assertSame('0', $porCampo['ativo']['valor_anterior']);
        self::assertNull($porCampo['ativo']['valor_novo']);
        self::assertArrayNotHasKey('observacao', $porCampo);
    }

    public function testCampoSensivelNaoGuardaOValor(): void
    {
        $linhas = LogAlteracaoService::camposAlterados('UPDATE', [
            'password' => 'hash-antigo',
        ], [
            'password' => 'hash-novo',
        ]);

        self::assertSame('[redigido]', $linhas[0]['valor_anterior']);
        self::assertSame('[redigido]', $linhas[0]['valor_novo']);
    }

    public function testFlagDeSenhaNaoERedigida(): void
    {
        $linhas = LogAlteracaoService::camposAlterados('UPDATE', [
            'senha_nunca_expira' => 'Não',
        ], [
            'senha_nunca_expira' => 'Sim',
        ]);

        self::assertSame('Não', $linhas[0]['valor_anterior']);
        self::assertSame('Sim', $linhas[0]['valor_novo']);
    }

    public function testHashMudaQuandoOAnteriorMuda(): void
    {
        $cabecalho = [
            'tabela' => 'adms_users',
            'objeto_id' => 4,
            'usuario_id' => 1,
            'data_alteracao' => '2026-12-11 09:00:00',
            'tipo_operacao' => 'UPDATE',
            'ip' => '127.0.0.1',
            'hostname' => 'localhost',
            'user_agent' => 'teste',
            'criado_por' => 1,
        ];
        $linhas = [
            ['campo' => 'nome', 'valor_anterior' => 'Ana', 'valor_novo' => 'Ana Souza'],
        ];

        $primeiro = LogAlteracaoService::calcularHash(null, $cabecalho, $linhas);
        $igual = LogAlteracaoService::calcularHash(null, $cabecalho, $linhas);
        $seguinte = LogAlteracaoService::calcularHash($primeiro, $cabecalho, $linhas);

        self::assertSame($primeiro, $igual);
        self::assertNotSame($primeiro, $seguinte);
        self::assertSame(64, strlen($primeiro));
    }
}
