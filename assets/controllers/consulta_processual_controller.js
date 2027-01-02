import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['form', 'results', 'status', 'retry', 'count'];
    static values = { url: String };

    search(event) {
        event.preventDefault();
        this.fetchResults(new URLSearchParams(new FormData(this.formTarget)));
    }

    clear(event) {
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
        this.statusTarget.classList.remove('visually-hidden');
        this.statusTarget.textContent = 'Carregando processos...';
        this.resultsTarget.setAttribute('aria-busy', 'true');

        try {
            const url = new URL(this.urlValue, window.location.origin);
            url.search = params.toString();

            const response = await fetch(url, { signal: request.signal });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const html = await response.text();

            if (!request.signal.aborted) {
                this.replaceResults(html);

                // A contagem já está na tela: o aviso é só para o leitor de tela
                this.statusTarget.classList.add('visually-hidden');
                this.statusTarget.textContent = this.hasCountTarget
                    ? `Consulta concluída. ${this.countTarget.textContent.trim()}.`
                    : '';
            }
        } catch (error) {
            if (!request.signal.aborted) {
                console.error(error);

                this.resultsTarget.hidden = true;
                this.statusTarget.textContent = 'Não foi possível consultar os processos.';
                this.retryTarget.hidden = false;
            }
        } finally {
            // Uma consulta antiga não pode encerrar o estado da consulta atual
            if (this.abortController === request && this.hasResultsTarget) {
                this.resultsTarget.setAttribute('aria-busy', 'false');
            }
        }
    }

    replaceResults(html) {
        const focused = document.activeElement;
        const focusedId = this.resultsTarget.contains(focused) ? focused.id : '';

        this.resultsTarget.innerHTML = html;
        this.resultsTarget.hidden = false;

        if (focusedId) {
            document.getElementById(focusedId)?.focus();
        }
    }

    retry() {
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