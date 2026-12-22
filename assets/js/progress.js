document.querySelectorAll('[data-rp-percent]').forEach((element) => {
    const percent = Number(element.dataset.rpPercent);

    if (Number.isFinite(percent)) {
        element.style.setProperty('--rp-percent', `${Math.min(100, Math.max(0, percent))}%`);
    }
});
