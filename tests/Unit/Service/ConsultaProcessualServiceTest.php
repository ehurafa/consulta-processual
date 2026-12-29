<?php

namespace App\Tests\Unit\Service;

use App\Entity\Classe;
use App\Entity\Movimentacao;
use App\Entity\Parte;
use App\Entity\Processo;
use App\Entity\ProcessoParte;
use App\Entity\Situacao;
use App\Entity\TipoMovimento;
use App\Repository\MovimentacaoRepository;
use App\Repository\ProcessoParteRepository;
use App\Repository\ProcessoRepository;
use App\Repository\SituacaoRepository;
use App\Service\ConsultaProcessualService;
use PHPUnit\Framework\TestCase;

final class ConsultaProcessualServiceTest extends TestCase
{
    public function testConsultarSemResultados(): void
    {
        // Arrange
        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoParteRepository = $this->createStub(ProcessoParteRepository::class);
        $movimentacaoRepository = $this->createStub(MovimentacaoRepository::class);
        $situacaoRepository = $this->createStub(SituacaoRepository::class);

        $processoRepository
            ->expects($this->once())
            ->method('buscar')
            ->with(null, 'Inexistente', null, 'ultima_movimentacao')
            ->willReturn([]);
        $processoParteRepository->method('buscarPorProcessos')->willReturn([]);
        $movimentacaoRepository->method('buscarPorProcessos')->willReturn([]);
        $situacaoRepository->method('findBy')->willReturn([]);

        $service = new ConsultaProcessualService(
            $processoRepository,
            $processoParteRepository,
            $movimentacaoRepository,
            $situacaoRepository,
        );

        // Act
        $resultado = $service->consultar(null, 'Inexistente');

        // Assert
        $this->assertSame([], $resultado['processos']);
        $this->assertSame(0, $resultado['total']);
        $this->assertSame(0, $resultado['totais']['andamento']);
        $this->assertSame(0, $resultado['totais']['aguardando']);
        $this->assertSame(0, $resultado['totais']['baixado']);
    }

    public function testDetalharProcessoInexistente(): void
    {
        // Arrange
        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoParteRepository = $this->createMock(ProcessoParteRepository::class);
        $movimentacaoRepository = $this->createMock(MovimentacaoRepository::class);
        $situacaoRepository = $this->createStub(SituacaoRepository::class);

        $processoRepository
            ->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);
        $processoParteRepository->expects($this->never())->method('buscarPorProcessos');
        $movimentacaoRepository->expects($this->never())->method('buscarPorProcessos');

        $service = new ConsultaProcessualService(
            $processoRepository,
            $processoParteRepository,
            $movimentacaoRepository,
            $situacaoRepository,
        );

        // Act
        $resultado = $service->detalhar(999);

        // Assert
        $this->assertNull($resultado);
    }

    public function testConsultarComResultados(): void
    {
        // Arrange
        $classe = (new Classe())->setDescricao('Ação Civil Pública');

        // Processo e Situacao são stubs porque o ID é gerado pelo Doctrine
        $situacao = $this->createStub(Situacao::class);
        $situacao->method('getId')->willReturn(1);
        $situacao->method('getDescricao')->willReturn('Em andamento');

        $processo = $this->createStub(Processo::class);
        $processo->method('getId')->willReturn(1);
        $processo->method('getNumeroProcesso')->willReturn('0000001-00.2026.8.00.0001');
        $processo->method('getClasse')->willReturn($classe);
        $processo->method('getSituacao')->willReturn($situacao);

        $vinculoA = (new ProcessoParte())
            ->setProcesso($processo)
            ->setParte((new Parte())->setNome('Parte A'));
        $vinculoB = (new ProcessoParte())
            ->setProcesso($processo)
            ->setParte((new Parte())->setNome('Parte B'));

        $despacho = (new Movimentacao())
            ->setProcesso($processo)
            ->setTipoMovimento((new TipoMovimento())->setDescricao('Despacho'))
            ->setDataMovimentacao(new \DateTime('2026-12-20 10:00'));
        $distribuicao = (new Movimentacao())
            ->setProcesso($processo)
            ->setTipoMovimento((new TipoMovimento())->setDescricao('Distribuição'))
            ->setDataMovimentacao(new \DateTime('2026-12-01 09:00'));

        $processoRepository = $this->createStub(ProcessoRepository::class);
        $processoRepository->method('buscar')->willReturn([$processo]);

        $processoParteRepository = $this->createStub(ProcessoParteRepository::class);
        $processoParteRepository->method('buscarPorProcessos')->willReturn([$vinculoA, $vinculoB]);

        // Da mais recente para a mais antiga, como o repository retorna
        $movimentacaoRepository = $this->createStub(MovimentacaoRepository::class);
        $movimentacaoRepository->method('buscarPorProcessos')->willReturn([$despacho, $distribuicao]);

        $situacaoRepository = $this->createStub(SituacaoRepository::class);
        $situacaoRepository->method('findBy')->willReturn([$situacao]);

        $service = new ConsultaProcessualService(
            $processoRepository,
            $processoParteRepository,
            $movimentacaoRepository,
            $situacaoRepository,
        );

        // Act
        $resultado = $service->consultar();

        // Assert
        $this->assertSame(1, $resultado['total']);
        $this->assertSame(1, $resultado['totais']['andamento']);
        $this->assertSame(0, $resultado['totais']['aguardando']);
        $this->assertSame(0, $resultado['totais']['baixado']);
        $this->assertSame('Parte A × Parte B', $resultado['processos'][0]['partes']);
        $this->assertSame('andamento', $resultado['processos'][0]['variant']);
        $this->assertSame('Despacho', $resultado['processos'][0]['movimento']);
    }
}