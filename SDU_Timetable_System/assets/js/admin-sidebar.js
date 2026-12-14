/* Shared admin logout confirmation: intercepts every link to logout.php. */
(function(){
  const modal = document.getElementById('adminLogoutModal');
  const cancel = document.getElementById('adminLogoutCancel');
  if (!modal || !cancel) return;
  function openModal(){ modal.classList.add('open'); modal.setAttribute('aria-hidden','false'); cancel.focus(); }
  function closeModal(){ modal.classList.remove('open'); modal.setAttribute('aria-hidden','true'); }
  document.addEventListener('click', function(event){
    const link = event.target.closest('a[href]');
    if (!link || link.id === 'adminLogoutProceed') return;
    const target = (link.getAttribute('href') || '').split('?')[0].split('#')[0];
    if (target === 'logout.php' || target.endsWith('/logout.php')) { event.preventDefault(); openModal(); }
  });
  cancel.addEventListener('click', closeModal);
  modal.addEventListener('click', function(event){ if(event.target === modal) closeModal(); });
  document.addEventListener('keydown', function(event){ if(event.key === 'Escape' && modal.classList.contains('open')) closeModal(); });
})();
