// Lightweight client for admin_api.php with graceful fallback
(function () {
    const base = 'admin_api.php';

    async function request(type, action = 'list', data = null) {
        const url = `${base}?type=${encodeURIComponent(type)}&action=${encodeURIComponent(action)}`;
        let opts = { method: data ? 'POST' : 'GET', headers: {} };
        if (data) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(data);
        }
        try {
            const res = await fetch(url, opts);
            if (res.status === 401) {
                // Session expired or not authenticated — redirect to admin login with message
                const msg = encodeURIComponent('Please sign in to continue');
                window.location.href = `admin_login.php?message=${msg}`;
                // prevent further JS execution
                return Promise.reject(new Error('Not authenticated'));
            }
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const json = await res.json();
            if (json && json.error) {
                // If API explicitly signals access denied, redirect as well
                if (json.error.toLowerCase().includes('access denied') || json.error.toLowerCase().includes('not authenticated')) {
                    const msg = encodeURIComponent(json.error);
                    window.location.href = `admin_login.php?message=${msg}`;
                    return Promise.reject(new Error(json.error));
                }
                throw new Error(json.error);
            }
            return json;
        } catch (err) {
            console.error('AdminAPI request failed', type, action, err);
            throw err;
        }
    }

    window.AdminAPI = {
        list: (type) => request(type, 'list'),
        get: (type, id) => request(type, 'get', { id }),
        create: (type, data) => request(type, 'create', data),
        update: (type, data) => request(type, 'update', data),
        delete: (type, id) => request(type, 'delete', { id }),
    };
})();
