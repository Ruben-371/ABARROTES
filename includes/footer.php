</main>

<script src="<?= BASE_URL ?>app.js"></script>
<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('open');
}
// Show mobile bar on small screens
if(window.innerWidth <= 992) {
  document.getElementById('mobilebar').style.display = 'flex';
}
window.addEventListener('resize', () => {
  document.getElementById('mobilebar').style.display = window.innerWidth <= 992 ? 'flex' : 'none';
});
// Auto-dismiss flash
document.querySelectorAll('.flash').forEach(el => {
  setTimeout(() => el.style.opacity = '0', 4000);
  setTimeout(() => el.remove(), 4500);
  el.style.transition = 'opacity .5s';
});
</script>
</body>
</html>
