<script>
(function () {
    try {
        if (localStorage.getItem('dashboard-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    } catch (e) {}
})();
</script>
