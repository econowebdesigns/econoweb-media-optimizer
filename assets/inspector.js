(function () {
    'use strict';
    if (!window.ewmoInspector || document.getElementById('ewmo-inspector-overlay')) return;
    const base = new URL(ewmoInspector.base, location.href);
    const root = document.createElement('div');
    root.id = 'ewmo-inspector-overlay';
    root.setAttribute('aria-hidden', 'true');
    document.body.appendChild(root);
    const summary = document.createElement('aside');
    summary.id = 'ewmo-inspector-summary';
    summary.setAttribute('aria-label', 'Image delivery inspector');
    const heading = document.createElement('strong');
    heading.textContent = 'Image delivery inspector';
    const counts = document.createElement('p');
    counts.setAttribute('role', 'status');
    const list = document.createElement('ul');
    summary.append(heading, counts, list);
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = 'Hide details';
    close.addEventListener('click', function () {
        list.hidden = !list.hidden;
        close.textContent = list.hidden ? 'Show details' : 'Hide details';
        close.setAttribute('aria-expanded', String(!list.hidden));
    });
    close.setAttribute('aria-expanded', 'true');
    summary.appendChild(close);
    document.body.appendChild(summary);
    const labels = new Map();
    let scheduled = false;
    let lastSummary = '';
    function describe(img) {
        const src = img.currentSrc || '';
        if (!src || !img.complete) return {kind:'pending',title:'Waiting for image'};
        if (!img.naturalWidth) return {kind:'error',title:'Image failed to load'};
        let url;
        try { url = new URL(src, location.href); } catch (_) { return {kind:'original',title:'Other image'}; }
        const relative = url.origin === base.origin && url.pathname.startsWith(base.pathname)
            ? url.pathname.slice(base.pathname.length) : '';
        const match = /^(\d+)\/[a-f0-9]{64}\/webp\/(\d+)x(\d+)\.webp$/i.exec(relative);
        if (match) {
            const stats = ewmoInspector.stats && ewmoInspector.stats[relative];
            const savings = stats && stats.original > 0
                ? ' · '+(stats.bytes/1024).toFixed(1)+' KiB · '+(100*(1-stats.bytes/stats.original)).toFixed(1)+'% smaller vs original'
                : '';
            return {kind:'active',title:'WebP active',detail:match[2]+' × '+match[3]+' px · ID '+match[1],stats:savings};
        }
        if (img.closest('picture.ewmo-picture')) return {kind:'fallback',title:'Original fallback'};
        if (/\.(webp|avif)$/i.test(url.pathname)) return {kind:'modern',title:'Already modern'};
        return {kind:'original',title:'Original / not served by optimizer'};
    }
    function update() {
        scheduled = false;
        const images = Array.from(document.images).filter(function (img) {
            return !img.closest('#wpadminbar, #ewmo-inspector-overlay, #ewmo-inspector-summary');
        }).slice(0, 300);
        const present = new Set(images);
        for (const [img,label] of labels) {
            if (!present.has(img)) { label.remove(); labels.delete(img); }
        }
        const totals = {active:0,fallback:0,modern:0,original:0,pending:0,error:0};
        const details = [];
        for (const img of images) {
            const result = describe(img);
            totals[result.kind]++;
            const rect = img.getBoundingClientRect();
            const visible = rect.width >= 24 && rect.height >= 24 && rect.bottom > 0 && rect.right > 0 && rect.top < innerHeight && rect.left < innerWidth;
            let label = labels.get(img);
            if (!visible) { if (label) label.hidden = true; continue; }
            if (!label) {
                label = document.createElement('span');
                labels.set(img,label);
                root.appendChild(label);
            }
            label.hidden = false;
            label.className = 'ewmo-inspector-label ewmo-inspector-'+result.kind;
            label.textContent = result.title + (result.detail ? ' · '+result.detail : '');
            label.style.left = Math.max(4,Math.min(innerWidth-170,rect.left+4))+'px';
            label.style.top = Math.max(36,Math.min(innerHeight-30,rect.top+4))+'px';
            details.push((img.alt || 'Image').slice(0,100)+': '+result.title+
                (result.detail ? ' · '+result.detail : '')+(result.stats || '')+' · displayed '+Math.round(rect.width)+' × '+Math.round(rect.height)+' px');
        }
        const text = totals.active+' optimized · '+totals.fallback+' fallback · '+totals.modern+' modern · '+totals.original+' other · '+totals.pending+' pending · '+totals.error+' failed';
        const key = text+'\n'+details.join('\n');
        if (key !== lastSummary) {
            lastSummary = key;
            counts.textContent = text;
            list.replaceChildren();
            for (const detail of details.slice(0,30)) {
                const item = document.createElement('li');
                item.textContent = detail;
                list.appendChild(item);
            }
        }
    }
    function schedule() {
        if (!scheduled) { scheduled = true; requestAnimationFrame(update); }
    }
    document.addEventListener('load', schedule, true);
    document.addEventListener('error', schedule, true);
    window.addEventListener('scroll', schedule, {passive:true});
    window.addEventListener('resize', schedule, {passive:true});
    // Catch lazy-loading and carousel source changes without network requests.
    const observer = new MutationObserver(function (records) {
        if (records.some(function (record) { return !root.contains(record.target) && !summary.contains(record.target); })) schedule();
    });
    observer.observe(document.body, {subtree:true,childList:true,attributes:true,attributeFilter:['src','srcset','sizes','class','style']});
    window.addEventListener('pagehide', function () { observer.disconnect(); }, {once:true});
    schedule();
})();