// Draws the flight. The server decides every result; this file only shows it.
(() => {
    const root = document.getElementById('sky');
    const { url } = root.dataset;
    const growth = Number(root.dataset.growth);
    const max = Number(root.dataset.max);
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const find = (selector) => root.querySelector(selector);
    const [form, button, message, number] = ['form', 'form button', '.result', '.multiplier span'].map(find);
    const [trail, fill, plane, sky] = ['.trail', '.trail-fill', '.plane', '.sky'].map(find);
    const coins = document.querySelector('.coins');

    let round = null; // the flight on screen
    let startedAt = 0; // when it took off, on this browser's clock
    let busy = false;
    let requestKey = newKey();

    // crypto.randomUUID is missing on plain http pages other than localhost.
    function newKey() {
        const b = crypto.getRandomValues(new Uint8Array(16));
        b[6] = (b[6] & 15) | 64;
        b[8] = (b[8] & 63) | 128;
        return [...b].map((x, i) => ([4, 6, 8, 10].includes(i) ? '-' : '') + x.toString(16).padStart(2, '0')).join('');
    }

    const format = (hundredths) => (hundredths / 100).toFixed(2);
    const now = () => Math.min(max, Math.floor(100 * Math.exp(growth * Math.max(0, performance.now() - startedAt))));

    async function send(path, body) {
        const response = await fetch(url + path, {
            method: body ? 'POST' : 'GET',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: body && JSON.stringify(body),
        });
        if (response.status === 401 || response.status === 419) location.reload();
        const data = await response.json();
        if (!response.ok) throw new Error(response.status === 429 ? 'Too many requests. Please wait a moment.' : data.message);
        return data;
    }

    function draw(multiplier) {
        const progress = Math.min(1, Math.log(multiplier / 100) / Math.log(10));
        const x = 40 + 490 * Math.sqrt(progress);
        const y = 235 - 190 * progress;
        const curve = `M10 245Q${x * 0.65} 243 ${x} ${y}`;
        trail.setAttribute('d', curve);
        fill.setAttribute('d', `${curve}V250H10Z`);
        plane.setAttribute('transform', `translate(${x} ${y}) rotate(-12)`);
        number.textContent = format(multiplier);
    }

    function show(next) {
        round = next;
        coins.textContent = `${next.balance.toLocaleString('en-US')} coins`;
        sky.classList.toggle('gone', !next.active && !next.cashOut);
        sky.classList.toggle('won', Boolean(next.cashOut));
        message.classList.toggle('win', Boolean(next.cashOut));
        button.classList.toggle('cash', next.active);
        [...form.elements].forEach((field) => { if (field !== button) field.disabled = next.active; });

        if (next.active) {
            message.textContent = 'Climbing...';
            return;
        }

        draw(next.cashOut || next.crash);
        button.textContent = 'Take off again';
        message.textContent = next.cashOut
            ? `You cashed out at ${format(next.cashOut)}x and collected ${next.payout.toLocaleString('en-US')} coins. The plane left at ${format(next.crash)}x.`
            : `The plane flew away at ${format(next.crash)}x.`;
        const item = document.createElement('li');
        item.textContent = `${format(next.crash)}x`;
        item.classList.toggle('win', next.payout > 0);
        find('.crashes').prepend(item);
        while (find('.crashes').children.length > 12) find('.crashes').lastChild.remove();
        requestKey = newKey();
    }

    function fly(next) {
        startedAt = performance.now() - next.elapsed;
        show(next);
        // On a short screen, bring the flight and the cash-out button into view together.
        if (button.getBoundingClientRect().bottom > innerHeight) root.scrollIntoView();
        requestAnimationFrame(frame);
        setTimeout(poll, 300, next.id);
    }

    function frame() {
        if (!round.active) return;
        const multiplier = now();
        draw(multiplier);
        if (!busy) button.textContent = `Cash out ${Math.floor((round.stake * multiplier) / 100).toLocaleString('en-US')}`;
        requestAnimationFrame(frame);
    }

    // Ask the server whether the flight has ended. Ignore answers about a flight that is over.
    async function poll(id) {
        try {
            const next = await send(`/${id}`);
            if (!round.active || round.id !== id) return;
            if (!next.active) return show(next);
        } catch { /* a lost connection: try again below */ }
        if (round.active && round.id === id) setTimeout(poll, 300, id);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        busy = button.disabled = true;
        try {
            if (round?.active) {
                const { id } = round;
                button.textContent = 'Cashing out...';
                const next = await send(`/${id}/cash-out`, {});
                if (round.active && round.id === id) show(next);
            } else {
                const next = await send('', { stake: form.stake.value, auto: form.auto.value || null, request_key: requestKey });
                next.active ? fly(next) : show(next);
            }
        } catch (error) {
            message.classList.remove('win');
            message.textContent = error.message;
        } finally {
            busy = button.disabled = false;
        }
    });

    draw(100);
    const open = JSON.parse(root.dataset.round);
    if (open) fly(open);
})();
