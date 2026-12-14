/* Lecturers List: lecturer course modal (grid/list per term), delete confirmation and Add Lecturer modal. */
const lecturerCourseDetails = JSON.parse(document.getElementById('lecturerCourseDetailsData').textContent || '{}');
(function(){
 const modal=document.getElementById('lecturerCoursesModal');
 const closeBtn=document.getElementById('closeLecturerCourses');
 const termSelect=document.getElementById('lecturerTermSelect');
 const tbody=document.getElementById('lecturerCourseRows');
 const title=document.getElementById('lecturerCoursesTitle');
 const subtitle=document.getElementById('lecturerCoursesSubtitle');
 function safeText(value){return String(value==null?'':value);}
 const gridBody=document.getElementById('lecturerGridRows');
 const gridPanel=document.getElementById('gridViewPanel');
 const listPanel=document.getElementById('listViewPanel');
 const gridButton=document.getElementById('gridViewButton');
 const listButton=document.getElementById('listViewButton');
 function setView(view){
   gridPanel.classList.toggle('active',view==='grid');
   listPanel.classList.toggle('active',view==='list');
   gridButton.classList.toggle('active',view==='grid');
   listButton.classList.toggle('active',view==='list');
   gridButton.setAttribute('aria-pressed',view==='grid'?'true':'false');
   listButton.setAttribute('aria-pressed',view==='list'?'true':'false');
 }
 gridButton.addEventListener('click',function(){setView('grid');});
 listButton.addEventListener('click',function(){setView('list');});
 const days=['Monday','Tuesday','Wednesday','Thursday','Friday'];
 const hours=[['08:00','09:00'],['09:00','10:00'],['10:00','11:00'],['11:00','12:00'],['12:00','13:00'],['13:00','14:00'],['14:00','15:00'],['15:00','16:00']];
 const colours=['#d9f0b4','#cfe8f7','#f8dfb8','#e7d8f5','#f6d5dc','#ccece6','#f2e7ad','#d9e0fa'];
 function parseSchedule(value){
   const match=safeText(value).match(/^(Monday|Tuesday|Wednesday|Thursday|Friday)\s*[·-]\s*(\d{2}:\d{2})\s*[–-]\s*(\d{2}:\d{2})$/i);
   if(!match)return null;
   return {day:match[1].charAt(0).toUpperCase()+match[1].slice(1).toLowerCase(),start:match[2],end:match[3]};
 }
 function renderGrid(courses){
   gridBody.innerHTML='';
   const byDay={},occupied={},colourMap={};days.forEach(function(day){byDay[day]={};occupied[day]=[];});
   let colourIndex=0;
   courses.forEach(function(course){
     const code=safeText(course.course_code);
     if(!colourMap[code]){colourMap[code]=colours[colourIndex%colours.length];colourIndex++;}
     (course.schedules||[]).forEach(function(item){
       const parsed=parseSchedule(item.schedule);if(!parsed)return;
       const start=hours.findIndex(function(hour){return hour[0]===parsed.start;});
       const end=hours.findIndex(function(hour){return hour[1]===parsed.end;});
       if(start<0||end<=start)return;
       (byDay[parsed.day][start]||(byDay[parsed.day][start]=[])).push({course:course,room:item.room_number||item.classroom,building:item.building_name||'',start:parsed.start,end:parsed.end,span:end-start,colour:colourMap[code]});
     });
   });
   hours.forEach(function(hour,index){
     const tr=document.createElement('tr'),time=document.createElement('td');
     time.className='grid-time';time.textContent=hour[0]+' – '+hour[1];tr.appendChild(time);
     days.forEach(function(day){
       if(occupied[day][index])return;
       const sessions=byDay[day][index]||[];
       if(!sessions.length){const td=document.createElement('td');td.className='grid-empty';td.innerHTML='&nbsp;';tr.appendChild(td);return;}
       const session=sessions[0],td=document.createElement('td');td.className='grid-session';td.rowSpan=session.span;td.style.background=session.colour;
       const content=document.createElement('div');content.className='grid-session-content';
       const code=document.createElement('div');code.className='grid-course-code';code.textContent=safeText(session.course.course_code);
       const name=document.createElement('div');name.className='grid-course-name';name.textContent=safeText(session.course.course_name);
       const room=document.createElement('div');room.className='grid-course-room';room.textContent='Classroom: '+safeText(session.room||'Not allocated')+' | Building: '+safeText(session.building||'Not specified');
       const timeLabel=document.createElement('span');timeLabel.className='grid-course-time';timeLabel.textContent=session.start+' – '+session.end;
       content.appendChild(code);content.appendChild(name);content.appendChild(room);content.appendChild(timeLabel);td.appendChild(content);tr.appendChild(td);
       for(let n=0;n<session.span;n++)occupied[day][index+n]=true;
     });
     gridBody.appendChild(tr);
   });
 }
 function renderTerm(lecturerId){
   const groups=lecturerCourseDetails[lecturerId]||{},term=termSelect.value,courses=groups[term]||[];
   tbody.innerHTML='';
   if(!courses.length){
     const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=4;td.className='course-details-empty';td.textContent='No courses assigned for this term.';
     tr.appendChild(td);tbody.appendChild(tr);renderGrid([]);return;
   }
   courses.forEach(function(course){
     const tr=document.createElement('tr'),code=document.createElement('td'),name=document.createElement('td'),schedule=document.createElement('td'),classroom=document.createElement('td');
     code.textContent=safeText(course.course_code);name.textContent=safeText(course.course_name);
     const allocations=course.schedules||[];
     if(!allocations.length){schedule.textContent='Not scheduled';classroom.textContent='Not allocated';}
     else allocations.forEach(function(item){
       const sl=document.createElement('div');sl.className='schedule-line';sl.textContent=safeText(item.schedule);schedule.appendChild(sl);
       const cl=document.createElement('div');cl.className='schedule-line';cl.textContent=safeText(item.classroom);classroom.appendChild(cl);
     });
     tr.appendChild(code);tr.appendChild(name);tr.appendChild(schedule);tr.appendChild(classroom);tbody.appendChild(tr);
   });
   renderGrid(courses);
 }
function openLecturer(button){
   const id=button.dataset.lecturerId;
   const name=button.dataset.lecturerName||'Lecturer';
   const groups=lecturerCourseDetails[id]||{};
   const terms=Object.keys(groups).sort(function(a,b){return a.localeCompare(b,undefined,{numeric:true});});
   title.textContent=name+' — Assigned Courses';
   subtitle.textContent='Courses assigned to this lecturer, grouped by term.';
   termSelect.innerHTML='';
   if(!terms.length){
     const option=document.createElement('option');option.value='';option.textContent='No assigned terms';termSelect.appendChild(option);
   }else{
     terms.forEach(function(term){const option=document.createElement('option');option.value=term;option.textContent=term;termSelect.appendChild(option);});
   }
   termSelect.onchange=function(){renderTerm(id);};
   renderTerm(id);
   modal.classList.add('open');modal.setAttribute('aria-hidden','false');
 }
 document.querySelectorAll('.lecturer-card-button').forEach(function(button){button.addEventListener('click',function(){openLecturer(button);});});
 function closeModal(){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');}
 closeBtn.addEventListener('click',closeModal);
 modal.addEventListener('click',function(e){if(e.target===modal)closeModal();});

 const deleteBackdrop=document.getElementById('confirmDeleteLecturerModal');
 const deleteOpen=document.getElementById('openDeleteLecturer');
 const deleteCancel=document.getElementById('cancelDeleteLecturer');
 const deleteIdField=document.getElementById('deleteLecturerId');
 const deleteText=document.getElementById('confirmDeleteLecturerText');
 let activeLecturerId='';
 let activeLecturerName='';
 // Store selected lecturer when opening the course popup.
 const originalOpenLecturer=openLecturer;
 openLecturer=function(button){
   activeLecturerId=button.dataset.lecturerId;
   activeLecturerName=button.dataset.lecturerName||'Lecturer';
   originalOpenLecturer(button);
 };
 deleteOpen.addEventListener('click',function(){
   if(!activeLecturerId)return;
   deleteIdField.value=activeLecturerId;
   deleteText.textContent='Are you sure you want to permanently delete '+activeLecturerName+'? The lecturer account, course assignments, classroom requests, requirements, and related lecturer-owned records will be removed. This action cannot be undone.';
   deleteBackdrop.classList.add('open');deleteBackdrop.setAttribute('aria-hidden','false');
 });
 function closeDeleteConfirm(){deleteBackdrop.classList.remove('open');deleteBackdrop.setAttribute('aria-hidden','true');}
 deleteCancel.addEventListener('click',closeDeleteConfirm);
 deleteBackdrop.addEventListener('click',function(e){if(e.target===deleteBackdrop)closeDeleteConfirm();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeModal();closeDeleteConfirm();}});
})();

(function(){
 const modal=document.getElementById('addLecturerModal');
 const openBtn=document.getElementById('openAddLecturer');
 const closeBtns=[document.getElementById('closeAddLecturer'),document.getElementById('closeAddLecturerX')];
 function openModal(){modal.classList.add('open');modal.setAttribute('aria-hidden','false');}
 function closeModal(){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');}
 openBtn.addEventListener('click',openModal);
 closeBtns.forEach(function(btn){if(btn)btn.addEventListener('click',closeModal);});
 modal.addEventListener('click',function(e){if(e.target===modal)closeModal();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape')closeModal();});
 if(modal.dataset.openOnLoad==='1'){openModal();}
})();
