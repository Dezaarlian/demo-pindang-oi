const ALLOWED_DEMO_PATHS = [
    '/demo/enter',
    '/demo/switch-role/',
    '/switch-role/',
    '/logout',
    '/penugasan/check-duplicate-dates',
];

function getBlockMessage() {
    return (
        window.__DEMO_BLOCK_MESSAGE__ ||
        'Mode Demo (Read-Only): Anda hanya dapat melihat data untuk referensi. Aksi tambah, ubah, hapus, dan kirim dinonaktifkan.'
    );
}

function notifyDemoReadOnly(customMessage = null) {
    const message = customMessage || getBlockMessage();

    if (window.SwalHelper && typeof window.SwalHelper.info === 'function') {
        window.SwalHelper.info(message, 'Mode Demo (Read-Only)', 3500);
        return;
    }

    window.alert(message);
}

function normalizeUrlPath(rawUrl) {
    if (!rawUrl) {
        return '';
    }

    try {
        const parsed = new URL(String(rawUrl), window.location.origin);
        return parsed.pathname || '';
    } catch (error) {
        return String(rawUrl);
    }
}

function isAllowedDemoPath(rawUrl) {
    const path = normalizeUrlPath(rawUrl);

    return ALLOWED_DEMO_PATHS.some((allowed) => {
        if (allowed.endsWith('/')) {
            return path.startsWith(allowed);
        }

        return path === allowed;
    });
}

function isAllowedDemoForm(form) {
    if (!form || !(form instanceof HTMLFormElement)) {
        return false;
    }

    if (form.hasAttribute('data-demo-allow')) {
        return true;
    }

    const methodAttr = (form.getAttribute('method') || form.method || 'GET').toUpperCase();
    const overrideInput = form.querySelector('input[name="_method"]');
    const effectiveMethod = overrideInput
        ? String(overrideInput.value || methodAttr).toUpperCase()
        : methodAttr;

    if (effectiveMethod === 'GET' || effectiveMethod === 'HEAD') {
        return true;
    }

    const action = form.getAttribute('action') || window.location.pathname;
    return isAllowedDemoPath(action);
}

function decorateDemoButtons() {
    document.querySelectorAll('form').forEach((form) => {
        if (isAllowedDemoForm(form)) {
            return;
        }

        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
            if (!btn.dataset.demoDecorated) {
                btn.dataset.demoDecorated = 'true';
                if (!btn.getAttribute('title')) {
                    btn.setAttribute('title', 'Mode Demo (Read-Only): Perubahan tidak akan disimpan');
                }
            }
        });
    });
}

let demoInitialized = false;

export function initDemoMode() {
    if (!window.__DEMO_MODE__ || window.__DEMO_MODE_INITIALIZED__ || demoInitialized) {
        return;
    }

    demoInitialized = true;
    window.__DEMO_MODE_INITIALIZED__ = true;

    // 1. Intercept standard form submit events (capture phase runs before page handlers)
    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;
            if (!isAllowedDemoForm(form)) {
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                notifyDemoReadOnly();
            }
        },
        true
    );

    // 2. Intercept programmatic form.submit() calls (e.g. inside modal JS helpers)
    const originalFormSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function (...args) {
        if (isAllowedDemoForm(this)) {
            return originalFormSubmit.apply(this, args);
        }

        notifyDemoReadOnly();
        return undefined;
    };

    // 3. Override SwalHelper.confirmDelete so delete dialogs never submit in demo mode
    const patchSwalConfirmDelete = () => {
        if (window.SwalHelper && typeof window.SwalHelper.confirmDelete === 'function') {
            window.SwalHelper.confirmDelete = () => {
                notifyDemoReadOnly('Penghapusan data dinonaktifkan pada Mode Demo (Read-Only).');
            };
        }
    };
    patchSwalConfirmDelete();

    // 4. Intercept mutating fetch() calls
    if (typeof window.fetch === 'function') {
        const originalFetch = window.fetch.bind(window);
        window.fetch = async (input, init = {}) => {
            const rawUrl = typeof input === 'string' ? input : input?.url || '';
            const method = String(
                init?.method || (typeof input !== 'string' ? input?.method : '') || 'GET'
            ).toUpperCase();

            const isSafeMethod = method === 'GET' || method === 'HEAD' || method === 'OPTIONS';
            const isSameOrigin =
                !rawUrl.startsWith('http') || rawUrl.startsWith(window.location.origin);

            if (!isSafeMethod && isSameOrigin && !isAllowedDemoPath(rawUrl)) {
                notifyDemoReadOnly();

                return new Response(
                    JSON.stringify({
                        success: false,
                        demo_blocked: true,
                        message: getBlockMessage(),
                    }),
                    {
                        status: 403,
                        headers: { 'Content-Type': 'application/json' },
                    }
                );
            }

            return originalFetch(input, init);
        };
    }

    // 5. Intercept mutating axios calls
    if (window.axios?.interceptors?.request) {
        window.axios.interceptors.request.use((config) => {
            const method = String(config?.method || 'GET').toUpperCase();
            const isSafeMethod = method === 'GET' || method === 'HEAD' || method === 'OPTIONS';

            if (!isSafeMethod && !isAllowedDemoPath(config?.url || '')) {
                notifyDemoReadOnly();
                const error = new Error(getBlockMessage());
                error.isDemoBlocked = true;
                error.response = {
                    status: 403,
                    data: {
                        success: false,
                        demo_blocked: true,
                        message: getBlockMessage(),
                    },
                };
                return Promise.reject(error);
            }

            return config;
        });
    }

    // 6. Intercept Web Push setting buttons inside notification dropdown
    document.addEventListener(
        'click',
        (event) => {
            const pushControl = event.target.closest(
                '#pushNotificationToggle, [data-push-test], #todoReminderToggle, [data-todo-reminder-test]'
            );

            if (pushControl) {
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                notifyDemoReadOnly('Pengaturan notifikasi push dinonaktifkan pada Mode Demo (Read-Only).');
            }
        },
        true
    );

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            patchSwalConfirmDelete();
            decorateDemoButtons();
        });
    } else {
        decorateDemoButtons();
    }
}
