import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { Passkeys } from '@laravel/passkeys';

Alpine.plugin(collapse);

// Fehlertexte kommen übersetzt aus Blade (data-Attribute), nie hart im JS.
const messageFor = (error, messages) => {
    switch (error?.name) {
        case 'UserCancelledError':
            return null;
        case 'NotSupportedError':
            return messages.unsupported;
        case 'PasskeyExistsError':
            return messages.exists;
        default:
            return messages.failed;
    }
};

// Login mit Passkey (Standard Abschnitt 11, Rang 1)
Alpine.data('passkeyLogin', (messages = {}) => ({
    supported: Passkeys.isSupported(),
    busy: false,
    error: null,

    async init() {
        // Autofill: Browser bietet Passkeys direkt im E-Mail-Feld an (autocomplete="email webauthn")
        if (this.supported && (await Passkeys.isAutofillSupported())) {
            Passkeys.autofill({ remember: true })
                .then((response) => response && this.done(response))
                .catch(() => {});
        }
    },

    async login() {
        this.busy = true;
        this.error = null;
        try {
            this.done(await Passkeys.verify({ remember: true }));
        } catch (error) {
            this.error = messageFor(error, messages);
        } finally {
            this.busy = false;
        }
    },

    done(response) {
        window.location.href = response?.redirect || '/books';
    },
}));

// Passkey hinzufügen (Einstellungen → Anmeldung & Sicherheit)
Alpine.data('passkeyRegister', (messages = {}) => ({
    supported: Passkeys.isSupported(),
    name: '',
    busy: false,
    error: null,

    async register() {
        this.busy = true;
        this.error = null;
        try {
            await Passkeys.register({ name: this.name.trim() || messages.defaultName });
            window.location.reload();
        } catch (error) {
            this.error = messageFor(error, messages);
        } finally {
            this.busy = false;
        }
    },
}));

// Fehlende Cover: Buch für Buch vorschlagen, das nächste Buch wird schon im Hintergrund geladen
// Lädt ein Cover von Open Library im Browser, denn nicht jeder Server erreicht das Internet Archive.
// Andere Quellen erlauben das nicht; dann (null) lädt der Server das Bild selbst.
window.fetchCoverFile = async (url) => {
    if (!url?.startsWith('https://covers.openlibrary.org/')) return null;
    try {
        // no-store: Die vom <img> zwischengespeicherte Antwort passt nicht immer zur CORS-Prüfung
        const response = await fetch(url, { credentials: 'omit', cache: 'no-store', signal: AbortSignal.timeout(15000) });
        return response.ok ? new File([await response.blob()], 'cover') : null;
    } catch {
        return null;
    }
};

Alpine.data('missingCovers', ({ nextUrl, storeUrl, since, total, messages }) => ({
    total,
    done: 0,
    found: 0,
    current: null,
    upcoming: null,
    loading: true,
    saving: null,
    finished: false,
    error: null,

    init() {
        this.advance();
    },

    async request(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });
        if (response.ok) return response.json();
        if (response.status === 429) throw new Error(messages.throttled);
        const body = await response.json().catch(() => ({}));
        throw new Error(body.error ?? messages.failed);
    },

    load(exclude = '') {
        return this.request(`${nextUrl}?since=${since}&exclude=${exclude}`);
    },

    async advance() {
        this.loading = true;
        this.error = null;
        this.current = null;
        try {
            const next = await (this.upcoming ?? this.load());
            this.upcoming = null;
            if (!next.book) {
                this.finished = true;
                return;
            }
            this.current = next;
            this.upcoming = this.load(next.book.id);
            this.upcoming.catch(() => {}); // Fehler zeigt erst der nächste Schritt
        } catch (error) {
            this.upcoming = null;
            this.error = error.message;
        } finally {
            this.loading = false;
        }
    },

    // url = null: überspringen
    async choose(url) {
        if (this.saving !== null || !this.current) return;
        this.saving = url ?? '';
        this.error = null;
        try {
            const body = new FormData();
            body.append('book_id', this.current.book.id);
            if (url) body.append('url', url);
            const image = await window.fetchCoverFile(url);
            if (image) body.append('image', image);
            await this.request(storeUrl, { method: 'POST', body });
            this.done++;
            if (url) this.found++;
            await this.advance();
        } catch (error) {
            this.error = error.message;
        } finally {
            this.saving = null;
        }
    },

    // Kein Bild oder nur ein leerer 1×1-Platzhalter
    drop(candidate) {
        this.current.candidates = this.current.candidates.filter((item) => item.url !== candidate.url);
    },
}));

// Fehler direkt auf der Seite zeigen (partials/inline-error), nie mit alert(). Leerer Text blendet aus.
window.showInlineError = (id, message) => {
    const text = document.querySelector(`#${id} p`);
    text.textContent = message;
    text.classList.toggle('hidden', !message);
};

// Langsame Formulare (data-busy="Wird importiert …"): Knöpfe sperren und zeigen, was gerade läuft.
// data-busy-scope sperrt auch die Knöpfe daneben, etwa "Abbrechen" während des Imports.
let unlock = [];
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !form.dataset.busy) return;
    const button = event.submitter ?? [...form.elements].find((element) => element.type === 'submit');
    const scope = form.closest('[data-busy-scope]') ?? form;
    // button kann per form="…" auch außerhalb des Formulars stehen
    for (const other of [...scope.querySelectorAll('button[type="submit"]'), button]) {
        if (!other || other.disabled) continue;
        other.disabled = true;
        other.classList.add('opacity-60', 'cursor-wait');
        unlock.push(() => {
            other.disabled = false;
            other.classList.remove('opacity-60', 'cursor-wait');
        });
    }
    if (!button) return;
    const content = [...button.childNodes];
    const spinner = document.createElement('span');
    spinner.className = 'inline-block h-4 w-4 mr-2 align-[-2px] rounded-full border-2 border-current border-t-transparent animate-spin motion-reduce:animate-none';
    const text = document.createElement('span');
    text.setAttribute('role', 'status');
    button.replaceChildren(spinner, text);
    text.textContent = form.dataset.busy;
    unlock.push(() => button.replaceChildren(...content));
});
// Zurück-Taste: Der Browser zeigt die Seite so, wie sie verlassen wurde, also mit gesperrten Knöpfen
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    unlock.forEach((undo) => undo());
    unlock = [];
});

// Formulare mit data-warn-unsaved: Der Browser fragt nach, bevor Eingaben verloren gehen.
let unsaved = null;
const markUnsaved = (event) => {
    const form = event.target.closest?.('form[data-warn-unsaved]');
    if (form) unsaved = form;
};
document.addEventListener('input', markUnsaved);
document.addEventListener('change', markUnsaved);
document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented && event.target === unsaved) unsaved = null;
});
window.addEventListener('beforeunload', (event) => {
    if (unsaved?.isConnected) event.preventDefault();
});

window.Alpine = Alpine;
Alpine.start();
