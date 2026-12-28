<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ConsultaProcessualController extends AbstractController
{
    #[Route('/', name: 'app_consulta_processual', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('consulta_processual/index.html.twig');
    }
}
