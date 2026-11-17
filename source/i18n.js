(function () {
  'use strict';
  // Interface-only translation: NEVER edit form field values that carry page/layout data.
  const dictionary = {
    'Posição da imagem (ajuste fino)': 'Image position (fine tune)',
    'Mover para esquerda': 'Move left',
    'Mover para direita': 'Move right',
    'Mover para cima': 'Move up',
    'Mover para baixo': 'Move down',
    'Horizontal (px)': 'Horizontal (px)',
    'Vertical (px)': 'Vertical (px)',
    'Restaurar posição': 'Reset position',
    'Voltar à lista': 'Back to pages',
    'Link da imagem (URL de destino)': 'Image link (destination URL)',
    'rascunho ou página de testes': 'draft or test page',
    'Rascunho criado!': 'Draft created!',
    'Salvar no Sage Builder': 'Save in Sage Builder',
    'Pré-visualizar página no site': 'Preview page on site',
    'Abrir no WordPress para publicar': 'Open in WordPress to publish',
    'Crie uma nova página de teste. Suas páginas existentes, feitas no Elementor, não serão alteradas.':
      'Create a new test page. Your existing Elementor pages will not be changed.',
    'Título da nova página': 'New page title',
    'Criar página de teste': 'Create test page',
    'Páginas do Sage Builder': 'Sage Builder pages',
    'Layout salvo no WordPress. Confira se a ordem foi mantida após F5.':
      'Layout saved in WordPress. Check the order after refreshing.',
    'Esta página não pertence ao Sage Builder.': 'This page does not belong to Sage Builder.',
    'Elementos': 'Elements',
    'Voltar aos elementos': 'Back to elements',
    'Editar elemento': 'Edit element',
    'Pesquisar elemento...': 'Search elements...',
    'Escolha um bloco para inserir na página.': 'Choose a block to add to the page.',
    'ESTRUTURA': 'STRUCTURE',
    'CONTEÚDO': 'CONTENT',
    'MÍDIA': 'MEDIA',
    'AVANÇADO': 'ADVANCED',
    'Estrutura': 'Structure',
    'Conteúdo': 'Content',
    'Estilo': 'Style',
    'Avançado': 'Advanced',
    'Título': 'Heading',
    'Texto': 'Text',
    'Botão': 'Button',
    'Imagem': 'Image',
    'Galeria': 'Gallery',
    'Selecionar imagens': 'Select images',
    'Colunas da galeria': 'Gallery columns',
    'Limpar galeria': 'Clear gallery',
    'Vídeo': 'Video',
    'Áudio': 'Audio',
    'Espaço': 'Spacer',
    'Colunas': 'Columns',
    'HTML Personalizado': 'Custom HTML',
    'Prévia da página': 'Page preview',
    'Solte aqui para colocar no fim da página': 'Drop here to add to the end of the page',
    'Duplicar trecho': 'Duplicate section',
    'Salvar modelo': 'Save template',
    'Meus modelos': 'My templates',
    'Biblioteca de blocos': 'Block library',
    'Desfazer': 'Undo',
    'Refazer': 'Redo',
    'Computador': 'Desktop',
    'Celular': 'Mobile',
    'Excluir': 'Delete',
    'Duplicar': 'Duplicate',
    'Cor do texto (ex.: #222222)': 'Text color (e.g. #222222)',
    'Cor de fundo': 'Background color',
    'Gradiente de fundo (opcional)': 'Background gradient (optional)',
    'Cor inicial do gradiente': 'Gradient start color',
    'Cor final do gradiente': 'Gradient end color',
    'Direção do gradiente': 'Gradient direction',
    'Remover gradiente': 'Remove gradient',
    'Cor da borda': 'Border color',
    'Largura da borda (0–12 px)': 'Border width (0–12 px)',
    'Espaçamento interno geral (px)': 'Overall padding (px)',
    'Margem externa geral (px)': 'Overall margin (px)',
    'Espaçamento interno por lado': 'Padding per side',
    'Margem externa por lado': 'Margin per side',
    'Cima': 'Top',
    'Baixo': 'Bottom',
    'Esquerda': 'Left',
    'Direita': 'Right',
    'Geral': 'Default',
    'Opcional: personalize cada lado. Deixe em branco para usar a medida geral.':
      'Optional: customize each side. Leave blank to use the overall value.',
    'URL da mídia (YouTube/Vimeo/MP4 ou MP3)': 'Media URL (YouTube/Vimeo/MP4 or MP3)',
    'Título acessível': 'Accessible title',
    'Largura do player (%)': 'Player width (%)',
    'Biblioteca de mídia': 'Media library',
    'Biblioteca': 'Library',
    'Largura da imagem (%)': 'Image width (%)',
    'Alinhamento da imagem': 'Image alignment',
    'Centro': 'Center',
    'Remover': 'Remove',
    'Tipografia': 'Typography',
    'Itálico': 'Italic',
    'Largura do elemento (%)': 'Element width (%)',
    'Imagem de fundo': 'Background image',
    'URL da imagem de fundo': 'Background image URL',
    'Segurança do layout — v1.6.5': 'Layout safety — v1.6.5',
    'Exportar layout JSON': 'Export layout JSON',
    'Importar layout': 'Import layout',
    'Verificar arquivo': 'Validate file',
    'Confirmar importação com backup': 'Confirm import with backup',
    'Histórico automático (até 20 versões)': 'Automatic history (up to 20 versions)',
    'Restaurar esta versão': 'Restore this version',
    'Nenhum backup automático ainda. Um backup é criado antes de cada alteração do layout.':
      'No automatic backups yet. A backup is created before each layout change.',
    'O arquivo será verificado antes de habilitar a confirmação. Limite: 1 MB. Importar substitui o layout desta página, após backup.':
      'The file is validated before confirmation. Limit: 1 MB. Importing replaces this page layout after a backup.',
    'Shortcode': 'Shortcode',
    'Playlist': 'Playlist',
    'Sanfona': 'Accordion',
    'Abas': 'Tabs',
    'Divisor': 'Divider',
    'Caixa de ícone': 'Icon Box',
    'Contador': 'Counter',
    'Chamada à ação': 'Call to Action',
    'Depoimento': 'Testimonial',
    'Barra de progresso': 'Progress Bar',
    'Tabela de preços': 'Pricing Table',
    'Lista de ícones': 'Icon List',
    'Ícones sociais': 'Social Icons',
    'Caixa de aviso': 'Alert Box',
    'Mensagem': 'Message',
    'Tipo de aviso': 'Alert type',
    'Informação': 'Information',
    'Sucesso': 'Success',
    'Atenção': 'Warning',
    'Erro': 'Error',
    'Cor dos ícones': 'Icon color',
    'Adicione um endereço de rede social no painel.': 'Add a social media URL in the panel.',
    'Itens (um por linha)': 'Items (one per line)',
    'Cor do ícone': 'Icon color',
    'Nome do plano': 'Plan name',
    'Preço': 'Price',
    'Período': 'Period',
    'Benefícios (um por linha)': 'Features (one per line)',
    'Destacar plano': 'Highlight plan',
    'Percentual (0–100)': 'Percentage (0–100)',
    'Cor da barra (ex.: #2563eb)': 'Bar color (e.g. #2563eb)',
    'Nome': 'Name',
    'Cargo ou descrição': 'Role or description',
    'Estrelas (1–5)': 'Stars (1–5)',
    'Texto do botão': 'Button text',
    'URL do botão': 'Button URL',
    'Número inicial': 'Start number',
    'Número final': 'End number',
    'Duração (segundos)': 'Duration (seconds)',
    'Prefixo': 'Prefix',
    'Sufixo': 'Suffix',
    'Legenda': 'Caption',
    'Ícone': 'Icon',
    'Descrição': 'Description',
    'Seu título': 'Your title',
    'Sua descrição aqui.': 'Your description here.',
    'Espessura (px)': 'Thickness (px)',
    'Largura (%)': 'Width (%)',
    'Cor da linha': 'Line color',
    'Aba': 'Tab',
    'Título da aba': 'Tab title',
    'Remover aba': 'Remove tab',
    'Adicionar aba': 'Add tab',
    'Nova aba': 'New tab',
    'Novo conteúdo': 'New content',
    'Pergunta': 'Question',
    'Resposta': 'Answer',
    'Remover item': 'Remove item',
    'Adicionar pergunta': 'Add question',
    'Nova pergunta': 'New question',
    'Nova resposta': 'New answer',
    'Tablet': 'Tablet',
    'Cor da borda (px)': 'Border color (px)',
    'Selecionar imagem': 'Select image',
    'Biblioteca indisponível': 'Library unavailable',
    'Usar um shortcode registrado, por exemplo [sage_playlist id="44561"]. O player será exibido na página publicada.':
      'Use a registered shortcode, for example [sage_playlist id="44561"]. The player will appear on the published page.',
    'Use um shortcode registrado, por exemplo [sage_playlist id="44561"]. O player será exibido na página publicada.':
      'Use a registered shortcode, such as [sage_playlist id="44561"]. The player will appear on the published page.',
    'Arraste os elementos entre colunas ou seções; ajuste as larguras pela divisória na prévia de computador. Salve para guardar. Prévia de celular é aproximada.':
      'Drag elements between columns or sections. Adjust column widths using the divider in desktop preview mode. Save your changes. The mobile preview is approximate.',
    '⧉ Duplicar trecho': '⧉ Duplicate section',
    '♡ Salvar modelo': '♡ Save template',
    '▤ Meus modelos': '▤ My templates',
    '▦ Biblioteca de blocos': '▦ Block library',
    '↶ Desfazer': '↶ Undo',
    '↷ Refazer': '↷ Redo',
    'SAGE  •  Elementos': 'SAGE  •  Elements',
    'Biblioteca de blocos Sage': 'Sage block library',
    'Meus modelos salvos': 'My saved templates',
    'Copiar vários elementos consecutivos, com conteúdos e estilos, logo abaixo dos originais':
      'Copy several consecutive elements, including content and styles, below the originals',
    'Pesquisar elemento…': 'Search elements…',
    'Pesquisar elemento': 'Search elements',
    'Nenhum elemento encontrado.': 'No elements found.',
    'Arrastar': 'Drag',
    'Trecho duplicado. Confira a cópia e clique em Salvar no Sage Builder para gravar.':
      'Section duplicated. Review the copy and click Save in Sage Builder to keep it.',
    'Nenhum modelo salvo ainda.': 'No saved templates yet.',
    'Minha página de teste': 'My test page',
  };
  dictionary['← Voltar à lista'] = '← Back to pages';
  const integration = window.SageBuilderI18n || {};
  const catalogs = Object.entries(integration.catalogs || {}).map(([domain, catalog]) => {
    const entries = (catalog.entries || []).map(entry => ({...entry, domain, pt: entry.pt ?? entry.msgid}));
    const widgets = (catalog.widgets || []).map(widget => {
      const label = entries.find(entry => entry.context === 'widget:' + widget.id);
      const description = entries.find(entry => entry.context === 'widget-description:' + widget.id);
      return {...widget, pt: label?.msgid ?? widget.pt, en: label?.en ?? widget.en,
        pt_description: description?.msgid ?? widget.pt_description,
        en_description: description?.en ?? widget.en_description};
    });
    return {entries, widgets};
  });
  const entries = catalogs.flatMap(catalog => Array.isArray(catalog.entries) ? catalog.entries : []);
  const widgets = catalogs.flatMap(catalog => Array.isArray(catalog.widgets) ? catalog.widgets : []);
  const byMessage = new Map();
  const byContext = new Map(entries.map(entry => [entry.context, entry]));
  entries.forEach(entry => {
    if (!entry || typeof entry.msgid !== 'string' || typeof entry.en !== 'string') return;
    if (entry.context?.startsWith('editor-ui:') || entry.context?.startsWith('runtime-') || entry.context?.startsWith('widget:')) {
      dictionary[entry.msgid] = entry.en;
      if (!byMessage.has(entry.msgid) || entry.context.startsWith('editor-ui:')) byMessage.set(entry.msgid, entry);
    }
  });
  const reverse = Object.fromEntries(Object.entries(dictionary).map(([pt, en]) => [en, pt]));
  const select = document.getElementById('sage-interface-language');
  if (!select) return;
  const key = 'sage_builder_interface_language';
  let language = integration.defaultLocale === 'en_US' ? 'en_US' : 'pt_BR';
  let storedLanguage = null;
  try {
    const stored = localStorage.getItem(key);
    if (stored === 'en_US' || stored === 'pt_BR') language = storedLanguage = stored;
  } catch (e) {}
  select.value = language;
  const zones = () =>
    [
      document.querySelector('.sage-builder-admin-wrap'),
      document.getElementById('sage-builder-root'),
      ...document.querySelectorAll('.sage-modal'),
    ].filter(Boolean);
  function excluded(node) {
    const element = node.nodeType === 1 ? node : node.parentElement;
    if (!element) return true;
    // Nested previews contain author content AND editor-only toolbars.
    // Only explicitly marked controls escape the preview exclusion.
    if (element.closest('textarea,[contenteditable="true"],.sage-inline-field')) return true;
    if (element.closest('.sage-column-item-toolbar,[data-sage-i18n-ui]')) return false;
    if (
      element.closest(
        'textarea,[contenteditable="true"],#sage-interface-language,.sage-language-switch,.sage-block-render,.sage-inner-preview,.sage-preview-column,.sage-builder-shortcode,.sage-builder-html,.sage-inline-field,#sage-drag-status',
      )
    )
      return true;
    // Respect user-authored page titles/links in page listing and heading.
    if (element.closest('.sage-builder-admin-wrap > h2,.sage-builder-admin-wrap > ul')) return true;
    return false;
  }
  function localizedEntry(context, fallback) {
    const entry = byContext.get(context);
    if (!entry || !window.wp?.i18n?._x) return fallback;
    const value = window.wp.i18n._x(entry.msgid, entry.context, entry.domain);
    return language === 'en_US' && value === entry.msgid ? fallback : value;
  }
  const numericTemplates = [
    ["Faixa de retenção configurada: %d versões recentes. Expurgo automático desativado. As versões fora dessa faixa continuam preservadas e disponíveis nas páginas do histórico.", "Configured retention range: %d recent versions. Automatic pruning is disabled. Versions outside this range remain preserved and available on the history pages."],
    ['Inserir Pro em Célula %d', 'Insert Pro into Cell %d'],
    ['Inserir Pro em Coluna %d', 'Insert Pro into Column %d'],
    ['Célula %d', 'Cell %d'], ['Coluna %d', 'Column %d'],
    ['Painel %d', 'Panel %d'], ['Aba %d', 'Tab %d'],
    ['%1$d versões preservadas. Página %2$d de %3$d.', '%1$d preserved versions. Page %2$d of %3$d.'],
    ['Duplicar coluna %d', 'Duplicate column %d'], ['Excluir coluna %d', 'Delete column %d'],
  ];
  const escapePattern = value => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  function fixed(message) {
    const entry = byMessage.get(message);
    return entry ? localizedEntry(entry.context, language === 'en_US' ? entry.en : entry.pt)
      : language === 'en_US' ? dictionary[message] || message : message;
  }
  function composite(raw) {
    for (const [pt, en] of numericTemplates) {
      for (const template of [pt, en]) {
        const positions = []; let ordinal = 0;
        const pattern = template.split(/(%(?:\d+\$)?d)/).map(part => {
          const token = /^%(?:(\d+)\$)?d$/.exec(part);
          if (!token) return escapePattern(part);
          positions.push(token[1] ? Number(token[1]) : ++ordinal); return '(\\d+)';
        }).join('');
        const found = new RegExp('^' + pattern + '$').exec(raw);
        if (found) {
          const values = {}; positions.forEach((position, index) => { values[position] = found[index + 1]; });
          let index = 0; return fixed(pt).replace(/%(?:(\d+)\$)?d/g, (_, position) => values[position ? Number(position) : ++index]);
        }
      }
    }
    // Only known widget names in fixed editor-generated headers/actions.
    // The captured name is never arbitrary author text.
    const forms = [
      [/^☰ (\d+) · (Arrastar · |Drag · )?(.+)$/, (m, name) => '☰ ' + m[1] + ' · ' + (m[2] ? fixed('Arrastar') + ' · ' : '') + name, 3],
      [/^(\d+) · (.+)$/, (m, name) => m[1] + ' · ' + name, 2],
      [/^(Selecionar|Select|Subir|Move up|Descer|Move down) (.+?)(?:, (?:bloco|block) (\d+))?$/, (m, name) => {
        const action = ({Select:'Selecionar','Move up':'Subir','Move down':'Descer'})[m[1]] || m[1];
        return fixed(action) + ' ' + name + (m[3] ? ', ' + fixed('bloco') + ' ' + m[3] : '');
      }, 2],
    ];
    for (const [pattern, build, index] of forms) {
      const match = pattern.exec(raw);
      if (!match) continue;
      const widget = widgets.find(w => w.pt === match[index] || w.en === match[index]);
      if (widget) return build(match, localizedEntry('widget:' + widget.id, language === 'en_US' ? widget.en : widget.pt));
    }
    const history = /^(?:Versão #|Version #)(\d+) — (.+) — (\d+) bytes(?: — (preservada fora da faixa recente|preserved outside the recent range))?$/.exec(raw);
    if (history) return fixed('Versão #') + history[1] + ' — ' + history[2] + ' — ' + history[3] + ' bytes' + (history[4] ? ' — ' + fixed('preservada fora da faixa recente') : '');
    return raw;
  }
  function translateText(text) {
    const match = /^(\s*)(.*?)(\s*)$/s.exec(text);
    if (!match) return text;
    const raw = match[2];
    const source = dictionary[raw] ? raw : reverse[raw] || raw;
    const entry = byMessage.get(source);
    const fallback = language === 'en_US' ? dictionary[source] || composite(raw) : (reverse[raw] ? source : composite(raw));
    const localized = entry && window.wp?.i18n?._x
      ? window.wp.i18n._x(entry.msgid, entry.context, entry.domain) : fallback;
    const chosen = language === 'en_US' && localized === source ? fallback : localized;
    return match[1] + chosen + match[3];
  }
  function translate(root) {
    if (!root) return;
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const texts = [];
    while (walker.nextNode()) texts.push(walker.currentNode);
    for (const node of texts) {
      if (excluded(node)) continue;
      const parent = node.parentElement;
      if (
        !parent ||
        !parent.closest(
          '.sage-sidebar,.sage-toolbar,.sage-palette,.sage-inspector-tabs,.sage-i18n-backup,.sage-builder-admin-wrap,.sage-modal,.sage-block-label,.sage-drop-bottom',
        )
      )
        continue;
      const next = translateText(node.textContent);
      if (next !== node.textContent) node.textContent = next;
    }
    // Translate only fixed editor controls. Never touch user-authored block content.
    root.querySelectorAll('.sage-device-toggle[data-device]').forEach((button) => {
      const device = button.dataset.device;
      const name =
        language === 'en_US'
          ? { desktop: 'Desktop', tablet: 'Tablet', mobile: 'Mobile' }[device]
          : { desktop: 'Computador', tablet: 'Tablet', mobile: 'Celular' }[device];
      const icon = { desktop: '▣', tablet: '▤', mobile: '▯' }[device];
      if (name && button.textContent !== icon + ' ' + name) button.textContent = icon + ' ' + name;
    });
    root.querySelectorAll('.sage-block-label').forEach((label) => {
      for (const node of label.childNodes) {
        if (node.nodeType !== Node.TEXT_NODE) continue;
        const before = node.textContent;
        const after =
          language === 'en_US'
            ? before
                .replace(/· Arrastar ·/g, '· Drag ·')
                .replace(/· Elemento(?=\s|$)/g, '· Element')
                .replace(/· HTML Personalizado(?=\s|$)/g, '· Custom HTML')
            : before
                .replace(/· Drag ·/g, '· Arrastar ·')
                .replace(/· Element(?=\s|$)/g, '· Elemento')
                .replace(/· Custom HTML(?=\s|$)/g, '· HTML Personalizado');
        if (before !== after) node.textContent = after;
      }
      label.querySelectorAll('button').forEach((button) => {
        const before = button.textContent.trim();
        const after =
          language === 'en_US'
            ? { Duplicar: 'Duplicate', Excluir: 'Delete' }[before]
            : { Duplicate: 'Duplicar', Delete: 'Excluir' }[before];
        if (after) button.textContent = after;
      });
    });
    // The language selector itself is fixed UI, outside editable page content.
    // Assign only when the value changes to prevent observer feedback loops.
    const switcher = document.querySelector('.sage-language-switch');
    if (switcher) {
      const label = switcher.querySelector('label[for="sage-interface-language"]');
      const description = switcher.querySelector('.description');
      const desiredLabel = language === 'en_US' ? 'Language' : 'Idioma';
      const desiredDescription = language === 'en_US' ? 'Interface only' : 'Apenas a interface';
      const desiredAria = language === 'en_US' ? 'Interface language' : 'Idioma da interface';
      if (label && label.textContent !== desiredLabel) label.textContent = desiredLabel;
      if (description && description.textContent !== desiredDescription)
        description.textContent = desiredDescription;
      if (switcher.getAttribute('aria-label') !== desiredAria)
        switcher.setAttribute('aria-label', desiredAria);
    }
    // Translate category headings by fixed category order, not by their current words.
    // The editor re-creates these nodes on redraw. Idempotent writes avoid observer loops.
    root.querySelectorAll('.sage-palette-groups .sage-palette-group').forEach((group, index) => {
      const heading = group.querySelector('h4');
      if (!heading) return;
      const terms =
        language === 'en_US'
          ? ['STRUCTURE', 'CONTENT', 'MEDIA', 'ADVANCED']
          : ['ESTRUTURA', 'CONTEÚDO', 'MÍDIA', 'AVANÇADO'];
      const desired = terms[index];
      if (desired && heading.textContent !== desired) heading.textContent = desired;
    });
    // Translate tiles using their actual widget type, never their position.
    // Position-based translation mislabeled video playlists as accordions/tabs.
    const mediaGroup = root.querySelectorAll('.sage-palette-groups .sage-palette-group')[2];
    if (mediaGroup) {
      const mediaNames = {
        gallery: ['Galeria', 'Gallery'],
        video: ['Vídeo', 'Video'],
        audio: ['Áudio', 'Audio'],
        videoplaylist: ['Playlist de Vídeos', 'Video Playlist'],
        playlist: ['Playlist de Áudio', 'Audio Playlist'],
        accordion: ['Sanfona', 'Accordion'],
        tabs: ['Abas', 'Tabs'],
      };
      mediaGroup.querySelectorAll('.sage-palette-tile[data-sage-type]').forEach((tile) => {
        const type = tile.getAttribute('data-sage-type');
        const translations = mediaNames[type];
        const label = tile.querySelector('span:not(.sage-palette-icon)');
        const desired = translations && translations[language === 'en_US' ? 1 : 0];
        if (label && desired && label.textContent !== desired) label.textContent = desired;
      });
    }
    // Provider identity is never inferred from translated labels or tile order.
    root.querySelectorAll('.sage-palette-tile[data-sage-type]').forEach(tile => {
      const candidates = widgets.filter(widget => widget.type === tile.dataset.sageType);
      const widget = candidates.find(item => item.provider === tile.dataset.sageProvider)
        || (candidates.length === 1 ? candidates[0] : null);
      const label = tile.querySelector('span:not(.sage-palette-icon)');
      if (!widget || !label) return;
      const name = localizedEntry('widget:' + widget.id, language === 'en_US' ? widget.en : widget.pt);
      const description = localizedEntry('widget-description:' + widget.id, language === 'en_US' ? widget.en_description : widget.pt_description);
      if (label.textContent !== name) label.textContent = name;
      if (tile.title !== description) tile.title = description;
    });
    // Fixed presentation-only labels, with idempotent assignments to avoid MutationObserver loops.
    root.querySelectorAll('.sage-viewport-caption span').forEach((label) => {
      const before = label.textContent;
      const suffix =
        / \u00b7 (?:Pr\u00e9via aproximada \/ Approximate preview|Approximate preview|Pr\u00e9via aproximada)$/;
      const after = before.replace(
        suffix,
        ' \u00b7 ' + (language === 'en_US' ? 'Approximate preview' : 'Pr\u00e9via aproximada'),
      );
      if (after !== before) label.textContent = after;
    });
    root.querySelectorAll('.sage-builder-admin-wrap > h2 > small').forEach((status) => {
      const before = status.textContent;
      const after =
        language === 'en_US'
          ? before.replace('rascunho ou p\u00e1gina de testes', 'draft or test page')
          : before.replace('draft or test page', 'rascunho ou p\u00e1gina de testes');
      if (after !== before) status.textContent = after;
    });
    const scope = root.matches?.('.sage-builder-admin-wrap') ? root : root;
    scope
      .querySelectorAll(
        'input[type="submit"],[title],input[placeholder],input[type="button"],[aria-label]',
      )
      .forEach((el) => {
        if (excluded(el)) return;
        for (const attr of ['value', 'placeholder', 'title', 'aria-label']) {
          if (attr === 'value' && !['submit', 'button'].includes(el.type)) continue;
          if (!el.hasAttribute(attr)) continue;
          const before = el.getAttribute(attr),
            after = translateText(before);
          if (before !== after) el.setAttribute(attr, after);
        }
      });
  }
  let appliedLanguage = null;
  function applyWordPressLocale() {
    if (appliedLanguage === language || !window.wp?.i18n?.setLocaleData) return;
    catalogs.forEach(catalog => {
      const messages = {};
      let domain = '';
      (catalog.entries || []).forEach(entry => {
        domain = entry.domain;
        const messageKey = entry.context ? entry.context + '\u0004' + entry.msgid : entry.msgid;
        messages[messageKey] = [language === 'en_US' ? entry.en : entry.pt];
      });
      if (domain) {
        messages[''] = { domain, lang: language, 'plural-forms': language === 'pt_BR' ? 'nplurals=2; plural=(n > 1);' : 'nplurals=2; plural=(n != 1);' };
        window.wp.i18n.setLocaleData(messages, domain);
      }
    });
    appliedLanguage = language;
  }
  let waiting = false;
  function refresh() {
    if (waiting) return;
    waiting = true;
    queueMicrotask(() => {
      waiting = false;
      applyWordPressLocale();
      for (const zone of zones()) translate(zone);
    });
  }
  let preferenceInFlight = false;
  let preferenceWanted = null;
  let preferenceStatus = null;
  function showPreferenceStatus(ok) {
    const pt = ok
      ? 'A preferência de idioma será aplicada às mensagens do servidor na próxima requisição.'
      : 'Não foi possível guardar a preferência no servidor. A interface local continua traduzida.';
    const en = ok
      ? 'The language preference will apply to server messages on the next request.'
      : 'The server preference could not be saved. The local interface remains translated.';
    if (!preferenceStatus) {
      preferenceStatus = document.createElement('span');
      preferenceStatus.setAttribute('role', 'status');
      preferenceStatus.className = 'sage-language-status';
      (select.closest('.sage-language-switch') || select.parentElement).appendChild(preferenceStatus);
    }
    preferenceStatus.textContent = localizedEntry('editor-ui:' + pt, language === 'en_US' ? en : pt);
  }
  async function savePreference(next) {
    if (typeof window.fetch !== 'function' || !integration.languageUrl || !integration.languageNonce) return;
    preferenceWanted = next;
    if (preferenceInFlight) return;
    preferenceInFlight = true;
    while (preferenceWanted) {
      const requested = preferenceWanted;
      preferenceWanted = null;
      try {
        const endpoint = new URL(integration.languageUrl, window.location.href);
        if (endpoint.origin !== window.location.origin) throw new Error('Different origin');
        const response = await window.fetch(endpoint.href, {
          method: 'POST', credentials: 'same-origin',
          headers: {'Content-Type': 'application/x-www-form-urlencoded'},
          body: new URLSearchParams({action: 'sage_builder_locale', nonce: integration.languageNonce, locale: requested}).toString(),
        });
        const result = await response.json();
        if (!response.ok || !result.success || result.data?.locale !== requested) throw new Error('Preference not confirmed');
        integration.savedLocale = requested;
        if (!preferenceWanted && language === requested) showPreferenceStatus(true);
      } catch (_) {
        if (!preferenceWanted && language === requested) showPreferenceStatus(false);
      }
    }
    preferenceInFlight = false;
  }
  // Editor-only API: callers translate reviewed UI literals, never stored data.
  window.SageBuilderTranslate = text => {
    applyWordPressLocale();
    const message = String(text), entry = byMessage.get(message);
    if (!entry) return translateText(message);
    return localizedEntry(entry.context, language === 'en_US' ? entry.en : entry.pt);
  };
  const observer = new MutationObserver(refresh);
  observer.observe(document.body, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['title','aria-label','placeholder'] });
  select.addEventListener('change', () => {
    language = select.value === 'en_US' ? 'en_US' : 'pt_BR';
    try {
      localStorage.setItem(key, language);
    } catch (e) {}
    refresh();
    savePreference(language);
  });
  refresh();
  if (storedLanguage && integration.savedLocale !== storedLanguage) savePreference(storedLanguage);
})();
