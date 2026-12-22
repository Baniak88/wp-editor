(() => {
    'use strict';
    if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion:reduce)').matches) return;
    // Split a band into the pieces that appear one after another: cards, table rows, questions, text.
    const pieces = parent => [...parent.children].flatMap(node => {
        if (node.matches('.wp-block-columns,.wp-block-group__inner-container')) return pieces(node);
        if (node.matches('.wp-block-column')) return node.matches('.has-background') ? [node] : pieces(node);
        if (node.matches('.wp-block-group') && node.querySelector(':scope>.wp-block-group,:scope>details') && !node.matches('.is-layout-flex.is-nowrap')) return pieces(node);
        return [node];
    });
    const seen = new IntersectionObserver(entries => {
        let step = 0;
        entries.filter(entry => entry.isIntersecting).forEach(({target}) => {
            seen.unobserve(target);
            target.style.setProperty('--wwm-delay', Math.min(step++, 6) * .09 + 's');
            target.classList.replace('wwm-fx-wait', 'wwm-fx-in');
            // Leave no animation behind, so hover movement works afterwards.
            target.addEventListener('animationend', event => { if (event.target === target) target.classList.remove('wwm-fx-in'); });
        });
    }, {rootMargin: '0px 0px -8% 0px'});
    document.querySelectorAll('.wwm-fx:not(:first-child)').forEach(band => pieces(band).forEach(node => {
        if (node.getBoundingClientRect().top < innerHeight) return;
        node.classList.add('wwm-fx-wait');
        seen.observe(node);
    }));
    if (matchMedia('(hover:hover)').matches) document.querySelectorAll('.wwm-fx-tilt').forEach(box => {
        const turn = (x, y) => { box.style.setProperty('--wwm-x', x + 'deg'); box.style.setProperty('--wwm-y', y + 'deg'); };
        box.addEventListener('pointermove', event => {
            const area = box.getBoundingClientRect();
            turn((.5 - (event.clientY - area.top) / area.height) * 12, ((event.clientX - area.left) / area.width - .5) * 16);
        });
        box.addEventListener('pointerleave', () => turn(0, 0));
    });
})();
