<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Processo;
use App\Repository\ProcessoRepository;
use App\Repository\SituacaoRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ProcessoRepositoryTest extends KernelTestCase
{
    private ProcessoRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->repository = self::getContainer()->get(ProcessoRepository::class);
    }

    public function testBuscaSemFiltrosRetornaTodosOsProcessos(): void
    {
        // Act
        $processos = $this->repository->buscar();

        // Assert
        $this->assertCount(12, $processos);
    }

    public function testBuscaPorNumeroDoProcesso(): void
    {
        // Arrange
        $numero = '0000001';

        // Act
        $processos = $this->repository->buscar(numero: $numero);

        // Assert
        $this->assertCount(1, $processos);
        $this->assertSame('0000001-00.2026.8.00.0001', $processos[0]->getNumeroProcesso());
    }

    public function testBuscaPorParte(): void
    {
        // Act
        $processos = $this->repository->buscar(parte: 'Maria da Silva');

        // Assert: a lista exata também garante os 5 processos, sem repetição
        $this->assertEqualsCanonicalizing(
            [
                '0000001-00.2026.8.00.0001',
                '0000005-00.2026.8.00.0001',
                '0000006-00.2026.8.00.0001',
                '0000009-00.2026.8.00.0001',
                '0000011-00.2025.8.00.0001',
            ],
            $this->extrairNumeros($processos),
        );
    }

    public function testBuscaPorSituacao(): void
    {
        // Arrange
        $situacao = self::getContainer()
            ->get(SituacaoRepository::class)
            ->findOneBy(['descricao' => 'Em andamento']);

        $this->assertNotNull($situacao);

        // Act
        $processos = $this->repository->buscar(situacaoId: $situacao->getId());

        // Assert
        $this->assertCount(5, $processos);

        foreach ($processos as $processo) {
            $this->assertSame('Em andamento', $processo->getSituacao()->getDescricao());
        }
    }

    public function testBuscaComFiltrosCombinados(): void
    {
        // Arrange
        $situacao = self::getContainer()
            ->get(SituacaoRepository::class)
            ->findOneBy(['descricao' => 'Em andamento']);

        $this->assertNotNull($situacao);

        // Act
        $processos = $this->repository->buscar(
            parte: 'Maria da Silva',
            situacaoId: $situacao->getId(),
        );

        // Assert: a ordem não importa neste teste
        $this->assertEqualsCanonicalizing(
            ['0000001-00.2026.8.00.0001', '0000005-00.2026.8.00.0001'],
            $this->extrairNumeros($processos),
        );
    }

    public function testOrdenacaoPorNumero(): void
    {
        // Act
        $processos = $this->repository->buscar(ordem: 'numero');

        // Assert
        $this->assertCount(12, $processos);

        $numeros = $this->extrairNumeros($processos);
        $this->assertSame('0000001-00.2026.8.00.0001', $numeros[0]);

        $esperado = $numeros;
        sort($esperado, SORT_STRING);
        $this->assertSame($esperado, $numeros);
    }

    public function testOrdenacaoPorUltimaMovimentacao(): void
    {
        // Act
        $processos = $this->repository->buscar(ordem: 'ultima_movimentacao');

        // Assert
        $this->assertCount(12, $processos);
        $this->assertSame('0000009-00.2026.8.00.0001', $processos[0]->getNumeroProcesso());

        $datas = array_map(
            static fn (Processo $processo): string => $processo->getDataUltimaMov()->format('Y-m-d H:i:s'),
            $processos,
        );

        $esperado = $datas;
        rsort($esperado, SORT_STRING);
        $this->assertSame($esperado, $datas);
    }

    /**
     * @param Processo[] $processos
     *
     * @return string[]
     */
    private function extrairNumeros(array $processos): array
    {
        return array_map(
            static fn (Processo $processo): string => $processo->getNumeroProcesso(),
            $processos,
        );
    }
}