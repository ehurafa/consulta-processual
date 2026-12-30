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
use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\Exception\ConnectionException;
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

    public function testDetalharProcessoExistente(): void
    {
        // Arrange
        $classe = (new Classe())->setDescricao('Ação Civil Pública');

        $situacao = $this->createStub(Situacao::class);
        $situacao->method('getDescricao')->willReturn('Em andamento');

        $processo = $this->createStub(Processo::class);
        $processo->method('getNumeroProcesso')->willReturn('0000001-00.2026.8.00.0001');
        $processo->method('getClasse')->willReturn($classe);
        $processo->method('getSituacao')->willReturn($situacao);
        $processo->method('getDataDistribuicao')->willReturn(new \DateTime('2026-12-01'));

        $vinculoA = (new ProcessoParte())
            ->setProcesso($processo)
            ->setParte((new Parte())->setNome('Parte A'));
        $vinculoB = (new ProcessoParte())
            ->setProcesso($processo)
            ->setParte((new Parte())->setNome('Parte B'));

        $despacho = (new Movimentacao())
            ->setProcesso($processo)
            ->setTipoMovimento((new TipoMovimento())->setDescricao('Despacho'))
            ->setDataMovimentacao(new \DateTime('2026-12-20 10:00'))
            ->setDescricao('Despacho proferido.');
        $conclusao = (new Movimentacao())
            ->setProcesso($processo)
            ->setTipoMovimento((new TipoMovimento())->setDescricao('Conclusão'))
            ->setDataMovimentacao(new \DateTime('2026-12-10 09:00'))
            ->setDescricao('Autos conclusos.');
        $distribuicao = (new Movimentacao())
            ->setProcesso($processo)
            ->setTipoMovimento((new TipoMovimento())->setDescricao('Distribuição'))
            ->setDataMovimentacao(new \DateTime('2026-12-01 09:00'))
            ->setDescricao('Processo distribuído.');

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($processo);

        $processoParteRepository = $this->createMock(ProcessoParteRepository::class);
        $processoParteRepository
            ->expects($this->once())
            ->method('buscarPorProcessos')
            ->with([1])
            ->willReturn([$vinculoA, $vinculoB]);

        $movimentacaoRepository = $this->createMock(MovimentacaoRepository::class);
        $movimentacaoRepository
            ->expects($this->once())
            ->method('buscarPorProcessos')
            ->with([1])
            ->willReturn([$despacho, $conclusao, $distribuicao]);

        $situacaoRepository = $this->createStub(SituacaoRepository::class);

        $service = new ConsultaProcessualService(
            $processoRepository,
            $processoParteRepository,
            $movimentacaoRepository,
            $situacaoRepository,
        );

        // Act
        $resultado = $service->detalhar(1);

        // Assert
        $this->assertSame('0000001-00.2026.8.00.0001', $resultado['numero']);
        $this->assertSame('Parte A × Parte B', $resultado['partes']);
        $this->assertSame('Ação Civil Pública', $resultado['classe']);
        $this->assertSame('andamento', $resultado['variant']);
        $this->assertCount(3, $resultado['movimentacoes']);
        $this->assertSame(
            ['Despacho', 'Conclusão', 'Distribuição'],
            array_column($resultado['movimentacoes'], 'title'),
        );
    }

    public function testConsultarComSituacoesDistintas(): void
    {
        // Arrange
        $classe = (new Classe())->setDescricao('Ação Civil Pública');
        $situacoes = [];
        $processos = [];

        foreach ([1 => 'Em andamento', 2 => 'Aguardando ato', 3 => 'Baixado'] as $id => $descricao) {
            $situacao = $this->createStub(Situacao::class);
            $situacao->method('getId')->willReturn($id);
            $situacao->method('getDescricao')->willReturn($descricao);
            $situacoes[] = $situacao;

            $processo = $this->createStub(Processo::class);
            $processo->method('getId')->willReturn($id);
            $processo->method('getNumeroProcesso')->willReturn("000000{$id}-00.2026.8.00.0001");
            $processo->method('getClasse')->willReturn($classe);
            $processo->method('getSituacao')->willReturn($situacao);
            $processos[] = $processo;
        }

        $processoRepository = $this->createStub(ProcessoRepository::class);
        $processoRepository->method('buscar')->willReturn($processos);

        $processoParteRepository = $this->createMock(ProcessoParteRepository::class);
        $processoParteRepository
            ->expects($this->once())
            ->method('buscarPorProcessos')
            ->with([1, 2, 3])
            ->willReturn([]);

        $movimentacaoRepository = $this->createMock(MovimentacaoRepository::class);
        $movimentacaoRepository
            ->expects($this->once())
            ->method('buscarPorProcessos')
            ->with([1, 2, 3])
            ->willReturn([]);

        $situacaoRepository = $this->createStub(SituacaoRepository::class);
        $situacaoRepository->method('findBy')->willReturn($situacoes);

        $service = new ConsultaProcessualService(
            $processoRepository,
            $processoParteRepository,
            $movimentacaoRepository,
            $situacaoRepository,
        );

        // Act
        $resultado = $service->consultar();

        // Assert
        $this->assertSame(3, $resultado['total']);
        $this->assertSame(1, $resultado['totais']['andamento']);
        $this->assertSame(1, $resultado['totais']['aguardando']);
        $this->assertSame(1, $resultado['totais']['baixado']);
        $this->assertSame(
            ['andamento', 'aguardando', 'baixado'],
            array_column($resultado['processos'], 'variant'),
        );
        $this->assertSame('Sem movimentação', $resultado['processos'][0]['movimento']);
        $this->assertNull($resultado['processos'][0]['data']);
    }

    public function testConsultarPropagaExcecaoDeConexao(): void
    {
        // Arrange
        $exception = $this->criarExcecaoDeConexao();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('buscar')
            ->willThrowException($exception);

        $processoParteRepository = $this->createMock(ProcessoParteRepository::class);
        $processoParteRepository->expects($this->never())->method('buscarPorProcessos');

        $movimentacaoRepository = $this->createMock(MovimentacaoRepository::class);
        $movimentacaoRepository->expects($this->never())->method('buscarPorProcessos');

        $service = new ConsultaProcessualService(
            $processoRepository,
            $processoParteRepository,
            $movimentacaoRepository,
            $this->createStub(SituacaoRepository::class),
        );

        $this->expectExceptionObject($exception);

        // Act
        $service->consultar();
    }

    public function testDetalharPropagaExcecaoDeConexao(): void
    {
        // Arrange
        $exception = $this->criarExcecaoDeConexao();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('find')
            ->willThrowException($exception);

        $processoParteRepository = $this->createMock(ProcessoParteRepository::class);
        $processoParteRepository->expects($this->never())->method('buscarPorProcessos');

        $movimentacaoRepository = $this->createMock(MovimentacaoRepository::class);
        $movimentacaoRepository->expects($this->never())->method('buscarPorProcessos');

        $service = new ConsultaProcessualService(
            $processoRepository,
            $processoParteRepository,
            $movimentacaoRepository,
            $this->createStub(SituacaoRepository::class),
        );

        $this->expectExceptionObject($exception);

        // Act
        $service->detalhar(1);
    }

    private function criarExcecaoDeConexao(): ConnectionException
    {
        $driverException = new class('Falha de conexão simulada', 'HY000', 2002) extends AbstractException {
        };

        return new ConnectionException($driverException, null);
    }
}