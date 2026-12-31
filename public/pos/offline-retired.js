(() => {
    const state = document.getElementById('queue-state');
    const list = document.getElementById('queue-list');
    if (!state || !window.indexedDB) {
        if (state) state.textContent = 'Brauzer xotirasini tekshirib bo‘lmadi. Ushbu qurilmani saqlang.';
        return;
    }
    const request = indexedDB.open('adetto-offline-pos');
    request.onupgradeneeded = event => event.target.transaction.abort();
    request.onerror = () => { state.textContent = 'Mahalliy navbatni o‘qib bo‘lmadi. Qurilmani saqlang.'; };
    request.onsuccess = () => {
        const database = request.result;
        if (!database.objectStoreNames.contains('device')) {
            state.textContent = 'Ushbu brauzerda eski navbat topilmadi.';
            database.close();
            return;
        }
        const transaction = database.transaction('device', 'readonly');
        const entry = transaction.objectStore('device').get('current');
        entry.onsuccess = () => {
            const queue = entry.result?.queue || [];
            const pending = queue.filter(row => row.state !== 'accepted');
            state.textContent = pending.length ? `${pending.length} ta yechilmagan mahalliy yozuv bor. Ularni o‘chirmang.` : 'Yechilmagan mahalliy yozuv topilmadi.';
            pending.forEach(row => {
                const item = document.createElement('li');
                item.textContent = `${row.uuid || 'Raqamsiz'} · ${row.state || 'noma’lum'}`;
                list.append(item);
            });
        };
        transaction.oncomplete = () => database.close();
    };
    // Install the retirement worker when online so stale cached sale screens stop loading.
    if (navigator.onLine) navigator.serviceWorker?.register('sw.js').catch(() => {});
})();
