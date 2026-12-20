(function () {
    if (window.bantaniToast) return;

    const style = document.createElement('style');
    style.textContent = `
    .bantani-toast-container {
        position: fixed;
        top: 18px;
        right: 18px;
        z-index: 99999;
        display: flex;
        flex-direction: column;
        gap: 10px;
        pointer-events: none;
    }
    .bantani-toast {
        position: relative;
        overflow: hidden;
        width: 315px;
        max-width: calc(100vw - 24px);
        min-height: 68px;
        padding: 12px 14px;
        border-radius: 12px;
        color: #FFFFFF;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.22);
        pointer-events: auto;
        transform: translateX(115%);
        opacity: 0;
        transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease;
    }
    .bantani-toast.is-visible {
        transform: translateX(0);
        opacity: 1;
    }
    .bantani-toast.is-leaving {
        transform: translateX(20px);
        opacity: 0;
    }
    .bantani-toast::after {
        content: "";
        position: absolute;
        right: -24px;
        top: -18px;
        width: 96px;
        height: 96px;
        border-radius: 18px;
        transform: rotate(28deg);
        background: rgba(255, 255, 255, 0.08);
        pointer-events: none;
    }
    .bantani-toast-success { background: linear-gradient(135deg, #064E3B 0%, #047857 100%); }
    .bantani-toast-error   { background: linear-gradient(135deg, #7F1D1D 0%, #991B1B 100%); }
    .bantani-toast-warning { background: linear-gradient(135deg, #78350F 0%, #B45309 100%); }
    .bantani-toast-info    { background: linear-gradient(135deg, #1E3A8A 0%, #1D4ED8 100%); }
    .bantani-toast-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.18);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .bantani-toast-body {
        flex: 1;
        min-width: 0;
        position: relative;
        z-index: 1;
    }
    .bantani-toast-title {
        font-size: 14px;
        font-weight: 600;
        line-height: 1.25;
        margin-bottom: 2px;
    }
    .bantani-toast-desc {
        font-size: 12px;
        line-height: 1.35;
        opacity: 0.92;
        word-break: break-word;
    }
    .bantani-toast-close {
        background: transparent;
        border: none;
        color: rgba(255, 255, 255, 0.85);
        font-size: 14px;
        padding: 4px;
        cursor: pointer;
        position: relative;
        z-index: 1;
        line-height: 1;
    }
    .bantani-toast-close:hover { color: #FFFFFF; }
    `;
    document.head.appendChild(style);

    function getContainer() {
        let c = document.querySelector('.bantani-toast-container');
        if (!c) {
            c = document.createElement('div');
            c.className = 'bantani-toast-container';
            document.body.appendChild(c);
        }
        return c;
    }

    const defaults = {
        success: { title: 'Berhasil', icon: 'fa-check-circle', duration: 2500 },
        error:   { title: 'Gagal', icon: 'fa-times-circle', duration: 5000 },
        warning: { title: 'Peringatan', icon: 'fa-exclamation-triangle', duration: 4000 },
        info:    { title: 'Informasi', icon: 'fa-info-circle', duration: 3000 },
    };

    window.bantaniToast = function ({ type = 'success', title, message = '', duration, persistent = false } = {}) {
        const cfg = defaults[type] || defaults.info;
        const toast = document.createElement('div');
        toast.className = `bantani-toast bantani-toast-${type}`;
        toast.setAttribute('role', 'status');

        const safeTitle = String(title || cfg.title).replace(/</g, '&lt;');
        const safeMsg = String(message || '').replace(/</g, '&lt;');

        toast.innerHTML = `
            <span class="bantani-toast-icon"><i class="fas ${cfg.icon}"></i></span>
            <div class="bantani-toast-body">
                <div class="bantani-toast-title">${safeTitle}</div>
                ${safeMsg ? `<div class="bantani-toast-desc">${safeMsg}</div>` : ''}
            </div>
            <button type="button" class="bantani-toast-close" aria-label="Tutup"><i class="fas fa-times"></i></button>
        `;

        const close = () => {
            toast.classList.remove('is-visible');
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 220);
        };

        toast.querySelector('.bantani-toast-close').addEventListener('click', close);
        getContainer().appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('is-visible'));

        const ms = typeof duration === 'number' ? duration : cfg.duration;
        if (!persistent && ms > 0) {
            setTimeout(close, ms);
        }

        if (safeTitle.toLowerCase().includes('melebihi stok')) {
            const qtyInput = document.querySelector('input[name="qty"], #qty');
            if (qtyInput) {
                qtyInput.style.borderColor = '#DC2626';
                qtyInput.style.boxShadow = '0 0 0 3px rgba(220, 38, 38, 0.18)';
                qtyInput.focus();
                qtyInput.addEventListener('input', function clearErr() {
                    qtyInput.style.borderColor = '';
                    qtyInput.style.boxShadow = '';
                    qtyInput.removeEventListener('input', clearErr);
                });
            }
        }
        return toast;
    };

    function wrapSwalObj(swalObj) {
        if (swalObj && typeof swalObj.fire === 'function' && !swalObj._bantaniWrapped) {
            const origFire = swalObj.fire.bind(swalObj);
            swalObj.fire = function (opts, ...rest) {
                if (typeof opts === 'string' && rest.length >= 2 && ['success', 'error', 'warning', 'info'].includes(rest[1])) {
                    window.bantaniToast({
                        type: rest[1],
                        title: opts,
                        message: rest[0] || '',
                    });
                    return Promise.resolve({ isConfirmed: true });
                }
                if (opts && typeof opts === 'object' && !opts.showCancelButton && !opts.showDenyButton && !opts.input && ['success', 'error', 'warning', 'info'].includes(opts.icon)) {
                    window.bantaniToast({
                        type: opts.icon,
                        title: opts.title,
                        message: opts.text || opts.html || '',
                    });
                    return Promise.resolve({ isConfirmed: true });
                }
                return origFire(opts, ...rest);
            };
            swalObj._bantaniWrapped = true;
        }
    }

    if (window.Swal) {
        wrapSwalObj(window.Swal);
    } else {
        let _swal;
        try {
            Object.defineProperty(window, 'Swal', {
                configurable: true,
                enumerable: true,
                get() { return _swal; },
                set(val) {
                    _swal = val;
                    wrapSwalObj(_swal);
                }
            });
        } catch (e) {
            document.addEventListener('DOMContentLoaded', () => wrapSwalObj(window.Swal));
        }
    }
    const _wrapTimer = setInterval(() => {
        if (window.Swal && !window.Swal._bantaniWrapped) {
            wrapSwalObj(window.Swal);
        }
        if (window.Swal && window.Swal._bantaniWrapped) {
            clearInterval(_wrapTimer);
        }
    }, 20);
    setTimeout(() => clearInterval(_wrapTimer), 4000);
})();
