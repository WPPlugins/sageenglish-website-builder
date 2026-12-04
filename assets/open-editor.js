/* Sage Page Builder 1.7.18.1 — entrada direta e segura pelo Gutenberg. */
(function () {
  'use strict';
  if (!window.wp || !wp.data || !window.SageOpenEditor) return;
  var busy = false;
  function editor() {
    try {
      return wp.data.select('core/editor');
    } catch (e) {
      return null;
    }
  }
  function addButton() {
    if (document.getElementById('sage-open-page-editor')) return;
    if (!editor()) return;
    var toolbar =
      document.querySelector('.edit-post-header__settings') ||
      document.querySelector('.editor-header__settings') ||
      document.querySelector('.editor-header__toolbar');
    if (!toolbar) return;
    var button = document.createElement('button');
    button.type = 'button';
    button.id = 'sage-open-page-editor';
    button.className = 'components-button is-primary';
    button.textContent = SageOpenEditor.label;
    button.style.cssText =
      'margin:0 8px;min-height:32px;background:#2157e8;color:white;border-radius:3px;';
    button.addEventListener('click', async function () {
      if (busy) return;
      var ed = editor();
      if (!ed) return;
      busy = true;
      button.disabled = true;
      button.textContent = 'Abrindo Sage Builder…';
      try {
        var savedId = ed.getCurrentPostId();
        var needsSave =
          !savedId ||
          ed.isEditedPostDirty() ||
          ed.getEditedPostAttribute('status') === 'auto-draft';
        if (needsSave) {
          var dispatch = wp.data.dispatch('core/editor');
          if (!dispatch || !dispatch.savePost)
            throw new Error('Não foi possível salvar o rascunho.');
          await dispatch.savePost();
          ed = editor();
          if (
            ed.isEditedPostDirty() ||
            (ed.didPostSaveRequestFail && ed.didPostSaveRequestFail())
          ) {
            throw new Error('Salve o rascunho no WordPress antes de abrir o construtor.');
          }
        }
        savedId = ed.getCurrentPostId();
        if (!savedId)
          throw new Error('A página ainda não possui um ID. Salve o rascunho e tente novamente.');
        var params = new URLSearchParams();
        params.set('action', 'sage_builder_open_page');
        params.set('post_id', String(savedId));
        params.set('nonce', SageOpenEditor.nonce);
        var resp = await fetch(SageOpenEditor.ajaxUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
          body: params.toString(),
        });
        var result = await resp.json();
        if (!resp.ok || !result.success || !result.data || !result.data.url) {
          throw new Error(
            (result.data && result.data.message) || 'Não foi possível abrir o Sage Builder.',
          );
        }
        window.location.assign(result.data.url);
      } catch (e) {
        alert('Sage Page Builder: ' + (e && e.message ? e.message : 'Erro ao abrir a página.'));
        busy = false;
        button.disabled = false;
        button.textContent = SageOpenEditor.label;
      }
    });
    toolbar.prepend(button);
  }
  function boot() {
    addButton();
    var observer = new MutationObserver(function () {
      if (!document.getElementById('sage-open-page-editor')) addButton();
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }
  if (wp.domReady) wp.domReady(boot);
  else if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
