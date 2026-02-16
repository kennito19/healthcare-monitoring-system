/**
 * Shared App JavaScript
 * Common utilities
 */

// Clock
function updateClock() {
    const el = document.getElementById('currentTime');
    if (el) {
        el.textContent = new Date().toLocaleString('en-US', {
            weekday: 'short',
            hour: 'numeric',
            minute: '2-digit',
            second: '2-digit'
        });
    }
}
setInterval(updateClock, 1000);
updateClock();
