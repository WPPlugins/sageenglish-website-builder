(function(global){
  'use strict';
  const selection=new WeakMap();
  const devices=['desktop','tablet','mobile'];
  const lengths=['width','height','minWidth','maxWidth','minHeight','maxHeight','flexBasis','paddingTop','paddingRight','paddingBottom','paddingLeft','marginTop','marginRight','marginBottom','marginLeft'];
  const spans=['columnSpan','rowSpan','columnStart','rowStart'];
  const enums={alignSelf:['auto','stretch','start','end','flex-start','flex-end','center','baseline'],justifySelf:['auto','stretch','start','end','center']};
  const plain=v=>v&&typeof v==='object'&&!Array.isArray(v);
  function sanitize(cells,count){
    if(!Array.isArray(cells)||cells.length!==count||count>12)return false;
    const output=[];
    for(const cell of cells){
      if(!plain(cell)||Object.keys(cell).some(k=>!devices.includes(k)))return false;
      const entry={};
      for(const [device,settings] of Object.entries(cell)){
        if(!plain(settings)||Object.keys(settings).length>32)return false;
        const clean={};
        for(const [key,value] of Object.entries(settings)){
          if(lengths.includes(key)){
            if(global.SageResponsive.sanitize({desktop:{[key==='flexBasis'?'flexItemBasis':key]:value}})===false)return false;
          }else if(spans.includes(key)){
            if(value!=='auto'&&(!Number.isInteger(value)||value<1||value>12))return false;
          }else if(key==='order'){
            if(!Number.isInteger(value)||Math.abs(value)>1000)return false;
          }else if(['flexGrow','flexShrink'].includes(key)){
            if(typeof value!=='number'||!Number.isFinite(value)||value<0||value>100)return false;
          }else if(enums[key]){if(!enums[key].includes(value))return false;}
          else return false;
          clean[key]=value;
        }
        entry[device]=clean;
      }
      output.push(entry);
    }
    return output;
  }
  function resize(item){if(item.sageCells)item.sageCells=Array.from({length:item.columns.length},(_,i)=>item.sageCells[i]||{});}
  function effective(cell,device){const out={};for(const name of devices){Object.assign(out,cell?.[name]||{});if(name===device)break;}return out;}
  function apply(element,item,index,device){
    const cells=sanitize(item.sageCells||[],item.columns.length);if(!cells)return;
    for(const [key,value] of Object.entries(effective(cells[index],device))){
      const property={columnSpan:'grid-column-end',rowSpan:'grid-row-end',columnStart:'grid-column-start',rowStart:'grid-row-start'}[key]||key.replace(/[A-Z]/g,c=>'-'+c.toLowerCase());
      element.style.setProperty(property,spans.slice(0,2).includes(key)&&value!=='auto'?'span '+value:String(value),'important');
    }
  }
  function controls(item,{device,change}){
    const box=document.createElement('fieldset');box.className='sage-cell-controls';
    const legend=document.createElement('legend');legend.textContent='Células Grid / colunas Flex · '+device;box.appendChild(legend);
    const select=document.createElement('select');select.setAttribute('aria-label','Célula individual');
    item.columns.forEach((_,i)=>{const option=document.createElement('option');option.value=i;option.textContent='Célula '+(i+1);select.appendChild(option)});select.value=String(Math.min(selection.get(item)||0,item.columns.length-1));box.appendChild(select);
    const fields=document.createElement('div');box.appendChild(fields);
    const labels={columnSpan:'Extensão de colunas',rowSpan:'Extensão de linhas',columnStart:'Coluna inicial',rowStart:'Linha inicial',order:'Ordem',flexGrow:'Flex grow',flexShrink:'Flex shrink',flexBasis:'Base Flex',alignSelf:'Alinhamento individual',justifySelf:'Justificação individual',width:'Largura',height:'Altura',minWidth:'Largura mínima',maxWidth:'Largura máxima',minHeight:'Altura mínima',maxHeight:'Altura máxima'};
    function draw(){fields.replaceChildren();const index=Number(select.value),own=item.sageCells?.[index]?.[device]||{};
      for(const key of [...spans,'order','flexGrow','flexShrink',...lengths,...Object.keys(enums)]){
        const label=document.createElement('label');label.textContent=labels[key]||key;
        const field=document.createElement(enums[key]?'select':'input');field.setAttribute('data-sage-cell-property',key);
        if(enums[key])for(const value of ['',...enums[key]]){const option=document.createElement('option');option.value=value;option.textContent=value||'Herdar';field.appendChild(option)}
        field.value=own[key]??'';field.placeholder='Herdar';
        field.addEventListener('change',()=>{
          const next=JSON.parse(JSON.stringify(item.sageCells||Array.from({length:item.columns.length},()=>({}))));
          next[index][device]??={};let value=field.value.trim();
          if(value==='')delete next[index][device][key];
          else{if((spans.includes(key)&&value!=='auto')||['order','flexGrow','flexShrink'].includes(key))value=Number(value);next[index][device][key]=value;}
          if(!sanitize(next,item.columns.length)){field.setCustomValidity('Valor inválido. Use unidades CSS para dimensões.');field.reportValidity();return;}
          field.setCustomValidity('');change(next);
        });label.appendChild(field);fields.appendChild(label);
      }
    }select.addEventListener('change',()=>{selection.set(item,Number(select.value));draw();});draw();return box;
  }
  global.SageContainers={sanitize,effective,apply,controls,resize};
})(window);
