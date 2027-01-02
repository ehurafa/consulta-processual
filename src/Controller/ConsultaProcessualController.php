<?php

namespace App\Controller;

use App\Service\ConsultaProcessualService;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\DBAL\Exception\DriverException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ConsultaProcessualController extends AbstractController
{
    #[Route('/', name: 'app_consulta_processual', methods: ['GET'])]
    #[Route('/consulta/resultados', name: 'app_consulta_resultados', methods: ['GET'])]
    public function index(
        Request $request,
        ConsultaProcessualService $service,
        LoggerInterface $logger,
    ): Response {
        $numero = trim($request->query->getString('numero'));
        $parte = trim($request->query->getString('parte'));
        $situacao = $request->query->getString('situacao');
        $ordem = $request->query->getString('ordem', 'ultima_movimentacao');

        $situacaoId = null;

        if ($situacao !== '') {
            $situacaoId = filter_var($situacao, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($situacaoId === false) {
                throw new BadRequestHttpException('Situação inválida.');
            }
        }

        if (!in_array($ordem, ['numero', 'ultima_movimentacao'], true)) {
            $ordem = 'ultima_movimentacao';
        }

        $filtros = [
            'numero' => $numero,
            'parte' => $parte,
            'situacao' => $situacaoId,
            'ordem' => $ordem,
        ];

        try {
            $dados = $service->consultar($numero, $parte, $situacaoId, $ordem);
        } catch (DatabaseException $exception) {
            $logger->error('Falha ao consultar processos.', ['exception' => $exception]);

            $status = $this->statusErroBanco($exception);

            if ($request->attributes->get('_route') === 'app_consulta_processual') {
                return $this->render(
                    'consulta_processual/unavailable.html.twig',
                    [
                        'filtros' => $filtros,
                        'titulo' => $status === Response::HTTP_SERVICE_UNAVAILABLE
                            ? 'Serviço indisponível'
                            : 'Falha na consulta',
                        'mensagem' => $this->mensagemErroBanco($status),
                    ],
                    new Response('', $status),
                );
            }

            return $this->respostaErroBanco($status);
        }

        $dados['filtros'] = $filtros;

        if ($request->attributes->get('_route') === 'app_consulta_resultados') {
            return $this->render('consulta_processual/_consulta-results.html.twig', $dados);
        }

        return $this->render('consulta_processual/index.html.twig', $dados);
    }

    #[Route(
        '/processos/{id}/detalhes',
        name: 'app_processo_detalhes',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function detalhes(
        int $id,
        ConsultaProcessualService $service,
        LoggerInterface $logger,
    ): Response {
        try {
            $processo = $service->detalhar($id);
        } catch (DatabaseException $exception) {
            $logger->error('Falha ao consultar detalhes do processo.', ['exception' => $exception]);

            return $this->respostaErroBanco($this->statusErroBanco($exception));
        }

        if ($processo === null) {
            throw $this->createNotFoundException('Processo não encontrado.');
        }

        return $this->render('consulta_processual/_process-details.html.twig', ['processo' => $processo]);
    }

    private function statusErroBanco(DatabaseException $exception): int
    {
        if ($exception instanceof DriverException
            && in_array($exception->getCode(), [2002, 2003, 2006, 2013, 4031], true)
        ) {
            return Response::HTTP_SERVICE_UNAVAILABLE;
        }

        return Response::HTTP_INTERNAL_SERVER_ERROR;
    }

    private function mensagemErroBanco(int $status): string
    {
        return $status === Response::HTTP_SERVICE_UNAVAILABLE
            ? 'Serviço temporariamente indisponível. Tente novamente em instantes.'
            : 'Não foi possível concluir a consulta.';
    }

    private function respostaErroBanco(int $status): Response
    {
        return new Response(
            $this->mensagemErroBanco($status),
            $status,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }
}