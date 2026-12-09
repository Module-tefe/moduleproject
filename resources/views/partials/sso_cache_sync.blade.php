@php
    $ssoSyncPayload = $ssoPayload ?? null;
    $ssoForceClear = session('sso_clear_cache', false);
@endphp
<script>
(function () {
    const STORAGE_KEY = 'majastic_sso_hint';

    @if($ssoForceClear)
    try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
    @elseif(is_array($ssoSyncPayload) && !empty($ssoSyncPayload['email']))
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({
            authenticated: true,
            name: @json($ssoSyncPayload['name'] ?? ''),
            email: @json($ssoSyncPayload['email'] ?? ''),
            tier: @json($ssoSyncPayload['tier_label'] ?? ''),
            project_name: @json($ssoSyncPayload['project_name'] ?? null),
            updated_at: Date.now()
        }));
    } catch (e) {}
    @endif

    window.MajasticSSOCache = {
        getHint: function () {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (e) {
                return null;
            }
        },
        clearHint: function () {
            try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
        },
        probeActiveSession: async function (mode, redirectOverride, onDetected, onClear) {
            const hint = this.getHint();
            if (hint && hint.email && typeof onDetected === 'function') {
                onDetected(hint, true);
            }

            try {
                const res = await fetch(@json(route('auth.sso-status')), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!res.ok) return;
                const data = await res.json();

                if (data && data.authenticated) {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify({
                        authenticated: true,
                        name: data.name || '',
                        email: data.email || '',
                        tier: data.tier || '',
                        project_name: data.project_name || null,
                        updated_at: Date.now()
                    }));

                    if (typeof onDetected === 'function') {
                        onDetected(data, false);
                    }

                    const destination = redirectOverride || (mode === 'sentry' ? data.sentry_url : data.belajar_url);
                    if (destination) {
                        setTimeout(function () {
                            window.location.replace(destination);
                        }, 450);
                    }
                } else {
                    this.clearHint();
                    if (typeof onClear === 'function') {
                        onClear();
                    }
                }
            } catch (e) {
                if (typeof onClear === 'function') {
                    onClear();
                }
            }
        }
    };
})();
</script>
