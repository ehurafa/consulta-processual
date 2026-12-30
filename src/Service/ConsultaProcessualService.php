<?php

namespace App\Service;

use App\Repository\MovimentacaoRepository;
use App\Repository\ProcessoParteRepository;
use App\Repository\ProcessoRepository;
use App\Repository\SituacaoRepository;

final class ConsultaProcessualService
{
    public function __construct(
        private readonly ProcessoRepository $processoRepository,
        private readonly ProcessoParteRepository $processoParteRepository,
        private readonly MovimentacaoRepository $movimentacaoRepository,
        private readonly SituacaoRepository $situacaoRepository,
    ) {
    }

    public function consultar(
        ?string $numero = null,
        ?string $parte = null,
        ?int $situacaoId = null,
        string $ordem = 'ultima_movimentacao',
    ): array {
        $processos = $this->processoRepository->buscar($numero, $parte, $situacaoId, $ordem);
        $processoIds = array_map(static fn ($processo) => $processo->getId(), $processos);
        $partes = $this->processoParteRepository->buscarPorProcessos($processoIds);
        $movimentacoes = $this->movimentacaoRepository->buscarPorProcessos($processoIds);

        $partesPorProcesso = [];

        foreach ($partes as $vinculo) {
            $id = $vinculo->getProcesso()->getId();
            $partesPorProcesso[$id][] = $vinculo->getParte()->getNome();
        }

        $ultimasMovimentacoes = [];

        foreach ($movimentacoes as $movimentacao) {
            $id = $movimentacao->getProcesso()->getId();
            $ultimasMovimentacoes[$id] ??= $movimentacao;
        }

        $totais = [
            'total' => count($processos),
            'andamento' => 0,
            'aguardando' => 0,
            'baixado' => 0,
        ];
        $resultados = [];

        foreach ($processos as $processo) {
            $id = $processo->getId();
            $situacao = $processo->getSituacao()->getDescricao();
            $variant = $this->varianteSituacao($situacao);
            $ultimaMovimentacao = $ultimasMovimentacoes[$id] ?? null;

            if (isset($totais[$variant])) {
                ++$totais[$variant];
            }

            $resultados[] = [
                'id' => $id,
                'numero' => $processo->getNumeroProcesso(),
                'partes' => implode(' × ', $partesPorProcesso[$id] ?? []),
                'classe' => $processo->getClasse()->getDescricao(),
                'situacao' => $situacao,
                'variant' => $variant,
                'movimento' => $ultimaMovimentacao?->getTipoMovimento()?->getDescricao() ?? 'Sem movimentação',
                'data' => $ultimaMovimentacao?->getDataMovimentacao(),
            ];
        }

        $situacoes = [];

        foreach ($this->situacaoRepository->findBy([], ['id' => 'ASC']) as $item) {
            $situacoes[$item->getId()] = $item->getDescricao();
        }

        return [
            'processos' => $resultados,
            'total' => $totais['total'],
            'totais' => $totais,
            'situacoes' => $situacoes,
        ];
    }

    public function detalhar(int $id): ?array
    {
        $processo = $this->processoRepository->find($id);

        if ($processo === null) {
            return null;
        }

        $partes = $this->processoParteRepository->buscarPorProcessos([$id]);
        $movimentacoes = $this->movimentacaoRepository->buscarPorProcessos([$id]);

        $nomesPartes = [];

        foreach ($partes as $vinculo) {
            $nomesPartes[] = $vinculo->getParte()->getNome();
        }

        $timeline = [];

        foreach ($movimentacoes as $movimentacao) {
            $timeline[] = [
                'title' => $movimentacao->getTipoMovimento()->getDescricao(),
                'date' => $movimentacao->getDataMovimentacao(),
                'description' => $movimentacao->getDescricao(),
            ];
        }

        return [
            'numero' => $processo->getNumeroProcesso(),
            'classe' => $processo->getClasse()->getDescricao(),
            'partes' => implode(' × ', $nomesPartes),
            'situacao' => $processo->getSituacao()->getDescricao(),
            'variant' => $this->varianteSituacao($processo->getSituacao()->getDescricao()),
            'distribuicao' => $processo->getDataDistribuicao(),
            'movimentacoes' => $timeline,
        ];
    }

    private function varianteSituacao(string $situacao): string
    {
        return match ($situacao) {
            'Em andamento' => 'andamento',
            'Aguardando ato' => 'aguardando',
            'Baixado' => 'baixado',
            default => 'desconhecida',
        };
    }
}