/*
 | Keeps a page current. Every few seconds it fetches the same page again and
 | swaps the parts marked data-live if they changed, so what a screen shows is
 | only ever written once, in its Blade view.
 */
(() => {
    const seconds = Number(document.body.dataset.refresh);
    const byId = (id) => document.getElementById(id);
    let busy = false;
    let failures = 0;

    async function refresh() {
        if (busy) return;
        busy = true;
        try {
            const response = await fetch(location.href, { cache: 'no-store', signal: AbortSignal.timeout(10000) });
            if (response.redirected) return location.reload(); // logged out
            if (!response.ok) throw new Error(response.status);
            swap(new DOMParser().parseFromString(await response.text(), 'text/html'));
            failures = 0;
        } catch {
            failures++;
        } finally {
            busy = false;
            byId('offline').hidden = failures < 2;
        }
    }

    function swap(page) {
        for (const old of document.querySelectorAll('[data-live]')) {
            const fresh = page.getElementById(old.id);
            // The page has changed shape, for example the counter was switched off.
            if (!fresh) return location.reload();
            if (fresh.outerHTML === old.outerHTML) continue;

            const focused = old.contains(document.activeElement) && document.activeElement.id;
            const called = fresh.dataset.called && fresh.dataset.called !== old.dataset.called;
            old.replaceWith(fresh);
            if (focused) byId(focused)?.focus();
            if (called) document.dispatchEvent(new Event('equeue:called'));
        }
        document.title = page.title;
        const news = page.getElementById('announce').textContent;
        if (byId('announce').textContent !== news) byId('announce').textContent = news;
    }

    if (seconds) {
        setInterval(refresh, seconds * 1000);
        document.addEventListener('visibilitychange', () => document.hidden || refresh());
    }

    // Ask before anything marked data-confirm, and ignore double clicks.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form.dataset.sent || (form.dataset.confirm && !confirm(form.dataset.confirm))) return event.preventDefault();
        form.dataset.sent = '1';
    });
    addEventListener('pageshow', () => document.querySelectorAll('[data-sent]').forEach((form) => delete form.dataset.sent));

    document.querySelectorAll('[data-submit]').forEach((field) => field.addEventListener('change', () => field.form.requestSubmit()));

    // TV chime. Browsers only allow sound after a click, hence the button.
    const button = byId('sound');
    if (button) {
        button.hidden = false;
        button.addEventListener('click', () => {
            const audio = new AudioContext();
            const chime = () => [660, 880].forEach((pitch, i) => {
                const tone = audio.createOscillator();
                const volume = audio.createGain();
                const start = audio.currentTime + i * 0.25;
                tone.frequency.value = pitch;
                volume.gain.setValueAtTime(0.3, start);
                volume.gain.exponentialRampToValueAtTime(0.001, start + 0.6);
                tone.connect(volume).connect(audio.destination);
                tone.start(start);
                tone.stop(start + 0.6);
            });
            chime();
            document.addEventListener('equeue:called', chime);
            button.remove();
        });
    }
})();
