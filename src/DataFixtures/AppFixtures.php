<?php

namespace App\DataFixtures;

use App\Entity\Assunto;
use App\Entity\Classe;
use App\Entity\Polo;
use App\Entity\Situacao;
use App\Entity\TipoMovimento;
use App\Entity\Parte;
use App\Entity\Processo;
use App\Entity\ProcessoParte;
use App\Entity\Movimentacao;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Situação
        $descricoes = [
            'Em andamento',
            'Aguardando ato',
            'Baixado',
        ];

        $situacoes = [];

        foreach ($descricoes as $descricao) {
            $situacao = new Situacao();
            $situacao->setDescricao($descricao);

            $manager->persist($situacao);
            $situacoes[$descricao] = $situacao;
        }

        // Classe
        $descricoes = [
            'Procedimento Comum Cível',
            'Execução de Título Extrajudicial',
            'Cumprimento de Sentença',
            'Mandado de Segurança Cível',
        ];

        $classes = [];

        foreach ($descricoes as $descricao) {
            $classe = new Classe();
            $classe->setDescricao($descricao);
            $manager->persist($classe);
            $classes[$descricao] = $classe;
        }

        // Assunto
        $descricoes = [
            'Indenização por Dano Moral',
            'Cobrança',
            'Alimentos',
            'Rescisão de Contrato',
        ];

        $assuntos = [];

        foreach ($descricoes as $descricao) {
            $assunto = new Assunto();
            $assunto->setDescricao($descricao);
            $manager->persist($assunto);
            $assuntos[$descricao] = $assunto;
        }

        // Polo
        $descricoes = [
            'Ativo',
            'Passivo',
            'Terceiro Interessado',
        ];

        $polos = [];

        foreach ($descricoes as $descricao) {
            $polo = new Polo();
            $polo->setDescricao($descricao);
            $manager->persist($polo);
            $polos[$descricao] = $polo;
        }

        // Tipo de Movimento
        $descricoes = [
            'Distribuição',
            'Conclusão',
            'Despacho',
            'Decisão',
            'Sentença',
            'Juntada de Petição',
            'Baixa Definitiva',
        ];

        $tiposMovimento = [];

        foreach ($descricoes as $descricao) {
            $tipoMovimento = new TipoMovimento();
            $tipoMovimento->setDescricao($descricao);            
            $manager->persist($tipoMovimento);
            $tiposMovimento[$descricao] = $tipoMovimento;
        }

        // Parte
        $dadosPartes = [
            'maria_silva' => [
                'nome' => 'Maria da Silva',
                'tipo' => 'PF',
                'cpfCnpj' => '000.000.001-00',
                'advogado' => 'N',
            ],
            'joao_souza' => [
                'nome' => 'João de Souza',
                'tipo' => 'PF',
                'cpfCnpj' => '000.000.002-00',
                'advogado' => 'N',
            ],
            'comercial_horizonte' => [
                'nome' => 'Comercial Horizonte Ltda.',
                'tipo' => 'PJ',
                'cpfCnpj' => '00.000.001/0001-00',
                'advogado' => 'N',
            ],
            'construtora_alvorada' => [
                'nome' => 'Construtora Alvorada S.A.',
                'tipo' => 'PJ',
                'cpfCnpj' => '00.000.002/0001-00',
                'advogado' => 'N',
            ],
            'ana_pereira' => [
                'nome' => 'Ana Pereira',
                'tipo' => 'PF',
                'cpfCnpj' => '000.000.003-00',
                'advogado' => 'S',
            ],
            'carlos_oliveira' => [
                'nome' => 'Carlos Oliveira',
                'tipo' => 'PF',
                'cpfCnpj' => null,
                'advogado' => 'S',
            ],
        ];

        $partes = [];

        foreach ($dadosPartes as $chave => $dados) {
            $parte = new Parte();
            $parte->setNome($dados['nome']);
            $parte->setTipo($dados['tipo']);
            $parte->setCpfCnpj($dados['cpfCnpj']);
            $parte->setAdvogado($dados['advogado']);

            $manager->persist($parte);
            $partes[$chave] = $parte;
        }

        // Processo
        $dadosProcessos = [
            'processo_01' => [
                'numeroProcesso' => '0000001-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-01-12'),
                'dataUltimaMov' => new \DateTime('2026-12-10 14:30'),
                'descricao' => 'Ação de indenização por danos morais.',
                'classe' => $classes['Procedimento Comum Cível'],
                'assunto' => $assuntos['Indenização por Dano Moral'],
                'situacao' => $situacoes['Em andamento'],
            ],
            'processo_02' => [
                'numeroProcesso' => '0000002-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-02-03'),
                'dataUltimaMov' => new \DateTime('2026-11-25 09:15'),
                'descricao' => 'Cobrança de valores referentes a prestação de serviços.',
                'classe' => $classes['Procedimento Comum Cível'],
                'assunto' => $assuntos['Cobrança'],
                'situacao' => $situacoes['Em andamento'],
            ],
            'processo_03' => [
                'numeroProcesso' => '0000003-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-02-20'),
                'dataUltimaMov' => new \DateTime('2026-12-18 16:45'),
                'descricao' => 'Execução de contrato de confissão de dívida.',
                'classe' => $classes['Execução de Título Extrajudicial'],
                'assunto' => $assuntos['Cobrança'],
                'situacao' => $situacoes['Em andamento'],
            ],
            'processo_04' => [
                'numeroProcesso' => '0000004-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-03-09'),
                'dataUltimaMov' => new \DateTime('2026-12-02 11:00'),
                'descricao' => null,
                'classe' => $classes['Procedimento Comum Cível'],
                'assunto' => $assuntos['Rescisão de Contrato'],
                'situacao' => $situacoes['Em andamento'],
            ],
            'processo_05' => [
                'numeroProcesso' => '0000005-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-04-15'),
                'dataUltimaMov' => new \DateTime('2026-12-21 10:20'),
                'descricao' => 'Cumprimento de sentença que fixou alimentos.',
                'classe' => $classes['Cumprimento de Sentença'],
                'assunto' => $assuntos['Alimentos'],
                'situacao' => $situacoes['Em andamento'],
            ],
            'processo_06' => [
                'numeroProcesso' => '0000006-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-03-27'),
                'dataUltimaMov' => new \DateTime('2026-11-30 13:40'),
                'descricao' => 'Pedido de rescisão contratual com devolução de valores.',
                'classe' => $classes['Procedimento Comum Cível'],
                'assunto' => $assuntos['Rescisão de Contrato'],
                'situacao' => $situacoes['Aguardando ato'],
            ],
            'processo_07' => [
                'numeroProcesso' => '0000007-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-05-11'),
                'dataUltimaMov' => new \DateTime('2026-12-07 15:10'),
                'descricao' => null,
                'classe' => $classes['Cumprimento de Sentença'],
                'assunto' => $assuntos['Indenização por Dano Moral'],
                'situacao' => $situacoes['Aguardando ato'],
            ],
            'processo_08' => [
                'numeroProcesso' => '0000008-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-06-02'),
                'dataUltimaMov' => new \DateTime('2026-12-15 08:50'),
                'descricao' => 'Mandado de segurança contra ato de cobrança.',
                'classe' => $classes['Mandado de Segurança Cível'],
                'assunto' => $assuntos['Cobrança'],
                'situacao' => $situacoes['Aguardando ato'],
            ],
            'processo_09' => [
                'numeroProcesso' => '0000009-00.2026.8.00.0001',
                'dataDistribuicao' => new \DateTime('2026-07-23'),
                'dataUltimaMov' => new \DateTime('2026-12-22 17:05'),
                'descricao' => 'Execução de título referente a alimentos.',
                'classe' => $classes['Execução de Título Extrajudicial'],
                'assunto' => $assuntos['Alimentos'],
                'situacao' => $situacoes['Aguardando ato'],
            ],
            'processo_10' => [
                'numeroProcesso' => '0000010-00.2025.8.00.0001',
                'dataDistribuicao' => new \DateTime('2025-02-18'),
                'dataUltimaMov' => new \DateTime('2026-08-14 12:00'),
                'descricao' => 'Processo encerrado após acordo entre as partes.',
                'classe' => $classes['Procedimento Comum Cível'],
                'assunto' => $assuntos['Cobrança'],
                'situacao' => $situacoes['Baixado'],
            ],
            'processo_11' => [
                'numeroProcesso' => '0000011-00.2025.8.00.0001',
                'dataDistribuicao' => new \DateTime('2025-05-06'),
                'dataUltimaMov' => new \DateTime('2026-09-29 14:25'),
                'descricao' => null,
                'classe' => $classes['Cumprimento de Sentença'],
                'assunto' => $assuntos['Indenização por Dano Moral'],
                'situacao' => $situacoes['Baixado'],
            ],
            'processo_12' => [
                'numeroProcesso' => '0000012-00.2025.8.00.0001',
                'dataDistribuicao' => new \DateTime('2025-08-19'),
                'dataUltimaMov' => new \DateTime('2026-10-16 10:35'),
                'descricao' => 'Processo arquivado após cumprimento da obrigação.',
                'classe' => $classes['Execução de Título Extrajudicial'],
                'assunto' => $assuntos['Rescisão de Contrato'],
                'situacao' => $situacoes['Baixado'],
            ],
        ];

        $processos = [];

        foreach ($dadosProcessos as $chave => $dados) {
            $processo = new Processo();
            $processo->setNumeroProcesso($dados['numeroProcesso']);
            $processo->setDataDistribuicao($dados['dataDistribuicao']);
            $processo->setDataUltimaMov($dados['dataUltimaMov']);
            $processo->setDescricao($dados['descricao']);
            $processo->setClasse($dados['classe']);
            $processo->setAssunto($dados['assunto']);
            $processo->setSituacao($dados['situacao']);

            $manager->persist($processo);
            $processos[$chave] = $processo;
        }

        // Processo x Parte
        $vinculos = [
            ['processo' => 'processo_01', 'parte' => 'maria_silva', 'polo' => 'Ativo'],
            ['processo' => 'processo_01', 'parte' => 'comercial_horizonte', 'polo' => 'Passivo'],
            ['processo' => 'processo_02', 'parte' => 'comercial_horizonte', 'polo' => 'Ativo'],
            ['processo' => 'processo_02', 'parte' => 'joao_souza', 'polo' => 'Passivo'],
            ['processo' => 'processo_03', 'parte' => 'construtora_alvorada', 'polo' => 'Ativo'],
            ['processo' => 'processo_03', 'parte' => 'comercial_horizonte', 'polo' => 'Passivo'],
            ['processo' => 'processo_04', 'parte' => 'joao_souza', 'polo' => 'Ativo'],
            ['processo' => 'processo_04', 'parte' => 'construtora_alvorada', 'polo' => 'Passivo'],
            ['processo' => 'processo_05', 'parte' => 'maria_silva', 'polo' => 'Ativo'],
            ['processo' => 'processo_05', 'parte' => 'joao_souza', 'polo' => 'Passivo'],
            ['processo' => 'processo_06', 'parte' => 'maria_silva', 'polo' => 'Ativo'],
            ['processo' => 'processo_06', 'parte' => 'construtora_alvorada', 'polo' => 'Passivo'],
            ['processo' => 'processo_07', 'parte' => 'joao_souza', 'polo' => 'Ativo'],
            ['processo' => 'processo_07', 'parte' => 'comercial_horizonte', 'polo' => 'Passivo'],
            ['processo' => 'processo_08', 'parte' => 'comercial_horizonte', 'polo' => 'Ativo'],
            ['processo' => 'processo_08', 'parte' => 'construtora_alvorada', 'polo' => 'Passivo'],
            ['processo' => 'processo_09', 'parte' => 'maria_silva', 'polo' => 'Ativo'],
            ['processo' => 'processo_09', 'parte' => 'joao_souza', 'polo' => 'Passivo'],
            ['processo' => 'processo_10', 'parte' => 'construtora_alvorada', 'polo' => 'Ativo'],
            ['processo' => 'processo_10', 'parte' => 'joao_souza', 'polo' => 'Passivo'],
            ['processo' => 'processo_11', 'parte' => 'maria_silva', 'polo' => 'Ativo'],
            ['processo' => 'processo_11', 'parte' => 'comercial_horizonte', 'polo' => 'Passivo'],
            ['processo' => 'processo_12', 'parte' => 'comercial_horizonte', 'polo' => 'Ativo'],
            ['processo' => 'processo_12', 'parte' => 'construtora_alvorada', 'polo' => 'Passivo'],
        ];

        foreach ($vinculos as $dados) {
            $processoParte = new ProcessoParte();
            $processoParte->setProcesso($processos[$dados['processo']]);
            $processoParte->setParte($partes[$dados['parte']]);
            $processoParte->setPolo($polos[$dados['polo']]);

            $manager->persist($processoParte);
        }

        // Movimentação
        $historicos = [
            'Em andamento' => [
                ['Distribuição', 'Processo distribuído.'],
                ['Conclusão', 'Autos conclusos para análise.'],
                ['Despacho', 'Proferido despacho para prosseguimento do feito.'],
            ],
            'Aguardando ato' => [
                ['Distribuição', 'Processo distribuído.'],
                ['Despacho', 'Proferido despacho para manifestação da parte.'],
                ['Juntada de Petição', 'Petição juntada aos autos, aguardando análise.'],
            ],
            'Baixado' => [
                ['Distribuição', 'Processo distribuído.'],
                ['Sentença', 'Proferida sentença de extinção do processo.'],
                ['Baixa Definitiva', 'Processo baixado definitivamente.'],
            ],
        ];

        foreach ($processos as $processo) {
            $dataDistribuicao = $processo->getDataDistribuicao();
            $dataUltimaMov = $processo->getDataUltimaMov();
            $metadeDoPeriodo = intdiv($dataDistribuicao->diff($dataUltimaMov)->days, 2);

            $datas = [
                clone $dataDistribuicao,
                (clone $dataDistribuicao)->modify("+{$metadeDoPeriodo} days"),
                clone $dataUltimaMov,
            ];

            $historico = $historicos[$processo->getSituacao()->getDescricao()];

            foreach ($historico as $indice => [$tipo, $descricao]) {
                $movimentacao = new Movimentacao();
                $movimentacao->setProcesso($processo);
                $movimentacao->setTipoMovimento($tiposMovimento[$tipo]);
                $movimentacao->setDataMovimentacao($datas[$indice]);
                $movimentacao->setDescricao($descricao);

                $manager->persist($movimentacao);
            }
        }

        $manager->flush();
    }
}