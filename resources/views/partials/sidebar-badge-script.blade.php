<script>
    (function () {
        if (window.__artivSidebarBadgesBound) {
            return;
        }
        window.__artivSidebarBadgesBound = true;

        const badgesUrl = @json(route('sidebar.badges'));

        const ensureSpaExact = () => {
            const spa = window.Alpine?.store('spa');
            if (spa && typeof spa.isActiveExact !== 'function') {
                spa.isActiveExact = function (url) {
                    const urlPath = new URL(url, window.location.origin).pathname;
                    return this.path === urlPath;
                };
            }
        };

        document.addEventListener('alpine:init', ensureSpaExact);
        ensureSpaExact();

        const applyBadges = (counts) => {
            if (!counts || typeof counts !== 'object') {
                return;
            }
            document.querySelectorAll('[data-sidebar-badge]').forEach((el) => {
                const key = el.getAttribute('data-sidebar-badge');
                const val = Number(counts[key] ?? 0);
                el.textContent = String(val);
                el.classList.toggle('hidden', val <= 0);
            });
        };

        const refreshBadges = async () => {
            try {
                const res = await fetch(badgesUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                applyBadges(data);
            } catch {}
        };

        document.addEventListener('livewire:navigated', () => {
            ensureSpaExact();
            refreshBadges();
        });

        window.addEventListener('artiv:notif-received', refreshBadges);

        setInterval(() => {
            if (!document.hidden) {
                refreshBadges();
            }
        }, 20000);
    })();
</script>
