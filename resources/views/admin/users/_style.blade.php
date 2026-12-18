<style>
    .user-admin-page {
        --ua-gold: #c9a750;
        --ua-gold-dark: #8a6d1f;
        --ua-gold-soft: #fdf9ee;
        max-width: 1100px;
        padding-top: 1.5rem;
        padding-bottom: 3rem;
    }

    .user-admin-page .btn-gold {
        background: var(--ua-gold);
        border-color: var(--ua-gold);
        color: #fff;
        font-weight: 600;
    }

    .user-admin-page .btn-gold:hover,
    .user-admin-page .btn-gold:focus-visible {
        background: var(--ua-gold-dark);
        border-color: var(--ua-gold-dark);
        color: #fff;
    }

    .user-admin-page .btn-outline-gold {
        color: var(--ua-gold-dark);
        border-color: var(--ua-gold);
    }

    .user-admin-page .btn-outline-gold:hover,
    .user-admin-page .btn-check:checked + .btn-outline-gold {
        background: var(--ua-gold);
        border-color: var(--ua-gold);
        color: #fff;
    }

    .user-admin-page .search-input {
        max-width: 320px;
    }

    .user-admin-page .user-table thead th {
        background: var(--ua-gold-soft);
        border-bottom: 2px solid var(--ua-gold);
        white-space: nowrap;
    }

    .user-admin-page .user-table tr.is-self td {
        background: #fffbea;
    }

    .user-admin-page .role-badge {
        display: inline-block;
        padding: .15rem .6rem;
        border-radius: 999px;
        font-size: .85rem;
        font-weight: 600;
        background: #eef0f2;
        color: #495057;
    }

    .user-admin-page .role-superadmin {
        background: #5c1f1f;
        color: #fff;
    }

    .user-admin-page .role-admin {
        background: var(--ua-gold);
        color: #fff;
    }

    .user-admin-page .flag {
        color: #adb5bd;
    }

    .user-admin-page .flag-on {
        color: #198754;
        font-weight: 700;
    }

    .user-admin-page .ua-card {
        border: 1px solid #e9dfc3;
        border-top: 4px solid var(--ua-gold);
        border-radius: .5rem;
        background: #fff;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .user-admin-page .ua-card.danger-zone {
        border-top-color: #b02a37;
    }

    /* ให้ attribute hidden ชนะ class อย่าง d-flex ของ Bootstrap */
    .user-admin-page [hidden] {
        display: none !important;
    }

    .user-admin-page .member-picker {
        background: var(--ua-gold-soft);
    }

    .user-admin-page .member-result {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .6rem .75rem;
        border: 1px solid #e9dfc3;
        border-radius: .5rem;
        background: #fff;
        margin-bottom: .4rem;
    }

    .user-admin-page .member-result:hover {
        border-color: var(--ua-gold);
    }

    .user-admin-page .perm-option {
        border: 1px solid #dee2e6;
        border-radius: .5rem;
        padding: .75rem 1rem .75rem 2.75rem;
        height: 100%;
    }

    .user-admin-page .perm-option:has(input:checked) {
        border-color: var(--ua-gold);
        background: var(--ua-gold-soft);
    }
</style>
