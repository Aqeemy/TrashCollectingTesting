// Polls the server for the most recent unregistered card tap
// and fills the UID field automatically when detected.
(function () {
  const ring = document.getElementById('scanRing');
  const uidLabel = document.getElementById('scanUid');
  const uidInput = document.getElementById('uidInput');
  if (!ring || !uidInput) return;
  let lastUid = null;

  async function poll() {
    try {
      const res = await fetch('api/get_pending.php', { cache: 'no-store' });
      const data = await res.json();

      if (data.uid && data.uid !== lastUid) {
        lastUid = data.uid;
        uidInput.value = data.uid;
        uidLabel.textContent = data.uid;
        ring.textContent = 'Card detected!';
        ring.classList.add('detected');
        setTimeout(() => ring.classList.remove('detected'), 2000);
      } else if (!data.uid && !uidInput.value) {
        ring.textContent = 'Waiting for card tap…';
      }
    } catch (e) {
      // silent fail, try again next tick
    }
  }

  setInterval(poll, 1500);
  poll();
})();
