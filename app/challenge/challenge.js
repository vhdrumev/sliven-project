// One file, two roles: the page runs it, then loads it again as a Web Worker to do the solving

const icons = {
    success: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10.5"/><path pathLength="1" d="M7 12.5l3.5 3.5L17 9"/></svg>',
    error: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10.5"/><path pathLength="1" d="M8 8l8 8M16 8l-8 8"/></svg>'
};

// ---------- Worker side ----------

function leadingZeroBits(bytes) {
    let bits = 0;
    for (const byte of bytes) {
        if (byte === 0) { bits += 8; continue; }
        return bits + Math.clz32(byte) - 24;
    }
    return bits;
}

async function solvePuzzles({ data: { salt, bits, count } }) {
    const encoder = new TextEncoder();
    const nonces = [];

    for (let i = 0; i < count; i++) {
        let nonce = 0;

        while (true) {
            const data = encoder.encode(`${salt}:${i}:${nonce}`);
            const hash = new Uint8Array(await crypto.subtle.digest('SHA-256', data));
            if (leadingZeroBits(hash) >= bits) break;
            nonce++;
        }

        nonces.push(nonce);
        postMessage({ progress: i + 1 });
    }

    postMessage({ nonces });
}

// ---------- Page side ----------

// state is 'success' or 'error'
function showResult(state, message) {
    const statusText = document.getElementById('status-text');
    const statusIcon = document.getElementById('status-icon');

    statusIcon.className = state; // also removes the spinner class
    statusIcon.innerHTML = icons[state];

    statusText.className = state;
    statusText.textContent = message;
}

async function post(action, fields = {}) {
    const response = await fetch(`api.php?action=${action}`, {
        method: 'POST',
        body: new URLSearchParams(fields)
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message);
    return data;
}

function solve(challenge, onProgress) {
    return new Promise((resolve, reject) => {
        const worker = new Worker('challenge.js');

        worker.onmessage = ({ data }) => {
            if (data.progress) return onProgress(data.progress);
            worker.terminate();
            resolve(data.nonces);
        };
        worker.onerror = () => {
            worker.terminate();
            reject(new Error('Your browser could not run the check.'));
        };
        worker.postMessage(challenge);
    });
}

async function runChallenge() {
    const statusText = document.getElementById('status-text');

    try {
        statusText.textContent = 'Requesting cryptographic challenge...';
        const challenge = await post('get_challenge');

        statusText.textContent = 'Crunching numbers...';
        const nonces = await solve(challenge, done => {
            statusText.textContent = `Solved ${done} of ${challenge.count}...`;
        });

        statusText.textContent = 'Submitting for validation...';
        const result = await post('verify', {
            nonces: nonces.join(','),
            webdriver: navigator.webdriver ? '1' : '0'
        });

        showResult('success', result.message);
        setTimeout(() => location.replace(result.redirect), 800);
    } catch (error) {
        console.error('Challenge failed:', error);
        showResult('error', error.message || 'An error occurred during security validation.');
    }
}

// ---------- Start ----------

// Workers have no document
if (typeof document === 'undefined') {
    onmessage = solvePuzzles;
} else {
    window.onload = runChallenge;
}