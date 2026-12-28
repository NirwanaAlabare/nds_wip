<style>
    .aql-page,
    .aql-modal {
        /* Warna dari tema aplikasi (style.css): navy sebagai warna utama, teal sebagai aksen */
        --aql-main: var(--sb-color);
        --aql-accent: var(--sb-secondary-color);
        --aql-bad: var(--reject-color-sec);
        --aql-ink: var(--sb-color);
        --aql-label: color-mix(in srgb, var(--sb-color) 82%, #fff);
        --aql-mute: color-mix(in srgb, var(--sb-color) 66%, #fff);
        --aql-field: color-mix(in srgb, var(--sb-color) 32%, #fff);
        --aql-border: color-mix(in srgb, var(--sb-color) 20%, #fff);
        --aql-line: color-mix(in srgb, var(--sb-color) 12%, #fff);
        --aql-soft: color-mix(in srgb, var(--sb-color) 5%, #fff);
        --aql-ring: color-mix(in srgb, var(--sb-secondary-color) 22%, transparent);
        --aql-bad-soft: color-mix(in srgb, var(--reject-color) 8%, #fff);
        color: var(--aql-ink);
        font-size: 14px;
        font-variant-numeric: tabular-nums;
    }

    /* Tombol dan isian */
    .aql-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        padding: 0 16px;
        border: 1px solid var(--aql-border);
        border-radius: 8px;
        background: #fff;
        color: var(--aql-ink);
        font-size: 14px;
        font-weight: 600;
        white-space: nowrap;
    }

    .aql-btn:hover {
        background: var(--aql-soft);
    }

    .aql-btn.is-primary {
        border-color: var(--aql-accent);
        background: var(--aql-accent);
        color: #fff;
    }

    .aql-btn.is-primary:hover {
        background: var(--light-color);
        color: var(--aql-accent);
    }

    .aql-btn.is-small {
        height: 30px;
        padding: 0 12px;
        font-size: 13px;
    }

    .aql-btn.is-danger {
        border-color: color-mix(in srgb, var(--reject-color) 35%, #fff);
        color: var(--aql-bad);
    }

    .aql-btn.is-danger:hover {
        background: var(--aql-bad-soft);
    }

    .aql-btn:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .aql-btn:focus-visible,
    .aql-tabs a:focus-visible {
        outline: 2px solid var(--aql-accent);
        outline-offset: 2px;
    }

    .aql-field {
        height: 38px;
        padding: 0 10px;
        border: 1.5px solid var(--aql-field);
        border-radius: 9px;
        background: #fff;
        color: var(--aql-ink);
        font-size: 14px;
        font-weight: 600;
    }

    .aql-field:focus {
        outline: 0;
        border-color: var(--aql-accent);
        box-shadow: 0 0 0 3px var(--aql-ring);
    }

    .aql-field.is-bad {
        border-color: var(--reject-color);
        background: var(--aql-bad-soft);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--reject-color) 20%, transparent);
    }

    .aql-label {
        display: grid;
        gap: 3px;
        margin: 0;
        color: var(--aql-label);
        font-size: 12.5px;
        font-weight: 600;
    }

    .aql-label small {
        color: var(--aql-mute);
        font-weight: 500;
    }

    .aql-sub {
        margin: 0;
        color: var(--aql-mute);
        font-size: 13px;
    }

    /* Tab dan nama user */
    .aql-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .aql-tabs {
        display: flex;
        gap: 6px;
    }

    .aql-tabs a {
        padding: 9px 18px;
        border: 1px solid var(--aql-border);
        border-radius: 10px;
        background: #fff;
        color: var(--aql-label);
        font-size: 15px;
        font-weight: 700;
        text-decoration: none;
    }

    .aql-tabs a:hover {
        background: var(--aql-soft);
    }

    .aql-tabs a.is-active {
        border-color: var(--aql-main);
        background: var(--aql-main);
        color: #fff;
    }

    .aql-user {
        display: flex;
        align-items: center;
        gap: 9px;
        margin: 0;
        font-size: 13.5px;
        font-weight: 600;
    }

    /* Kartu halaman */
    .aql-card {
        margin-bottom: 24px;
        padding: 14px 18px 18px;
        border-top: 3px solid var(--aql-main);
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 1px 3px rgba(8, 33, 73, 0.08), 0 4px 14px rgba(8, 33, 73, 0.05);
    }

    .aql-card-head {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 12px 18px;
        margin-bottom: 12px;
    }

    .aql-card-head > div:first-child {
        flex: 1 1 240px;
    }

    .aql-card h2,
    .aql-modal h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
    }

    .aql-empty,
    .aql-page td.dataTables_empty {
        padding: 34px 16px !important;
        color: var(--aql-mute);
        text-align: center;
    }

    /* Riwayat */
    .aql-history {
        border-top: 1px solid var(--aql-line);
        font-size: 13px;
    }

    .aql-history summary {
        padding: 9px 14px;
        color: var(--aql-accent);
        font-weight: 600;
        cursor: pointer;
    }

    .aql-history ol {
        max-height: 230px;
        margin: 0;
        padding: 0 14px 12px;
        overflow: auto;
        list-style: none;
    }

    .aql-history li {
        padding: 2px 0 8px 12px;
        border-left: 2px solid var(--aql-field);
    }

    .aql-history li b {
        display: block;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .aql-history li small {
        color: var(--aql-mute);
        font-size: 12px;
    }

    /* Dialog */
    .aql-modal .modal-dialog {
        max-width: 780px;
    }

    .aql-modal .modal-content {
        align-self: flex-start;
        height: auto;
        border: 0;
        border-radius: 16px;
        box-shadow: 0 20px 60px rgba(8, 33, 73, 0.33);
    }

    .aql-modal .modal-header {
        align-items: flex-start;
        gap: 12px;
        padding: 16px 22px;
        border: 0;
        background: var(--aql-main);
        color: var(--light-color);
    }

    .aql-modal .modal-header .aql-sub {
        color: color-mix(in srgb, #fff 82%, var(--sb-color));
    }

    .aql-modal .modal-body {
        padding: 16px 22px 8px;
    }

    .aql-modal .modal-footer {
        justify-content: flex-start;
        gap: 8px;
        padding: 12px 22px 20px;
        border: 0;
    }

    .aql-modal .modal-footer > * {
        margin: 0;
    }

    .aql-info {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 18px;
        padding: 12px 14px;
        border-radius: 12px;
        background: var(--aql-soft);
    }

    .aql-info-user {
        font-size: 15px;
        font-weight: 700;
        line-height: 38px;
    }

    .aql-unit {
        display: flex;
        align-items: center;
        gap: 5px;
        margin: 0;
        color: var(--aql-label);
        font-size: 14px;
        font-weight: 600;
    }

    .aql-unit .aql-field {
        width: 74px;
        height: 34px;
        text-align: right;
    }

    @media (max-width: 575.98px) {
        .aql-user,
        .aql-user .aql-field {
            flex: 1 1 auto;
        }
    }
</style>
