<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js')
            .catch((error) => console.error('Registrasi service worker Nextask gagal.', error));
    }
</script>
