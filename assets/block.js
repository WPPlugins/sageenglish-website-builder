(function (blocks, element, editor, components, serverSideRender) {
  var el = element.createElement;
  blocks.registerBlockType('sage/builder', {
    title: 'Sage Page Builder',
    icon: 'layout',
    category: 'layout',
    description: 'Mostra os elementos salvos no Sage Page Builder.',
    edit: function () {
      return el(
        'div',
        { className: 'sage-builder-block-preview' },
        el(
          components.Notice,
          { status: 'info', isDismissible: false },
          'Edite o layout pelo menu Sage Page Builder. Este bloco mostra o conteúdo salvo.',
        ),
        el(serverSideRender, { block: 'sage/builder' }),
      );
    },
    save: function () {
      return null;
    },
  });
})(
  window.wp.blocks,
  window.wp.element,
  window.wp.blockEditor,
  window.wp.components,
  window.wp.serverSideRender,
);
