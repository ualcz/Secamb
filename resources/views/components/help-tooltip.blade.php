@props(['texto'])

@once
<style>
    .secamb-help-wrap {
        position: relative;
        display: inline-block;
        width: 17px;
        height: 17px;
        line-height: 17px;
        text-align: center;
        border-radius: 50%;
        background: #e2e8f0;
        color: #334155;
        font-size: 0.72rem;
        font-weight: 700;
        cursor: help;
        margin-left: 5px;
        vertical-align: middle;
        flex-shrink: 0;
    }
    .secamb-help-wrap:hover {
        background: #cbd5e1;
    }
    .secamb-help-tooltip {
        visibility: hidden;
        opacity: 0;
        position: fixed;
        width: 240px;
        background: #0f172a;
        color: #f8fafc;
        font-size: 0.75rem;
        font-weight: 400;
        line-height: 1.4;
        text-align: left;
        white-space: normal;
        padding: 8px 10px;
        border-radius: 6px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.25);
        z-index: 9999;
        pointer-events: none;
        transition: opacity 0.12s ease;
    }
    .secamb-help-wrap:hover .secamb-help-tooltip {
        visibility: visible;
        opacity: 1;
    }
</style>
<script>
document.addEventListener('mouseover', function (e) {
    const wrap = e.target.closest('.secamb-help-wrap');
    if (!wrap) return;
    const tip = wrap.querySelector('.secamb-help-tooltip');
    if (!tip) return;

    const rect = wrap.getBoundingClientRect();
    const tipWidth = 240;
    let left = rect.left + (rect.width / 2) - (tipWidth / 2);
    left = Math.max(12, Math.min(left, window.innerWidth - tipWidth - 12));

    tip.style.left = left + 'px';
    const topAcima = rect.top - tip.offsetHeight - 8;
    tip.style.top = (topAcima > 10 ? topAcima : rect.bottom + 8) + 'px';
});
</script>
@endonce

<span class="secamb-help-wrap">?<span class="secamb-help-tooltip">{{ $texto }}</span></span>
