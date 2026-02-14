// ── PWA Install ──────────────────────────────────────────────────────────────
let deferredInstallPrompt = null;
const installBanner = document.getElementById('install-banner');

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    installBanner.classList.add('visible');
});

installBanner.addEventListener('click', async () => {
    if (!deferredInstallPrompt) return;
    deferredInstallPrompt.prompt();
    const { outcome } = await deferredInstallPrompt.userChoice;
    if (outcome === 'accepted') installBanner.classList.remove('visible');
    deferredInstallPrompt = null;
});

window.addEventListener('appinstalled', () => {
    installBanner.classList.remove('visible');
});

// ── Register Service Worker ──────────────────────────────────────────────────
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('sw.js').catch(() => {});
    });
}

// ── Elements ──────────────────────────────────────────────────────────────────
const urlInput = document.getElementById('url-input');
const btnClean = document.getElementById('btn-clean');
const progressBar = document.getElementById('progress-bar');
const progressFill = document.getElementById('progress-fill');
const errorCard = document.getElementById('error-card');
const errorMsg = document.getElementById('error-msg');
const resultCard = document.getElementById('result-card');
const urlOriginal = document.getElementById('url-original');
const urlClean = document.getElementById('url-clean');
const btnCopy = document.getElementById('btn-copy');
const resultTitle = document.getElementById('result-title');
const resultBadge = document.getElementById('result-badge');
const paramSection = document.getElementById('params-section');
const paramToggle = document.getElementById('params-toggle');
const paramCountLbl = document.getElementById('params-count-label');
const paramList = document.getElementById('params-list');
const navWhyBtn = document.getElementById('nav-why-btn');
const whyPage = document.getElementById('why-page');
const whyBackBtn = document.getElementById('why-back-btn');
const whyGotItBtn = document.getElementById('why-got-it-btn');

// ── Why Page ─────────────────────────────────────────────────────────────────
function openWhy() {
    whyPage.classList.add('open');
    document.body.style.overflow = 'hidden';
    whyPage.scrollTop = 0;
    whyBackBtn.focus();
}

function closeWhy() {
    whyPage.classList.remove('open');
    document.body.style.overflow = '';
    navWhyBtn.focus();
}

navWhyBtn.addEventListener('click', (e) => {
    e.preventDefault();
    openWhy();
});
whyBackBtn.addEventListener('click', closeWhy);
whyGotItBtn.addEventListener('click', closeWhy);

whyPage.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeWhy();
});

// ── Progress Animation ────────────────────────────────────────────────────────
function startProgress() {
    progressBar.classList.add('active');
    progressFill.style.width = '0%';
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            progressFill.style.width = '75%';
        });
    });
}

function finishProgress(success = true) {
    progressFill.style.width = '100%';
    progressFill.style.background = success ?
        'var(--success)' :
        'var(--danger)';
    setTimeout(() => {
        progressBar.classList.remove('active');
        progressFill.style.width = '0%';
        progressFill.style.background = 'var(--primary)';
    }, 500);
}

// ── Clean URL ─────────────────────────────────────────────────────────────────
async function cleanUrl() {
    const raw = urlInput.value.trim();
    if (!raw) {
        urlInput.focus();
        urlInput.style.outline = '2px solid var(--danger)';
        setTimeout(() => {
            urlInput.style.outline = '';
        }, 1200);
        return;
    }

    // Set loading state
    btnClean.classList.add('loading');
    btnClean.disabled = true;
    errorCard.classList.add('hidden');
    resultCard.classList.remove('visible');
    startProgress();

    try {
        const formData = new FormData();
        formData.append('url', raw);

        const res = await fetch('', {
            method: 'POST',
            body: formData,
        });

        if (!res.ok) throw new Error(`Server error: ${res.status}`);

        const data = await res.json();
        finishProgress(true);

        if (data.error) {
            showError(data.error);
        } else {
            showResult(data);
        }
    } catch (err) {
        finishProgress(false);
        showError(err.message || 'Could not connect to server. Please try again.');
    } finally {
        btnClean.classList.remove('loading');
        btnClean.disabled = false;
    }
}

function showError(msg) {
    errorMsg.textContent = msg;
    errorCard.classList.remove('hidden');
    resultCard.classList.remove('visible');
}

function showResult(data) {
    errorCard.classList.add('hidden');

    urlOriginal.textContent = data.original;
    urlClean.textContent = data.clean;
    urlClean.setAttribute('aria-label', 'Cleaned URL: ' + data.clean);

    const count = data.count || 0;
    const trackersCount = data.trackersCount || 0;

    if (count === 0) {
        resultTitle.textContent = 'Already clean';
        resultBadge.textContent = 'No parameters';
        resultBadge.className = 'badge badge-info';
        paramSection.style.display = 'none';
    } else {
        resultTitle.textContent = 'Link cleaned';
        
        // Show security warning if trackers were found
        if (trackersCount > 0) {
            resultBadge.textContent = `⚠️ ${trackersCount} tracker${trackersCount !== 1 ? 's' : ''} detected`;
            resultBadge.className = 'badge badge-warn';
        } else {
            resultBadge.textContent = `${count} removed`;
            resultBadge.className = 'badge badge-success';
        }
        
        paramSection.style.display = 'block';

        // Show trackers if found, otherwise show all removed params
        const displayParams = trackersCount > 0 ? (data.trackers || {}) : (data.removed || {});
        const displayCount = trackersCount > 0 ? trackersCount : count;
        
        if (trackersCount > 0) {
            paramCountLbl.innerHTML = `<i class="fa-solid fa-shield-exclamation" style="margin-right:4px;"></i>${displayCount} tracking parameter${displayCount !== 1 ? 's' : ''} detected`;
        } else {
            paramCountLbl.textContent = `${count} parameter${count !== 1 ? 's' : ''} removed`;
        }

        paramList.innerHTML = '';
        Object.entries(displayParams).forEach(([key]) => {
            const tag = document.createElement('div');
            tag.className = trackersCount > 0 ? 'param-tag tracker-tag' : 'param-tag';
            tag.innerHTML = `<i class="fa-solid fa-${trackersCount > 0 ? 'triangle-exclamation' : 'xmark'}"></i>${escHtml(key)}`;
            paramList.appendChild(tag);
        });

        // Auto-open params if trackers found or few params
        if (trackersCount > 0 || count <= 6) {
            paramSection.classList.add('open');
            paramToggle.setAttribute('aria-expanded', 'true');
        } else {
            paramSection.classList.remove('open');
            paramToggle.setAttribute('aria-expanded', 'false');
        }
    }

    resultCard.classList.add('visible');
    resultCard.scrollIntoView({
        behavior: 'smooth',
        block: 'nearest'
    });
    btnCopy.focus();
}

// ── Copy Button ───────────────────────────────────────────────────────────────
btnCopy.addEventListener('click', async () => {
    const text = urlClean.textContent;
    if (!text) return;

    try {
        await navigator.clipboard.writeText(text);
        btnCopy.classList.add('copied');
        btnCopy.innerHTML = '<i class="fa-solid fa-check"></i><span>Done!</span>';
        btnCopy.setAttribute('aria-label', 'Copied! Cleaned link is in your clipboard');

        setTimeout(() => {
            btnCopy.classList.remove('copied');
            btnCopy.innerHTML = '<i class="fa-regular fa-copy"></i><span>Copy</span>';
            btnCopy.setAttribute('aria-label', 'Copy cleaned link');
        }, 2200);
    } catch {
        // Fallback for older browsers
        const range = document.createRange();
        range.selectNode(urlClean);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
        document.execCommand('copy');
        window.getSelection().removeAllRanges();
        btnCopy.classList.add('copied');
        btnCopy.innerHTML = '<i class="fa-solid fa-check"></i><span>Done!</span>';
        setTimeout(() => {
            btnCopy.classList.remove('copied');
            btnCopy.innerHTML = '<i class="fa-regular fa-copy"></i><span>Copy</span>';
        }, 2200);
    }
});

// ── Params Toggle ─────────────────────────────────────────────────────────────
paramToggle.addEventListener('click', () => {
    const open = paramSection.classList.toggle('open');
    paramToggle.setAttribute('aria-expanded', String(open));
});

paramToggle.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        paramToggle.click();
    }
});

// ── Input Events ──────────────────────────────────────────────────────────────
btnClean.addEventListener('click', cleanUrl);

urlInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') cleanUrl();
});

// Auto-detect paste
urlInput.addEventListener('paste', () => {
    setTimeout(() => {
        if (urlInput.value.trim()) cleanUrl();
    }, 50);
});

// ── Helpers ───────────────────────────────────────────────────────────────────
function escHtml(str) {
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
