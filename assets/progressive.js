(function (global) {
  'use strict';
  const manifest = global.SageBuilderResourceManifest || {};
  const pending = new Map(), resources = new Map();
  function asset(handle, data, css) {
    if (document.getElementById(handle + (css ? '-css' : '-js'))) return Promise.resolve();
    if (resources.has(handle)) return resources.get(handle);
    const task = new Promise((resolve, reject) => {
      const node = document.createElement(css ? 'link' : 'script');
      node.id = handle + (css ? '-css' : '-js');
      if (css) { node.rel = 'stylesheet'; node.href = data.url; node.media = data.media; }
      else { node.src = data.url; node.async = false; }
      const timer = setTimeout(() => fail(), 20000);
      const fail = () => { clearTimeout(timer); node.remove(); resources.delete(handle); reject(new Error('Falha ao carregar recursos. Verifique a conexão e tente novamente.')); };
      node.onload = () => { clearTimeout(timer); resolve(); }; node.onerror = fail;
      document.head.appendChild(node);
    });
    resources.set(handle, task); task.catch(() => resources.delete(handle)); return task;
  }
  async function ensure(type) {
    const entry = manifest[type];
    if (!entry || entry.initial) return;
    if (pending.has(type)) return pending.get(type);
    const task = (async () => {
      const registry = global.SageBuilderExtensions;
      registry.beginLoad(entry.id);
      try {
        await Promise.all(Object.entries(entry.css).map(([key,value]) => asset(key,value,true)));
        for (const [key,value] of Object.entries(entry.js)) await asset(key,value,false);
        if (!registry.getEditor(entry.id)) throw new Error('Adaptador indisponível; nenhum bloco foi inserido.');
      } finally { registry.endLoad(entry.id); }
    })();
    pending.set(type, task);
    try { await task; } catch(error) { pending.delete(type); throw error; }
  }
  async function layout(blocks) {
    if (!Array.isArray(blocks)) return;
    for (const block of blocks) {
      if (!block || typeof block !== 'object') continue;
      if (block.type !== 'divider' || ['label','accent'].some(key => Object.prototype.hasOwnProperty.call(block,key))) await ensure(block.type);
      if (['columns','grid'].includes(block.type)) for (const cell of block.columns || []) await layout(cell);
    }
  }
  function needsLayout(blocks) {
    return Array.isArray(blocks) && blocks.some(block => block && typeof block === 'object' && (
      (block.type !== 'divider' || ['label','accent'].some(key => Object.prototype.hasOwnProperty.call(block,key)))
      && manifest[block.type] && !manifest[block.type].initial && !global.SageBuilderExtensions.getEditor(manifest[block.type].id)
      || ['columns','grid'].includes(block.type) && (block.columns || []).some(needsLayout)));
  }
  global.SageBuilderResources = Object.freeze({ensure,layout,needsLayout});
})(window);
