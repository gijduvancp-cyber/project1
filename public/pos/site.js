document.querySelectorAll('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));

(() => {
    const terminal = document.querySelector('[data-pos]');
    const recovery = document.getElementById('recovery');
    if (!recovery) return;
    const byId = id => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const storageKey = 'adetto:pos:pending:' + recovery.dataset.actor;
    let pending;
    let sending = false;
    let storageAvailable = true;
    try {
        pending = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
    } catch {
        storageAvailable = false;
    }

    const form = byId('sale-form');
    const scan = byId('scan');
    const lines = byId('cart-lines');
    let cart = [];
    let total = '0.00';
    let active = 0;
    let saleLocked = false;
    let queue = Promise.resolve();

    const minor = value => {
        if (!/^\d{1,16}(\.\d{1,2})?$/.test(value)) return null;
        const [whole, fraction = ''] = value.split('.');
        return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
    };
    const money = value => {
        const cents = minor(value);
        if (cents === null) return '—';
        const fraction = String(cents % 100n).padStart(2, '0');
        const whole = String(cents / 100n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return whole + (fraction === '00' ? '' : ',' + fraction.replace(/0$/, '')) + ' UZS';
    };
    const payload = (rows = cart) => rows.map(row => ({product_variant_id: row.id, quantity: row.quantity}));
    const control = (tag, text) => Object.assign(document.createElement(tag), {textContent: text});
    const card = () => form.elements.method.value === '2';
    const postButton = byId('post-sale');

    async function request(url, body) {
        const response = await fetch(url, {
            headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
            ...(body ? {method: 'POST', body: JSON.stringify(body)} : {}),
        });
        const data = await response.json();
        if (!response.ok) {
            const message = Object.values(data.errors || {}).flat()[0] || data.message || 'So‘rov bajarilmadi.';
            throw Object.assign(new Error(message), {status: response.status});
        }
        return data;
    }

    function updatePayment() {
        if (!form) return;
        const paid = minor(form.elements.tender.value);
        const price = minor(total);
        const isCard = card();
        byId('tender-field').hidden = isCard;
        byId('terminal-field').hidden = !isCard;
        const enough = paid !== null && price !== null && paid >= price;
        if (!isCard && enough) {
            const change = paid - price;
            byId('change').textContent = 'Qaytim: ' + money(String(change / 100n) + '.' + String(change % 100n).padStart(2, '0'));
        } else {
            byId('change').textContent = '';
        }
        postButton.disabled = !storageAvailable || !!pending || saleLocked || active > 0 || !cart.length
            || (isCard ? !form.elements.card_collected.checked : !enough);
        terminal.toggleAttribute('inert', !!pending || saleLocked);
    }

    function render() {
        if (!lines) return;
        lines.replaceChildren();
        if (!cart.length) {
            const row = document.createElement('tr');
            const cell = control('td', 'Savat bo‘sh.');
            cell.colSpan = 5;
            row.append(cell);
            lines.append(row);
        }
        for (const item of cart) {
            const row = document.createElement('tr');
            const qty = Object.assign(document.createElement('input'), {
                type: 'number', value: item.quantity, min: '1', max: String(item.available),
            });
            qty.setAttribute('aria-label', item.name + ' miqdori');
            qty.addEventListener('change', () => enqueue(() => setQuantity(item.id, Number(qty.value))));
            const remove = Object.assign(control('button', 'Olib tashlash'), {type: 'button', className: 'quiet'});
            remove.addEventListener('click', () => enqueue(() => setQuantity(item.id, 0)));
            const qtyCell = document.createElement('td');
            qtyCell.append(qty);
            const removeCell = document.createElement('td');
            removeCell.append(remove);
            row.append(control('td', item.name + ' · ' + item.sku), qtyCell, control('td', money(item.discount)),
                control('td', money(item.total)), removeCell);
            lines.append(row);
        }
        byId('total').textContent = money(total);
        updatePayment();
    }

    function replaceCart(newCart, newTotal) {
        cart = newCart;
        total = newTotal;
        form.elements.card_collected.checked = false;
        render();
    }

    async function setQuantity(id, quantity) {
        if (!Number.isSafeInteger(quantity) || quantity < 0 || quantity > 2147483647) throw new Error('Miqdorni tekshiring.');
        const previous = cart.find(item => item.id === id);
        const proposed = cart.filter(item => item.id !== id);
        if (quantity) {
            const row = {id, quantity};
            if (previous) proposed.splice(cart.indexOf(previous), 0, row);
            else proposed.push(row);
        }
        const quote = await request(terminal.dataset.quote, {items: payload(proposed)});
        replaceCart(quote.items, quote.total);
    }

    function enqueue(work) {
        if (pending || saleLocked) return;
        active++;
        updatePayment();
        queue = queue.then(work).catch(error => {
            byId('scan-status').textContent = error.message;
            render();
        }).finally(() => {
            active--;
            updatePayment();
        });
    }

    async function add(item) {
        await setQuantity(item.id, (cart.find(line => line.id === item.id)?.quantity || 0) + 1);
        byId('scan-status').textContent = item.name + ' savatga qo‘shildi.';
    }

    function showRecovery(message = '') {
        recovery.hidden = !pending;
        byId('recovery-status').textContent = pending ? (message || 'So‘rov raqami: ' + pending.request_id) : '';
        updatePayment();
    }

    function clearPending() {
        sessionStorage.removeItem(storageKey);
        pending = null;
        byId('discard-sale').hidden = true;
        showRecovery();
    }

    async function submit() {
        if (sending || !pending) return;
        sending = true;
        byId('retry-sale').disabled = true;
        showRecovery('Savdo tekshirilmoqda…');
        try {
            const result = await request(recovery.dataset.sale, pending);
            clearPending();
            if (form) {
                form.reset();
                replaceCart([], '0.00');
            }
            const resultBox = byId('receipt-result');
            const link = control('a', 'Savdo yozildi · Yakuniy savdo cheki ' + result.number);
            link.href = result.receipt;
            resultBox.replaceChildren(link);
            resultBox.className = 'notice';
            resultBox.hidden = false;
            scan?.focus();
        } catch (error) {
            // An external charge may already exist even if the sale was rejected.
            // Preserve the exact payload until the cashier reconciles that charge.
            if (error.status === 422 && pending.method === 1) {
                clearPending();
                if (form) byId('sale-status').textContent = error.message;
                else {
                    byId('receipt-result').textContent = error.message;
                    byId('receipt-result').hidden = false;
                }
            } else {
                showRecovery(error.message + ' · So‘rov raqami: ' + pending.request_id);
                byId('discard-sale').hidden = false;
            }
        } finally {
            sending = false;
            byId('retry-sale').disabled = false;
        }
    }

    byId('retry-sale').addEventListener('click', submit);
    byId('discard-sale').addEventListener('click', () => {
        if (sending || !confirm('Savdolar tarixi va olingan to‘lovni tekshirdingizmi?')) return;
        clearPending();
        if (form) {
            form.reset();
            render();
        }
    });
    showRecovery();

    if (!terminal) return;
    if (!storageAvailable) byId('sale-status').textContent = 'Brauzer sessiya xotirasi ishlamayapti. Savdo yozib bo‘lmaydi.';
    form.addEventListener('input', updatePayment);
    byId('scan-form').addEventListener('submit', event => {
        event.preventDefault();
        const barcode = scan.value;
        scan.value = '';
        if (!barcode) return;
        enqueue(async () => {
            const url = new URL(terminal.dataset.lookup);
            url.searchParams.set('q', barcode);
            url.searchParams.set('exact', '1');
            const [item] = await request(url);
            if (!item) throw new Error('Shtrix-kod topilmadi: ' + barcode);
            await add(item);
        });
    });
    byId('search-form').addEventListener('submit', event => {
        event.preventDefault();
        const term = byId('search').value.trim();
        if (!term) return;
        enqueue(async () => {
            const url = new URL(terminal.dataset.lookup);
            url.searchParams.set('q', term);
            const results = await request(url);
            const box = byId('search-results');
            box.replaceChildren();
            if (!results.length) box.append(control('p', 'Mahsulot topilmadi.'));
            for (const item of results) {
                const button = Object.assign(control('button', item.name + ' · ' + item.sku + ' · Sotish uchun mavjud qoldiq: ' + item.available), {
                    type: 'button', className: 'quiet', disabled: item.available < 1,
                });
                button.addEventListener('click', () => enqueue(() => add(item)));
                box.append(button);
            }
        });
    });
    byId('refresh-quote').addEventListener('click', () => enqueue(async () => {
        const quote = await request(terminal.dataset.quote, {items: payload()});
        replaceCart(quote.items, quote.total);
        byId('sale-status').textContent = '';
    }));
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (postButton.disabled || !confirm(card() ? 'Terminal to‘lovini yozish?' : 'Naqd savdoni yozish?')) return;
        const data = {
            method: Number(form.elements.method.value), shift_id: Number(terminal.dataset.shift),
            items: payload(), expected_total: total, request_id: crypto.randomUUID(),
            ...(card() ? {card_collected: true} : {tender: form.elements.tender.value}),
        };
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(data));
        } catch {
            byId('sale-status').textContent = 'So‘rovni tiklash uchun brauzer sessiya xotirasi kerak.';
            return;
        }
        pending = data;
        byId('sale-status').textContent = '';
        submit();
    });
    render();
})();
