@if(!auth()->check() || !auth()->user()->hasRole('system_power'))
<script>
(function() {
    if (window.__systemShutdownWatcherStarted) return;
    window.__systemShutdownWatcherStarted = true;

    function triggerInstantBlackout() {
        try {
            const highestId = window.setInterval(() => {}, 99999);
            for (let i = 1; i <= highestId; i++) {
                window.clearInterval(i);
                window.clearTimeout(i);
            }
            document.title = '';
            document.documentElement.innerHTML = '<head><meta charset="UTF-8"><style>html,body{margin:0;padding:0;width:100%;height:100%;background:#000000!important;overflow:hidden!important;}</style></head><body style="background:#000000!important;"></body>';
        } catch (e) {
            document.body.style.background = '#000000';
            document.body.innerHTML = '';
        }
    }

    async function checkSystemPowerState() {
        try {
            const url = '{{ url("/system-status-ping") }}?_=' + Date.now();
            const resp = await fetch(url, {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' }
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

    checkSystemPowerState();
    window.__shutdownPingTimer = setInterval(checkSystemPowerState, 2000);
})();
</script>
@endif
