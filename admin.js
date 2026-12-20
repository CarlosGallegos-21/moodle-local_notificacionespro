(()=>{
 const root=document.getElementById('np-admin');
 if(!root)return;
 root.querySelectorAll('.np-token').forEach(btn=>btn.onclick=()=>{
  const field=document.getElementById(btn.dataset.field);field.setRangeText(btn.textContent,field.selectionStart,field.selectionEnd,'end');field.focus();
 });
 const search=document.getElementById('np-search');
 if(search)search.oninput=()=>root.querySelectorAll('.np-person').forEach(row=>{
  row.hidden=row.nextElementSibling.hidden=!row.cells[0].innerText.toLowerCase().includes(search.value.toLowerCase().trim());
 });
 const select=root.querySelector('[name=selection]');
 if(select){
  const list=select.closest('.np-card').querySelector('.np-checks');
  const change=()=>list.style.display=select.value==='manual'?'flex':'none';
  select.onchange=change;change();
 }
 const frequency=root.querySelector('[name=frequency]');
 if(frequency){
  const input=root.querySelector('[name=hours]');
  const change=()=>input.parentElement.style.display=frequency.value==='hours'?'grid':'none';
  frequency.onchange=change;change();
 }
})();
