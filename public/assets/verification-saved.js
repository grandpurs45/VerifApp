(() => {
    const key = document.getElementById('savedSubmissionKey')?.dataset.key;
    if (!key) return;
    try {
        const drafts = [];
        for (let index = 0; index < localStorage.length; index++) {
            const name = localStorage.key(index);
            if (name?.startsWith('verifapp_draft_v2_')) drafts.push(name);
        }
        drafts.forEach(name => {
            try {
                if (JSON.parse(localStorage.getItem(name))?.submissionKey === key) localStorage.removeItem(name);
            } catch (_) {}
        });
    } catch (_) {}
})();
