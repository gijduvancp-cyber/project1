(() => {
    const $ = id => document.getElementById(id);
    const say = message => { $('message').textContent = message; };
    const text = (tag, value) => Object.assign(document.createElement(tag), {textContent: value});
    const button = (label, action) => {
        const element = Object.assign(text('button', label), {type: 'button'});
        element.addEventListener('click', () => execute(action));
        return element;
    };
    const cents = value => {
        if (!/^\d{1,16}(\.\d{1,2})?$/.test(String(value))) throw new Error('Summani to‘g‘ri kiriting.');
        const [whole, fraction = ''] = String(value).split('.');
        return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
    };
    const decimal = value => (value / 100n).toString() + '.' + (value % 100n).toString().padStart(2, '0');
    const lineTotal = (record, count) => {
        const base = cents(record.unit_price) * BigInt(count);
        if (!record.discount_type) return base;
        const value = cents(record.discount_value);
        const deduction = record.discount_type === 1
            ? (base * value + 5000n) / 10000n
            : value * BigInt(count);
        return deduction >= base ? 0n : base - deduction;
    };
    const name = row => [row.product_name, row.color_name, row.size_name].join(' · ');
    const uzs = value => {
        const [whole, fraction] = decimal(value).split('.');
        return whole.replace(/\B(?=(\d{3})+(?!\d))/g, ' ')
            + (fraction === '00' ? '' : ',' + fraction.replace(/0$/, '')) + ' UZS';
    };
    const hex = bytes => Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    const url = file => new URL('offline/' + file, location.href);
    const time = () => Math.floor(Date.now() / 1000);
    let db;
    let state;
    let busy = false;
    const cart = new Map();
    const persist = value => new Promise((resolve, reject) => {
        const tx = db.transaction('device', 'readwrite', {durability: 'strict'});
        tx.objectStore('device').put(value, 'current');
        tx.oncomplete = resolve;
        tx.onabort = () => reject(tx.error);
        tx.onerror = () => reject(tx.error);
    });
    const read = () => new Promise((resolve, reject) => {
        const req = db.transaction('device').objectStore('device').get('current');
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });

    async function api(action, data, secret, token) {
        const response = await fetch(url(action), {
            cache: 'no-store',
            headers: {Accept: 'application/json', ...(data ? {
                'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-POS-Pairing': secret,
            } : {})},
            ...(data ? {method: 'POST', body: JSON.stringify(data)} : {}),
            signal: AbortSignal.timeout(15000),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Server javob bermadi.');
        return result;
    }

    const unresolved = s => s?.queue.filter(row => row.state === 'queued' || row.state === 'syncing') || [];
    const clock = s => time() + (s?.offset || 0);
    const active = s => s?.device && !s.frozen && !s.queue.some(row => row.state === 'rejected') && s.expires > clock(s);
    const total = () => [...cart].reduce((sum, [id, quantity]) => {
        const record = state?.catalog?.find(row => row.id === id);
        return record ? sum + lineTotal(record, quantity) : sum;
    }, 0n);

    function showReceipt(row) {
        const receipt = $('provisional');
        receipt.replaceChildren(text('h1', 'ADETTO · VAQTINCHALIK OFLAYN CHEK'), text('p', row.uuid),
            text('p', new Intl.DateTimeFormat('uz-UZ', {timeZone: 'Asia/Tashkent', dateStyle: 'short', timeStyle: 'short'}).format(new Date(row.occurred * 1000))));
        for (const item of row.display) receipt.append(text('p', item.name + ' × ' + item.quantity + ' · ' + uzs(cents(item.total))));
        receipt.append(text('p', 'Naqd: ' + uzs(cents(row.total))), text('p', 'Server tasdiqlamagan. Fiskal chek emas.'));
        receipt.hidden = false;
        document.body.classList.add('print-provisional');
        window.print();
        document.body.classList.remove('print-provisional');
        receipt.hidden = true;
    }

    function renderPairing() {
        const available = active(state);
        $('pairing-state').textContent = available ? 'Qurilma tayyor — yangi oflayn savdo mumkin.'
            : state?.finished ? 'Juftlash yakunlangan.'
            : state?.frozen ? 'Juftlash yakunlanmoqda — yangi savdo yopiq.'
            : state?.queue?.some(row => row.state === 'rejected') ? 'Rad etilgan savdo bor — mas’ul xodimga murojaat qiling.'
            : state?.device ? 'Oflayn juftlash muddati tugagan — navbat saqlangan.'
            : 'Oflayn ishlash uchun qurilmani onlayn juftlang.';
        $('save-sale').disabled = busy || !available || !cart.size;
    }

    function render() {
        $('connection').textContent = navigator.onLine ? 'Onlayn' : 'Oflayn';
        if (!$('catalog').isConnected) return;
        const queue = state?.queue || [];
        const catalog = state?.catalog || [];
        const term = $('search').value.toLowerCase();
        const available = active(state);
        renderPairing();

        $('pair').disabled = busy || !navigator.onLine || unresolved(state).length > 0 || !!state?.finished;
        $('sync').disabled = busy || !navigator.onLine || !unresolved(state).length || !!state?.finished;
        $('finish').disabled = busy || !navigator.onLine || !state?.device || unresolved(state).length > 0 || !!state?.finished;
        $('clear').disabled = busy || !state?.finished;
        $('save-sale').disabled = busy || !available || !cart.size;
        $('counts').textContent = 'Navbat: ' + unresolved(state).length + ' · Qabul qilingan: '
            + queue.filter(row => row.state === 'accepted').length + ' · Rad etilgan: '
            + queue.filter(row => row.state === 'rejected').length + ' · Oxirgi sinxronlash: '
            + (state?.lastSync ? new Intl.DateTimeFormat('uz-UZ', {timeZone: 'Asia/Tashkent', dateStyle: 'short', timeStyle: 'short'}).format(new Date(state.lastSync)) : '—');
        $('catalog').replaceChildren();
        for (const row of catalog.filter(item => [item.sku, item.barcode, name(item)].some(value => value.toLowerCase().includes(term))).slice(0,50)) {
            const li = document.createElement('li');
            const add = button('Qo‘shish', () => increment(row.id));
            add.disabled = busy || !available || row.remaining <= (cart.get(row.id) || 0);
            li.append(text('span', name(row) + ' · ' + row.sku + ' · Oflayn ajratilgan qoldiq: ' + row.remaining + ' · Asosiy: '
                + uzs(cents(row.unit_price)) + ' · 1 dona: ' + uzs(lineTotal(row, 1))), add);
            $('catalog').append(li);
        }
        $('cart').replaceChildren();
        for (const [id, quantity] of cart) {
            const row = catalog.find(item => item.id === id);
            if (!row) continue;
            const li = document.createElement('li');
            const input = Object.assign(document.createElement('input'), {type:'number', min:'1', max:String(row.remaining), value:String(quantity)});
            input.setAttribute('aria-label', name(row) + ' miqdori');
            input.addEventListener('change', () => execute(() => setQuantity(id, Number(input.value))));
            li.append(text('span', name(row) + ' · ' + uzs(lineTotal(row, quantity))), input,
                button('Olib tashlash', () => setQuantity(id, 0)));
            $('cart').append(li);
        }
        $('total').textContent = uzs(total());
        try {
            const change = cents($('cash').value) - total();
            $('change').textContent = change < 0n ? 'Naqd yetarli emas.' : 'Qaytim: ' + uzs(change);
        } catch {
            $('change').textContent = '';
        }
        $('queue').replaceChildren();
        const labels = {queued: 'Sinxronlash kutilmoqda', syncing: 'Sinxronlanmoqda', accepted: 'Server qabul qilgan', rejected: 'Rad etilgan — tekshiruv kerak'};
        for (const row of [...queue].reverse()) {
            const li = document.createElement('li');
            li.append(text('span', '#' + row.sequence + ' · ' + labels[row.state] + ' · ' + uzs(cents(row.total))
                + (row.error ? ' · ' + row.error : '')));
            if (row.receipt) {
                const link = text('a', 'Yakuniy savdo cheki');
                link.href = row.receipt;
                li.append(link);
            } else if (row.state !== 'rejected') {
                li.append(button('Vaqtinchalik chek', () => showReceipt(row)));
            }
            $('queue').append(li);
        }
    }

    function setQuantity(id, quantity) {
        const row = state?.catalog?.find(item => item.id === id);
        if (!active(state) || !row || !Number.isSafeInteger(quantity) || quantity < 0 || quantity > row.remaining) {
            throw new Error('Juftlash muddati yoki ajratilgan qoldiqni tekshiring.');
        }
        if (!cart.has(id) && cart.size >= 50) throw new Error('Savatda ko‘pi bilan 50 ta qator.');
        if (quantity) cart.set(id, quantity);
        else cart.delete(id);
    }

    const increment = id => setQuantity(id, (cart.get(id) || 0) + 1);

    function execute(action) {
        if (!db || busy) return;
        Promise.resolve().then(action).catch(error => say(error.message)).finally(render);
    }

    async function locked(operation) {
        busy = true;
        render();
        try {
            await navigator.locks.request('adetto-offline-pos', async () => {
                state = await read();
                await operation();
            });
        } finally {
            busy = false;
            render();
        }
    }

    function recoverable(session) {
        if (state?.actor && state.actor !== session.actor) throw new Error('Avval qurilmaga juftlangan kassir hisobiga kiring.');
    }

    $('pair').addEventListener('click', () => execute(() => locked(async () => {
        const session = await api('token');
        recoverable(session);
        if (state?.frozen || unresolved(state).length) throw new Error('Avval navbatni solishtiring.');
        if (!state) {
            state = {actor: session.actor, secret: hex(crypto.getRandomValues(new Uint8Array(32))), queue: []};
            await persist(state);
        }
        const snapshot = await api('bootstrap', {}, state.secret, session.token);
        state = {...state, ...snapshot, offset: snapshot.server_time - time(), next: snapshot.cursor + 1};
        await persist(state);
        cart.clear();
        say('Qurilma tayyor. Oflayn ishlash muddati: 24 soatgacha.');
    })));

    $('scanner').addEventListener('submit', event => {
        event.preventDefault();
        const barcode = $('barcode').value;
        $('barcode').value = '';
        execute(() => {
            const row = state?.catalog?.find(item => item.barcode === barcode && item.remaining > (cart.get(item.id) || 0));
            if (!row) throw new Error('Aniq shtrix-kod topilmadi yoki ajratma tugagan.');
            increment(row.id);
            say(name(row) + ' qo‘shildi.');
        });
    });
    $('search').addEventListener('input', render);
    $('cash').addEventListener('input', render);

    $('collect').addEventListener('submit', event => {
        event.preventDefault();
        execute(() => locked(async () => {
            if (!active(state) || !cart.size || state.queue.length >= 500) throw new Error('Ajratma muddati yoki navbat chegarasini tekshiring.');
            const items = [...cart].sort((a,b) => a[0] - b[0]);
            const display = items.map(([id, quantity]) => {
                const record = state.catalog.find(row => row.id === id);
                if (!record || record.remaining < quantity) throw new Error('Ajratilgan qoldiq yetarli emas.');
                return {name: name(record), quantity, total: decimal(lineTotal(record, quantity))};
            });
            const expected = total();
            if (cents($('cash').value) < expected) throw new Error('Naqd yetarli emas.');
            if (!confirm('Naqd savdoni ushbu qurilmada saqlash: ' + uzs(expected) + '?')) return;
            const row = {
                uuid: crypto.randomUUID(), sequence: state.next, occurred: clock(state), total: decimal(expected),
                items: items.map(([id, quantity]) => ({id, quantity})), state: 'queued', display,
            };
            row.hash = hex(new Uint8Array(await crypto.subtle.digest('SHA-256', new TextEncoder().encode(
                JSON.stringify([state.device, state.shift, row.uuid, row.sequence, row.occurred, row.total, items])))));
            for (const [id, count] of items) state.catalog.find(item => item.id === id).remaining -= count;
            state.next++;
            state.queue.push(row);
            await persist(state);
            cart.clear();
            $('cash').value = '';
            say('Savdo qurilmada saqlandi. Server tasdiqlamaguncha chek vaqtinchalik.');
        }));
    });

    async function sync() {
        await locked(async () => {
            if (!unresolved(state).length || state.finished) return;
            const session = await api('token');
            recoverable(session);
            for (const row of unresolved(state)) {
                row.state = 'syncing';
                await persist(state);
                try {
                    const {uuid, sequence, occurred, total, items, hash} = row;
                    const result = await api('sync', {device: state.device, shift: state.shift, uuid, sequence, occurred, total, items, hash},
                        state.secret, session.token);
                    if (!['accepted','rejected'].includes(result.state)) throw new Error('Server hali savdoni tasdiqlamadi.');
                    Object.assign(row, result);
                    state.lastSync = result.synced_at;
                    await persist(state);
                } catch (error) {
                    row.state = 'queued';
                    await persist(state);
                    throw error;
                }
            }
            say('Navbat yuborildi. Rad etilgan savdolarni mas’ul xodimga ko‘rsating.');
        });
    }

    $('sync').addEventListener('click', () => execute(sync));
    window.addEventListener('online', () => { render(); execute(sync); });
    window.addEventListener('offline', render);
    $('finish').addEventListener('click', () => execute(() => locked(async () => {
        if (!state?.device || unresolved(state).length || state.finished) throw new Error('Avval navbatni yuboring.');
        if (!confirm('Ushbu qurilmada oflayn savdoni to‘xtatish?')) return;
        const session = await api('token');
        recoverable(session);
        state.frozen = true;
        await persist(state);
        await api('finish', {device: state.device, shift: state.shift, cursor: state.next - 1}, state.secret, session.token);
        state.finished = true;
        delete state.secret;
        await persist(state);
        cart.clear();
        say('Juftlash yakunlandi. Smenani onlayn yopish mumkin.');
    })));

    $('clear').addEventListener('click', () => execute(() => locked(async () => {
        if (!state?.finished || !confirm('Ushbu qurilmadagi solishtirilgan savdo yozuvlarini tozalash?')) return;
        await persist(null);
        state = null;
        cart.clear();
        say('Mahalliy ma’lumotlar tozalandi.');
    })));

    async function initialize() {
        if (!isSecureContext || !window.indexedDB || !navigator.locks || !navigator.serviceWorker || !crypto.subtle || !crypto.randomUUID) {
            throw new Error('Oflayn savdo uchun HTTPS va IndexedDB, Web Locks hamda Service Worker qo‘llovi kerak.');
        }
        if (!navigator.storage?.persisted || !(await navigator.storage.persisted() || await navigator.storage.persist())) {
            throw new Error('Brauzer doimiy xotiraga ruxsat bermadi. Oflayn savdo o‘chirilgan.');
        }
        if (navigator.onLine) {
            await navigator.serviceWorker.register('sw.js');
            await navigator.serviceWorker.ready;
        }
        db = await new Promise((resolve, reject) => {
            const req = indexedDB.open('adetto-offline-pos', 1);
            req.onupgradeneeded = () => req.result.createObjectStore('device');
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
        state = await read();
        render();
        setInterval(() => {
            if (!busy) read().then(value => {
                if (busy) return;
                if (JSON.stringify(state) !== JSON.stringify(value) && !$('cart').contains(document.activeElement)) {
                    state = value;
                    render();
                } else {
                    renderPairing();
                }
            }).catch(error => say(error.message));
        }, 3000);
        if (navigator.onLine) execute(sync);
    }

    initialize().catch(error => say(error.message));
})();
