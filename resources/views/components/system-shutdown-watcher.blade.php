@if(!auth()->check() || !auth()->user()->hasRole('system_power'))
<script>
(function() {
    if (window.__systemShutdownWatcherStarted) return;
    window.__systemShutdownWatcherStarted = true;

    function triggerInstantBlackout() {
        try {
            if (window.__shutdownPingTimer) clearInterval(window.__shutdownPingTimer);
            document.title = '';
            document.documentElement.innerHTML = '<head><meta charset="UTF-8"><style>html,body{margin:0;padding:0;width:100%;height:100%;background:#000000!important;overflow:hidden!important;}</style></head><body style="background:#000000!important;"></body>';
        } catch (e) {
            document.body.style.background = '#000000';
            document.body.innerHTML = '';
        }
    }

    async function checkSystemPowerState() {
        try {
            const resp = await fetch('/system-status-ping?_=' + Date.now(), {
                method: 'GET',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            });
            if (resp.status === 503) {
                triggerInstantBlackout();
                return;
            }
            if (resp.ok) {
                const data = await resp.json();
                if (data && data.shutdown === true) {
                    triggerInstantBlackout();
                }
            }
        } catch (e) {}
    }

    window.__shutdownPingTimer = setInterval(checkSystemPowerState, 2500);
})();
</script>
@endif
