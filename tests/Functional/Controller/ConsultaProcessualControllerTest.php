<?php

namespace App\Tests\Functional\Controller;

use App\Repository\MovimentacaoRepository;
use App\Repository\ProcessoParteRepository;
use App\Repository\ProcessoRepository;
use App\Repository\SituacaoRepository;
use App\Service\ConsultaProcessualService;
use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\Exception\ConnectionException;
use Doctrine\DBAL\Exception\SyntaxErrorException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ConsultaProcessualControllerTest extends WebTestCase
{
    public function testConsultaComFalhaDeConexaoRetorna503(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('buscar')
            ->willThrowException($this->criarExcecaoDeConexao());

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/consulta/resultados');

        // Assert
        self::assertResponseStatusCodeSame(503);

        $conteudo = $client->getResponse()->getContent();

        $this->assertStringContainsString('Serviço temporariamente indisponível.', $conteudo);
        $this->assertStringNotContainsString('Falha de conexão simulada', $conteudo);
    }

    public function testPaginaInicialComFalhaDeConexaoRetorna503(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('buscar')
            ->willThrowException($this->criarExcecaoDeConexao());

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/');

        // Assert
        self::assertResponseStatusCodeSame(503);
        self::assertSelectorTextContains('h1', 'Serviço indisponível');
    }

    public function testDetalhamentoComFalhaDeConexaoRetorna503(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('find')
            ->willThrowException($this->criarExcecaoDeConexao());

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/processos/1/detalhes');

        // Assert
        self::assertResponseStatusCodeSame(503);
    }

    public function testProcessoInexistenteRetorna404(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('find')
            ->willReturn(null);

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/processos/999/detalhes');

        // Assert
        self::assertResponseStatusCodeSame(404);
    }

    public function testSituacaoInvalidaRetorna400(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->never())
            ->method('buscar');

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/consulta/resultados?situacao=invalida');

        // Assert
        self::assertResponseStatusCodeSame(400);
    }

    public function testConsultaSemResultadosRetorna200(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('buscar')
            ->willReturn([]);

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/consulta/resultados?parte=Inexistente');

        // Assert
        self::assertResponseStatusCodeSame(200);
        self::assertSelectorTextContains('.results__count', '0 processos');
        self::assertSelectorTextContains('.results', 'Nenhum processo encontrado.');
    }

    public function testConsultaComErroSqlRetorna500(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('buscar')
            ->willThrowException($this->criarExcecaoSql());

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/consulta/resultados');

        // Assert
        self::assertResponseStatusCodeSame(500);

        $conteudo = $client->getResponse()->getContent();

        $this->assertStringContainsString('Não foi possível concluir a consulta.', $conteudo);
        $this->assertStringNotContainsString('Erro SQL interno simulado', $conteudo);
    }

    public function testDetalhamentoComErroSqlRetorna500(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('find')
            ->willThrowException($this->criarExcecaoSql());

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/processos/1/detalhes');

        // Assert
        self::assertResponseStatusCodeSame(500);

        $conteudo = $client->getResponse()->getContent();

        $this->assertStringContainsString('Não foi possível concluir a consulta.', $conteudo);
        $this->assertStringNotContainsString('Erro SQL interno simulado', $conteudo);
    }

    public function testPaginaInicialComCredencialInvalidaRetorna500(): void
    {
        // Arrange
        $client = static::createClient();

        $processoRepository = $this->createMock(ProcessoRepository::class);
        $processoRepository
            ->expects($this->once())
            ->method('buscar')
            ->willThrowException($this->criarExcecaoDeConexao(1045));

        $this->registrarService($processoRepository);

        // Act
        $client->request('GET', '/');

        // Assert
        self::assertResponseStatusCodeSame(500);

        $conteudo = $client->getResponse()->getContent();

        $this->assertStringContainsString('Não foi possível concluir a consulta.', $conteudo);
        $this->assertStringNotContainsString('Falha de conexão simulada', $conteudo);
    }

    private function registrarService(ProcessoRepository $processoRepository): void
    {
        $service = new ConsultaProcessualService(
            $processoRepository,
            $this->createStub(ProcessoParteRepository::class),
            $this->createStub(MovimentacaoRepository::class),
            $this->createStub(SituacaoRepository::class),
        );

        static::getContainer()->set(ConsultaProcessualService::class, $service);
    }

    private function criarExcecaoDeConexao(int $codigo = 2002): ConnectionException
    {
        // MySQL: 2002 é falha de conexão e 1045 é credencial recusada
        $driverException = new class('Falha de conexão simulada', 'HY000', $codigo) extends AbstractException {
        };

        return new ConnectionException($driverException, null);
    }

    private function criarExcecaoSql(): SyntaxErrorException
    {
        $driverException = new class('Erro SQL interno simulado', '42000', 1064) extends AbstractException {
        };

        return new SyntaxErrorException($driverException, null);
    }
}