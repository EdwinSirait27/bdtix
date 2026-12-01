@auth
    {{-- Session habis saat AJAX (401) atau token CSRF kedaluwarsa (419): muat ulang agar diarahkan ke login --}}
    <script>
        (function() {
            const jq = window.jQuery;
            const KEY = 'bdtix-session-reload';

            function handle(status, url) {
                if (status !== 401 && status !== 419) return;
                if (new URL(url, location.href).origin !== location.origin) return;

                // Cegah reload berulang bila masalahnya bukan session
                if (Date.now() - Number(sessionStorage.getItem(KEY) || 0) < 10000) return;
                sessionStorage.setItem(KEY, Date.now());

                // Tanpa ini DataTables menampilkan alert() sebelum halaman dimuat ulang
                if (jq?.fn?.dataTable) jq.fn.dataTable.ext.errMode = 'none';
                location.reload();
            }

            const open = XMLHttpRequest.prototype.open;
            XMLHttpRequest.prototype.open = function(method, url) {
                this.addEventListener('readystatechange', () => {
                    if (this.readyState === 4) handle(this.status, url);
                });
                return open.apply(this, arguments);
            };

            const originalFetch = window.fetch;
            window.fetch = async function(input) {
                const response = await originalFetch.apply(this, arguments);
                handle(response.status, input?.url ?? input);
                return response;
            };
        })();
    </script>
@endauth
