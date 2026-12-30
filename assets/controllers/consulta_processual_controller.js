import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['form', 'results', 'status', 'retry'];
    static values = { url: String };

    search(event) {
        event.preventDefault();
        this.fetchResults(new URLSearchParams(new FormData(this.formTarget)));
    }

    clear(event) {
        // Não usa form.reset(): ele voltaria aos valores renderizados pelo servidor
        const fields = this.formTarget.elements;

        fields.namedItem('numero').value = '';
        fields.namedItem('parte').value = '';
        fields.namedItem('situacao').value = '';
        fields.namedItem('ordem').value = 'ultima_movimentacao';

        this.search(event);
    }

    async fetchResults(params) {
        this.cancel();

        const request = new AbortController();
        this.abortController = request;
        this.params = params;

        this.retryTarget.hidden = true;
        this.statusTarget.textContent = 'Carregando processos...';
        this.resultsTarget.setAttribute('aria-busy', 'true');

        try {
            const url = new URL(this.urlValue, window.location.origin);
            url.search = params.toString();

            const response = await fetch(url, { signal: request.signal });

            // O fetch não rejeita respostas 400 ou 500
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const html = await response.text();

            if (!request.signal.aborted) {
                this.replaceResults(html);
                this.statusTarget.textContent = '';
            }
        } catch (error) {
            if (!request.signal.aborted) {
                console.error(error);

                // Esconde os resultados anteriores, que não são desta consulta
                this.resultsTarget.hidden = true;
                this.statusTarget.textContent = 'Não foi possível consultar os processos.';
                this.retryTarget.hidden = false;
            }
        } finally {
            // Uma consulta antiga não pode encerrar o estado da consulta atual
            if (this.abortController === request) {
                this.resultsTarget.setAttribute('aria-busy', 'false');
            }
        }
    }

    replaceResults(html) {
        // O select de ordenação é recriado, então o foco precisa ser devolvido
        const focused = document.activeElement;
        const focusedId = this.resultsTarget.contains(focused) ? focused.id : '';

        this.resultsTarget.innerHTML = html;
        this.resultsTarget.hidden = false;

        if (focusedId) {
            document.getElementById(focusedId)?.focus();
        }
    }

    retry() {
        // O botão será ocultado, então o foco vai para o botão Buscar
        this.formTarget.querySelector('[type="submit"]')?.focus();
        this.fetchResults(this.params);
    }

    cancel() {
        this.abortController?.abort();
    }

    disconnect() {
        this.cancel();
    }
}