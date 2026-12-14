/* Add Courses: "Add All Courses" modal (upcoming-semester picker) and the semester code preview. */
const bulkModal = document.getElementById('bulkSemesterModal');
function openBulkModal(){bulkModal.classList.add('open');document.body.style.overflow='hidden';updateBulkPreview();}
function closeBulkModal(){bulkModal.classList.remove('open');document.body.style.overflow='';}
const bulkTerm=document.getElementById('bulkTerm'), bulkYear=document.getElementById('bulkYear'), bulkPreview=document.getElementById('bulkSemesterPreview');
function updateBulkPreview(){const now=new Date();const cur=(now.getMonth()+1>=8?'Autumn-F':'Winter-E')+String(now.getFullYear()).slice(-2);const ord=x=>{const m=x.match(/^(Autumn-F|Winter-E)(\d{2})$/);return m?Number(m[2])*2+(m[1]==='Winter-E'?0:1):-1};[...bulkYear.options].forEach(o=>{const yy=Number(o.value),winter='Winter-E'+o.value,autumn='Autumn-F'+o.value;o.disabled=ord(winter)<=ord(cur)&&ord(autumn)<=ord(cur);});[...bulkTerm.options].forEach(o=>{const code=(o.value==='Winter'?'Winter-E':'Autumn-F')+bulkYear.value;o.disabled=ord(code)<=ord(cur);});if(bulkTerm.selectedOptions[0]?.disabled){const available=[...bulkTerm.options].find(o=>!o.disabled);if(available)bulkTerm.value=available.value;}const code=(bulkTerm.value==='Winter'?'Winter-E':'Autumn-F')+bulkYear.value;bulkPreview.textContent=code;const invalid=ord(code)<=ord(cur);document.getElementById('bulkSubmit').disabled=invalid;document.getElementById('bulkSubmit').title=invalid?'Select a future semester':'Create the semester offering';}
bulkTerm.addEventListener('change',updateBulkPreview);bulkYear.addEventListener('change',updateBulkPreview);
const bulkChecks=[...document.querySelectorAll('#bulkCourseList input[type=checkbox]')], bulkAll=document.getElementById('bulkSelectAll');
function updateBulkCount(){const n=bulkChecks.filter(c=>c.checked).length;document.getElementById('bulkSelectedCount').textContent=n;bulkAll.checked=n===bulkChecks.length;bulkAll.indeterminate=n>0&&n<bulkChecks.length;}
bulkAll.addEventListener('change',()=>{bulkChecks.forEach(c=>c.checked=bulkAll.checked);updateBulkCount();});bulkChecks.forEach(c=>c.addEventListener('change',updateBulkCount));
document.getElementById('bulkSemesterForm').addEventListener('submit',event=>{const missing=bulkChecks.filter(c=>c.checked&&!document.getElementById('bulk-capacity-'+c.value).value);if(missing.length){event.preventDefault();alert('Please enter a student capacity for each selected course.');document.getElementById('bulk-capacity-'+missing[0].value).focus();}});
bulkModal.addEventListener('click',e=>{if(e.target===bulkModal)closeBulkModal();});updateBulkPreview();

const termSelect = document.getElementById('term');
const yearSelect = document.getElementById('year');
const semesterPreview = document.getElementById('semesterPreview');
function updateSemesterPreview() {
    const term = termSelect.value === 'Winter' ? 'Winter-E' : 'Autumn-F';
    semesterPreview.textContent = term + yearSelect.value;
}
termSelect.addEventListener('change', updateSemesterPreview);
yearSelect.addEventListener('change', updateSemesterPreview);
updateSemesterPreview();
