import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['body', 'title', 'status', 'retry'];

    load(event) {
        this.url = event.relatedTarget?.dataset.detailsUrl;

        if (this.url) {
            this.fetchDetails();
        }
    }

    async fetchDetails() {
        this.cancel();

        const request = new AbortController();
        this.abortController = request;

        // Limpa antes de buscar para não exibir o processo anterior
        this.bodyTarget.replaceChildren();
        this.retryTarget.hidden = true;
        this.statusTarget.textContent = 'Carregando detalhes...';
        this.bodyTarget.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(this.url, { signal: request.signal });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const html = await response.text();

            if (!request.signal.aborted) {
                this.bodyTarget.innerHTML = html;
                this.statusTarget.textContent = '';
            }
        } catch (error) {
            if (!request.signal.aborted) {
                console.error(error);
                this.statusTarget.textContent = 'Não foi possível carregar os detalhes do processo.';
                this.retryTarget.hidden = false;
            }
        } finally {
            // Uma consulta antiga não pode encerrar o estado da consulta atual
            if (this.abortController === request) {
                this.bodyTarget.setAttribute('aria-busy', 'false');
            }
        }
    }

    retry() {
        this.focusTitle();
        this.fetchDetails();
    }

    focusTitle() {
        this.titleTarget.focus();
    }

    cancel() {
        this.abortController?.abort();
    }

    disconnect() {
        this.cancel();
    }
}