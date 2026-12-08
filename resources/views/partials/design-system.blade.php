<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                },
                colors: {
                    charcoal: '#1E2433',
                    coolslate: '#475569',
                    amber: {
                        gold: '#F59E0B',
                        hover: '#D97706',
                        tint: '#FEF3C7',
                        border: '#FCD34D',
                    },
                    canvas: '#F1F5F9',
                    line: '#CBD5E1',
                    linelight: '#E2E8F0',
                }
            }
        }
    }
</script>
<style>
    :root {
        --charcoal-dark: #1E2433;
        --cool-slate: #475569;
        --amber-gold: #F59E0B;
        --amber-hover: #D97706;
        --amber-tint: #FEF3C7;
        --amber-border: #FCD34D;
        --canvas-bg: #F1F5F9;
        --surface-white: #FFFFFF;
        --border-neutral: #CBD5E1;
        --border-soft: #E2E8F0;
    }

    body {
        font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, sans-serif;
        color: var(--charcoal-dark);
        background-color: var(--canvas-bg);
    }

    .sk-num,
    input[type="number"] {
        font-variant-numeric: tabular-nums;
    }

    /* Layered 3D Cards & Dark Banners */
    .sk-card {
        background: var(--surface-white);
        border: 1px solid var(--border-soft);
        border-bottom: 2px solid var(--border-neutral);
        border-radius: 1rem;
        box-shadow:
            0 2px 4px rgba(30, 36, 51, 0.05),
            0 12px 24px -8px rgba(30, 36, 51, 0.11),
            inset 0 1px 0 rgba(255, 255, 255, 1);
    }

    .sk-card-interactive {
        background: linear-gradient(180deg, #FFFFFF 0%, #F8FAFC 100%);
        border: 1px solid var(--border-neutral);
        border-bottom: 3px solid var(--border-neutral);
        border-radius: 0.875rem;
        box-shadow:
            0 2px 4px rgba(30, 36, 51, 0.06),
            0 8px 16px -6px rgba(30, 36, 51, 0.09),
            inset 0 1px 0 rgba(255, 255, 255, 1);
        transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease, background 0.14s ease;
    }

    .sk-card-interactive:hover:not(:disabled) {
        transform: translateY(-2px);
        border-color: var(--amber-gold);
        border-bottom-color: var(--amber-hover);
        background: linear-gradient(180deg, #FFFFFF 0%, #FFFBEB 100%);
        box-shadow:
            0 6px 14px -3px rgba(245, 158, 11, 0.25),
            0 14px 26px -8px rgba(30, 36, 51, 0.14),
            inset 0 1px 0 rgba(255, 255, 255, 1);
    }

    .sk-card-interactive:active:not(:disabled) {
        transform: translateY(1px);
        border-bottom-width: 1px;
        box-shadow: 0 1px 3px rgba(30, 36, 51, 0.1);
    }

    .sk-stat-card {
        background: linear-gradient(180deg, #FFFFFF 0%, #F8FAFC 100%);
        border: 1px solid var(--border-soft);
        border-bottom: 2px solid var(--border-neutral);
        border-radius: 1rem;
        padding: 1.125rem 1.25rem;
        box-shadow:
            0 2px 4px rgba(30, 36, 51, 0.05),
            0 10px 20px -8px rgba(30, 36, 51, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 1);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .sk-stat-card:hover {
        transform: translateY(-1px);
        box-shadow:
            0 4px 8px rgba(30, 36, 51, 0.07),
            0 14px 24px -8px rgba(30, 36, 51, 0.13),
            inset 0 1px 0 rgba(255, 255, 255, 1);
    }

    .sk-banner-dark {
        background: linear-gradient(145deg, #273044 0%, #1E2433 65%, #161B26 100%);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-bottom: 2px solid #0F141E;
        box-shadow:
            0 8px 20px -6px rgba(30, 36, 51, 0.35),
            inset 0 1px 0 rgba(255, 255, 255, 0.14);
    }

    /* Tactile 3D Buttons */
    .sk-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        color: #1E2433;
        font-weight: 800;
        border-radius: 0.75rem;
        background: linear-gradient(180deg, #FBBF24 0%, #F59E0B 100%);
        border: 1px solid #D97706;
        border-bottom: 3px solid #B45309;
        box-shadow:
            0 4px 12px -2px rgba(245, 158, 11, 0.42),
            inset 0 1px 0 rgba(255, 255, 255, 0.55);
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease;
    }

    .sk-btn-primary:hover:not(:disabled) {
        background: linear-gradient(180deg, #F59E0B 0%, #D97706 100%);
        color: #1E2433;
        transform: translateY(-1px);
        box-shadow:
            0 6px 16px -2px rgba(217, 119, 6, 0.48),
            inset 0 1px 0 rgba(255, 255, 255, 0.4);
    }

    .sk-btn-primary:active:not(:disabled) {
        transform: translateY(1px);
        border-bottom-width: 1px;
        box-shadow:
            0 1px 3px rgba(180, 83, 9, 0.35),
            inset 0 1px 2px rgba(0, 0, 0, 0.14);
    }

    .sk-btn-primary:disabled {
        background: #E2E8F0;
        border-color: #CBD5E1;
        border-bottom-width: 1px;
        color: #94A3B8;
        box-shadow: none;
        cursor: not-allowed;
    }

    .sk-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        color: #FFFFFF;
        font-weight: 700;
        border-radius: 0.75rem;
        background: linear-gradient(180deg, #2A3247 0%, #1E2433 100%);
        border: 1px solid #141923;
        border-bottom: 3px solid #0B0F17;
        box-shadow:
            0 4px 10px -2px rgba(30, 36, 51, 0.34),
            inset 0 1px 0 rgba(255, 255, 255, 0.18);
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease;
    }

    .sk-btn-secondary:hover:not(:disabled) {
        background: linear-gradient(180deg, #334155 0%, #1E2433 100%);
        transform: translateY(-1px);
    }

    .sk-btn-secondary:active:not(:disabled) {
        transform: translateY(1px);
        border-bottom-width: 1px;
        box-shadow: 0 1px 3px rgba(30, 36, 51, 0.25);
    }

    .sk-btn-secondary:disabled {
        background: #E2E8F0;
        border-color: #CBD5E1;
        border-bottom-width: 1px;
        color: #94A3B8;
        box-shadow: none;
        cursor: not-allowed;
    }

    .sk-btn-ghost {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        color: var(--charcoal-dark);
        font-weight: 600;
        border-radius: 0.75rem;
        background: linear-gradient(180deg, #FFFFFF 0%, #F8FAFC 100%);
        border: 1px solid var(--border-neutral);
        border-bottom: 2px solid var(--border-neutral);
        box-shadow:
            0 1px 3px rgba(30, 36, 51, 0.06),
            inset 0 1px 0 rgba(255, 255, 255, 1);
        transition: transform 0.12s ease, border-color 0.12s ease, background 0.12s ease;
    }

    .sk-btn-ghost:hover:not(:disabled) {
        border-color: var(--cool-slate);
        background: #FFFFFF;
        transform: translateY(-1px);
    }

    .sk-btn-ghost:active:not(:disabled) {
        transform: translateY(1px);
        border-bottom-width: 1px;
    }

    .sk-btn-danger-3d {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        color: #9F1239;
        font-weight: 700;
        border-radius: 0.75rem;
        background: linear-gradient(180deg, #FFF1F2 0%, #FFE4E6 100%);
        border: 1px solid #FDA4AF;
        border-bottom: 3px solid #FB7185;
        box-shadow:
            0 2px 6px rgba(225, 29, 72, 0.14),
            inset 0 1px 0 rgba(255, 255, 255, 0.9);
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease, color 0.12s ease, border-color 0.12s ease;
    }

    .sk-btn-danger-3d:hover:not(:disabled) {
        background: linear-gradient(180deg, #F43F5E 0%, #E11D48 100%);
        border-color: #BE123C;
        border-bottom-color: #9F1239;
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow:
            0 6px 14px -2px rgba(225, 29, 72, 0.38),
            inset 0 1px 0 rgba(255, 255, 255, 0.3);
    }

    .sk-btn-danger-3d:active:not(:disabled) {
        transform: translateY(1px);
        border-bottom-width: 1px;
        box-shadow: 0 1px 3px rgba(159, 18, 57, 0.25);
    }

    /* Badges */
    .sk-badge-amber {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        background-color: #FEF3C7;
        border: 1px solid #FCD34D;
        color: #1E2433;
        font-weight: 700;
        border-radius: 9999px;
    }

    .sk-badge-dark {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        background-color: #1E2433;
        border: 1px solid #334155;
        color: #FEF3C7;
        font-weight: 700;
        border-radius: 9999px;
    }

    .sk-badge-slate {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        background-color: #F1F5F9;
        border: 1px solid #CBD5E1;
        color: #475569;
        font-weight: 700;
        border-radius: 9999px;
    }

    /* Inputs & Labels */
    .sk-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 700;
        color: var(--cool-slate);
        margin-bottom: 0.35rem;
    }

    .sk-input {
        width: 100%;
        border-radius: 0.75rem;
        border: 1px solid var(--border-neutral);
        background-color: #F8FAFC;
        color: var(--charcoal-dark);
        box-shadow: inset 0 1px 2px rgba(30, 36, 51, 0.06);
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }

    .sk-input::placeholder {
        color: rgba(71, 85, 105, 0.7);
    }

    .sk-input:focus {
        outline: none;
        background-color: #FFFFFF;
        border-color: var(--amber-gold);
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.22);
    }

    /* Tables */
    .sk-table-wrap {
        overflow-x: auto;
    }

    .sk-table {
        width: 100%;
        text-align: left;
        font-size: 0.875rem;
        border-collapse: collapse;
    }

    .sk-thead {
        background-color: #F8FAFC;
        color: var(--cool-slate);
        font-size: 0.6875rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-top: 1px solid var(--border-soft);
        border-bottom: 2px solid var(--border-neutral);
    }

    .sk-tbody > tr {
        border-bottom: 1px solid var(--border-soft);
        transition: background-color 0.12s ease;
    }

    .sk-tbody > tr:last-child {
        border-bottom: none;
    }

    .sk-tbody > tr:hover {
        background-color: #F8FAFC;
    }

    /* Modals */
    .sk-modal-backdrop {
        background-color: rgba(30, 36, 51, 0.62);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
    }

    .sk-modal-panel {
        background: var(--surface-white);
        border: 1px solid var(--border-neutral);
        border-bottom: 3px solid var(--border-neutral);
        border-radius: 1.25rem;
        box-shadow:
            0 25px 50px -12px rgba(30, 36, 51, 0.45),
            inset 0 1px 0 rgba(255, 255, 255, 1);
        overflow: hidden;
    }

    /* 3D Pop-up Notification */
    @keyframes skNotifPopIn {
        0% {
            opacity: 0;
            transform: translateY(16px) scale(0.94);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .sk-notif-popup {
        background: linear-gradient(180deg, #FFFFFF 0%, #F8FAFC 100%);
        border: 1px solid #CBD5E1;
        border-bottom: 4px solid #94A3B8;
        border-radius: 1.5rem;
        box-shadow:
            0 30px 60px -12px rgba(15, 23, 42, 0.55),
            0 12px 28px -8px rgba(16, 185, 129, 0.25),
            inset 0 1px 0 rgba(255, 255, 255, 1);
        animation: skNotifPopIn 0.24s cubic-bezier(0.22, 1, 0.36, 1) both;
        overflow: hidden;
    }

    .sk-notif-icon-3d {
        background: linear-gradient(180deg, #34D399 0%, #10B981 55%, #059669 100%);
        border: 1px solid #059669;
        border-bottom: 4px solid #047857;
        box-shadow:
            0 12px 24px -4px rgba(16, 185, 129, 0.48),
            0 0 0 6px rgba(16, 185, 129, 0.14),
            inset 0 2px 0 rgba(255, 255, 255, 0.48);
    }

    .sk-btn-emerald-3d {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #FFFFFF;
        font-weight: 800;
        border-radius: 0.75rem;
        background: linear-gradient(180deg, #10B981 0%, #059669 100%);
        border: 1px solid #047857;
        border-bottom: 4px solid #065F46;
        box-shadow:
            0 8px 18px -4px rgba(5, 150, 105, 0.48),
            inset 0 1px 0 rgba(255, 255, 255, 0.42);
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease;
    }

    .sk-btn-emerald-3d:hover {
        background: linear-gradient(180deg, #34D399 0%, #059669 100%);
        transform: translateY(-1px);
        box-shadow:
            0 10px 22px -4px rgba(5, 150, 105, 0.56),
            inset 0 1px 0 rgba(255, 255, 255, 0.5);
    }

    .sk-btn-emerald-3d:active {
        transform: translateY(2px);
        border-bottom-width: 1px;
        box-shadow:
            0 2px 4px rgba(6, 95, 70, 0.35),
            inset 0 1px 2px rgba(0, 0, 0, 0.15);
    }

    @media (prefers-reduced-motion: reduce) {
        .sk-notif-popup {
            animation: none;
        }
    }
</style>
