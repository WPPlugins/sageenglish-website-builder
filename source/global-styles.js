(function(global){
  'use strict';
  const config=global.SageGlobalStylesConfig;if(!config)return;
  const copy=value=>{const result=JSON.parse(JSON.stringify(value));if(result&&Object.hasOwn(result,'version')){for(const key of ['colors','spacing','radii','shadows','gradients','styles','colorCategories'])if(result[key])result[key]={...result[key]};for(const key of Object.keys(result.styles||{}))result.styles[key]={...result.styles[key]};}return result;};let draft=copy(config.data),revision=config.revision,timer,sequence=0;
  const style=document.createElement('style');style.id='sage-global-preview';style.textContent=config.css||'';document.head.appendChild(style);
  const labels={body:'Tipografia base',h1:'Título H1',h2:'Título H2',h3:'Título H3',h4:'Título H4',h5:'Título H5',h6:'Título H6',text:'Textos',links:'Links',buttons:'Botões',images:'Imagens',containers:'Containers',forms:'Formulários'};
  const properties={fontFamily:'Família tipográfica',fontSize:'Tamanho / clamp()',fontWeight:'Peso',lineHeight:'Altura de linha',color:'Cor / @token',backgroundColor:'Fundo / @token',backgroundImage:'Gradiente / @token',padding:'Padding / @token',margin:'Margem / @token',gap:'Espaçamento / @token',borderRadius:'Raio / @token',borderWidth:'Espessura da borda',borderStyle:'Estilo da borda',borderColor:'Cor da borda / @token',boxShadow:'Sombra / @token',textDecoration:'Decoração do texto'};
  function el(tag,text){const node=document.createElement(tag);if(text!==undefined)node.textContent=text;return node;}
  function button(text,action){const node=el('button',text);node.type='button';node.addEventListener('click',action);return node;}
  async function request(action){
    const payload=new URLSearchParams({action,nonce:config.nonce,data:JSON.stringify(draft),revision});
    const response=await fetch(config.ajax,{method:'POST',credentials:'same-origin',body:payload});const result=await response.json();
    if(!response.ok||!result.success)throw new Error(result.data?.message||'Não foi possível validar os estilos.');return result.data;
  }
  const tokenCategory=key=>key==='backgroundImage'?'gradients':['color','backgroundColor','borderColor'].includes(key)?'colors':key==='borderRadius'?'radii':key==='boxShadow'?'shadows':'spacing';
  const palettes={blue:['#2563eb','#7c3aed'],forest:['#15803d','#0f766e'],violet:['#7c3aed','#db2777']};
  const selectedPalette=()=>Object.keys(palettes).find(key=>palettes[key].every((value,i)=>value===String(draft.colors[['primary','secondary'][i]]||'').toLowerCase()))||'';
  const hasChanges=()=>JSON.stringify(draft)!==JSON.stringify(copy(config.data));
  global.addEventListener('beforeunload',event=>{if(hasChanges()){event.preventDefault();event.returnValue='';}});
  const clearHighlights=()=>document.querySelectorAll('[data-sage-global-use]').forEach(node=>node.removeAttribute('data-sage-global-use'));
  function manager(){
    const shell=el('details');shell.className='sage-global-manager';shell.appendChild(el('summary','Estilos globais'));
    if(!config.canManage){shell.appendChild(el('p','A edição dos estilos globais exige permissão de administrador.'));return shell;}
    const lock=value=>shell.querySelectorAll('button,input,select').forEach(node=>node.disabled=value);
    const status=el('p',hasChanges()?'Alterações não salvas. Use Salvar estilos globais para aplicar ao site.':'Estilos globais carregados do site.');status.setAttribute('role','status');shell.appendChild(status);
    const content=el('div');shell.appendChild(content);
    const refresh=()=>{status.textContent='Alterações não salvas. Use Salvar estilos globais para aplicar ao site.';clearTimeout(timer);const ticket=++sequence;timer=setTimeout(async()=>{try{const result=await request('sage_global_styles_preview');if(ticket!==sequence)return;style.textContent=result.css;status.textContent='Prévia local atualizada. Salve para aplicar ao site.';}catch(error){if(ticket===sequence)status.textContent=error.message;}},250);};
    const rebuild=()=>{
      const open=new Set([...content.querySelectorAll('details[open]')].map(node=>node.dataset.sageGlobalSection));
      const active=document.activeElement,focusSection=content.contains(active)?active.closest('details[data-sage-global-section]')?.dataset.sageGlobalSection:null;
      const focusToken=active?.getAttribute('data-sage-global-token'),focusStyle=active?.getAttribute('data-sage-global-style');
      draft.colorCategories??={};clearHighlights();content.replaceChildren();
      const border=el('select');border.setAttribute('aria-label','Preset de bordas');
      for(const [key,label] of [['','Escolher bordas'],['none','Sem bordas'],['solid','Linha suave'],['dashed','Tracejada']]){const option=el('option',label);option.value=key;border.append(option)}
      border.addEventListener('change',()=>{if(!border.value)return;if(!Object.hasOwn(draft.colors,'primary'))draft.colors.primary=config.defaults.colors.primary;if(!Object.hasOwn(draft.radii,'medium'))draft.radii.medium=config.defaults.radii.medium;draft.styles.containers??={};Object.assign(draft.styles.containers,{borderStyle:border.value,borderWidth:border.value==='none'?'0px':'1px',borderColor:'@primary',borderRadius:'@medium'});rebuild();refresh()});content.append(border);
      content.append(button('Identificar usos na página',()=>{
        document.querySelectorAll('[data-sage-global-use]').forEach(node=>node.removeAttribute('data-sage-global-use'));
        let count=0;
        const targets={body:'.sage-canvas',h1:'.sage-canvas h1',h2:'.sage-canvas h2',h3:'.sage-canvas h3',h4:'.sage-canvas h4',h5:'.sage-canvas h5',h6:'.sage-canvas h6',text:'.sage-canvas .sage-rich-text-preview',links:'.sage-canvas a',buttons:'.sage-canvas .sage-preview-button',images:'.sage-canvas img',containers:'.sage-canvas .sage-preview-columns',forms:'.sage-canvas input,.sage-canvas select,.sage-canvas textarea'};
        if(draft.enabled)for(const [key,selector] of Object.entries(targets))if(Object.keys(draft.styles[key]||{}).length)document.querySelectorAll(selector).forEach(node=>{node.setAttribute('data-sage-global-use',key);count++});
        status.textContent=count+' correspondências de regras globais nesta página. Propriedades locais podem substituir regras.';
      }));
      const typography=el('select');typography.setAttribute('aria-label','Preset tipográfico');
      for(const [key,name] of [['','Escolher tipografia'],['modern','Moderna'],['editorial','Editorial'],['fluid','Fluida']]){const option=el('option',name);option.value=key;typography.appendChild(option)}
      typography.addEventListener('change',()=>{if(!typography.value)return;draft.styles.body??={};draft.styles.body.fontFamily=typography.value==='editorial'?'Georgia, serif':'system-ui, sans-serif';draft.styles.body.lineHeight=1.5;[48,40,32,28,24,20].forEach((size,i)=>{draft.styles['h'+(i+1)]??={};draft.styles['h'+(i+1)].fontSize=typography.value==='fluid'?'clamp('+Math.round(size*.65)+'px, '+(4-i*.5)+'vw, '+size+'px)':size+'px';});rebuild();refresh()});content.appendChild(typography);
      const shadowPreset=el('select');shadowPreset.setAttribute('aria-label','Preset de sombras');
      for(const [i,value] of config.shadows.entries()){const option=el('option',['Sem sombra','Suave','Média','Intensa'][i]);option.value=value;shadowPreset.appendChild(option)}
      shadowPreset.addEventListener('change',()=>{draft.styles.containers??={};draft.styles.containers.boxShadow=shadowPreset.value;rebuild();refresh()});content.appendChild(shadowPreset);
      const history=el('select');history.setAttribute('aria-label','Histórico de estilos');history.appendChild(el('option','Escolher versão anterior'));
      (config.history||[]).forEach((value,i)=>{const option=el('option','Versão anterior '+(i+1));option.value=String(i);history.appendChild(option)});
      history.addEventListener('change',()=>{if(history.selectedIndex===0)return;draft=copy(config.history[Number(history.value)]);draft.gradients??={};draft.colorCategories??={};rebuild();refresh()});content.appendChild(history);
      const enabled=el('input');enabled.type='checkbox';enabled.checked=draft.enabled;enabled.setAttribute('data-sage-global-enabled','');
      const label=el('label','Ativar estilos globais');label.prepend(enabled);enabled.addEventListener('change',()=>{draft.enabled=enabled.checked;if(!draft.enabled)clearHighlights();refresh()});content.appendChild(label);
      const palette=el('select');palette.setAttribute('aria-label','Paleta predefinida');
      for(const [key,name] of [['','Escolher paleta'],['blue','Azul'],['forest','Floresta'],['violet','Violeta']]){const option=el('option',name);option.value=key;palette.appendChild(option)}
      palette.value=selectedPalette();
      palette.addEventListener('change',()=>{const colors=palettes[palette.value];if(colors){draft.colors.primary=colors[0];draft.colors.secondary=colors[1];rebuild();refresh()}});content.appendChild(palette);
      for(const [category,title] of [['colors','Paleta de cores'],['spacing','Espaçamentos'],['radii','Bordas — raios'],['shadows','Sombras'],['gradients','Gradientes']]){
        const section=el('details');section.dataset.sageGlobalSection='tokens/'+category;section.appendChild(el('summary',title));
        for(const [name,value] of Object.entries(draft[category])){
          const row=el('label',name+' ');const field=el(category==='shadows'?'select':'input');
          if(category==='shadows')for(const v of config.shadows){const option=el('option',v);option.value=v;field.appendChild(option)}
          field.value=value;field.setAttribute('data-sage-global-token',category+'/'+name);
          field.addEventListener('change',()=>{draft[category][name]=field.value;if(category==='colors')palette.value=selectedPalette();refresh()});row.appendChild(field);
          if(category==='colors'){const group=el('input');group.value=draft.colorCategories[name]||'';group.placeholder='sem categoria';group.setAttribute('aria-label','Categoria da cor '+name);group.addEventListener('change',()=>{const value=group.value.trim();if(value&&!/^[a-z][a-z0-9-]{0,39}$/.test(value)){status.textContent='Categoria: letras minúsculas, números e hífen.';return;}if(value)draft.colorCategories[name]=value;else delete draft.colorCategories[name];refresh()});row.append(group);}
          row.appendChild(button('Remover',()=>{if(Object.values(draft.styles).some(rules=>Object.entries(rules).some(([key,value])=>tokenCategory(key)===category&&value==='@'+name))){status.textContent='Remova as referências @'+name+' antes de excluir o token.';return;}delete draft[category][name];if(category==='colors')delete draft.colorCategories[name];rebuild();refresh()}));
          row.appendChild(button('Renomear',()=>{
            const next=global.prompt('Novo nome do token '+name+':',name);if(next===null||next===name)return;
            if(!/^[a-z][a-z0-9-]{0,39}$/.test(next)||Object.hasOwn(draft[category],next)){status.textContent='Use um nome de token válido e ainda não utilizado nesta categoria.';return;}
            draft[category][next]=draft[category][name];delete draft[category][name];
            if(category==='colors'&&Object.hasOwn(draft.colorCategories,name)){draft.colorCategories[next]=draft.colorCategories[name];delete draft.colorCategories[name];}
            for(const rules of Object.values(draft.styles))for(const key of Object.keys(rules))if(tokenCategory(key)===category&&rules[key]==='@'+name)rules[key]='@'+next;
            rebuild();refresh();
          }));section.appendChild(row);
        }
        const name=el('input');name.placeholder='nome-do-token';name.setAttribute('aria-label','Novo token '+title);section.appendChild(name);
        section.appendChild(button('Adicionar token',()=>{const key=name.value.trim();if(!/^[a-z][a-z0-9-]{0,39}$/.test(key)||Object.keys(draft[category]).length>=48){status.textContent='Use um nome simples, com letras minúsculas, números ou hífen (máximo 48 tokens).';return;}if(Object.hasOwn(draft[category],key)){status.textContent='Esse token já existe.';return;}draft[category][key]=category==='colors'?'#2563eb':category==='shadows'?'none':category==='gradients'?'linear-gradient(135deg, #2563eb, #7c3aed)':'8px';rebuild();refresh()}));content.appendChild(section);
      }
      for(const [target,title] of Object.entries(labels)){
        const section=el('details');section.dataset.sageGlobalSection='styles/'+target;section.appendChild(el('summary',title));
        for(const [key,name] of Object.entries(properties)){
          const row=el('label',name+' '),field=el(key==='fontFamily'?'select':'input');
          if(key==='fontFamily')for(const v of ['',...config.fonts]){const option=el('option',v||'Herdar');option.value=v;field.appendChild(option)}
          field.value=draft.styles[target]?.[key]??'';field.placeholder='Herdar';field.setAttribute('data-sage-global-style',target+'/'+key);
          field.addEventListener('change',()=>{draft.styles[target]??={};const value=field.value.trim();if(value==='')delete draft.styles[target][key];else draft.styles[target][key]=key==='lineHeight'?Number(value):value;refresh()});row.appendChild(field);section.appendChild(row);
        }content.appendChild(section);
      }
      for(const section of content.querySelectorAll('details'))if(open.has(section.dataset.sageGlobalSection))section.open=true;
      if(focusSection){const section=[...content.querySelectorAll('details')].find(node=>node.dataset.sageGlobalSection===focusSection);const target=focusToken?section?.querySelector('[data-sage-global-token="'+CSS.escape(focusToken)+'"]'):focusStyle?section?.querySelector('[data-sage-global-style="'+CSS.escape(focusStyle)+'"]'):null;(target||section?.querySelector('summary'))?.focus();}
    };rebuild();
    const save=button('Salvar estilos globais',async()=>{lock(true);try{clearTimeout(timer);sequence++;const result=await request('sage_global_styles_save');draft=copy(result.data);config.history=copy(result.history||[]);revision=result.revision;rebuild();style.textContent=result.css;config.data=copy(draft);config.revision=revision;config.css=result.css;status.textContent='Estilos globais salvos.';}catch(error){status.textContent=error.message;}finally{lock(false);}});shell.appendChild(save);
    shell.appendChild(button('Descartar prévia',()=>{clearTimeout(timer);sequence++;draft=copy(config.data);style.textContent=config.css||'';rebuild();status.textContent='Prévia descartada.';}));
    shell.appendChild(button('Restaurar padrões',()=>{if(global.confirm('Restaurar a prévia dos padrões? Salve para confirmar.')){draft=copy(config.defaults);rebuild();refresh()}}));
    shell.appendChild(button('Exportar estilos',()=>{const url=URL.createObjectURL(new Blob([JSON.stringify(draft,null,2)],{type:'application/json'}));const link=el('a');link.href=url;link.download='sage-global-styles.json';link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}));
    const file=el('input');file.type='file';file.accept='.json,application/json';file.setAttribute('aria-label','Importar estilos globais');file.addEventListener('change',async()=>{const selected=file.files[0];if(!selected)return;if(selected.size>65536){status.textContent='Arquivo maior que 64 KB.';return;}lock(true);try{clearTimeout(timer);const ticket=++sequence;const incoming=JSON.parse(await selected.text());if(ticket!==sequence)return;incoming.gradients??={};incoming.colorCategories??={};const previous=draft;draft=copy(incoming);try{const result=await request('sage_global_styles_preview');if(ticket!==sequence)return;style.textContent=result.css;rebuild();status.textContent='Importação validada na prévia. Salve para aplicar.';}catch(error){draft=previous;throw error;}}catch(error){status.textContent=error.message;}finally{lock(false);}});shell.appendChild(file);
    return shell;
  }
  global.SageGlobalStyles={manager};
})(window);

