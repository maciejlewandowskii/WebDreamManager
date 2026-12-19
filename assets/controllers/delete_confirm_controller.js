import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        message: String,
        event: String,
        title: String,
        confirmLabel: String,
        variant: { type: String, default: 'destructive' },
        mode: { type: String, default: 'fetch' },
    };

    submit(e) {
        if (this._confirmed) {
            this._confirmed = false;
            return;
        }

        e.preventDefault();

        const dialog     = document.getElementById('confirm-dialog');
        const confirmBtn = document.getElementById('confirm-dialog-confirm');
        const cancelBtn  = document.getElementById('confirm-dialog-cancel');
        const submitter  = e.submitter;

        document.getElementById('confirm-dialog-title').textContent   = this.titleValue || dialog.dataset.defaultTitle;
        document.getElementById('confirm-dialog-message').textContent = this.messageValue;
        confirmBtn.textContent = this.confirmLabelValue || dialog.dataset.defaultConfirm;
        confirmBtn.className   = `btn btn-${this.variantValue} btn-sm`;

        const listeners = new AbortController();
        const options   = { signal: listeners.signal };

        dialog.addEventListener('close', () => listeners.abort(), options);
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); }, options);
        cancelBtn.addEventListener('click', () => dialog.close(), options);
        confirmBtn.addEventListener('click', () => {
            listeners.abort();
            dialog.close();
            this._proceed(submitter);
        }, options);

        dialog.showModal();
    }

    _proceed(submitter) {
        switch (this.modeValue) {
            case 'dispatch':
                this.dispatch('confirmed');
                break;
            case 'navigate':
                this._confirmed = true;
                this.element.requestSubmit(submitter);
                break;
            default:
                this._doFetch();
        }
    }

    _doFetch() {
        fetch(this.element.action, {
            method: 'POST',
            body: new FormData(this.element),
        }).then(res => {
            const flashHeader = res.headers.get('X-Flash-Messages');
            if (flashHeader) {
                try {
                    const flashes = JSON.parse(flashHeader);
                    for (const [type, messages] of Object.entries(flashes)) {
                        if (Array.isArray(messages)) {
                            messages.forEach(msg =>
                                document.dispatchEvent(new CustomEvent('flash:show', { detail: { type, message: msg } }))
                            );
                        }
                    }
                } catch {}
            }
            if (res.ok && this.hasEventValue) {
                document.dispatchEvent(new CustomEvent(this.eventValue));
            }
        }).catch(() => {});
    }
}
