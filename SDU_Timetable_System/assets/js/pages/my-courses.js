/* My Courses: open/close the read-only "Submitted Requirements" modals. */
(function(){
 let activeModal=null;
 function openModal(modal){if(!modal)return;activeModal=modal;modal.classList.add('open');document.body.style.overflow='hidden';const close=modal.querySelector('.req-close');if(close)close.focus();}
 function closeModal(modal){if(!modal)return;modal.classList.remove('open');activeModal=null;document.body.style.overflow='';}
 document.querySelectorAll('.see-requirements').forEach(button=>button.addEventListener('click',()=>openModal(document.getElementById(button.dataset.modal))));
 document.querySelectorAll('.req-backdrop').forEach(modal=>{
   modal.querySelectorAll('.req-close,.req-close-action').forEach(button=>button.addEventListener('click',()=>closeModal(modal)));
   modal.addEventListener('click',event=>{if(event.target===modal)closeModal(modal);});
 });
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&activeModal)closeModal(activeModal);});
})();
