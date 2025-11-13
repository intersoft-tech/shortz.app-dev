<!-- Koniec kontenera głównego flex -->
    </div>
    
    <script>
        // Skrypt do obsługi mobilnego sidebara
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebar-toggle');
        
        if (sidebar && sidebarToggle) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('hidden');
                sidebar.classList.toggle('absolute');
                sidebar.classList.toggle('z-20');
            });

            // Dodatkowo ukryj pasek boczny po kliknięciu linku na urządzeniu mobilnym
            sidebar.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth < 768) {
                        sidebar.classList.add('hidden');
                        sidebar.classList.remove('absolute');
                        sidebar.classList.remove('z-20');
                    }
                });
            });
        }

        // Skrypt do automatycznego ukrywania komunikatów
        document.addEventListener('DOMContentLoaded', () => {
            const messages = document.querySelectorAll('.flash-message');
            messages.forEach(msg => {
                setTimeout(() => {
                    msg.classList.add('opacity-0', 'scale-95');
                    msg.addEventListener('transitionend', () => msg.remove());
                }, 5000);
            });
        });
    </script>
</body>
</html>