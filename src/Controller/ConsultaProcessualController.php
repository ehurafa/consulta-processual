<?php

namespace App\Controller;

use App\Service\ConsultaProcessualService;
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

        $dados = $service->consultar($numero, $parte, $situacaoId, $ordem);
        $dados['filtros'] = [
            'numero' => $numero,
            'parte' => $parte,
            'situacao' => $situacaoId,
            'ordem' => $ordem,
        ];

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
    ): Response {
        $processo = $service->detalhar($id);

        if ($processo === null) {
            throw $this->createNotFoundException('Processo não encontrado.');
        }

        return $this->render('consulta_processual/_process-details.html.twig', ['processo' => $processo]);
    }
}