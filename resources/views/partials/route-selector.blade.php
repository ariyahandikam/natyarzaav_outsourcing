@php
    $fieldName = $name ?? 'route_preference';
    $rawValue = trim((string) ($value ?? ''));
    $uid = $id ?? ('kbRoute_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $fieldName));

    $presets = ['FD1', 'FD2'];
    $parts = $rawValue !== '' ? array_values(array_filter(array_map('trim', explode(',', $rawValue)))) : [];
    $checkedPresets = [];
    $customParts = [];
    foreach ($parts as $p) {
        $upper = strtoupper($p);
        if (in_array($upper, $presets, true)) {
            $checkedPresets[] = $upper;
        } else {
            $customParts[] = $p;
        }
    }
    $customValue = implode(', ', $customParts);
    $hasCustom = $customValue !== '';
@endphp

@once
@push('styles')
<style>
    .kb-route-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.38rem 0.78rem;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #ffffff;
        color: #334155;
        font-size: 0.82rem;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
    }
    .kb-route-chip:hover {
        border-color: var(--kb-primary, #134e4a);
        background: #f8fafc;
    }
    .kb-route-chip input[type="checkbox"] {
        accent-color: var(--kb-primary, #134e4a);
        width: 15px;
        height: 15px;
        margin: 0;
        cursor: pointer;
    }
    .kb-route-chip.is-checked {
        border-color: var(--kb-primary, #134e4a);
        background: #e6f4f1;
        color: #0f3d3a;
        font-weight: 600;
    }
</style>
@endpush
@endonce

<div class="kb-route-selector" data-route-selector="{{ $uid }}">
    <input type="hidden" name="{{ $fieldName }}" id="{{ $uid }}_hidden" value="{{ $rawValue }}">

    <div class="d-flex flex-wrap gap-2">
        @foreach($presets as $preset)
            @php $isChecked = in_array($preset, $checkedPresets, true); @endphp
            <label class="kb-route-chip {{ $isChecked ? 'is-checked' : '' }}">
                <input
                    type="checkbox"
                    class="kb-route-preset-cb"
                    value="{{ $preset }}"
                    @checked($isChecked)
                >
                <span>{{ $preset }}</span>
            </label>
        @endforeach

        <label class="kb-route-chip {{ $hasCustom ? 'is-checked' : '' }}">
            <input
                type="checkbox"
                class="kb-route-other-cb"
                @checked($hasCustom)
            >
            <span>Lainnya</span>
        </label>
    </div>

    <div class="mt-2 kb-route-other-wrap {{ $hasCustom ? '' : 'd-none' }}">
        <input
            type="text"
            class="form-control form-control-sm kb-route-other-input"
            maxlength="120"
            value="{{ $customValue }}"
            placeholder="Ketik trayek lainnya (contoh: FD3, Cicaheum - Ciroyom, dll.)"
        >
    </div>
</div>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-route-selector]').forEach((wrap) => {
        if (wrap.dataset.kbBoundRoute) return;
        wrap.dataset.kbBoundRoute = '1';
        const hidden = wrap.querySelector('input[type="hidden"]');
        const presetCbs = Array.from(wrap.querySelectorAll('.kb-route-preset-cb'));
        const otherCb = wrap.querySelector('.kb-route-other-cb');
        const otherWrap = wrap.querySelector('.kb-route-other-wrap');
        const otherInput = wrap.querySelector('.kb-route-other-input');

        const sync = () => {
            const values = [];
            presetCbs.forEach((cb) => {
                cb.closest('.kb-route-chip')?.classList.toggle('is-checked', cb.checked);
                if (cb.checked) values.push(cb.value);
            });

            if (otherCb) {
                otherCb.closest('.kb-route-chip')?.classList.toggle('is-checked', otherCb.checked);
                otherWrap?.classList.toggle('d-none', !otherCb.checked);
                if (otherCb.checked) {
                    const custom = (otherInput?.value || '').trim();
                    if (custom) values.push(custom);
                }
            }

            if (hidden) hidden.value = values.join(', ');
        };

        presetCbs.forEach((cb) => cb.addEventListener('change', sync));
        otherCb?.addEventListener('change', () => {
            sync();
            if (otherCb.checked) {
                setTimeout(() => otherInput?.focus(), 20);
            }
        });
        otherInput?.addEventListener('input', sync);
        sync();
    });
});
</script>
@endpush
@endonce
