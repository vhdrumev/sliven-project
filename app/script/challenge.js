(function () {
    const difficulty = window.SECURITY_CHALLENGE_DIFFICULTY || 3;
    const difficultyPrefix = '0'.repeat(difficulty);

    async function sha256(message) {
        const msgBuffer = new TextEncoder().encode(message);
        const hashBuffer = await crypto.subtle.digest('SHA-256', msgBuffer);
        const hashArray = Array.from(new Uint8Array(hashBuffer));
        return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
    }

    async function runChallenge() {
        const statusText = document.getElementById('status-text');
        const statusIcon = document.getElementById('status-icon');

        try {
            statusText.innerText = 'Requesting cryptographic challenge...';
            // Calls back to whatever page loaded this script, with ?action=get_salt appended.
            const initResponse = await fetch('?action=get_salt');
            const initData = await initResponse.json();
            const salt = initData.salt;

            statusText.innerText = 'Crunching numbers... Please wait.';

            let nonce = 0;
            let hash = '';
            const startTime = performance.now();

            while (true) {
                hash = await sha256(salt + nonce);
                if (hash.startsWith(difficultyPrefix)) break;
                nonce++;
            }

            const endTime = performance.now();
            console.log(`Solved! Nonce: ${nonce} | Time: ${(endTime - startTime).toFixed(2)}ms`);
            statusText.innerText = 'Challenge solved! Submitting for validation...';

            const verifyResponse = await fetch('?action=verify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `nonce=${nonce}&salt=${encodeURIComponent(salt)}`
            });

            const verifyData = await verifyResponse.json();
            statusIcon.style.display = 'none';

            if (verifyData.success) {
                statusText.innerHTML = '<span style="color: green; font-weight: bold;">Verified. Reloading...</span>';
                // The PHP session now holds a valid pass, so reloading re-runs
                // performSecurityChallenge() and lets the real page through.
                setTimeout(() => window.location.reload(), 500);
            } else {
                statusText.innerHTML = '<span style="color: red; font-weight: bold;">Verification failed. Retrying...</span>';
                setTimeout(runChallenge, 1000);
            }
        } catch (error) {
            console.error('Error running challenge:', error);
            statusText.innerText = 'An error occurred during security validation.';
        }
    }

    window.addEventListener('load', runChallenge);
})();