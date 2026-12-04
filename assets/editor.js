/* Human-readable, editable source for assets/editor.js. */
(async function () {
  'use strict';
  const ui = message => typeof window.SageBuilderTranslate === 'function' ? window.SageBuilderTranslate(message) : message;
  const root = document.getElementById('sage-builder-root'),
    field = document.getElementById('sage_builder_layout');
  if (!root || !field) return;
  if (window.SageBuilderResources) {
    try {
      const initialLayout=JSON.parse(field.value || '[]');
      if (window.SageBuilderResources.needsLayout(initialLayout)) await window.SageBuilderResources.layout(initialLayout);
      // Recovered drafts may contain widgets absent from the saved page.
      const form=field.closest('form');
      const key='sage-mixed-draft:'+form?.querySelector('[name="sage_page_id"]')?.value+':'+form?.querySelector('[name="_wpnonce"]')?.value;
      let rawDraft=null; try { rawDraft=sessionStorage.getItem(key); } catch(ignore) {}
      if (rawDraft) {
        let draft; try { draft=JSON.parse(rawDraft); } catch(ignore) { draft=null; }
        if (window.SageBuilderResources.needsLayout(draft?.state?.items)) await window.SageBuilderResources.layout(draft.state.items);
      }
    } catch(error) {
      const message=document.createElement('p'); message.setAttribute('role','alert');
      message.textContent=ui("Não foi possível inicializar o editor: ")+error.message;
      root.appendChild(message); return;
    }
  }
  const SAGE_FREE_WIDGET_TYPES = new Set([
    'heading',
    'text',
    'button',
    'image',
    'gallery',
    'divider',
    'spacer',
    'columns',
    'grid',
    'video',
    'audio',
    'iconbox',
    'iconlist',
    'socialicons',
    'starrating',
    'imagecompare',
    'simpletable',
    'blockquote',
    'breadcrumbs',
    'sitelogo',
    'locationmap',
    'businesshours',
    'contactcard',
    'backtotop',
    'sectionanchor',
    'eventcard',
    'printpage',
    'sectionindex',
    'simplefaq',
    'noticebox',
    'teamprofile',
    'simplesteps',
    'filedownload',
    'codesnippet',
    'free_custom_html',
    'free_shortcode',
    'shared_component',
    'sidebar_drawer',
  ]);
  let paletteDragging=null,paletteInsert=null;
  let items = [],
    sageLayoutValid = true;
  try {
    items = JSON.parse(root.dataset.layout || '[]');
    if (!Array.isArray(items)) throw new Error('layout not array');
  } catch (e) {
    sageLayoutValid = false;
    items = [];
    const saveForm = field.closest('form');
    if (saveForm)
      saveForm.addEventListener('submit', (event) => {
        event.preventDefault();
        alert(ui("Layout inválido no banco de dados. Salvamento bloqueado para proteger os blocos."));
      });
  }
  if (!sageLayoutValid) {
    const warning = document.createElement('div');
    warning.className = 'notice notice-error';
    warning.textContent =
      ui("ATENÇÃO: JSON armazenado inválido. Não salve: procure uma cópia de segurança.");
    root.before(warning);
  }
  const labels = {
    heading: 'Título',
    text: 'Texto',
    button: 'Botão',
    image: 'Imagem',
    gallery: 'Galeria',
    divider: 'Divisor',
    spacer: 'Espaço',
    columns: 'Contêiner / Colunas',
    grid: 'Grade Profissional',
    video: 'Vídeo',
    audio: 'Áudio',
    iconbox: 'Caixa de ícone',
    iconlist: 'Lista de ícones',
    socialicons: 'Ícones sociais',
    starrating: 'Avaliação por Estrelas',
    imagecompare: 'Comparação de Imagens',
    simpletable: 'Tabela Simples',
    blockquote: 'Citações',
    breadcrumbs: 'Breadcrumbs',
    sitelogo: 'Logotipo do Site',
    locationmap: 'Mapa de Localização',
    businesshours: 'Horário de Funcionamento',
    contactcard: 'Cartão de Contato',
    backtotop: 'Voltar ao Topo',
    sectionanchor: 'Marcador de Âncora',
    eventcard: 'Cartão de Evento',
    printpage: 'Imprimir Página',
    sectionindex: 'Índice de Navegação',
    simplefaq: 'Perguntas Frequentes Free',
    noticebox: 'Aviso Informativo',
    teamprofile: 'Perfil de Equipe Free',
    simplesteps: 'Passo a Passo Free',
    filedownload: 'Arquivo para Download Free',
    codesnippet: 'Bloco de Código Free',
    free_custom_html: 'Custom HTML — HTML personalizado',
    free_shortcode: 'Shortcode — Código curto',
    shared_component: 'Componente sincronizado Pro',
    sidebar_drawer: 'Sidebar Recolhível',
    pricing: 'Tabela de Preços',
    accordion: 'Sanfona',
    tabs: 'Abas',
    testimonial: 'Depoimento',
    notice: 'Aviso',
    progress: 'Barra de Progresso',
    countdown: 'Contagem Regressiva',
    flipbox: 'Flip Box 3D',
    carousel: 'Carrossel Avançado',
    hotspot: 'Hotspots Interativos',
    contact: 'Formulário de Contato Pro',
    tooltip: 'Tooltip / Dica Interativa Pro',
    modal: 'Popup / Modal Pro',
    timeline: 'Linha do Tempo Pro',
    compare: 'Comparação Antes / Depois Pro',
    circle: 'Progresso Circular Pro',
    rating: 'Avaliação por Estrelas Pro',
    animated: 'Texto Animado Pro',
    badge: 'Etiqueta Pro',
    highlightbox: 'Caixa de Destaque Pro',
    quotecard: 'Citação Pro',
    trustseal: 'Selo de Confiança Pro',
    alertstrip: 'Faixa de Alerta Pro',
    infocard: 'Cartão Informativo Pro',
    stepbadge: 'Etapa Numerada Pro',
    progressbar: 'Barra de Progresso Pro',
    captiondivider: 'Divisor com Legenda Pro',
    trendmetric: 'Variação Percentual Pro',
    discountmeter: 'Indicador de Desconto Pro',
    goaltracker: 'Meta Atingida Pro',
    ringmeter: 'Medidor Circular Pro',
    trafficlight: 'Semáforo de Status Pro',
    priorityflag: 'Indicador de Prioridade Pro',
    deadlinebadge: 'Prazo Restante Pro',
    stockmeter: 'Indicador de Estoque Pro',
    satisfaction: 'Satisfação do Cliente Pro',
    batterylevel: 'Nível de Bateria Pro',
    wifisignal: 'Sinal Wi-Fi Pro',
    heartscore: 'Avaliação por Corações Pro',
    qualityscale: 'Escala de Qualidade Pro',
    riskscale: 'Escala de Risco Pro',
    occupancy: 'Indicador de Ocupação Pro',
    moodscale: 'Escala de Humor Pro',
    speedometer: 'Velocímetro Pro',
    medalrank: 'Classificação por Medalhas Pro',
    servicestatus: 'Disponibilidade de Serviço Pro',
    projectstatus: 'Status de Projeto Pro',
    deliverystatus: 'Status de Entrega Pro',
    paymentstatus: 'Status de Pagamento Pro',
    approvalstatus: 'Status de Aprovação Pro',
    verificationstatus: 'Status de Verificação Pro',
    slastatus: 'Indicador de SLA Pro',
    connectionstatus: 'Status de Conexão Pro',
    backupstatus: 'Status de Backup Pro',
    maintenancestatus: 'Status de Manutenção Pro',
    publicationstatus: 'Status de Publicação Pro',
    syncstatus: 'Status de Sincronização Pro',
    auditstatus: 'Status de Auditoria Pro',
    deploymentstatus: 'Status de Implantação Pro',
    homologationstatus: 'Status de Homologação Pro',
    reviewstatus: 'Status de Revisão Pro',
    enrollmentstatus: 'Status de Inscrição Pro',
    supportstatus: 'Status de Atendimento Pro',
    npsscore: 'Pontuação NPS Pro',
    safetyindex: 'Índice de Segurança Pro',
    reliability: 'Índice de Confiabilidade Pro',
    thermogauge: 'Termômetro Vertical Pro',
    gradient: 'Título Gradiente Pro',
    floating: 'Botão Flutuante Pro',
    copybutton: 'Botão Copiar Pro',
    featurelist: 'Lista de Benefícios Pro',
    profilecard: 'Cartão de Perfil Pro',
    statcard: 'Cartão de Estatísticas Pro',
    datatable: 'Tabela de Dados Pro',
    searchbar: 'Barra de Pesquisa Pro',
    whatsapp: 'Botão WhatsApp Pro',
    downloadbutton: 'Botão Download Pro',
    ticker: 'Faixa de Notícias Pro',
    divider: 'Separador Decorativo Pro',
    signal: 'Indicador de Nível Pro',
    steps: 'Etapas / Steps Pro',
    counter: 'Contador',
    navmenu: 'Menu de Navegação',
    'pro-gallery': 'Galeria de Imagens Pro',
    cta: 'Chamada para Ação (CTA)',
  };
  function sageDrawerIcons() {
    return {
      'none': '',
      'seedling': 'M12 21V11M12 15C5 15 3 10 3 5c6 0 9 3 9 8M12 11c0-6 4-9 9-9 0 6-3 10-9 10',
      'book': 'M12 6C8 3 4 3 2 4v15c4-1 7 0 10 2 3-2 6-3 10-2V4c-2-1-6-1-10 2zm0 0v15',
      'laptop': 'M4 3h16v14H4zM2 21h20l-2-4H4z',
      'chart': 'M3 21V16h3v5M10 21V9h3v12M17 21V3h3v18',
      'layers': 'M2 7l10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5',
      'medal': 'M7 15l-2 7 7-3 7 3-2-7M12 2l3 2 4 1 1 4-1 4-4 2-3 2-3-2-4-2-1-4 1-4 4-1z',
      'trophy':
        'M7 2h10v7c0 4-2 6-5 6s-5-2-5-6zM7 4H2v4c0 3 2 4 6 4M17 4h5v4c0 3-2 4-6 4M12 15v6M7 22h10',
      'crown': 'M2 5l5 5 5-8 5 8 5-5-3 15H5zM5 23h14',
      'home': 'M2 11L12 2l10 9M5 10v12h14V10M9 22v-8h6v8',
      'star': 'M12 2l3 6 7 1-5 5 1 8-6-4-6 4 1-8-5-5 7-1z',
      'arrow': 'M3 12h18M14 5l7 7-7 7',
    };
  }
  function sageDrawerIconNames() {
    return [
      ['none', 'Sem ícone'],
      ['seedling', 'Broto'],
      ['book', 'Livro'],
      ['laptop', 'Computador'],
      ['chart', 'Progresso'],
      ['layers', 'Camadas'],
      ['medal', 'Medalha'],
      ['trophy', 'Troféu'],
      ['crown', 'Coroa'],
      ['home', 'Início'],
      ['star', 'Estrela'],
      ['arrow', 'Seta'],
    ];
  }
  function sageDrawerSvg(name) {
    const paths = sageDrawerIcons();
    const path = Object.hasOwn(paths, name) ? paths[name] : '';
    if (!path) return make('span', { 'aria-hidden': 'true' });
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    [
      ['viewBox', '0 0 24 24'],
      ['aria-hidden', 'true'],
      ['focusable', 'false'],
      ['fill', 'none'],
      ['stroke', 'currentColor'],
      ['stroke-width', '1.7'],
      ['stroke-linecap', 'round'],
      ['stroke-linejoin', 'round'],
      ['class', 'sage-drawer-svg'],
    ].forEach(([key, value]) => svg.setAttribute(key, value));
    const shape = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    shape.setAttribute('d', path);
    svg.appendChild(shape);
    return svg;
  }
  function sageDrawerImageUrl(value) {
    if (
      typeof value !== 'string' ||
      !/^https?:\/\//i.test(value) ||
      /[\\\s\x00-\x1f\x7f]/.test(value) ||
      value.length > 2000
    )
      return '';
    try {
      const url = new URL(value);
      return ['https:', 'http:'].includes(url.protocol) ? value : '';
    } catch (error) {
      return '';
    }
  }
  function sageDrawerItemIcon(b, index) {
    const defaults = ['seedling', 'book', 'laptop', 'chart', 'layers', 'medal', 'trophy', 'crown'];
    const icons = String(b.sidebarIcons || '').split(/\r?\n/);
    const name = b.sidebarIcons ? icons[index] : undefined;
    return name === undefined
      ? defaults[index] || 'book'
      : Object.hasOwn(sageDrawerIcons(), name)
        ? name
        : 'none';
  }
  function sageDrawerPreset(b, target, onlyDefaults = false) {
    const classic = {
      sidebarBg: '#f8fafc',
      sidebarTitleColor: '#222222',
      sidebarTextColor: '#222222',
      sidebarLinkColor: '#d00000',
      sidebarLinkHover: '#2563eb',
    };
    const cards = {
      sidebarBg: '#edf2f7',
      sidebarTitleColor: '#ffffff',
      sidebarTextColor: '#dbeafe',
      sidebarLinkColor: '#132235',
      sidebarLinkHover: '#2563eb',
    };
    const next = target === 'cards' ? cards : classic,
      prior = target === 'cards' ? classic : cards;
    const aliases = {
      sidebarBg: 'background',
      sidebarTitleColor: 'color',
      sidebarTextColor: 'color',
    };
    Object.entries(next).forEach(([key, value]) => {
      const previous = b[key] || (aliases[key] ? b[aliases[key]] : '');
      if (
        !onlyDefaults ||
        typeof previous !== 'string' ||
        previous === '' ||
        previous.toLowerCase() === prior[key]
      )
        b[key] = value;
    });
  }
  function sageDrawerMediaField(panel, b, key, label) {
    const field = textField(panel, b, key, label, 'url');
    const actions = make('div', { className: 'sage-drawer-media-actions' });
    const choose = make('button', { type: 'button', className: 'button' }, 'Selecionar imagem');
    choose.onclick = () => {
      if (!window.wp || !wp.media)
        return alert(ui("Biblioteca de mídia indisponível. Cole a URL da imagem no campo acima."));
      const frame = wp.media({
        title: label,
        button: { text: 'Usar imagem' },
        multiple: false,
        library: { type: 'image' },
      });
      frame.on('select', () => {
        const selected = frame.state().get('selection').first();
        if (!selected) return;
        const url = sageDrawerImageUrl(selected.toJSON().url || '');
        if (!url) return;
        remember();
        b[key] = url;
        field.value = url;
        sync();
        refreshBlock();
      });
      frame.open();
    };
    const clear = make('button', { type: 'button', className: 'button' }, 'Remover imagem');
    clear.onclick = () => {
      remember();
      b[key] = '';
      field.value = '';
      sync();
      refreshBlock();
    };
    actions.appendChild(choose);
    actions.appendChild(clear);
    panel.appendChild(actions);
  }
  function sageDrawerModelControls(panel, b) {
    const label = make('label', {}, 'Modelo visual');
    const select = make('select', { 'data-sage-drawer-design': 'true' });
    [
      ['classic', 'Clássico (atual)'],
      ['cards', 'Premium'],
    ].forEach(([value, text]) => select.appendChild(make('option', { value }, text)));
    select.value = b.sidebarDesign === 'cards' ? 'cards' : 'classic';
    select.onchange = () => {
      remember();
      sageDrawerPreset(b, select.value, true);
      b.sidebarDesign = select.value;
      sync();
      draw();
    };
    label.appendChild(select);
    panel.appendChild(label);
    if (b.sidebarDesign !== 'cards') return;
    panel.appendChild(
      make(
        'p',
        { className: 'description' },
        'Modelo de cards totalmente disponível na Free. Escolha as imagens, ícones e cores; os links existentes são mantidos.',
      ),
    );
    sageDrawerMediaField(panel, b, 'sidebarHeaderImage', 'Imagem de fundo do cabeçalho');
    sageDrawerMediaField(panel, b, 'sidebarLogoImage', 'Logo do cabeçalho (opcional)');
    const headerIconSelect = selectField(
      panel,
      b,
      'sidebarHeaderIcon',
      'Ícone do cabeçalho quando não houver logo',
      sageDrawerIconNames(),
    );
    headerIconSelect.value = b.sidebarHeaderIcon || 'book';
    textField(panel, b, 'sidebarSubtitle', 'Subtítulo (opcional)');
    sageDrawerMediaField(panel, b, 'sidebarFooterImage', 'Imagem decorativa do rodapé (opcional)');
    panel.appendChild(make('h4', {}, 'Ícones dos links'));
    String(b.sidebarLinks || '')
      .split(/\r?\n/)
      .slice(0, 20)
      .forEach((line, index) => {
        const name = line.split('|')[0].trim();
        if (!name) return;
        const row = make('label', {}, String(index + 1) + '. ' + name.slice(0, 80));
        const input = make('select', { 'data-sage-drawer-item-icon': String(index) });
        sageDrawerIconNames().forEach(([value, text]) =>
          input.appendChild(make('option', { value }, text)),
        );
        input.value = sageDrawerItemIcon(b, index);
        input.onchange = () => {
          remember();
          const total = Math.min(20, String(b.sidebarLinks || '').split(/\r?\n/).length);
          const icons = Array.from({ length: total }, (_, i) => sageDrawerItemIcon(b, i));
          icons[index] = input.value;
          b.sidebarIcons = icons.join('\n');
          sync();
          refreshBlock();
        };
        row.appendChild(input);
        panel.appendChild(row);
      });
    const reload = make(
      'button',
      { type: 'button', className: 'button' },
      'Atualizar lista de ícones após editar os links',
    );
    reload.onclick = () => {
      sync();
      draw();
    };
    panel.appendChild(reload);
  }
  function sageDrawerCardRanges(panel, b) {
    const reset = make(
      'button',
      { type: 'button', className: 'button' },
      'Aplicar paleta azul do modelo',
    );
    reset.onclick = () => {
      remember();
      sageDrawerPreset(b, 'cards');
      sync();
      draw();
    };
    panel.appendChild(reset);
    [
      ['sidebarOverlayOpacity', 'Intensidade do overlay (%)', 65, 0, 100],
      ['sidebarCardRadius', 'Cantos dos cards (px)', 18, 0, 50],
      ['sidebarCardPadding', 'Padding interno dos cards (px)', 18, 8, 40],
      ['sidebarCardGap', 'Espaçamento entre cards (px)', 12, 0, 40],
      ['sidebarHeaderPadding', 'Padding do cabeçalho (px)', 28, 12, 80],
      ['sidebarFooterHeight', 'Altura do rodapé (px)', 110, 0, 280],
    ].forEach(([key, text, fallback, min, max]) => {
      const label = make('label', {}, text),
        input = make('input', { type: 'number', min: String(min), max: String(max) });
      input.value = String(b[key] ?? fallback);
      let editing = false;
      const update = () => {
        if (!editing) {
          remember();
          editing = true;
        }
        b[key] = Math.max(min, Math.min(max, Number(input.value) || 0));
        sync();
        refreshBlock();
      };
      input.addEventListener('input', update);
      input.addEventListener('change', () => {
        update();
        input.value = String(b[key]);
        editing = false;
      });
      label.appendChild(input);
      panel.appendChild(label);
    });
    const shadowSelect = selectField(panel, b, 'sidebarCardShadow', 'Sombra dos cards', [
      ['none', 'Sem sombra'],
      ['soft', 'Suave'],
      ['medium', 'Média'],
    ]);
    shadowSelect.value = b.sidebarCardShadow || 'soft';
  }
  function sageDrawerCardsPreview(b) {
    const n = make('aside', { className: 'sage-drawer-editor-preview sage-drawer-preview-cards' });
    n.style.maxWidth = Math.max(220, Math.min(640, Number(b.sidebarWidth) || 380)) + 'px';
    const colors = {};
    sageDrawerPalette(b).forEach(([key, , fallback, alias]) => {
      colors[key] = sageDrawerColor(b, key, fallback, alias);
    });
    const vars = {
      sidebarBg: '--sage-sb-bg',
      sidebarTitleColor: '--sage-sb-title',
      sidebarTextColor: '--sage-sb-text',
      sidebarBorderColor: '--sage-sb-border',
      sidebarLinkColor: '--sage-sb-link',
      sidebarLinkHover: '--sage-sb-hover',
      sidebarOverlayColor: '--sage-card-overlay',
      sidebarSubtitleColor: '--sage-card-subtitle',
      sidebarDividerColor: '--sage-card-divider',
      sidebarCardBg: '--sage-card-bg',
      sidebarCardAccent: '--sage-card-accent',
      sidebarIconColor: '--sage-card-icon',
      sidebarArrowColor: '--sage-card-arrow',
      sidebarCardHoverBg: '--sage-card-hover-bg',
      sidebarFooterColor: '--sage-card-footer',
    };
    Object.entries(vars).forEach(([key, css]) => n.style.setProperty(css, colors[key]));
    const toggle = make(
      'span',
      { className: 'sage-drawer-preview-toggle', 'aria-hidden': 'true' },
      '☰',
    );
    toggle.style.backgroundColor = colors.sidebarButtonBg;
    toggle.style.color = colors.sidebarButtonText;
    n.appendChild(toggle);
    [
      ['sidebarCardRadius', '--sage-card-radius', 18, 0, 50],
      ['sidebarCardPadding', '--sage-card-padding', 18, 8, 40],
      ['sidebarCardGap', '--sage-card-gap', 12, 0, 40],
      ['sidebarHeaderPadding', '--sage-card-header-padding', 28, 12, 80],
      ['sidebarFooterHeight', '--sage-card-footer-height', 110, 0, 280],
    ].forEach(([key, css, fallback, min, max]) =>
      n.style.setProperty(
        css,
        Math.max(min, Math.min(max, Number(b[key] ?? fallback) || 0)) + 'px',
      ),
    );
    n.style.setProperty(
      '--sage-card-overlay-opacity',
      String(Math.max(0, Math.min(100, Number(b.sidebarOverlayOpacity ?? 65))) / 100),
    );
    n.style.setProperty(
      '--sage-card-shadow',
      {
        none: 'none',
        soft: '0 5px 20px rgba(15,35,58,.08)',
        medium: '0 8px 28px rgba(15,35,58,.18)',
      }[b.sidebarCardShadow || 'soft'] || 'none',
    );
    const hero = make('header', { className: 'sage-drawer-hero' });
    const bg = sageDrawerImageUrl(b.sidebarHeaderImage);
    if (bg)
      hero.appendChild(make('img', { className: 'sage-drawer-hero-image', src: bg, alt: '' }));
    hero.appendChild(
      make('span', { className: 'sage-drawer-hero-overlay', 'aria-hidden': 'true' }),
    );
    const content = make('div', { className: 'sage-drawer-hero-content' });
    const logo = sageDrawerImageUrl(b.sidebarLogoImage);
    if (logo)
      content.appendChild(make('img', { className: 'sage-drawer-hero-logo', src: logo, alt: '' }));
    else {
      const icon = sageDrawerSvg(b.sidebarHeaderIcon || 'book');
      icon.classList.add('sage-drawer-hero-symbol');
      content.appendChild(icon);
    }
    content.appendChild(make('h3', {}, b.sidebarTitle || 'Menu lateral'));
    if (b.sidebarSubtitle)
      content.appendChild(make('p', { className: 'sage-drawer-subtitle' }, b.sidebarSubtitle));
    const divider = make('div', { className: 'sage-drawer-divider' });
    divider.appendChild(make('span', {}));
    divider.appendChild(sageDrawerSvg('book'));
    divider.appendChild(make('span', {}));
    content.appendChild(divider);
    if (b.sidebarText)
      content.appendChild(make('p', { className: 'sage-drawer-description' }, b.sidebarText));
    hero.appendChild(content);
    n.appendChild(hero);
    const nav = make('div', { className: 'sage-drawer-card-list' });
    String(b.sidebarLinks || '')
      .split(/\r?\n/)
      .slice(0, 20)
      .forEach((line, index) => {
        const parts = line.split('|');
        if (parts.length < 2 || !parts[0].trim()) return;
        const card = make('div', { className: 'sage-drawer-card' }),
          icon = make('span', { className: 'sage-drawer-card-icon' });
        icon.appendChild(sageDrawerSvg(sageDrawerItemIcon(b, index)));
        card.appendChild(icon);
        card.appendChild(make('span', { className: 'sage-drawer-card-label' }, parts[0].trim()));
        card.appendChild(make('span', { className: 'sage-drawer-card-arrow' }, '›'));
        nav.appendChild(card);
      });
    n.appendChild(nav);
    const footer = make('div', { className: 'sage-drawer-card-footer' });
    const footerUrl = sageDrawerImageUrl(b.sidebarFooterImage);
    if (footerUrl)
      footer.appendChild(
        make('img', { className: 'sage-drawer-footer-image', src: footerUrl, alt: '' }),
      );
    else footer.appendChild(make('div', { className: 'sage-drawer-preview-wave' }));
    n.appendChild(footer);
    return n;
  }

  // Shared drawer palette for the inspector and its live editor preview.
  function sageDrawerPalette(item = {}) {
    const palette = [
      ['sidebarBg', 'Fundo da barra', '#f8fafc', 'background'],
      ['sidebarTitleColor', 'Cor do título', '#222222', 'color'],
      ['sidebarTextColor', 'Cor da descrição', '#222222', 'color'],
      ['sidebarLinkColor', 'Cor dos links', '#d00000', ''],
      ['sidebarLinkHover', 'Cor dos links ao passar o mouse', '#2563eb', ''],
      ['sidebarBorderColor', 'Cor da borda', '#dbe3ef', 'borderColor'],
      ['sidebarButtonBg', 'Fundo do botão', '#2563eb', ''],
      ['sidebarButtonText', 'Cor do ícone', '#ffffff', ''],
    ];
    if (item.sidebarDesign === 'cards') {
      const defaults = {
        sidebarBg: '#edf2f7',
        sidebarTitleColor: '#ffffff',
        sidebarTextColor: '#dbeafe',
        sidebarLinkColor: '#132235',
      };
      palette.forEach((row) => {
        if (defaults[row[0]]) row[2] = defaults[row[0]];
      });
      palette.push(
        ['sidebarOverlayColor', 'Cor do overlay', '#102338', ''],
        ['sidebarSubtitleColor', 'Cor do subtítulo', '#dbeafe', ''],
        ['sidebarDividerColor', 'Cor do divisor', '#a8c6e8', ''],
        ['sidebarCardBg', 'Fundo dos cards', '#ffffff', ''],
        ['sidebarCardAccent', 'Acento lateral dos cards', '#0ea5e9', ''],
        ['sidebarIconColor', 'Cor dos ícones dos links', '#4386b5', ''],
        ['sidebarArrowColor', 'Cor das setas', '#64748b', ''],
        ['sidebarCardHoverBg', 'Fundo do card ao passar o mouse', '#eff6ff', ''],
        ['sidebarFooterColor', 'Cor da onda decorativa', '#244b73', ''],
      );
    }
    return palette;
  }
  function sageDrawerColor(item, key, fallback, alias = '') {
    for (const value of [item[key], alias ? item[alias] : '']) {
      if (typeof value !== 'string') continue;
      if (/^#[0-9a-f]{6}$/i.test(value)) return value;
      if (/^#[0-9a-f]{3}$/i.test(value))
        return (
          '#' +
          value
            .slice(1)
            .split('')
            .map((c) => c + c)
            .join('')
        );
    }
    return fallback;
  }
  function sageDrawerPreview(b) {
    if (b.sidebarDesign === 'cards') return sageDrawerCardsPreview(b);
    const n = make('aside', { className: 'sage-drawer-editor-preview' });
    const colors = {};
    sageDrawerPalette(b).forEach(([key, , fallback, alias]) => {
      colors[key] = sageDrawerColor(b, key, fallback, alias);
    });
    n.style.backgroundColor = colors.sidebarBg;
    n.style.color = colors.sidebarTextColor;
    n.style.borderColor = colors.sidebarBorderColor;
    n.style.setProperty('--sage-drawer-preview-link', colors.sidebarLinkColor);
    n.style.setProperty('--sage-drawer-preview-hover', colors.sidebarLinkHover);
    const icon = make(
      'span',
      { className: 'sage-drawer-preview-icon', 'aria-hidden': 'true' },
      '☰',
    );
    icon.style.backgroundColor = colors.sidebarButtonBg;
    icon.style.color = colors.sidebarButtonText;
    const title = make('strong', {}, b.sidebarTitle || 'Menu lateral');
    title.style.color = colors.sidebarTitleColor;
    const description = make(
      'p',
      {},
      b.sidebarText || 'Menu que abre e fecha na página publicada.',
    );
    description.style.color = colors.sidebarTextColor;
    n.appendChild(icon);
    n.appendChild(title);
    n.appendChild(description);
    String(b.sidebarLinks || '')
      .split(/\r?\n/)
      .slice(0, 20)
      .forEach((line) => {
        const label = line.split('|')[0].trim();
        if (label) n.appendChild(make('div', { className: 'sage-drawer-preview-link' }, label));
      });
    n.appendChild(
      make(
        'p',
        { className: 'description' },
        b.sidebarScope === 'site'
          ? 'Em todo o site após salvar como administrador e publicar a página de origem.'
          : 'Somente nesta página.',
      ),
    );
    return n;
  }
  function sageDrawerStyleControls(panel, b) {
    panel.appendChild(make('h4', {}, 'Estilo'));
    panel.appendChild(
      make(
        'p',
        { className: 'description' },
        'Cores da barra lateral. Confira na prévia e salve no Sage Builder para aplicar no site.',
      ),
    );
    sageDrawerPalette(b).forEach(([key, label, fallback, alias]) => {
      const wrap = make('label', {}, label);
      const input = make('input', { type: 'color', 'data-sage-drawer-color': key });
      input.value = sageDrawerColor(b, key, fallback, alias);
      let editing = false;
      const update = () => {
        if (!editing) {
          remember();
          editing = true;
        }
        b[key] = sageDrawerColor({ [key]: input.value }, key, fallback);
        sync();
        refreshBlock();
      };
      input.addEventListener('input', update);
      input.addEventListener('change', () => {
        update();
        editing = false;
      });
      wrap.appendChild(input);
      panel.appendChild(wrap);
    });
    if (b.sidebarDesign === 'cards') sageDrawerCardRanges(panel, b);
  }
  let selected = -1,
    selectedExtensionPath = null,
    extensionSession = null,
    device = 'desktop',
    history = [],
    future = [];
  // Keep operation identities outside the layout JSON. Indexes refer to the saved hash.
  const pricingOrigins = new WeakMap();
  const mixedSources = new WeakMap();
  const mixedSaveEnabled = () => [1, '1', true].includes(window.SageBuilder08?.mixedSave);
  function mixedEnvelope() {
    return { version: 1, entries: layoutEntries(items).map(([item, path]) =>
      ({ path, source: mixedSources.get(item) ?? null })) };
  }
  function mixedEditable(item) {
    if (!mixedSaveEnabled()) return false;
    if (item?.type === 'pricing') return sagePricingSaveAvailable() && pricingOrigins.has(item);
    return structuredTypes.includes(item?.type) && structuredSaveAvailable(item.type) && pricingOrigins.has(item);
  }
  function canMoveItem(item) {
    return SAGE_FREE_WIDGET_TYPES.has(item?.type) || mixedEditable(item);
  }
  const deletedPricing = new Set();
  const deletedCellPricing = new Map();
  const structuredTypes = ['accordion', 'tabs', 'cta', 'testimonial', 'notice', 'progress', 'counter', 'countdown', 'flipbox', 'carousel', 'hotspot', 'contact', 'tooltip', 'modal', 'timeline', 'compare', 'circle', 'rating', 'animated', 'badge', 'divider', 'highlightbox', 'quotecard', 'trustseal', 'alertstrip', 'infocard', 'stepbadge', 'progressbar', 'captiondivider', 'trendmetric', 'discountmeter', 'goaltracker', 'ringmeter', 'thermogauge', 'trafficlight', 'priorityflag', 'deadlinebadge', 'stockmeter', 'satisfaction', 'batterylevel', 'wifisignal', 'heartscore', 'qualityscale', 'riskscale', 'occupancy', 'moodscale', 'speedometer', 'medalrank', 'servicestatus', 'projectstatus', 'deliverystatus', 'paymentstatus', 'approvalstatus', 'verificationstatus', 'slastatus', 'connectionstatus', 'backupstatus', 'maintenancestatus', 'publicationstatus', 'syncstatus', 'auditstatus', 'deploymentstatus', 'homologationstatus', 'reviewstatus', 'enrollmentstatus', 'supportstatus', 'npsscore', 'safetyindex', 'reliability', 'gradient', 'ticker', 'floating', 'copybutton', 'featurelist', 'profilecard', 'statcard', 'datatable', 'searchbar', 'whatsapp', 'downloadbutton', 'signal', 'steps', 'navmenu', 'pro-gallery'];
  const structuredKey = type => ({ navmenu: 'menu', 'pro-gallery': 'gallery' }[type] || type);
  const deletedStructured = new Map();
  let pricingCell = null;
  function layoutEntries(layout) {
    const entries = [];
    const visit = (list, prefix = [], depth = 0) => {
      if (!Array.isArray(list) || depth > 8) return;
      list.forEach((item, index) => {
        const path = [...prefix, index];
        entries.push([item, path]);
        if (['columns', 'grid'].includes(item?.type))
          (item.columns || []).forEach((children, cell) => visit(children, [...path, cell], depth + 1));
      });
    };
    visit(layout);
    return entries;
  }
  function itemAtPath(layout, path) {
    if (!Array.isArray(path) || path.length % 2 !== 1) return undefined;
    let item = layout[path[0]];
    for (let i = 1; i < path.length; i += 2) item = item?.columns?.[path[i]]?.[path[i+1]];
    return item;
  }
  const initialPricingLayout = JSON.parse(JSON.stringify(items));
  layoutEntries(items).forEach(([item, path]) => {
    mixedSources.set(item, path);
    if (item?.type === 'pricing') pricingOrigins.set(item, path.length === 1
      ? { action: 'original', index: path[0] } : { action: 'original', path });
    if (structuredTypes.includes(item?.type) && sageExtension(item)?.valid(item))
      pricingOrigins.set(item, { action: 'original', path });
    if (['columns', 'grid'].includes(item?.type)) pricingOrigins.set(item, { action: 'container', index: path[0] });
  });
  // Card identity belongs to the editor session, independent of pricing provenance.
  const historyCardIds = new WeakMap();
  let nextHistoryCardId = 0;
  function historyCardId(item) {
    if (!item || typeof item !== 'object') return null;
    if (!historyCardIds.has(item)) historyCardIds.set(item, ++nextHistoryCardId);
    return historyCardIds.get(item);
  }
  function historySelection() {
    const path = selectedExtensionPath || [selected];
    return historyCardId(itemAtPath(items, path));
  }
  const snapshotState = () => ({
    items,
    cards: layoutEntries(items).map(([item, path]) => [path, historyCardId(item), pricingOrigins.get(item), mixedSources.get(item)]),
    selection: historySelection(),
    deleted: [...deletedPricing],
    deletedCells: [...deletedCellPricing],
    pricingCell,
    deletedStructured: [...deletedStructured],
  });
  const snapshot = () => JSON.stringify(snapshotState());
  function restoreSnapshot(raw, preferred = null) {
    const state = typeof raw === 'string' ? JSON.parse(raw) : raw;
    items = state.items;
    const target = preferred ?? state.selection;
    selected = -1;
    selectedExtensionPath = null;
    for (const [path, id, origin, source] of state.cards) {
      if (id === null) continue;
      const item = itemAtPath(items, path);
      historyCardIds.set(item, id);
      if (Number.isInteger(id)) nextHistoryCardId = Math.max(nextHistoryCardId, id);
      if (origin) pricingOrigins.set(item, origin);
      if (source) mixedSources.set(item, source);
      if (id === target) {
        selected = path[0];
        if (sageExtension(item)) selectedExtensionPath = path;
      }
    }
    deletedPricing.clear();
    state.deleted.forEach(index => deletedPricing.add(index));
    deletedCellPricing.clear();
    state.deletedCells.forEach(([key, path]) => deletedCellPricing.set(key, path));
    pricingCell = state.pricingCell;
    deletedStructured.clear();
    state.deletedStructured.forEach(([key, value]) => deletedStructured.set(key, value));
  }
  function pricingOperations() {
    const operations = [...deletedPricing].map(index => ({ action: 'delete', index }));
    deletedCellPricing.forEach(path => operations.push({ action: 'delete', path }));
    layoutEntries(items).forEach(([item]) => {
      const origin = pricingOrigins.get(item);
      if (item.type !== 'pricing' || !origin || origin.action === 'container') return;
      const { action, path } = origin;
      if (action === 'insert') operations.push(path ? { action, path, item } : { action, item });
      if (action === 'duplicate') operations.push(path ? { action, path, item } : origin);
      if (action === 'original' && path && JSON.stringify(item) !== JSON.stringify(itemAtPath(initialPricingLayout, path)))
        operations.push({ action: 'edit', path, item });
    });
    return operations;
  }
  function structuredOperations(type) {
    const operations = [...deletedStructured.values()].filter(entry => entry.type === type)
      .map(({ path }) => ({ action: 'delete', path }));
    layoutEntries(items).forEach(([item]) => {
      const origin = pricingOrigins.get(item);
      if (item.type !== type || !origin) return;
      const { action, path } = origin;
      if (action === 'insert') operations.push({ action, path, item });
      if (action === 'duplicate') operations.push({ action, path });
      if (action === 'original' && JSON.stringify(item) !== JSON.stringify(itemAtPath(initialPricingLayout, path)))
        operations.push({ action: 'edit', path, item });
    });
    return operations;
  }
  const hasStructuredOperations = () => !mixedSaveEnabled() && structuredTypes.some(type => structuredOperations(type).length);
  function projectStructured(operations) {
    const layout = clone(initialPricingLayout);
    const groups = new Map();
    for (const operation of operations) {
      const parent = operation.action === 'insert' ? operation.path : operation.path.slice(0, -1);
      const key = JSON.stringify(parent);
      if (!groups.has(key)) groups.set(key, { parent, commands: [] });
      groups.get(key).commands.push(operation);
    }
    function apply(blocks, commands) {
      return blocks.flatMap((block, index) => {
        const matching = commands.filter(command => command.action !== 'insert' && command.path.at(-1) === index);
        const edit = matching.find(command => command.action === 'edit');
        const remaining = matching.some(command => command.action === 'delete') ? [] : [edit?.item ?? block];
        return remaining.concat(matching.filter(command => command.action === 'duplicate').map(() => block));
      }).concat(commands.filter(command => command.action === 'insert').map(command => command.item));
    }
    groups.forEach(({ parent, commands }) => {
      if (parent.length) {
        const [container, cell] = parent;
        layout[container].columns[cell] = apply(layout[container].columns[cell], commands);
      }
    });
    return groups.has('[]') ? apply(layout, groups.get('[]').commands) : layout;
  }
  // Initial empty pages can atomically save newly inserted Free and Pro blocks.
  // Existing layouts and every Pro edit/delete/duplicate retain the strict checks.
  function safeInitialMixedProjection(type, operations, projected) {
    if (initialPricingLayout.length !== 0 || !operations.every(op => op.action === 'insert' && Array.isArray(op.path) && !op.path.length)) return false;
    const freeNames = new Set(['heading','text','button','image','gallery','divider','spacer','columns','grid','video','audio','iconbox','iconlist','socialicons','sidebar_drawer','starrating','imagecompare','simpletable','blockquote','breadcrumbs','sitelogo','locationmap','businesshours','contactcard','backtotop','sectionanchor','eventcard','printpage','sectionindex','simplefaq','noticebox','teamprofile','simplesteps','filedownload','codesnippet','free_custom_html','free_shortcode','shared_component']);
    const isFreeBlock = block => freeNames.has(block?.type) && !(block?.type === 'divider' && sageExtension(block)?.valid(block));
    const onlyPro = items.filter(block => !isFreeBlock(block));
    const containsFree = items.some(block => isFreeBlock(block));
    return containsFree && onlyPro.length === operations.length
      && onlyPro.every((block, i) => block.type === type && JSON.stringify(block) === JSON.stringify(operations[i].item))
      && projected.filter(block => !isFreeBlock(block)).length === onlyPro.length;
  }
  // Pricing predates structured widgets and its editor intentionally has no valid().
  // Validate its append shape locally instead of calling a missing method.
  // The PHP Pro validator remains the authority when committing the save.
  function validQueuedPricing(original) {
    if (original?.sageResponsive && !window.SageResponsive.sanitize(original.sageResponsive)) return false;
    const item = window.SageResponsive.strip(original);
    const limits = { name: 120, price: 80, currency: 20, period: 80,
      description: 1600, features: 1600, buttonText: 100, url: 400 };
    if (!item || item.type !== 'pricing' || typeof item.highlight !== 'boolean') return false;
    const keys = Object.keys(item).sort();
    if (JSON.stringify(keys) !== JSON.stringify(['type', 'highlight', ...Object.keys(limits)].sort())) return false;
    for (const [key, max] of Object.entries(limits)) {
      if (typeof item[key] !== 'string' || [...item[key]].length > max
        || /[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/.test(item[key])) return false;
    }
    const url = item.url;
    if (url && (!/^(?:https?:\/\/[^\s/@]+|\/(?!\/)[^\s]*)/i.test(url)
      || /[\s\\]/.test(url))) return false;
    return true;
  }
  // Verify a root-level append-only batch. Existing blocks must be byte-for-byte
  // unchanged. Newly appended blocks may alternate between Free and Pro.
  // Editing, moving, deleting, or inserting inside cells is not batch-supported.
  // Distinguish a safe append-only draft from a save-ready batch. An incomplete
  // newly added Pro card must not lock its own controls or block subsequent cards.
  // Server-side validation remains mandatory before anything can be persisted.
  function pendingProAppendQueue() {
    if (items.length <= initialPricingLayout.length || items.length > 150) return null;
    for (let i = 0; i < initialPricingLayout.length; i++) {
      if (JSON.stringify(items[i]) !== JSON.stringify(initialPricingLayout[i])) return null;
    }
    const freeNames = new Set(['heading','text','button','image','gallery','divider','spacer','columns','grid','video','audio','iconbox','iconlist','socialicons','sidebar_drawer','starrating','imagecompare','simpletable','blockquote','breadcrumbs','sitelogo','locationmap','businesshours','contactcard','backtotop','sectionanchor','eventcard','printpage','sectionindex','simplefaq','noticebox','teamprofile','simplesteps','filedownload','codesnippet','free_custom_html','free_shortcode','shared_component']);
    const appended = items.slice(initialPricingLayout.length);
    if (appended.length > 150) return null;
    let proCount = 0;
    for (const item of appended) {
      if (!item || typeof item !== 'object' || Array.isArray(item)) return null;
      const origin = pricingOrigins.get(item);
      const proDivider = item.type === 'divider' && origin?.action === 'insert' && !!sageExtension(item)
        && Object.keys(item).sort().join(',') === 'accent,label,size,type,value';
      if (freeNames.has(item.type) && !proDivider) {
        if (item.type === 'columns' || item.type === 'grid') return null;
        continue;
      }
      if (!(structuredTypes.includes(item.type) || item.type === 'pricing')
        || origin?.action !== 'insert' || (origin.path || []).length !== 0
        || !(item.type === 'pricing' ? sagePricingSaveAvailable() : structuredSaveAvailable(item.type))) return null;
      proCount++;
    }
    if (!proCount) return null;
    if (deletedPricing.size || deletedCellPricing.size || deletedStructured.size) return null;
    if (structuredTypes.some(type => structuredOperations(type).some(op =>
      op.action !== 'insert' || op.path.length !== 0))) return null;
    if (pricingOperations().some(op => op.action !== 'insert' || (op.path && op.path.length))) return null;
    return appended;
  }
  function verifiedProAppendQueue() {
    const appended = pendingProAppendQueue();
    if (!appended) return null;
    for (const item of appended) {
      const origin = pricingOrigins.get(item);
      if (origin?.action !== 'insert') continue;
      if (!(item.type === 'pricing' ? validQueuedPricing(item) : sageExtension(item)?.valid(item))) return null;
    }
    return appended.map(item => ({ type: item.type, item }));
  }
  function pendingProAppendIssue() {
    const appended = pendingProAppendQueue();
    if (!appended) return null;
    for (let i = 0; i < appended.length; i++) {
      const item = appended[i];
      if (pricingOrigins.get(item)?.action !== 'insert') continue;
      if (!(item.type === 'pricing' ? validQueuedPricing(item) : sageExtension(item)?.valid(item))) {
        return 'Widget Pro ' + (initialPricingLayout.length + i + 1) + ' (' + item.type +
          ') tem campos incompletos ou inválidos. Corrija-o ou exclua-o antes de salvar.';
      }
    }
    return null;
  }
  function structuredReady(type, path = []) {
    if (mixedSaveEnabled()) {
      if (!structuredSaveAvailable(type)) return false;
      if (!path.length) return true;
      const parent = items[path[0]];
      return path.length === 2 && ['columns','grid'].includes(parent?.type)
        && Array.isArray(parent.columns?.[path[1]]);
    }
    const operations = structuredOperations(type);
    const projected = projectStructured(operations);
    const batchAppend = pendingProAppendQueue();
    if (!structuredSaveAvailable(type) || (!batchAppend && (pricingOperations().length
      || structuredTypes.some(other => other !== type && structuredOperations(other).length)
      || (JSON.stringify(projected) !== JSON.stringify(items)
        && !safeInitialMixedProjection(type, operations, projected))))) return false;
    if (!path.length) return true;
    const [container, cell] = path;
    const parent = items[container];
    return pricingOrigins.get(parent)?.index === container
      && Array.isArray(initialPricingLayout[container]?.columns?.[cell])
      && (parent.type !== 'grid' || cell < Math.min(4, Math.max(2, Number(parent.gridCols ?? 2)))
        * Math.min(3, Math.max(1, Number(parent.gridRows ?? 2))));
  }
  const structuredPendingMessage = ui("Salve ou desfaça as alterações pendentes antes de editar este widget Pro.");
  function structuredAction(type, action, path) {
    const parent = action === 'insert' ? path : path.slice(0, -1);
    if (!structuredReady(type, parent)) return alert(structuredPendingMessage);
    const blocks = parent.length ? items[parent[0]].columns[parent[1]] : items;
    const index = action === 'insert' ? blocks.length : path.at(-1);
    const item = blocks[index];
    const origin = pricingOrigins.get(item);
    if (action !== 'insert' && (!origin || item?.type !== type)) return;
    if (!mixedSaveEnabled() && action === 'duplicate' && origin.action === 'original'
      && JSON.stringify(item) !== JSON.stringify(itemAtPath(initialPricingLayout, origin.path)))
      return alert(ui("Salve ou desfaça a edição antes de duplicar este widget."));
    const limit = parent.length ? 25 : 150;
    if (action !== 'delete' && (blocks.length >= limit || structuredOperations(type).length >= 150))
      return alert(ui("Limite de elementos ou operações atingido."));
    if (action === 'delete' && origin.action === 'original'
      && JSON.stringify(item) === JSON.stringify(itemAtPath(initialPricingLayout, origin.path))
      && structuredOperations(type).length >= 150) return alert(ui("Limite de operações atingido."));
    const deletionMessage = {
      accordion: 'Excluir esta Sanfona?',
      tabs: 'Excluir este widget de Abas?',
      testimonial: 'Excluir este Depoimento?',
      notice: 'Excluir este Aviso?',
      progress: 'Excluir esta Barra de Progresso?',
      countdown: 'Excluir esta Contagem Regressiva?',
      flipbox: 'Excluir este Flip Box 3D?',
      carousel: 'Excluir este Carrossel?',
      hotspot: 'Excluir estes Hotspots?',
      contact: 'Excluir este Formulário de Contato?',
      tooltip: 'Excluir esta Dica Interativa?',
      modal: 'Excluir este Popup?',
      timeline: 'Excluir este Marco?',
      compare: 'Excluir esta Comparação?',
      circle: 'Excluir este Progresso Circular?',
      rating: ui("Excluir esta Avaliação por Estrelas?"),
      animated: 'Excluir este Texto Animado?',
      badge: 'Excluir esta Etiqueta Pro?',
      highlightbox: 'Excluir esta Caixa de Destaque Pro?',
      quotecard: ui("Excluir esta Citação Pro?"),
      trustseal: ui("Excluir este Selo de Confiança Pro?"),
      alertstrip: 'Excluir esta Faixa de Alerta Pro?',
      infocard: ui("Excluir este Cartão Informativo Pro?"),
      stepbadge: 'Excluir esta Etapa Numerada Pro?',
      progressbar: 'Excluir esta Barra de Progresso Pro?',
      captiondivider: 'Excluir este Divisor com Legenda Pro?',
      trendmetric: ui("Excluir esta Variação Percentual Pro?"),
      discountmeter: 'Excluir este Indicador de Desconto Pro?',
      goaltracker: 'Excluir esta Meta Atingida Pro?',
      ringmeter: 'Excluir este Medidor Circular Pro?',
      trafficlight: ui("Excluir este Semáforo de Status Pro?"),
      priorityflag: 'Excluir este Indicador de Prioridade Pro?',
      deadlinebadge: 'Excluir este Prazo Restante Pro?',
      stockmeter: 'Excluir este Indicador de Estoque Pro?',
      satisfaction: ui("Excluir este Satisfação do Cliente Pro?"),
      batterylevel: ui("Excluir este Nível de Bateria Pro?"),
      wifisignal: 'Excluir este Sinal Wi-Fi Pro?',
      heartscore: ui("Excluir esta Avaliação por Corações Pro?"),
      qualityscale: 'Excluir esta Escala de Qualidade Pro?',
      riskscale: 'Excluir esta Escala de Risco Pro?',
      occupancy: ui("Excluir este Indicador de Ocupação Pro?"),
      moodscale: 'Excluir esta Escala de Humor Pro?',
      speedometer: ui("Excluir este Velocímetro Pro?"),
      medalrank: ui("Excluir esta Classificação por Medalhas Pro?"),
      servicestatus: ui("Excluir esta Disponibilidade de Serviço Pro?"),
    projectstatus: 'Excluir esta Status de Projeto Pro?',
    deliverystatus: 'Excluir este Status de Entrega Pro?',
    paymentstatus: 'Excluir este Status de Pagamento Pro?',
    approvalstatus: ui("Excluir este Status de Aprovação Pro?"),
    verificationstatus: ui("Excluir este Status de Verificação Pro?"),
    slastatus: 'Excluir este Indicador de SLA Pro?',
    connectionstatus: ui("Excluir este Status de Conexão Pro?"),
    backupstatus: 'Excluir este Status de Backup Pro?',
    maintenancestatus: ui("Excluir este Status de Manutenção Pro?"),
    publicationstatus: ui("Excluir este Status de Publicação Pro?"),
    syncstatus: ui("Excluir este Status de Sincronização Pro?"),
    auditstatus: 'Excluir este Status de Auditoria Pro?',
    deploymentstatus: ui("Excluir este Status de Implantação Pro?"),
    homologationstatus: ui("Excluir este Status de Homologação Pro?"),
    reviewstatus: ui("Excluir este Status de Revisão Pro?"),
    enrollmentstatus: ui("Excluir este Status de Inscrição Pro?"),
    supportstatus: 'Excluir este Status de Atendimento Pro?',
    npsscore: ui("Excluir esta Pontuação NPS Pro?"),
    safetyindex: ui("Excluir este Índice de Segurança Pro?"),
      thermogauge: ui("Excluir este Termômetro Vertical Pro?"),
      gradient: 'Excluir este Título Gradiente?',
      floating: 'Excluir este Botão Flutuante?',
      copybutton: 'Excluir este Botão Copiar?',
      featurelist: 'Excluir esta Lista de Benefícios?',
      profilecard: 'Excluir este Cartão de Perfil?',
      statcard: 'Excluir este Cartão de Estatísticas?',
      datatable: 'Excluir esta Tabela de Dados?',
      searchbar: 'Excluir esta Barra de Pesquisa?',
      whatsapp: 'Excluir este Botão WhatsApp?',
      downloadbutton: 'Excluir este Botão Download?', 
      ticker: 'Excluir esta Faixa de Notícias?',
      divider: 'Excluir este Separador Decorativo Pro?',
      signal: 'Excluir este Indicador de Nível?',
      steps: 'Excluir este indicador de etapas?',
      counter: 'Excluir este Contador?',
      navmenu: ui("Excluir este Menu de Navegação?"),
      'pro-gallery': 'Excluir esta Galeria de Imagens Pro?',
      cta: 'Excluir esta Chamada para Ação?'
    };
    if (action === 'delete' && !confirm(deletionMessage[type])) return;
    remember();
    if (action === 'delete') {
      if (origin.action === 'original') deletedStructured.set(JSON.stringify(origin.path), { type, path: origin.path });
      blocks.splice(index, 1);
      selected = -1;
      selectedExtensionPath = null;
    } else {
      const append = action === 'insert' || origin.action === 'insert';
      const copy = action === 'insert' ? { type, ...sageAdapter(type).read({}) } : clone(item);
      const position = append ? blocks.length : index + 1;
      pricingOrigins.set(copy, append ? { action: 'insert', path: parent.slice() } : { action: 'duplicate', path: origin.path });
      blocks.splice(position, 0, copy);
      selectedExtensionPath = [...parent, position];
      selected = selectedExtensionPath[0];
    }
    draw();
    if (selectedExtensionPath) focusStructuredSelection();
    else root.querySelector('.sage-palette-search')?.focus();
  }
  function focusStructuredSelection() {
    const control = root.querySelector('.sage-pro-accordion-controls input:enabled, .sage-pro-accordion-controls textarea:enabled, .sage-pro-tabs-controls input:enabled, .sage-pro-tabs-controls textarea:enabled, .sage-pro-cta-controls input:enabled, .sage-pro-testimonial-controls textarea:enabled, .sage-pro-notice-controls input:enabled, .sage-pro-progress-controls input:enabled, .sage-pro-counter-controls input:enabled, .sage-pro-countdown-controls input:enabled, .sage-pro-flipbox-controls input:enabled, .sage-pro-flipbox-controls textarea:enabled, .sage-pro-carousel-controls input:enabled, .sage-pro-carousel-controls textarea:enabled, .sage-pro-hotspot-controls input:enabled, .sage-pro-hotspot-controls textarea:enabled, .sage-pro-contact-controls input:enabled, .sage-pro-contact-controls textarea:enabled, .sage-pro-circle-controls input:enabled, .sage-pro-rating-controls input:enabled, .sage-pro-animated-controls input:enabled, .sage-pro-badge-controls input:enabled, .sage-pro-highlightbox-controls input:enabled, .sage-pro-quotecard-controls input:enabled, .sage-pro-trustseal-controls input:enabled, .sage-pro-alertstrip-controls input:enabled, .sage-pro-infocard-controls input:enabled, .sage-pro-stepbadge-controls input:enabled, .sage-pro-progressbar-controls input:enabled, .sage-pro-captiondivider-controls input:enabled, .sage-pro-trendmetric-controls input:enabled, .sage-pro-discountmeter-controls input:enabled, .sage-pro-gradient-controls input:enabled, .sage-pro-ticker-controls input:enabled, .sage-pro-floating-controls input:enabled, .sage-pro-copybutton-controls input:enabled, .sage-pro-copybutton-controls textarea:enabled, .sage-pro-featurelist-controls input:enabled, .sage-pro-featurelist-controls textarea:enabled, .sage-pro-profilecard-controls input:enabled, .sage-pro-profilecard-controls textarea:enabled, .sage-pro-statcard-controls input:enabled, .sage-pro-statcard-controls textarea:enabled, .sage-pro-datatable-controls input:enabled, .sage-pro-datatable-controls textarea:enabled, .sage-pro-searchbar-controls input:enabled, .sage-pro-whatsapp-controls input:enabled, .sage-pro-downloadbutton-controls input:enabled, .sage-pro-divider-controls input:enabled, .sage-pro-signal-controls input:enabled, .sage-pro-steps-controls input:enabled, .sage-pro-compare-controls input:enabled, .sage-pro-compare-controls textarea:enabled, .sage-pro-timeline-controls input:enabled, .sage-pro-timeline-controls textarea:enabled, .sage-pro-modal-controls input:enabled, .sage-pro-modal-controls textarea:enabled, .sage-pro-tooltip-controls input:enabled, .sage-pro-tooltip-controls textarea:enabled, .sage-pro-tooltip-controls select:enabled, .sage-pro-menu-controls select:enabled, .sage-pro-gallery-controls input:enabled');
    const preview = root.querySelector('[data-sage-extension-path="' + CSS.escape(JSON.stringify(selectedExtensionPath)) + '"]');
    (control || preview?.parentElement)?.focus({ preventScroll: true });
  }

  function projectCellPricing(operations) {
    const layout = clone(initialPricingLayout);
    const affected = new Map();
    for (const command of operations) {
      if (!command.path) return null;
      const [container, cell] = command.path;
      const key = JSON.stringify([container, cell]);
      if (!affected.has(key)) affected.set(key, []);
      affected.get(key).push(command);
    }
    for (const commands of affected.values()) {
      const [container, cell] = commands[0].path;
      const original = initialPricingLayout[container].columns[cell];
      const children = [];
      original.forEach((item, index) => {
        const targeting = commands.filter(command => command.path[2] === index);
        if (!targeting.some(command => command.action === 'delete'))
          children.push(targeting.find(command => command.action === 'edit')?.item ?? item);
        targeting.filter(command => command.action === 'duplicate').forEach(command => children.push(command.item));
      });
      commands.filter(command => command.action === 'insert').forEach(command => children.push(command.item));
      layout[container].columns[cell] = children;
    }
    return layout;
  }
  function cellPricingReady(path, explain = false) {
    if (mixedSaveEnabled()) return !!path && sagePricingSaveAvailable()
      && Array.isArray(items[path[0]]?.columns?.[path[1]]);
    if (!path || !sagePricingSaveAvailable() || hasStructuredOperations()) return false;
    const [container, cell] = path;
    const parent = items[container];
    const saved = initialPricingLayout[container];
    const operations = pricingOperations();
    const ready = pricingOrigins.get(parent)?.index === container
      && Array.isArray(saved?.columns?.[cell]) && Array.isArray(parent?.columns?.[cell])
      && (saved.type !== 'grid' || cell < Math.min(4, Math.max(2, Number(saved.gridCols ?? 2)))
        * Math.min(3, Math.max(1, Number(saved.gridRows ?? 2))))
      && JSON.stringify(projectCellPricing(operations)) === JSON.stringify(items);
    if (!ready && explain) alert(ui("Salve ou desfaça as outras alterações antes de operar nesta célula."));
    return ready;
  }
  const containsPro = children => Array.isArray(children) && children.some(child => !SAGE_FREE_WIDGET_TYPES.has(child?.type));
  const protectsPro = item => ['columns', 'grid'].includes(item?.type) && Array.isArray(item.columns) && item.columns.some(containsPro);
  function duplicatePricing(item) {
    const origin = pricingOrigins.get(item);
    const copy = clone(item);
    pricingOrigins.set(copy, origin.path
      ? { action: origin.action === 'insert' ? 'insert' : 'duplicate', path: origin.path }
      : origin.action === 'insert' ? { action: 'insert' } : { action: 'duplicate', index: origin.index });
    return copy;
  }
  function deletePricing(item) {
    const origin = pricingOrigins.get(item);
    if (origin?.action !== 'original') return;
    if (origin.path) deletedCellPricing.set(JSON.stringify(origin.path), origin.path);
    else deletedPricing.add(origin.index);
  }
  function pricingOperationLimit() {
    if (pricingOperations().length < 150) return false;
    alert(ui("Limite de 150 operações de Tabela de Preços por salvamento atingido."));
    return true;
  }
  function applyHistory(from, to, command) {
    if (!from.length) return;
    const current = snapshotState();
    to.push(JSON.stringify(current));
    const target = JSON.parse(from.pop());
    if (!refreshPricingHistory(current, target)) {
      restoreSnapshot(target, current.selection);
      draw();
    }
    const alternate = command === 'undo' ? 'redo' : 'undo';
    const focusTarget = root.querySelector('[data-sage-history="' + command + '"]:enabled')
      || root.querySelector('[data-sage-history="' + alternate + '"]:enabled')
      || root.querySelector('.sage-quick-preview-trigger');
    focusTarget?.focus({ preventScroll: true });
  }
  function remember() {
    history.push(snapshot());
    if (history.length > 40) history.shift();
    future = [];
  }
  const clone = (o) => {
    const copy = JSON.parse(JSON.stringify(o));
    function inherit(from, to) {
      if (!from || typeof from !== 'object' || !to || typeof to !== 'object') return;
      if (mixedSources.has(from)) mixedSources.set(to, mixedSources.get(from));
      if (pricingOrigins.has(from)) pricingOrigins.set(to, pricingOrigins.get(from));
      for (const key of Object.keys(from)) inherit(from[key], to[key]);
    }
    inherit(o, copy);
    return copy;
  };
  let dragging = null;
  function clearDropMarks() {
    document
      .querySelectorAll('.sage-drop-before,.sage-drop-after,.sage-drop-target,.sage-being-dragged')
      .forEach((n) =>
        n.classList.remove(
          'sage-drop-before',
          'sage-drop-after',
          'sage-drop-target',
          'sage-being-dragged',
        ),
      );
  }
  function take(path) {
    return itemAtPath(items, path);
  }
  function move(from, to) {
    if (!from || !to || JSON.stringify(from) === JSON.stringify(to)) return;
    let obj = take(from);
    if (!obj) return;
    if (!canMoveItem(obj)) return;
    if (from.every((part, i) => to[i] === part) && to.length > from.length) return;
    const subtreeDepth = node => ['columns', 'grid'].includes(node?.type) ? 1 + Math.max(0, ...(node.columns || []).flat().map(subtreeDepth)) : 0;
    if ((to.length - 1) / 2 + subtreeDepth(obj) > 8) return;
    let dest = to.length === 1 ? items : take(to.slice(0,-2))?.columns?.[to[to.length-2]];
    if (!dest) return;
    let origin = from.length === 1 ? items : take(from.slice(0,-2))?.columns?.[from[from.length-2]];
    if (!origin || (origin !== dest && dest.length >= (to.length === 1 ? 150 : 25))) return;
    remember();
    origin.splice(from[from.length - 1], 1);
    let idx = to[to.length - 1];
    if (origin === dest && from[from.length - 1] < idx) idx--;
    idx = Math.min(idx, dest.length);
    dest.splice(idx, 0, obj);
    selected = -1; selectedExtensionPath = null; extensionSession = null;
    draw();
    sync();
    showDragNotice();
  }
  function bindDrop(el, path) {
    // Position is computed at drop time so the guide matches the resulting order.
    const targetPath = (e) => {
      if (path.length === 3 && el.classList.contains('sage-inner-preview')) {
        const r = el.getBoundingClientRect();
        return [path[0], path[1], path[2] + (e.clientY > r.top + r.height / 2 ? 1 : 0)];
      }
      if (path.length === 1 && el.classList.contains('sage-block')) {
        const r = el.getBoundingClientRect();
        return [path[0] + (e.clientY > r.top + r.height / 2 ? 1 : 0)];
      }
      return path;
    };
    el.addEventListener('dragover', (e) => {
      if (!dragging&&!paletteDragging) return;
      e.preventDefault();
      e.stopPropagation();
      clearDropMarks();
      const target = targetPath(e);
      el.classList.add(
        target[target.length - 1] > path[path.length - 1] ? 'sage-drop-after' : 'sage-drop-before',
      );
      if (el.classList.contains('sage-preview-column') || el.classList.contains('sage-drop-bottom'))
        el.classList.add('sage-drop-target');
    });
    el.addEventListener('dragleave', (e) => {
      if (el.contains(e.relatedTarget)) return;
      el.classList.remove('sage-drop-before', 'sage-drop-after', 'sage-drop-target');
    });
    el.addEventListener('drop', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const dest = targetPath(e);
      clearDropMarks();
      if(paletteDragging){const entry=paletteDragging;paletteDragging=null;paletteInsert?.(dest,entry);}else if (dragging) move(dragging, dest);
      dragging = null;
    });
  }
  // 1.7.48 — predictable column transfers, including keyboard-accessible controls.
  // 1.7.52: proportional widths, always totaling 100 percent.
  function sageColumnWidths(b) {
    const n = (b.columns || []).length || 1;
    const raw =
      Array.isArray(b.columnWidths) && b.columnWidths.length === n
        ? b.columnWidths.map(Number)
        : null;
    if (
      raw &&
      raw.every((v) => Number.isFinite(v) && v >= 1) &&
      Math.abs(raw.reduce((a, v) => a + v, 0) - 100) < 0.1
    )
      return raw;
    if (n === 2) {
      const first = Math.max(20, Math.min(80, Number(b.firstColumnWidth) || 50));
      return [first, 100 - first];
    }
    return Array.from({ length: n }, (_, i) => Math.floor(100 / n) + (i < 100 % n ? 1 : 0));
  }
  function sageSetColumnWidth(b, index, value) {
    const widths = sageColumnWidths(b),
      n = widths.length;
    if (n < 2) return;
    const wanted = Math.max(10, Math.min(100 - 10 * (n - 1), Math.round(Number(value) || 10)));
    const oldOther = widths.reduce((sum, v, i) => sum + (i === index ? 0 : Math.max(0, v - 10)), 0);
    let remaining = 100 - wanted - 10 * (n - 1);
    const next = Array(n).fill(10);
    next[index] = wanted;
    const candidates = [];
    widths.forEach((v, i) => {
      if (i === index) return;
      const fractional =
        oldOther > 0 ? (remaining * Math.max(0, v - 10)) / oldOther : remaining / (n - 1);
      const whole = Math.floor(fractional);
      next[i] += whole;
      candidates.push({ index: i, fraction: fractional - whole });
    });
    let extra = 100 - next.reduce((a, v) => a + v, 0);
    candidates.sort((a, b) => b.fraction - a.fraction);
    for (let k = 0; k < extra; k++) next[candidates[k % candidates.length].index]++;
    b.columnWidths = next;
    if (n === 2) b.firstColumnWidth = next[0];
  }
  function moveColumnChild(containerIndex, sourceColumn, sourceIndex, targetColumn) {
    const parent = items[containerIndex],
      columns = parent && parent.columns;
    if (
      !Array.isArray(columns) ||
      !Array.isArray(columns[sourceColumn]) ||
      !Array.isArray(columns[targetColumn]) ||
      sourceColumn === targetColumn
    )
      return;
    if (columns[targetColumn].length >= 25) {
      alert(ui("A coluna de destino já tem 25 elementos."));
      return;
    }
    const source = columns[sourceColumn];
    if (sourceIndex < 0 || sourceIndex >= source.length) return;
    if (!canMoveItem(source[sourceIndex])) return;
    remember();
    columns[targetColumn].push(source.splice(sourceIndex, 1)[0]);
    selected = -1; selectedExtensionPath = null; extensionSession = null;
    draw();
    sync();
    showDragNotice();
  }
  // 1.7.49 — reorder a widget within its current column without modifying its data.
  function reorderColumnChild(containerIndex, columnIndex, childIndex, direction) {
    const parent = items[containerIndex],
      column = parent && parent.columns && parent.columns[columnIndex];
    if (!Array.isArray(column)) return;
    const next = childIndex + direction;
    if (childIndex < 0 || next < 0 || next >= column.length) return;
    if (!canMoveItem(column[childIndex])) return;
    remember();
    const element = column.splice(childIndex, 1)[0];
    column.splice(next, 0, element);
    selected = -1; selectedExtensionPath = null; extensionSession = null;
    draw();
    sync();
    showDragNotice();
  }
  const make = (tag, attrs = {}, txt) => {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'className') n.className = v;
      else n.setAttribute(k, v);
    }
    if (txt !== undefined) n.textContent = txt;
    return n;
  };
  // Professional Editor: a non-destructive unsaved-changes indicator.
  // Keep the original layout signature and do not modify persisted block data.
  const sageOriginalLayout = JSON.stringify(items);
  function sagePricingSnapshot(layout) {
    const found = [];
    const visit = blocks => blocks.forEach(block => {
      if (!block || typeof block !== 'object') return;
      if (block.type === 'pricing') found.push(block);
      if (['columns', 'grid'].includes(block.type) && Array.isArray(block.columns)) block.columns.forEach(column => { if (Array.isArray(column)) visit(column); });
    });
    visit(layout);
    return JSON.stringify(found);
  }
  const sageOriginalPricing = sagePricingSnapshot(items);
  const sageProDirty = () => pricingOperations().length > 0 || sagePricingSnapshot(items) !== sageOriginalPricing;
  let sageSubmitting = false;
  const sageSaveStatus = make('div', {
    className: 'sage-save-status',
    'role': 'status',
    'aria-live': 'polite',
  });
  root.insertAdjacentElement('afterend', sageSaveStatus);
  function sageUpdateSaveStatus() {
    const dirty = JSON.stringify(items) !== sageOriginalLayout || pricingOperations().length > 0;
    sageSaveStatus.classList.toggle('sage-save-status-dirty', dirty);
    sageSaveStatus.textContent = dirty
      ? '● Alterações não salvas — clique em Save in Sage Builder.'
      : ui("✓ Nenhuma alteração pendente no layout.");
    sageSaveStatus.dataset.dirty = dirty ? '1' : '0';
    const proDirty = sageProDirty() && !sagePricingSaveAvailable();
    if (proDirty) sageSaveStatus.textContent = 'Tabela de Preços alterada somente nesta sessão. Salvamento Pro indisponível nesta etapa. Desfaça as alterações Pro para salvar o restante.';
    const form = field.closest('form');
    if (form) form.querySelectorAll('input[type=submit],button[type=submit]').forEach(button => {
      if (proDirty) {
        if (!button.hasAttribute('data-sage-pro-save-blocked')) button.setAttribute('data-sage-pro-save-blocked', button.disabled ? '1' : '0');
        button.disabled = true;
      } else if (button.hasAttribute('data-sage-pro-save-blocked')) {
        button.disabled = button.getAttribute('data-sage-pro-save-blocked') === '1';
        button.removeAttribute('data-sage-pro-save-blocked');
      }
    });
    const undo = root.querySelector('[data-sage-history="undo"]');
    const redo = root.querySelector('[data-sage-history="redo"]');
    if (undo) undo.disabled = !history.length;
    if (redo) redo.disabled = !future.length;
  }
  const sync = () => {
    field.value = JSON.stringify(items);
    sageScheduleLive();
    sageUpdateSaveStatus();
  };
  window.addEventListener('beforeunload', function (event) {
    if (sageSubmitting || sageSaveStatus.dataset.dirty !== '1') return;
    event.preventDefault();
    event.returnValue = '';
  });
  sageUpdateSaveStatus();
  // Sage 1.7.161: read-only layout preflight. Does not submit or modify the saved layout.
  (function sageInstallPreflight() {
    const form = field.closest('form');
    if (!form) return;
    const submit = form.querySelector('input[type="submit"],button[type="submit"]');
    if (!submit) return;
    // 1.7.360: auditoria não destrutiva de mídias incompletas (inclusive colunas e grades).
    const sageMediaAuditButton = document.createElement('button');
    sageMediaAuditButton.type = 'button';
    sageMediaAuditButton.className = 'button sage-preflight-button';
    sageMediaAuditButton.textContent = ui("Auditar mídias do layout");
    const sageMediaAuditResult = document.createElement('p');
    sageMediaAuditResult.className = 'description';
    sageMediaAuditResult.setAttribute('role', 'status');
    sageMediaAuditResult.setAttribute('aria-live', 'polite');
    const sageAuditSubmit = form.querySelector('input[type="submit"],button[type="submit"]');
    if (sageAuditSubmit) {
      sageAuditSubmit.insertAdjacentElement('beforebegin', sageMediaAuditButton);
      sageMediaAuditButton.insertAdjacentElement('afterend', sageMediaAuditResult);
    }
    sageMediaAuditButton.addEventListener('click', () => {
      const warnings = [];
      let checked = 0;
      const checkUrl = (value, label) => {
        checked++;
        if (!/^https?:\/\//i.test(String(value || '').trim()))
          warnings.push(label + ' sem URL HTTP(S) válida');
      };
      const visit = (blocks, location) => {
        if (!Array.isArray(blocks)) return;
        blocks.forEach((block, index) => {
          if (!block || typeof block !== 'object') return;
          const where = location + ' ' + (index + 1);
          if (block.type === 'video' || block.type === 'audio')
            checkUrl(
              block.value,
              where + ' (' + (block.type === 'video' ? 'vídeo' : 'áudio') + ')',
            );
          if ((block.type === 'columns' || block.type === 'grid') && Array.isArray(block.columns))
            block.columns.forEach((column, i) => visit(column, where + ' / coluna ' + (i + 1)));
        });
      };
      visit(items, 'Bloco');
      sageMediaAuditResult.textContent = warnings.length
        ? 'Auditoria: ' +
          checked +
          ' mídia(s) verificadas; ' +
          warnings.length +
          ' pendência(s): ' +
          warnings.slice(0, 8).join('; ') +
          (warnings.length > 8 ? '; e mais ' + (warnings.length - 8) + '.' : '.')
        : '✓ Auditoria: ' + checked + ' mídia(s) verificadas; nenhuma URL ausente ou inválida.';
      sageMediaAuditResult.style.color = warnings.length ? '#9a3412' : '#166534';
    });
    // 1.7.361: non-destructive audit of image accessibility and button destinations.
    const sageContentAuditButton = make(
      'button',
      { type: 'button', className: 'button sage-preflight-button' },
      'Revisar imagens e links',
    );
    const sageContentAuditResult = make(
      'p',
      { className: 'description', role: 'status', 'aria-live': 'polite' },
      '',
    );
    sageContentAuditButton.addEventListener('click', () => {
      let images = 0,
        buttons = 0;
      const issues = [];
      const validLink = (value) =>
        /^(https?:\/\/[^\s]+|mailto:[^\s@]+@[^\s@]+|tel:[+\d() .-]+|\/[^\s]*|#[^\s]+)$/i.test(
          String(value || '').trim(),
        );
      const walk = (blocks, location) => {
        if (!Array.isArray(blocks)) return;
        blocks.forEach((block, i) => {
          if (!block || typeof block !== 'object') return;
          const where = location + ' ' + (i + 1);
          if (block.type === 'image') {
            images++;
            if (!/^https?:\/\/\S+/i.test(String(block.value || '').trim()))
              issues.push(where + ': imagem sem endereço válido');
            if (!String(block.alt || '').trim())
              issues.push(where + ': revisar texto alternativo (pode ser decorativa)');
          }
          if (block.type === 'button') {
            buttons++;
            if (!validLink(block.url)) issues.push(where + ': botão sem destino válido');
          }
          if ((block.type === 'columns' || block.type === 'grid') && Array.isArray(block.columns))
            block.columns.forEach((col, c) => walk(col, where + ' / coluna ' + (c + 1)));
        });
      };
      walk(items, 'Bloco');
      sageContentAuditResult.textContent =
        'Revisão: ' +
        images +
        ' imagem(ns), ' +
        buttons +
        ' botão(ões). ' +
        (issues.length
          ? issues.length +
            ' ponto(s) para conferir: ' +
            issues.slice(0, 6).join('; ') +
            (issues.length > 6 ? '; e outros ' + (issues.length - 6) + '.' : '.')
          : 'Nenhuma pendência identificada.');
      sageContentAuditResult.style.color = issues.length ? '#9a3412' : '#166534';
    });
    if (sageAuditSubmit) {
      sageMediaAuditResult.insertAdjacentElement('afterend', sageContentAuditButton);
      sageContentAuditButton.insertAdjacentElement('afterend', sageContentAuditResult);
    }
    // 1.7.338: one-click, non-destructive recovery copy of the CURRENT editor state.
    // This never submits the form or changes the WordPress page.
    const backupButton = document.createElement('button');
    backupButton.type = 'button';
    backupButton.className = 'button sage-preflight-button';
    backupButton.textContent = 'Baixar backup do layout (JSON)';
    const backupStatus = document.createElement('p');
    backupStatus.className = 'description';
    backupStatus.setAttribute('role', 'status');
    backupStatus.setAttribute('aria-live', 'polite');
    const saveAction = form.querySelector('input[name="action"]');
    const backupAnchor = form.querySelector('input[name="sage_page_id"]');
    const backupTarget = form.querySelector('input[type="submit"],button[type="submit"]');
    if (backupTarget) {
      backupTarget.insertAdjacentElement('beforebegin', backupButton);
      backupButton.insertAdjacentElement('afterend', backupStatus);
    }
    // 1.7.339: read-only verification of downloaded layout backups, without import or save.
    const verifyBackupButton = document.createElement('button');
    verifyBackupButton.type = 'button';
    verifyBackupButton.className = 'button sage-preflight-button';
    verifyBackupButton.textContent = 'Conferir backup JSON';
    const verifyBackupInput = document.createElement('input');
    verifyBackupInput.type = 'file';
    verifyBackupInput.accept = '.json,application/json';
    verifyBackupInput.style.display = 'none';
    const verifyBackupStatus = document.createElement('p');
    verifyBackupStatus.className = 'description';
    verifyBackupStatus.setAttribute('role', 'status');
    verifyBackupStatus.setAttribute('aria-live', 'polite');
    backupStatus.insertAdjacentElement('afterend', verifyBackupButton);
    verifyBackupButton.insertAdjacentElement('afterend', verifyBackupStatus);
    verifyBackupStatus.insertAdjacentElement('afterend', verifyBackupInput);
    // 1.7.340: read-only recovery preview. Does not mutate items, history or the WordPress form.
    const recoveryPreviewButton = document.createElement('button');
    recoveryPreviewButton.type = 'button';
    recoveryPreviewButton.className = 'button sage-preflight-button';
    recoveryPreviewButton.textContent = ui("Prévia de recuperação (sem aplicar)");
    const recoveryPreviewInput = document.createElement('input');
    recoveryPreviewInput.type = 'file';
    recoveryPreviewInput.accept = '.json,application/json';
    recoveryPreviewInput.style.display = 'none';
    const recoveryPreviewStatus = document.createElement('p');
    recoveryPreviewStatus.className = 'description';
    recoveryPreviewStatus.setAttribute('role', 'status');
    recoveryPreviewStatus.setAttribute('aria-live', 'polite');
    verifyBackupInput.insertAdjacentElement('afterend', recoveryPreviewButton);
    recoveryPreviewButton.insertAdjacentElement('afterend', recoveryPreviewStatus);
    recoveryPreviewStatus.insertAdjacentElement('afterend', recoveryPreviewInput);
    recoveryPreviewButton.addEventListener('click', () => {
      recoveryPreviewInput.value = '';
      recoveryPreviewStatus.textContent =
        ui("Selecione o arquivo JSON para visualizar o resultado. Nenhum dado será aplicado ou salvo.");
      recoveryPreviewInput.click();
    });
    recoveryPreviewInput.addEventListener('change', async () => {
      const file = recoveryPreviewInput.files && recoveryPreviewInput.files[0];
      if (!file) return;
      try {
        if (!sageLayoutValid) throw Error(ui("Layout do banco inválido; recuperação indisponível."));
        if (file.size > 10 * 1024 * 1024) throw Error('Arquivo excede 10 MB.');
        const data = JSON.parse(await file.text());
        if (
          !data ||
          data.format !== 'sage-page-builder-layout-backup' ||
          data.formatVersion !== 1 ||
          !Array.isArray(data.layout)
        )
          throw Error(ui("Arquivo não é um backup Sage reconhecido."));
        const pageId = Number(form.querySelector('input[name="sage_page_id"]')?.value);
        if (!Number.isSafeInteger(pageId) || data.pageId !== pageId)
          throw Error(ui("Backup de outra página: recuperação bloqueada."));
        if (
          data.layout.length > 150 ||
          data.layout.some(
            (b) => !b || typeof b !== 'object' || Array.isArray(b) || typeof b.type !== 'string',
          )
        )
          throw Error(ui("Estrutura inválida."));
        const same = JSON.stringify(data.layout) === JSON.stringify(items);
        const oldTypes = items.map((b) => b.type),
          newTypes = data.layout.map((b) => b.type);
        const oldCounts = {},
          newCounts = {};
        oldTypes.forEach((t) => {
          oldCounts[t] = (oldCounts[t] || 0) + 1;
        });
        newTypes.forEach((t) => {
          newCounts[t] = (newCounts[t] || 0) + 1;
        });
        const typesChanged = JSON.stringify(oldCounts) !== JSON.stringify(newCounts);
        recoveryPreviewStatus.textContent = same
          ? '✓ Prévia: ' +
            data.layout.length +
            ' bloco(s); backup idêntico ao editor. Nenhuma recuperação necessária. Nada foi aplicado ou salvo.'
          : 'Prévia: editor com ' +
            items.length +
            ' bloco(s); backup com ' +
            data.layout.length +
            ' bloco(s). ' +
            (typesChanged
              ? 'Tipos ou quantidades de blocos diferentes. '
              : ui("Os tipos e quantidades coincidem, mas há diferenças no conteúdo ou na ordem. ")) +
            'Nenhum dado foi aplicado ou salvo.';
      } catch (e) {
        recoveryPreviewStatus.textContent =
          ui("Atenção: ") + e.message + ' Nenhum dado foi aplicado ou salvo.';
      } finally {
        recoveryPreviewInput.value = '';
        recoveryPreviewStatus.scrollIntoView({ block: 'center', behavior: 'auto' });
        window.alert(recoveryPreviewStatus.textContent);
      }
    });
    // 1.7.341: controlled recovery into the unsaved editor state only.
    // Keep a history snapshot for Undo. Never submit the WordPress form automatically.
    const recoveryApplyButton = document.createElement('button');
    recoveryApplyButton.type = 'button';
    recoveryApplyButton.className = 'button sage-preflight-button';
    recoveryApplyButton.textContent = ui("Restaurar backup no editor (com confirmação)");
    const recoveryApplyInput = document.createElement('input');
    recoveryApplyInput.type = 'file';
    recoveryApplyInput.accept = '.json,application/json';
    recoveryApplyInput.style.display = 'none';
    const recoveryApplyStatus = document.createElement('p');
    recoveryApplyStatus.className = 'description';
    recoveryApplyStatus.setAttribute('role', 'status');
    recoveryApplyStatus.setAttribute('aria-live', 'polite');
    recoveryPreviewInput.insertAdjacentElement('afterend', recoveryApplyButton);
    recoveryApplyButton.insertAdjacentElement('afterend', recoveryApplyStatus);
    recoveryApplyStatus.insertAdjacentElement('afterend', recoveryApplyInput);
    recoveryApplyButton.addEventListener('click', () => {
      recoveryApplyInput.value = '';
      recoveryApplyInput.click();
    });
    recoveryApplyInput.addEventListener('change', async () => {
      const f = recoveryApplyInput.files && recoveryApplyInput.files[0];
      if (!f) return;
      try {
        if (!sageLayoutValid) throw Error(ui("Layout original inválido; restauração bloqueada."));
        if (f.size > 10 * 1024 * 1024) throw Error('Arquivo excede 10 MB.');
        const data = JSON.parse(await f.text());
        if (
          !data ||
          data.format !== 'sage-page-builder-layout-backup' ||
          data.formatVersion !== 1 ||
          !Array.isArray(data.layout)
        )
          throw Error(ui("Este arquivo não é um backup Sage reconhecido."));
        const pageId = Number(form.querySelector('input[name="sage_page_id"]')?.value);
        if (!Number.isSafeInteger(pageId) || data.pageId !== pageId)
          throw Error(ui("Backup pertence a outra página. Restauração bloqueada."));
        if (
          data.layout.length > 150 ||
          data.layout.some(
            (b) => !b || typeof b !== 'object' || Array.isArray(b) || typeof b.type !== 'string',
          )
        )
          throw Error(ui("Estrutura de blocos inválida."));
        if (JSON.stringify(data.layout) === JSON.stringify(items)) {
          recoveryApplyStatus.textContent =
            ui("✓ Backup idêntico ao editor. Nada para restaurar; nenhuma alteração foi feita.");
          return;
        }
        // 1.7.342: concise difference summary before any destructive in-editor replacement.
        const currentCount = items.length,
          backupCount = data.layout.length;
        const currentTypes = items.map((b) => b.type),
          backupTypes = data.layout.map((b) => b.type);
        const summary =
          'Editor: ' + currentCount + ' bloco(s) · Backup: ' + backupCount + ' bloco(s).';
        const changedOrderOrType = JSON.stringify(currentTypes) !== JSON.stringify(backupTypes);
        const detail = changedOrderOrType
          ? 'A quantidade, os tipos ou a ordem dos blocos podem mudar.'
          : ui("A estrutura é semelhante, mas há diferenças no conteúdo.");
        const message =
          'CONFIRMAR RESTAURAÇÃO DO EDITOR?\n\n' +
          summary +
          '\n' +
          detail +
          '\n\nO backup substituirá os blocos SOMENTE no editor. Nada será salvo no WordPress automaticamente. É possível usar Desfazer antes de salvar.';
        if (!window.confirm(message)) {
          recoveryApplyStatus.textContent =
            ui("Restauração cancelada. ") + summary + ui(" Nenhuma alteração foi feita.");
          return;
        }
        remember();
        await window.SageBuilderResources?.layout(data.layout);
        items = clone(data.layout);
        deletedPricing.clear();
        deletedCellPricing.clear();
        pricingCell = null;
        selected = -1; selectedExtensionPath = null; extensionSession = null;
        draw();
        sync();
        recoveryApplyStatus.textContent =
          ui("✓ Restauração no editor concluída. ") +
          summary +
          ' Agora: ' +
          items.length +
          ' bloco(s). NÃO salvo no WordPress. Use Desfazer para reverter.';
      } catch (e) {
        recoveryApplyStatus.textContent = ui("Atenção: ") + e.message + ' Nenhum backup foi aplicado.';
      } finally {
        recoveryApplyInput.value = '';
      }
    });
    verifyBackupButton.addEventListener('click', () => verifyBackupInput.click());
    verifyBackupInput.addEventListener('change', async () => {
      const f = verifyBackupInput.files && verifyBackupInput.files[0];
      if (!f) return;
      try {
        if (!sageLayoutValid) throw Error(ui("Layout original inválido; comparação indisponível."));
        if (f.size > 10 * 1024 * 1024) throw Error('Arquivo excede 10 MB.');
        const data = JSON.parse(await f.text());
        if (
          !data ||
          data.format !== 'sage-page-builder-layout-backup' ||
          data.formatVersion !== 1 ||
          !Array.isArray(data.layout)
        )
          throw Error(ui("Este arquivo não é um backup Sage reconhecido."));
        const id = Number(form.querySelector('input[name="sage_page_id"]')?.value);
        if (!Number.isSafeInteger(id) || data.pageId !== id)
          throw Error(ui("Backup pertence a outra página. Nenhum dado foi alterado."));
        if (
          data.layout.length > 150 ||
          data.layout.some(
            (b) => !b || typeof b !== 'object' || Array.isArray(b) || typeof b.type !== 'string',
          )
        )
          throw Error(ui("Estrutura de blocos inválida."));
        const matches = JSON.stringify(data.layout) === JSON.stringify(items);
        verifyBackupStatus.textContent = matches
          ? '✓ Backup conferido: ' +
            data.layout.length +
            ' bloco(s), mesma página e mesmo conteúdo do editor. Nada foi importado ou salvo.'
          : ui("Atenção: backup válido da mesma página, mas diferente do layout aberto. Nenhum dado foi alterado.");
      } catch (e) {
        verifyBackupStatus.textContent = ui("Atenção: ") + e.message;
      } finally {
        verifyBackupInput.value = '';
      }
    });
    backupButton.addEventListener('click', () => {
      try {
        if (!sageLayoutValid)
          throw Error(
            ui("Layout original inválido. Backup interrompido para evitar uma cópia enganosa."),
          );
        if (!saveAction || saveAction.value !== 'sage_builder_save')
          throw Error(ui("Formulário de edição não identificado."));
        const pageId = backupAnchor?.value || '';
        if (!/^[1-9]\d*$/.test(pageId)) throw Error(ui("ID da página inválido."));
        const current = JSON.parse(JSON.stringify(items));
        if (
          !Array.isArray(current) ||
          current.length > 150 ||
          current.some(
            (b) => !b || typeof b !== 'object' || Array.isArray(b) || typeof b.type !== 'string',
          )
        )
          throw Error(ui("Estrutura inválida. Nenhum backup foi gerado."));
        const payload = {
          format: 'sage-page-builder-layout-backup',
          formatVersion: 1,
          pageId: Number(pageId),
          savedAt: new Date().toISOString(),
          layout: current,
        };
        const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'sage-layout-pagina-' + pageId + '-backup.json';
        document.body.appendChild(a);
        a.click();
        a.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        backupStatus.textContent =
          '✓ Backup preparado: ' +
          current.length +
          ' bloco(s). Nenhum dado foi enviado ou salvo no WordPress.';
      } catch (e) {
        backupStatus.textContent = ui("Atenção: ") + e.message;
      }
    });
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button sage-preflight-button';
    button.textContent = 'Verificar layout antes de salvar';
    const result = document.createElement('div');
    result.className = 'sage-preflight-result';
    result.setAttribute('role', 'status');
    result.setAttribute('aria-live', 'polite');
    submit.insertAdjacentElement('beforebegin', button);
    button.insertAdjacentElement('afterend', result);
    // 1.7.162: diagnostic only. Never submit the form, modify the JSON or change the native save flow.
    const checkSend = document.createElement('button');
    checkSend.type = 'button';
    checkSend.className = 'button sage-preflight-button';
    checkSend.textContent = 'Verificar envio sem salvar';
    const sendResult = document.createElement('div');
    sendResult.className = 'sage-preflight-result';
    sendResult.setAttribute('role', 'status');
    sendResult.setAttribute('aria-live', 'polite');
    result.insertAdjacentElement('afterend', checkSend);
    checkSend.insertAdjacentElement('afterend', sendResult);
    checkSend.addEventListener('click', function () {
      try {
        if (!sageLayoutValid) throw new Error(ui("O layout original é inválido. Não salve."));
        const action = form.getAttribute('action') || '';
        const actionUrl = new URL(action, window.location.href);
        if (
          actionUrl.origin !== window.location.origin ||
          !/\/wp-admin\/admin-post\.php$/.test(actionUrl.pathname)
        )
          throw new Error('Destino de salvamento inesperado.');
        if (form.method.toLowerCase() !== 'post') throw new Error(ui("O formulário não usa POST."));
        if (form.querySelector('input[name="action"]')?.value !== 'sage_builder_save')
          throw new Error(ui("Ação de salvamento não identificada."));
        const postId = form.querySelector('input[name="sage_page_id"]')?.value || '';
        if (!/^[1-9]\d*$/.test(postId)) throw new Error(ui("ID da página ausente ou inválido."));
        if (!form.querySelector('input[name="_wpnonce"]')?.value)
          throw new Error(ui("Token de segurança ausente."));
        const now = JSON.stringify(items);
        const parsed = JSON.parse(now);
        if (
          !Array.isArray(parsed) ||
          parsed.length > 150 ||
          parsed.some(
            (b) => !b || typeof b !== 'object' || Array.isArray(b) || typeof b.type !== 'string',
          )
        )
          throw new Error(ui("Estrutura de blocos inválida."));
        if (!field.name || field.name !== 'sage_builder_layout')
          throw new Error('Campo de layout ausente.');
        // The hidden field can be updated on actual submission by the existing sync() function.
        // This check compares without writing to that field or triggering a save.
        sendResult.className = 'sage-preflight-result sage-preflight-ok';
        sendResult.textContent =
          '✓ Envio preparado: página ' +
          postId +
          ', ' +
          parsed.length +
          ' bloco(s), destino e token presentes. Nenhum dado foi enviado. Esta checagem não testa servidor, permissões ou outros plugins.';
      } catch (error) {
        sendResult.className = 'sage-preflight-result sage-preflight-error';
        sendResult.textContent = ui("Atenção: ") + error.message + ' Nenhum dado foi enviado.';
      }
    });
    button.addEventListener('click', function () {
      try {
        if (!sageLayoutValid)
          throw new Error(ui("O layout carregado do banco de dados é inválido. Não salve."));
        // Read current editor state without changing any persisted values.
        const serialized = JSON.stringify(items);
        const parsed = JSON.parse(serialized);
        if (!Array.isArray(parsed)) throw new Error(ui("O layout não é uma lista de blocos."));
        if (parsed.length > 150) throw new Error(ui("Mais de 150 blocos no nível principal."));
        if (
          parsed.some(
            (block) =>
              !block ||
              typeof block !== 'object' ||
              Array.isArray(block) ||
              typeof block.type !== 'string',
          )
        )
          throw new Error(ui("Há um bloco com estrutura inválida."));
        if (!form.querySelector('input[name="_wpnonce"]'))
          throw new Error(ui("Token de segurança do WordPress ausente."));
        if (!form.querySelector('input[name="sage_page_id"]'))
          throw new Error(ui("ID da página ausente."));
        result.className = 'sage-preflight-result sage-preflight-ok';
        result.textContent =
          '✓ Layout válido: ' +
          parsed.length +
          ' bloco(s) principal(is). Esta verificação não salva a página e não avalia erros de outros plugins.';
      } catch (error) {
        result.className = 'sage-preflight-result sage-preflight-error';
        result.textContent = ui("Atenção: ") + error.message;
      }
    });
  })();
  // Inline text editor: double-click to edit without interfering with drag and drop.
  function sageInlineEdit(host, item) {
    if (!item || !['heading', 'text', 'button'].includes(item.type)) return;
    host.title =
      item.type === 'button'
        ? 'Dê dois cliques para editar o rótulo do botão'
        : 'Dê dois cliques para editar o texto';
    host.addEventListener('dblclick', (e) => {
      if (host.dataset.sageEditing === '1') return;
      e.preventDefault();
      e.stopPropagation();
      host.dataset.sageEditing = '1';
      const initial = item.value || '';
      const fieldEdit = make(
        item.type === 'text' ? 'textarea' : 'input',
        item.type === 'text'
          ? { rows: '4', className: 'sage-inline-field' }
          : { type: 'text', className: 'sage-inline-field' },
      );
      fieldEdit.value = initial;
      const original = Array.from(host.childNodes);
      host.replaceChildren(fieldEdit);
      const dragHost = host.closest('[draggable="true"]');
      if (dragHost) dragHost.draggable = false;
      let done = false;
      const complete = (save) => {
        if (done) return;
        done = true;
        if (save && fieldEdit.value !== initial) {
          remember();
          item.value = fieldEdit.value;
          sync();
          showDragNotice();
        }
        host.dataset.sageEditing = '0';
        if (dragHost) dragHost.draggable = true;
        // Redraw restores the preview and panel consistently.
        draw();
      };
      fieldEdit.addEventListener('click', (ev) => ev.stopPropagation());
      fieldEdit.addEventListener('dblclick', (ev) => ev.stopPropagation());
      fieldEdit.addEventListener('mousedown', (ev) => ev.stopPropagation());
      fieldEdit.addEventListener('keydown', (ev) => {
        ev.stopPropagation();
        if (ev.key === 'Escape') {
          ev.preventDefault();
          complete(false);
        } else if (ev.key === 'Enter' && (item.type !== 'text' || ev.ctrlKey || ev.metaKey)) {
          ev.preventDefault();
          complete(true);
        }
      });
      fieldEdit.addEventListener('blur', () => complete(true));
      fieldEdit.focus();
      fieldEdit.select();
    });
  }

  function showDragNotice() {
    let n = document.getElementById('sage-drag-status');
    if (!n) {
      n = document.createElement('div');
      n.id = 'sage-drag-status';
      n.setAttribute('role', 'status');
      root.parentNode.insertBefore(n, root);
    }
    n.textContent =
      ui("Ordem alterada no editor. Clique em Salvar no Sage Builder e aguarde a confirmação do WordPress.");
  }

  // Guarantee latest state is serialized before native WordPress form submission.
  const sageForm = field.closest('form');
  if (sageForm) {
    const operationsField = make('input', { type: 'hidden', name: 'sage_pricing_operations' });
    operationsField.disabled = true;
    const structuredFields = new Map(structuredTypes.map(type => {
      const input = make('input', { type: 'hidden', name: 'sage_' + structuredKey(type) + '_operations' });
      input.disabled = true;
      sageForm.appendChild(input);
      return [type, input];
    }));
    sageForm.appendChild(operationsField);
    const mixedField = make('input', { type: 'hidden', name: 'sage_mixed_layout' });
    mixedField.disabled = true;
    sageForm.appendChild(mixedField);
    const mixedAttempt = make('input', { type: 'hidden', name: 'sage_save_attempt' });
    mixedAttempt.disabled = !mixedSaveEnabled();
    sageForm.appendChild(mixedAttempt);
    const multiProField = make('input', { type: 'hidden', name: 'sage_multi_pro_append' });
    multiProField.disabled = true;
    sageForm.appendChild(multiProField);
    // 1.7.343: validate the exact JSON before the native form is submitted.
    // Keep the existing server save endpoint and WordPress nonce flow unchanged.
    const sageSubmitFeedback = make(
      'p',
      { className: 'description', 'role': 'status', 'aria-live': 'polite' },
      '',
    );
    const sageNativeSave = sageForm.querySelector('input[type="submit"],button[type="submit"]');
    if (sageNativeSave) sageNativeSave.insertAdjacentElement('beforebegin', sageSubmitFeedback);
    const recoveryKey = 'sage-mixed-draft:' + sageForm.querySelector('[name="sage_page_id"]')?.value
      + ':' + sageForm.querySelector('[name="_wpnonce"]')?.value;
    const recoveryBase = () => sageForm.querySelector('[name="sage_layout_base"]')?.value;
    const recoveryRevision = () => sageForm.querySelector('[name="sage_layout_revision"]')?.value;
    if (mixedSaveEnabled()) {
      try {
        const draft = JSON.parse(sessionStorage.getItem(recoveryKey) || 'null');
        const query = new URL(window.location.href).searchParams;
        if (draft && query.get('saved') === '1' && query.get('sage_readback') === recoveryBase()
          && typeof draft.attempt === 'string' && query.get('sage_attempt') === draft.attempt) {
          sessionStorage.removeItem(recoveryKey);
        } else if (draft && Array.isArray(draft.state?.items) && Array.isArray(draft.state?.cards)) {
          const recovery = make('div', { className: 'notice notice-warning sage-draft-recovery', role: 'status' });
          const current = draft.base === recoveryBase() && draft.revision === recoveryRevision();
          recovery.appendChild(make('p', {}, current
            ? ui("Há um rascunho do último envio neste navegador. Você pode recuperá-lo sem gravar no WordPress.")
            : ui("Há um rascunho do último envio, mas a versão salva mudou. Exporte-o para comparar; a recuperação direta foi bloqueada.")));
          if (current) {
            const restore = make('button', { type: 'button', className: 'button sage-recover-draft' }, 'Recuperar rascunho');
            restore.onclick = () => {
              try { remember(); restoreSnapshot(draft.state); draw(); sync(); recovery.remove(); }
              catch (error) { sageSubmitFeedback.textContent = ui("Não foi possível recuperar este rascunho. Exporte-o para conferir os dados."); }
            };
            recovery.appendChild(restore);
          }
          const exportDraft = make('button', { type: 'button', className: 'button sage-export-draft' }, 'Exportar rascunho JSON');
          exportDraft.onclick = () => {
            const url = URL.createObjectURL(new Blob([JSON.stringify(draft.state.items, null, 2)], { type: 'application/json' }));
            const link = make('a', { href: url, download: 'sage-rascunho-' + sageForm.querySelector('[name="sage_page_id"]').value + '.json' });
            link.click(); setTimeout(() => URL.revokeObjectURL(url), 1000);
          };
          recovery.appendChild(exportDraft);
          sageSubmitFeedback.insertAdjacentElement('beforebegin', recovery);
        }
      } catch (error) { /* A malformed local draft never changes the server layout. */ }
    }
    sageForm.addEventListener('submit', (event) => {
      const focused = document.activeElement;
      if (focused && typeof focused.blur === 'function') focused.blur();
      sync();
      try {
        const invalidProField = root.querySelector('.sage-pro-cta-controls input:invalid, .sage-pro-progress-controls input:invalid, .sage-pro-counter-controls input:invalid, .sage-pro-countdown-controls input:invalid, .sage-pro-flipbox-controls input:invalid, .sage-pro-flipbox-controls textarea:invalid, .sage-pro-carousel-controls input:invalid, .sage-pro-carousel-controls textarea:invalid, .sage-pro-hotspot-controls input:invalid, .sage-pro-hotspot-controls textarea:invalid, .sage-pro-contact-controls input:invalid, .sage-pro-contact-controls textarea:invalid, .sage-pro-circle-controls input:invalid, .sage-pro-rating-controls input:invalid, .sage-pro-animated-controls input:invalid, .sage-pro-badge-controls input:invalid, .sage-pro-highlightbox-controls input:invalid, .sage-pro-quotecard-controls input:invalid, .sage-pro-trustseal-controls input:invalid, .sage-pro-alertstrip-controls input:invalid, .sage-pro-infocard-controls input:invalid, .sage-pro-stepbadge-controls input:invalid, .sage-pro-progressbar-controls input:invalid, .sage-pro-captiondivider-controls input:invalid, .sage-pro-trendmetric-controls input:invalid, .sage-pro-discountmeter-controls input:invalid, .sage-pro-gradient-controls input:invalid, .sage-pro-ticker-controls input:invalid, .sage-pro-floating-controls input:invalid, .sage-pro-copybutton-controls input:invalid, .sage-pro-copybutton-controls textarea:invalid, .sage-pro-featurelist-controls input:invalid, .sage-pro-featurelist-controls textarea:invalid, .sage-pro-profilecard-controls input:invalid, .sage-pro-profilecard-controls textarea:invalid, .sage-pro-statcard-controls input:invalid, .sage-pro-statcard-controls textarea:invalid, .sage-pro-datatable-controls input:invalid, .sage-pro-datatable-controls textarea:invalid, .sage-pro-searchbar-controls input:invalid, .sage-pro-whatsapp-controls input:invalid, .sage-pro-downloadbutton-controls input:invalid, .sage-pro-divider-controls input:invalid, .sage-pro-signal-controls input:invalid, .sage-pro-steps-controls input:invalid, .sage-pro-compare-controls input:invalid, .sage-pro-compare-controls textarea:invalid, .sage-pro-timeline-controls input:invalid, .sage-pro-timeline-controls textarea:invalid, .sage-pro-modal-controls input:invalid, .sage-pro-modal-controls textarea:invalid, .sage-pro-tooltip-controls input:invalid, .sage-pro-tooltip-controls textarea:invalid, .sage-pro-tooltip-controls select:invalid');
        if (invalidProField) {
          invalidProField.focus();
          throw Error(invalidProField.validationMessage);
        }
        if (sageProDirty() && !sagePricingSaveAvailable()) throw Error(ui("Salvamento Pro indisponível. Recarregue o editor."));
        if (!/^[a-f0-9]{64}$/.test(sageForm.querySelector('[name="sage_layout_base"]')?.value || '')) throw Error(ui("Versão original do layout ausente. Recarregue o editor."));
        if (!sageLayoutValid) throw Error(ui("Layout original inválido. Salvamento bloqueado."));
        const parsed = JSON.parse(field.value);
        if (
          !Array.isArray(parsed) ||
          parsed.length > 150 ||
          parsed.some(
            (block) =>
              !block ||
              typeof block !== 'object' ||
              Array.isArray(block) ||
              typeof block.type !== 'string',
          )
        )
          throw Error(ui("Estrutura do layout inválida."));
        if (
          field.name !== 'sage_builder_layout' ||
          sageForm.querySelector('input[name="action"]')?.value !== 'sage_builder_save'
        )
          throw Error(ui("Formulário de salvamento inesperado."));
        if (!/^[1-9]\d*$/.test(sageForm.querySelector('input[name="sage_page_id"]')?.value || ''))
          throw Error(ui("Identificação da página ausente."));
        if (!sageForm.querySelector('input[name="_wpnonce"]')?.value)
          throw Error(ui("Token de segurança ausente."));
        if (mixedSaveEnabled()) {
          for (const [item] of layoutEntries(items)) {
            if (!mixedEditable(item)) continue;
            if (!(item.type === 'pricing' ? validQueuedPricing(item) || mixedSources.has(item) : sageExtension(item)?.valid(item)))
              throw Error('Widget Pro com campos incompletos ou inválidos (' + item.type + ').');
          }
          mixedField.value = JSON.stringify(mixedEnvelope());
          mixedField.disabled = false;
          multiProField.disabled = true;
          operationsField.disabled = true;
          for (const input of structuredFields.values()) input.disabled = true;
          try {
            mixedAttempt.value = Array.from(crypto.getRandomValues(new Uint8Array(16)), n => n.toString(16).padStart(2, '0')).join('');
            sessionStorage.setItem(recoveryKey, JSON.stringify({ attempt: mixedAttempt.value, base: recoveryBase(), revision: recoveryRevision(), state: snapshotState() }));
          } catch (error) {
            throw Error(ui("Não foi possível guardar o rascunho de recuperação neste navegador. Preserve ou exporte seu layout antes de tentar novamente."));
          }
        } else {
        const operations = pricingOperations();
        const appendQueue = verifiedProAppendQueue();
        const pendingIssue = pendingProAppendIssue();
        if (pendingIssue) throw Error(pendingIssue);
        const multiPro = !!appendQueue;
        multiProField.disabled = !multiPro;
        multiProField.value = multiPro ? JSON.stringify(appendQueue) : '';
        for (const [type, input] of structuredFields) {
          const commands = structuredOperations(type);
          input.disabled = true;
          input.value = '';
          if (!commands.length) continue;
          if (multiPro) continue; // Server validates every appended Pro item in one atomic batch.
          if (!structuredReady(type) || commands.length > 150) throw Error(structuredPendingMessage);
          if (type === 'pro-gallery' && commands.some(({ item }) => item && !sageExtension(item)?.valid(item)))
            throw Error(ui("Adicione ao menos uma imagem válida ou exclua a Galeria de Imagens Pro vazia."));
          input.disabled = false;
          input.value = JSON.stringify(commands);
        }
        if (operations.some(command => command.path)
          && JSON.stringify(projectCellPricing(operations)) !== JSON.stringify(items))
          throw Error(ui("Operações Pro em células exigem um salvamento separado de outras alterações no layout."));
        operationsField.disabled = multiPro || operations.length === 0;
        operationsField.value = !multiPro && operations.length ? JSON.stringify(operations) : '';
        }
        sageSubmitting = true;
        sageSubmitFeedback.textContent =
          '✓ Layout conferido (' +
          parsed.length +
          ' blocos). Enviando ao WordPress; aguarde a confirmação após recarregar.';
      } catch (error) {
        event.preventDefault();
        sageSubmitting = false;
        sageSubmitFeedback.textContent =
          'Salvamento interrompido: ' + error.message + ui(" O layout não foi enviado.");
      }
    });
    sageForm
      .querySelectorAll('input[type=submit],button[type=submit]')
      .forEach((btn) => btn.addEventListener('click', () => sync()));
  }
  function style(item) {
    let s = {};
    if (item.color) s.color = item.color;
    if (item.background) s.backgroundColor = item.background;
    if (item.gradientStart && item.gradientEnd)
      s.backgroundImage =
        'linear-gradient(' +
        (item.gradientDirection || 'to right') +
        ', ' +
        item.gradientStart +
        ', ' +
        item.gradientEnd +
        ')';
    if (item.size) s.fontSize = Math.max(10, Math.min(96, Number(item.size))) + 'px';
    if (item.align) s.textAlign = item.align;
    if (['heading', 'text', 'button'].includes(item.type) && Number(item.blockWidth) > 0) {
      s.width = Math.max(20, Math.min(100, Number(item.blockWidth))) + '%';
      s.maxWidth = '100%';
      s.display = 'block';
      s.boxSizing = 'border-box';
      s.marginLeft = item.align === 'right' ? 'auto' : item.align === 'center' ? 'auto' : '0';
      s.marginRight = item.align === 'left' ? 'auto' : item.align === 'center' ? 'auto' : '0';
    }
    if (item.weight === 'bold') s.fontWeight = '700';
    if (['heading', 'text'].includes(item.type)) {
      if (item.fontFamily) s.fontFamily = item.fontFamily;
      if (item.italic) s.fontStyle = 'italic';
      if (item.lineHeight !== undefined && item.lineHeight !== '')
        s.lineHeight = Math.max(1, Math.min(3, Number(item.lineHeight) || 1.3));
      if (item.letterSpacing !== undefined && item.letterSpacing !== '')
        s.letterSpacing = Math.max(-2, Math.min(10, Number(item.letterSpacing) || 0)) + 'px';
    }
    if (item.borderColor && Number(item.borderWidth) > 0)
      s.border = Math.min(12, Number(item.borderWidth)) + 'px solid ' + item.borderColor;
    if (item.shadow === 'soft') s.boxShadow = '0 5px 18px rgba(0,0,0,.16)';
    if (item.backgroundImage && /^https?:\/\//.test(item.backgroundImage)) {
      s.backgroundImage = 'url("' + item.backgroundImage.replace(/["'()\\]/g, '') + '")';
      s.backgroundSize = 'cover';
      s.backgroundPosition = 'center';
    }
    if (device === 'tablet' && item.tabletSize && ['heading', 'text', 'button'].includes(item.type))
      s.fontSize = item.tabletSize + 'px';
    if (device === 'mobile' && item.mobileSize && ['heading', 'text', 'button'].includes(item.type))
      s.fontSize = item.mobileSize + 'px';
    if (['heading', 'text', 'button'].includes(item.type)) {
      if (!item.lineHeight) s.lineHeight = '1.3';
      s.maxWidth = '100%';
      s.boxSizing = 'border-box';
      s.overflowWrap = 'break-word';
      if (device === 'mobile' && !item.mobileSize) {
        s.fontSize = 'clamp(16px, 6vw, ' + (item.type === 'heading' ? '32' : '22') + 'px)';
      }
      if (device === 'tablet' && !item.tabletSize && item.type === 'heading') {
        s.fontSize = 'clamp(20px, 4vw, 48px)';
      }
    }
    if (item.type === 'button') {
      if (item.buttonPadX !== undefined) {
        s.paddingLeft = Math.max(0, Math.min(80, Number(item.buttonPadX))) + 'px';
        s.paddingRight = s.paddingLeft;
      }
      if (item.buttonPadY !== undefined) {
        s.paddingTop = Math.max(0, Math.min(60, Number(item.buttonPadY))) + 'px';
        s.paddingBottom = s.paddingTop;
      }
      if (item.buttonMinHeight !== undefined)
        s.minHeight = Math.max(0, Math.min(120, Number(item.buttonMinHeight))) + 'px';
    }
    if (item.radius !== undefined)
      s.borderRadius = Math.max(0, Math.min(50, Number(item.radius))) + 'px';
    for (const k of ['padding', 'margin'])
      if (item[k] !== undefined) s[k] = Math.max(0, Math.min(120, Number(item[k]))) + 'px';
    for (const k of [
      'paddingTop',
      'paddingRight',
      'paddingBottom',
      'paddingLeft',
      'marginTop',
      'marginRight',
      'marginBottom',
      'marginLeft',
    ])
      if (item[k] !== undefined && item[k] !== null && item[k] !== '')
        s[k] = Math.max(0, Math.min(120, Number(item[k]))) + 'px';
    return s;
  }
  function paint(n, s) {
    Object.assign(n.style, s);
    return n;
  }
  function sageTextFragment(value) {
    const parsed = new DOMParser().parseFromString(String(value || ''), 'text/html'),
      fragment = document.createDocumentFragment();
    const allowed = ['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'UL', 'OL', 'LI', 'A', 'BLOCKQUOTE'];
    function copy(node, target) {
      if (node.nodeType === 3) {
        target.appendChild(document.createTextNode(node.textContent));
        return;
      }
      if (
        node.nodeType !== 1 ||
        ['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH'].includes(node.tagName)
      )
        return;
      if (!allowed.includes(node.tagName)) {
        Array.from(node.childNodes).forEach((child) => copy(child, target));
        return;
      }
      const clean = document.createElement(node.tagName.toLowerCase());
      for(const attr of ['lang','dir','aria-label','title','id']) {
        const value=node.getAttribute(attr);
        if(value && value.length<=300 && (attr!=='dir'||['ltr','rtl','auto'].includes(value)) && (attr!=='id'||/^[A-Za-z][A-Za-z0-9_-]{0,79}$/.test(value)))clean.setAttribute(attr,value);
      }
      if(node.tagName==='OL' && /^-?[0-9]{1,6}$/.test(node.getAttribute('start')||''))clean.setAttribute('start',node.getAttribute('start'));

      if (node.tagName === 'A') {
        const href = node.getAttribute('href') || '';
        if (/^(?:https?:\/\/|mailto:|tel:|#|\/(?!\/))/i.test(href)) clean.setAttribute('href', href);
        clean.addEventListener('click', (event) => event.preventDefault());
      }
      Array.from(node.childNodes).forEach((child) => copy(child, clean));
      target.appendChild(clean);
    }
    Array.from(parsed.body.childNodes).forEach((node) => copy(node, fragment));
    return fragment;
  }
  function sageTextToolbar(input, item) {
    const bar = make('div', {
      className: 'sage-text-toolbar',
      role: 'group',
      'aria-label': 'Formatação do texto',
    });
    const escape = (value) =>
      String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    function apply(kind) {
      const start = input.selectionStart ?? 0,
        end = input.selectionEnd ?? start,
        selection = input.value.slice(start, end);
      let markup = '',
        defaultText = selection || 'Texto';
      if (kind === 'link') {
        const url = prompt('Endereço do link (https://...)');
        if (url === null) return;
        if (!/^https?:\/\//i.test(url.trim()))
          return alert('Use um endereço completo começando com http:// ou https://.');
        markup = '<a href="' + escape(url.trim()) + '">' + defaultText + '</a>';
      } else if (kind === 'ul' || kind === 'ol')
        markup =
          '<' +
          kind +
          '>' +
          defaultText
            .split(/\r?\n/)
            .filter((line) => line.trim())
            .map((line) => '<li>' + line + '</li>')
            .join('') +
          '</' +
          kind +
          '>';
      else markup = '<' + kind + '>' + defaultText + '</' + kind + '>';
      remember();
      input.value = input.value.slice(0, start) + markup + input.value.slice(end);
      item.value = input.value;
      sync();
      refreshBlock();
      input.focus();
      input.setSelectionRange(start, start + markup.length);
    }
    [
      ['strong', 'Negrito'],
      ['em', 'Itálico'],
      ['ul', 'Lista com marcadores'],
      ['ol', 'Lista numerada'],
      ['link', 'Inserir link'],
    ].forEach(([kind, title]) => {
      const button = make(
        'button',
        { type: 'button', className: 'button button-small', title },
        title,
      );
      button.onmousedown = (event) => event.preventDefault();
      button.onclick = () => apply(kind);
      bar.appendChild(button);
    });
    return bar;
  }
  function sagePricingSaveAvailable() {
    const pricingSave = window.SageBuilder08?.pricingSave;
    return (pricingSave === true || pricingSave === '1') && /^[a-f0-9]{64}$/.test(field.closest('form')?.querySelector('[name="sage_layout_base"]')?.value || '') && typeof window.SageBuilderExtensions?.getEditor === 'function' && !!window.SageBuilderExtensions.getEditor('sage-pro/pricing');
  }
  function structuredSaveAvailable(type) {
    const flag = window.SageBuilder08?.[structuredKey(type) + 'Save'];
    return (flag === true || flag === '1') && !!sageAdapter(type)
      && /^[a-f0-9]{64}$/.test(field.closest('form')?.querySelector('[name="sage_layout_base"]')?.value || '')
      && /^(?:0|[a-f0-9]{32})$/.test(field.closest('form')?.querySelector('[name="sage_layout_revision"]')?.value || '');
  }
  function isProDivider(item) {
    return item?.type === 'divider' && ['label','accent'].some(key => Object.prototype.hasOwnProperty.call(item, key));
  }
  function sageAdapter(type) {
    if (!(type === 'pricing' || structuredTypes.includes(type)) || !window.SageBuilderExtensions?.isSealed()) return null;
    return window.SageBuilderExtensions.getEditor('sage-pro/' + structuredKey(type));
  }
  function sageExtension(item) {
    if (item?.type === 'divider' && !isProDivider(item)) return null;
    return sageAdapter(item?.type);
  }
  function widgetLabel(item) {
    if (item?.type === 'divider' && !sageExtension(item)) return 'Divisor';
    return labels[item?.type] || 'Elemento';
  }
  function structuredCommands(type, path) {
    const token = JSON.stringify(path);
    const reason = () => {
      const item = take(path);
      const origin = pricingOrigins.get(item);
      if (!origin) return 'Widget legado. Os dados originais foram preservados.';
      if (!mixedSaveEnabled() && origin.action === 'duplicate') return (type === 'cta' || type === 'testimonial' || type === 'notice' || type === 'progress' || type === 'counter' || type === 'countdown' || type === 'flipbox' || type === 'carousel' || type === 'hotspot' || type === 'contact' || type === 'tooltip' || type === 'modal' || type === 'timeline' || type === 'compare' || type === 'circle' || type === 'rating' || type === 'animated' || type === 'badge' || type === 'highlightbox' || type === 'quotecard' || type === 'trustseal' || type === 'alertstrip' || type === 'infocard' || type === 'stepbadge' || type === 'progressbar' || type === 'captiondivider' || type === 'trendmetric' || type === 'discountmeter' || type === 'goaltracker' || type === 'ringmeter' || type === 'thermogauge' || type === 'trafficlight' || type === 'priorityflag' || type === 'deadlinebadge' || type === 'stockmeter' || type === 'satisfaction' || type === 'batterylevel' || type === 'wifisignal' || type === 'heartscore' || type === 'qualityscale' || type === 'riskscale' || type === 'occupancy' || type === 'moodscale' || type === 'speedometer' || type === 'medalrank' || type === 'servicestatus' || type === 'projectstatus' || type === 'deliverystatus' || type === 'paymentstatus' || type === 'approvalstatus' || type === 'verificationstatus' || type === 'slastatus' || type === 'connectionstatus' || type === 'backupstatus' || type === 'maintenancestatus' || type === 'publicationstatus' || type === 'syncstatus' || type === 'auditstatus' || type === 'deploymentstatus' || type === 'homologationstatus' || type === 'reviewstatus' || type === 'enrollmentstatus' || type === 'supportstatus' || type === 'npsscore' || type === 'safetyindex' || type === 'reliability' || type === 'gradient' || type === 'ticker' || type === 'floating' || type === 'copybutton' || type === 'featurelist' || type === 'profilecard' || type === 'statcard' || type === 'datatable' || type === 'searchbar' || type === 'whatsapp' || type === 'downloadbutton' || type === 'divider' || type === 'signal' || type === 'steps') ? 'Salve a cópia antes de editar seus campos.' : 'Salve a cópia antes de editar seus painéis.';
      if (!structuredReady(type, path.slice(0, -1))) return structuredPendingMessage;
      if (origin.action === 'original' && structuredOperations(type).length >= 150
        && JSON.stringify(item) === JSON.stringify(itemAtPath(initialPricingLayout, origin.path))) return ui("Limite de operações atingido.");
      return '';
    };
    return {
      editBlockReason: reason,
      begin() { extensionSession = { token, recorded: false }; },
      end() { extensionSession = null; },
      change(value, focus) {
        const item = take(path);
        if (JSON.stringify(selectedExtensionPath) !== token) return { ok: false, reason: 'Selecione o widget novamente.' };
        const blocked = reason();
        if (blocked) return { ok: false, reason: blocked };
        const flat = type === 'cta' || type === 'testimonial' || type === 'notice' || type === 'progress' || type === 'counter' || type === 'countdown' || type === 'flipbox' || type === 'carousel' || type === 'hotspot' || type === 'contact' || type === 'tooltip' || type === 'modal' || type === 'timeline' || type === 'compare' || type === 'circle' || type === 'rating' || type === 'animated' || type === 'badge' || type === 'highlightbox' || type === 'quotecard' || type === 'trustseal' || type === 'alertstrip' || type === 'infocard' || type === 'stepbadge' || type === 'progressbar' || type === 'captiondivider' || type === 'trendmetric' || type === 'discountmeter' || type === 'goaltracker' || type === 'ringmeter' || type === 'thermogauge' || type === 'trafficlight' || type === 'priorityflag' || type === 'deadlinebadge' || type === 'stockmeter' || type === 'satisfaction' || type === 'batterylevel' || type === 'wifisignal' || type === 'heartscore' || type === 'qualityscale' || type === 'riskscale' || type === 'occupancy' || type === 'moodscale' || type === 'speedometer' || type === 'medalrank' || type === 'servicestatus' || type === 'projectstatus' || type === 'deliverystatus' || type === 'paymentstatus' || type === 'approvalstatus' || type === 'verificationstatus' || type === 'slastatus' || type === 'connectionstatus' || type === 'backupstatus' || type === 'maintenancestatus' || type === 'publicationstatus' || type === 'syncstatus' || type === 'auditstatus' || type === 'deploymentstatus' || type === 'homologationstatus' || type === 'reviewstatus' || type === 'enrollmentstatus' || type === 'supportstatus' || type === 'npsscore' || type === 'safetyindex' || type === 'reliability' || type === 'gradient' || type === 'ticker' || type === 'floating' || type === 'copybutton' || type === 'featurelist' || type === 'profilecard' || type === 'statcard' || type === 'datatable' || type === 'searchbar' || type === 'whatsapp' || type === 'downloadbutton' || type === 'divider' || type === 'signal' || type === 'steps';
        const wholeItem = type === 'navmenu' || type === 'pro-gallery';
        const next = wholeItem ? { ...clone(value), ...(item.sageResponsive ? { sageResponsive: clone(item.sageResponsive) } : {}) } : flat ? { ...item, ...value } : { ...item, items: value };
        if (!sageExtension(item)?.valid(next)) return {
          ok: false,
          reason: type === 'steps' ? 'Confira o rótulo, as etapas, a largura e a cor.' : type === 'signal' ? 'Confira o rótulo, o nível, a largura e a cor.' : type === 'divider' ? 'Confira o texto, a espessura, a largura e a cor.' : type === 'quotecard' || type === 'trustseal' || type === 'alertstrip' || type === 'infocard' || type === 'stepbadge' || type === 'progressbar' || type === 'captiondivider' || type === 'trendmetric' || type === 'discountmeter' || type === 'goaltracker' || type === 'ringmeter' || type === 'thermogauge' || type === 'trafficlight' || type === 'priorityflag' || type === 'deadlinebadge' || type === 'stockmeter' || type === 'satisfaction' || type === 'batterylevel' || type === 'wifisignal' || type === 'heartscore' || type === 'qualityscale' || type === 'riskscale' || type === 'occupancy' || type === 'moodscale' || type === 'speedometer' || type === 'medalrank' || type === 'servicestatus' || type === 'projectstatus' || type === 'deliverystatus' || type === 'paymentstatus' || type === 'approvalstatus' || type === 'verificationstatus' || type === 'slastatus' || type === 'connectionstatus' || type === 'backupstatus' || type === 'maintenancestatus' || type === 'publicationstatus' || type === 'syncstatus' || type === 'auditstatus' || type === 'deploymentstatus' || type === 'homologationstatus' || type === 'reviewstatus' || type === 'enrollmentstatus' || type === 'supportstatus' || type === 'npsscore' || type === 'safetyindex' || type === 'reliability' || type === 'gradient' || type === 'ticker' || type === 'floating' || type === 'copybutton' || type === 'featurelist' || type === 'profilecard' || type === 'statcard' || type === 'datatable' || type === 'searchbar' || type === 'whatsapp' || type === 'downloadbutton' ? 'Confira a citação, o arredondamento, o tamanho e a cor.' : type === 'highlightbox' ? 'Confira a mensagem, o arredondamento, o tamanho e a cor.' : type === 'badge' ? 'Confira o texto, o arredondamento, o tamanho e a cor.' : type === 'animated' ? 'Confira o texto, a velocidade, o tamanho e a cor.' : type === 'rating' ? 'Confira o rótulo, a nota, a largura e a cor.' : type === 'circle' ? 'Confira o rótulo, percentual, tamanho e a cor.' : type === 'compare' ? 'Confira o título, os textos antes/depois e a cor.' : type === 'timeline' ? 'Confira a data, o título, a descrição e a cor do Marco.' : type === 'modal' ? 'Confira os textos e a cor do Popup.' : type === 'tooltip' ? 'Confira os textos, a posição e a cor da Dica Interativa.' : type === 'contact' ? 'Confira os textos e a cor do Formulário.' : type === 'hotspot' ? 'Confira a imagem e os pontos interativos.' : type === 'carousel' ? 'Confira os slides e as opções do Carrossel.' : type === 'flipbox' ? 'Confira os textos e a cor do Flip Box.' : type === 'countdown' ? 'Confira os textos, a cor e o prazo em UTC.' : type === 'counter' ? 'Confira os textos, os números com até duas casas decimais e a duração de 0 a 10000 ms.' : type === 'progress' ? 'Confira o rótulo e informe um número inteiro de 0 a 100.'
            : type === 'notice' ? 'Campo inválido. Confira o tamanho do texto e o tom.'
            : type === 'testimonial' ? 'Campo inválido. Confira o tamanho do texto ou a avaliação de 0 a 5.'
            : type === 'cta' ? 'Campo inválido. Confira os limites e use uma URL segura.' : 'Painel inválido. Confira o título e os limites de texto.'
        };
        if (JSON.stringify(item) === JSON.stringify(next)) return { ok: true };
        if (focus || extensionSession?.token !== token || !extensionSession.recorded) {
          remember();
          extensionSession = { token, recorded: true };
        }
        if (wholeItem) Object.keys(item).forEach(key => delete item[key]);
        Object.assign(item, clone(next));
        if (focus) {
          draw();
          root.querySelector('[data-sage-' + type + '-control="' + CSS.escape(focus) + '"]')?.focus();
        } else {
          sync();
          sageRefreshExtensionPreview(path);
        }
        return { ok: true };
      }
    };
  }
  function refreshPricingHistory(current, target) {
    const path = selectedExtensionPath;
    if (!path || JSON.stringify(current.deletedStructured) !== JSON.stringify(target.deletedStructured) || JSON.stringify(current.cards) !== JSON.stringify(target.cards)
      || JSON.stringify(current.deleted) !== JSON.stringify(target.deleted)
      || JSON.stringify(current.deletedCells) !== JSON.stringify(target.deletedCells)
      || JSON.stringify(current.pricingCell) !== JSON.stringify(target.pricingCell)) return false;

    const item = take(path);
    const previous = itemAtPath(target.items, path);
    const adapter = sageExtension(item);
    if (item?.type !== 'pricing' || !adapter || previous?.type !== item.type || historyCardIds.get(item) !== current.selection) return false;
    // Compare everything except this card before retaining existing DOM handlers and object references.
    const siblings = path.length === 1 ? target.items : itemAtPath(target.items,path.slice(0,-2)).columns[path[path.length-2]];
    const index = path[path.length - 1];
    siblings[index] = item;
    const unchanged = JSON.stringify(target.items) === JSON.stringify(items);
    siblings[index] = previous;
    if (!unchanged) return false;

    const fields = window.SageBuilderExtensions.get('sage-pro/pricing')?.fields || {};
    const editable = new Set([...Object.keys(fields), ...Object.values(adapter.legacyFields)]);
    for (const key of new Set([...Object.keys(item), ...Object.keys(previous)])) {
      if (!editable.has(key) && JSON.stringify(item[key]) !== JSON.stringify(previous[key])) return false;
    }

    const token = JSON.stringify(path);
    const previews = root.querySelectorAll('[data-sage-extension-path="' + CSS.escape(token) + '"]');
    const controls = root.querySelector('.sage-pro-pricing-controls');
    if (previews.length !== 1 || !controls) return false;
    let rendered, nextControls;
    try {
      rendered = adapter.preview(clone(previous));
      nextControls = adapter.renderControls(clone(previous), sageExtensionCommands(path.slice()));
    } catch (error) {
      return false;
    }
    // Existing card handlers close over this object, so keep its identity and replace its data.
    for (const key of Object.keys(item)) delete item[key];
    Object.defineProperties(item, Object.getOwnPropertyDescriptors(previous));
    extensionSession = null;
    replaceExtensionPreview(previews[0], rendered, token);
    controls.replaceWith(nextControls);
    sync();
    return true;
  }
  function replaceExtensionPreview(node, rendered, token) {
    if (node.classList.contains('sage-block-render')) node.replaceChildren(rendered);
    else {
      rendered.setAttribute('data-sage-extension-path', token);
      node.replaceWith(rendered);
    }
  }
  function sageRefreshExtensionPreview(path) {
    root.querySelectorAll('[data-sage-extension-path]').forEach(node => {
      if (node.getAttribute('data-sage-extension-path') !== JSON.stringify(path)) return;
      const rendered = preview(take(path));
      replaceExtensionPreview(node, rendered, JSON.stringify(path));
    });
  }
  function sageExtensionCommands(path) {
    const token = JSON.stringify(path);
    const sameSelection = () => token === JSON.stringify(selectedExtensionPath);
    const editBlockReason = () => {
      const item = take(path);
      const origin = pricingOrigins.get(item);
      if (!mixedSaveEnabled() && hasStructuredOperations()) return structuredPendingMessage;
      if (path.length !== 3 || !origin?.path || !sagePricingSaveAvailable()) return '';
      if (!cellPricingReady(path.slice(0, 2))) return 'Salve ou desfaça as alterações pendentes para editar esta Tabela de Preços.';
      if (origin.action === 'original' && JSON.stringify(item) === JSON.stringify(itemAtPath(initialPricingLayout, origin.path))
        && pricingOperations().length >= 150) return 'Salve ou desfaça as alterações pendentes. O limite de 150 operações foi atingido.';
      return '';
    };
    return Object.freeze({
      editBlockReason,
      begin(fieldName) { if (sameSelection()) extensionSession = { token, fieldName, recorded: false }; },
      end() { extensionSession = null; },
      change(fieldName, value) {
        const item = take(path), adapter = sageExtension(item);
        const definition = window.SageBuilderExtensions && window.SageBuilderExtensions.get('sage-pro/pricing');
        if (!sageLayoutValid || !sameSelection() || !adapter || !definition || !Object.prototype.hasOwnProperty.call(definition.fields, fieldName)) return { ok: false, code: 'invalid_target' };
        if (typeof value !== definition.fields[fieldName] || (typeof value === 'string' && value.length > adapter.limits[fieldName])) return { ok: false, code: 'invalid_value' };
        const owns = key => Object.prototype.hasOwnProperty.call(item, key);
        const historical = Object.values(adapter.legacyFields).some(owns);
        const storageKey = owns(fieldName) ? fieldName : historical && adapter.legacyFields[fieldName] ? adapter.legacyFields[fieldName] : fieldName;
        if (owns(storageKey) && item[storageKey] === value) return { ok: true };
        const reason = editBlockReason();
        if (reason) return { ok: false, code: 'invalid_target', reason };
        if (!extensionSession || extensionSession.token !== token || extensionSession.fieldName !== fieldName) extensionSession = { token, fieldName, recorded: false };
        if (!extensionSession.recorded) { remember(); extensionSession.recorded = true; }
        item[storageKey] = value;
        sync();
        sageRefreshExtensionPreview(path);
        return { ok: true };
      }
    });
  }
  var sagePublicLive = false, sageLiveTimer = null, sageLiveAbort = null;
  function sageScheduleLive() {
    if (!sagePublicLive) return;
    clearTimeout(sageLiveTimer); if (sageLiveAbort) sageLiveAbort.abort();
    const frame=root.querySelector('.sage-public-live-frame'), status=root.querySelector('.sage-public-live-status');
    if (!frame || !status) return;
    status.textContent='Atualizando prévia pública…';
    sageLiveTimer=setTimeout(async()=>{
      const controller=new AbortController();sageLiveAbort=controller;
      try {
        const form=field.closest('form');
        const payload=new URLSearchParams({action:'sage_responsive_preview',nonce:window.SageBuilder08?.responsiveNonce||'',post_id:form.querySelector('[name="sage_page_id"]').value,layout:JSON.stringify(items),wire:JSON.stringify(mixedEnvelope())});
        const response=await fetch(window.SageBuilder08.ajaxUrl,{method:'POST',credentials:'same-origin',body:payload,signal:controller.signal});
        const result=await response.json();
        if (!response.ok || !result.success) throw Error(result.data?.message||'Prévia indisponível.');
        if (!frame.isConnected) return;
        frame.srcdoc=result.data.html;status.textContent='Prévia pública ao vivo · sem salvar';
      } catch(error) { if (error.name!=='AbortError' && status.isConnected) status.textContent=error.message; }
    },350);
  }
  const sagePreviewWidths = {desktop:1280,tablet:768,mobile:390};
  function sageResponsiveDevice(item) {
    const bp=item.sageResponsive?.breakpoints || {tablet:1024,mobile:767};
    const width=sagePreviewWidths[device];
    return width<=bp.mobile?'mobile':width<=bp.tablet?'tablet':'desktop';
  }
  function preview(b, interactive = true) {
    return window.SageResponsive.wrap(b, previewContent(b, interactive), sageResponsiveDevice(b));
  }
  function previewContent(b, interactive = true) {
    const extension = sageExtension(b);
    if (extension) {
      try { return extension.preview(clone(b)); }
      catch (error) { return make('p', { role: 'status' }, 'Prévia Pro indisponível. Os dados foram preservados.'); }
    }
    // The legacy type can be previewed, but never participates in the Notice editor protocol.
    if (b.type === 'alertbox' && Object.hasOwn(b, 'message')) {
      const notice = window.SageBuilderExtensions?.getEditor('sage-pro/notice');
      if (notice) return notice.preview(clone(b));
    }
    const v = b.value || '';
    let n;
    if (b.type === 'heading') n = make('h' + Math.min(6, Math.max(1, Number(b.headingLevel) || 2)), {}, v || 'Título');
    else if (b.type === 'text') {
      n = make('div', { className: 'sage-rich-text-preview' });
      n.appendChild(sageTextFragment(v || 'Texto'));
    } else if (b.type === 'button')
      n = make('span', { className: 'sage-preview-button' }, v || 'Botão');
    else if (b.type === 'video' || b.type === 'audio') {
      n = make('div', { className: 'sage-media-preview-label' });
      n.appendChild(make('strong', {}, b.type === 'video' ? 'Vídeo' : 'Áudio'));
      const configured = String(v).trim();
      n.appendChild(
        make(
          'p',
          {},
          configured
            ? 'URL configurada: ' + configured
            : 'Selecione um arquivo ou informe uma URL no campo Conteúdo.',
        ),
      );
      // Identification only: playback uses the site's existing public renderer.
    } else if (b.type === 'gallery') {
      n = make('div', { className: 'sage-builder-gallery sage-gallery-editor' });
      n.style.setProperty(
        '--sage-gallery-columns',
        String(Math.max(2, Math.min(4, Number(b.galleryColumns) || 3))),
      );
      (b.galleryImages || []).forEach((p) => {
        if (!p || !/^https?:\/\//i.test(p.url || '')) return;
        const fig = make('figure', {});
        fig.appendChild(make('img', { src: p.url, alt: p.alt || '', loading: 'lazy' }));
        if (p.caption) fig.appendChild(make('figcaption', {}, p.caption));
        n.appendChild(fig);
      });
      if (!n.children.length)
        n.appendChild(make('p', {}, 'Selecione imagens na biblioteca do WordPress.'));
    } else if (b.type === 'free_custom_html') {
      n = make('iframe', { title: 'HTML personalizado', sandbox: 'allow-forms', referrerpolicy: 'no-referrer' });
      n.style.cssText = 'display:block;width:100%;border:0;height:'+Math.min(2000,Math.max(120,Number(b.htmlHeight)||480))+'px';
      n.srcdoc = sageCodeDocument(String(b.value || ''), String(b.htmlCss || ''));
    } else if(b.type==='shared_component'){
      n=make('div',{className:'sage-component-widget-preview'},'Selecione uma origem na biblioteca de componentes.');
      if(window.SageComponentStudio&&/^[1-9][0-9]*$/.test(b.value||'')){
        const frame=make('iframe',{title:'Pré-visualização do componente sincronizado',sandbox:'',referrerpolicy:'no-referrer'});frame.style.cssText='width:100%;height:240px;border:0';n.replaceChildren(frame);const source=b.value;
        window.SageComponentStudio.preview(source).then(html=>{if(b.value===source&&frame.isConnected)frame.srcdoc=sageCodeDocument(html,'');}).catch(error=>{if(frame.isConnected)n.textContent=error.message;});
      }
    } else if (b.type === 'free_shortcode') {
      n = make('div', { className: 'sage-free-shortcode-preview' }, String(b.value || 'Insira um shortcode nas propriedades.'));
      if (sageCodePreviews.has(b)) {
        n.textContent='';
        const frame=make('iframe',{title:'Pré-visualização do shortcode',sandbox:'',referrerpolicy:'no-referrer'});
        frame.style.cssText='width:100%;height:360px;border:0';
        frame.srcdoc=sageCodeDocument(sageCodePreviews.get(b),''); n.appendChild(frame);
      }
    } else if (b.type === 'codesnippet') {
      n = make('section', { className: 'sage-free-code-snippet' });
      const lang = String(b.snippetLanguage || 'Texto').slice(0, 40);
      const title = String(b.snippetTitle || '').slice(0, 120);
      const header = make('div', { className: 'sage-free-code-header' });
      header.appendChild(make('strong', {}, title || 'Código'));
      header.appendChild(make('span', {}, lang));
      n.appendChild(header);
      const pre = make('pre', {});
      pre.appendChild(make('code', {}, String(b.snippetContent || '').slice(0, 10000)));
      n.appendChild(pre);
    } else if (b.type === 'filedownload') {
      n = make('article', { className: 'sage-free-file-download' });
      if (b.downloadTitle) n.appendChild(make('h3', {}, String(b.downloadTitle).slice(0, 140)));
      if (b.downloadDescription) n.appendChild(make('p', {}, String(b.downloadDescription).slice(0, 500)));
      if (/^https?:\/\//i.test(String(b.downloadUrl || '').trim())) {
        n.appendChild(make('a', { className: 'sage-free-file-download-link', href: String(b.downloadUrl).trim(), target: '_blank', rel: 'noopener noreferrer' }, String(b.downloadLabel || 'Baixar arquivo').slice(0, 90)));
      } else n.appendChild(make('span', { className: 'sage-free-file-download-missing' }, 'Adicione a URL do arquivo.'));
    } else if (b.type === 'simplesteps') {
      n = make('section', { className: 'sage-free-simple-steps' });
      if (b.stepsTitle) n.appendChild(make('h3', {}, String(b.stepsTitle).slice(0, 140)));
      const steps = make('ol', {});
      String(b.stepsItems || '').split(/\r?\n/).slice(0, 8).forEach((line) => {
        const [title, ...description] = line.split('|');
        if (!title || !title.trim()) return;
        const li = make('li', {});
        li.appendChild(make('strong', {}, title.trim().slice(0, 130)));
        if (description.length) li.appendChild(make('p', {}, description.join('|').trim().slice(0, 400)));
        steps.appendChild(li);
      });
      n.appendChild(steps);
    } else if (b.type === 'teamprofile') {
      n = make('article', { className: 'sage-free-team-profile' });
      const pic = String(b.teamPhoto || '').trim();
      if (/^https?:\/\//i.test(pic)) {
        const photo = make('img', { src: pic, alt: String(b.teamName || 'Foto de perfil'), loading: 'lazy', className: 'sage-free-team-photo' });
        n.appendChild(photo);
      }
      const body = make('div', { className: 'sage-free-team-content' });
      body.appendChild(make('h3', {}, String(b.teamName || 'Nome da pessoa').slice(0, 120)));
      if (b.teamRole) body.appendChild(make('p', { className: 'sage-free-team-role' }, String(b.teamRole).slice(0, 120)));
      if (b.teamBio) body.appendChild(make('p', {}, String(b.teamBio).slice(0, 700)));
      if (/^https?:\/\//i.test(String(b.teamLink || '').trim())) body.appendChild(make('a', { href: String(b.teamLink).trim(), target: '_blank', rel: 'noopener noreferrer' }, 'Ver perfil'));
      n.appendChild(body);
    } else if (b.type === 'noticebox') {
      const severity = ['info', 'success', 'warning', 'error'].includes(b.noticeKind) ? b.noticeKind : 'info';
      n = make('aside', { className: 'sage-free-noticebox sage-free-notice-' + severity, role: severity === 'error' ? 'alert' : 'note' });
      if (b.noticeTitle) n.appendChild(make('strong', { className: 'sage-free-notice-title' }, String(b.noticeTitle).slice(0, 150)));
      n.appendChild(make('p', {}, String(b.noticeMessage || 'Escreva seu aviso aqui.').slice(0, 1500)));
    } else if (b.type === 'simplefaq') {
      n = make('section', { className: 'sage-free-simple-faq' });
      if (b.faqTitle) n.appendChild(make('h3', {}, String(b.faqTitle).slice(0, 140)));
      String(b.faqEntries || '').split(/\r?\n/).slice(0, 12).forEach((line) => {
        const sep = line.indexOf('|');
        if (sep < 0) return;
        const q = line.slice(0, sep).trim().slice(0, 200);
        const a = line.slice(sep + 1).trim().slice(0, 800);
        if (!q || !a) return;
        const details = make('details', { className: 'sage-free-faq-entry' });
        details.appendChild(make('summary', {}, q));
        details.appendChild(make('p', {}, a));
        n.appendChild(details);
      });
      if (!n.querySelector('details')) n.appendChild(make('p', {}, 'Adicione perguntas no painel de conteúdo.'));
    } else if (b.type === 'sectionindex') {
      n = make('nav', { className: 'sage-free-section-index', 'aria-label': String(b.indexTitle || 'Índice da página').slice(0, 140) });
      if (b.indexTitle) n.appendChild(make('h3', {}, String(b.indexTitle).slice(0, 140)));
      const ol = make('ol', {});
      String(b.indexLinks || '').split(/\r?\n/).slice(0, 20).forEach((line) => {
        const sep = line.indexOf('|');
        if (sep === -1) return;
        const name = line.slice(0, sep).trim().slice(0, 100);
        const anchor = line.slice(sep + 1).trim().replace(/^#/, '');
        if (!name || !/^[A-Za-z][A-Za-z0-9_-]{0,63}$/.test(anchor)) return;
        const li = make('li', {});
        li.appendChild(make('a', { href: '#' + anchor }, name));
        ol.appendChild(li);
      });
      if (!ol.children.length) ol.appendChild(make('li', {}, 'Adicione links no formato: Seção | #secao'));
      n.appendChild(ol);
    } else if (b.type === 'printpage') {
      const align = ['left', 'center', 'right'].includes(b.printAlign) ? b.printAlign : 'center';
      n = make('div', { className: 'sage-free-print-page sage-free-print-page-' + align });
      n.appendChild(make('button', { type: 'button', className: 'sage-free-print-page-button' }, '🖨 ' + String(b.printLabel || 'Imprimir página').slice(0, 80)));
    } else if (b.type === 'eventcard') {
      n = make('section', { className: 'sage-free-event-card' });
      if (b.eventTitle) n.appendChild(make('h3', {}, String(b.eventTitle)));
      [['Data', b.eventDate], ['Local', b.eventPlace]].forEach(([label, value]) => {
        if (!String(value || '').trim()) return;
        const line = make('p', {});
        line.appendChild(make('strong', {}, label + ': '));
        line.appendChild(document.createTextNode(String(value)));
        n.appendChild(line);
      });
      if (b.eventDetails) n.appendChild(make('p', { className: 'sage-free-event-details' }, String(b.eventDetails)));
    } else if (b.type === 'sectionanchor') {
      const anchorId = String(b.anchorId || 'minha-secao').toLowerCase().replace(/[^a-z0-9_-]/g, '-').slice(0, 64) || 'minha-secao';
      n = make('div', { className: 'sage-free-anchor-editor', id: anchorId }, '⚓ Âncora: #' + anchorId);
    } else if (b.type === 'backtotop') {
      const align = ['left', 'center', 'right'].includes(b.topAlign) ? b.topAlign : 'right';
      const variant = ['solid', 'outline'].includes(b.topVariant) ? b.topVariant : 'solid';
      n = make('div', { className: 'sage-free-back-to-top sage-free-back-to-top-' + align });
      const link = make('a', { className: 'sage-free-back-to-top-link sage-free-back-to-top-' + variant, href: '#top' }, '↑ ' + String(b.topLabel || 'Voltar ao topo').slice(0, 80));
      n.appendChild(link);
    } else if (b.type === 'contactcard') {
      n = make('section', { className: 'sage-free-contact-card' });
      if (b.contactName) n.appendChild(make('h3', {}, String(b.contactName)));
      [['Telefone', b.contactPhone], ['E-mail', b.contactEmail], ['Endereço', b.contactAddress]].forEach(([label, value]) => {
        if (!String(value || '').trim()) return;
        const line = make('p', {});
        line.appendChild(make('strong', {}, label + ': '));
        line.appendChild(document.createTextNode(String(value)));
        n.appendChild(line);
      });
      if (!n.children.length) n.appendChild(make('p', {}, 'Configure os dados de contato.'));
    } else if (b.type === 'businesshours') {
      n = make('section', { className: 'sage-free-business-hours' });
      if (String(b.hoursTitle || '').trim()) n.appendChild(make('h3', {}, String(b.hoursTitle)));
      const list = make('dl', { className: 'sage-free-business-hours-list' });
      String(b.hoursRows || '').split(/\r?\n/).slice(0,14).forEach((line) => {
        const ix = line.indexOf('|');
        if (ix < 0) return;
        const name = line.slice(0,ix).trim();
        const hours = line.slice(ix+1).trim();
        if (!name || !hours) return;
        const row = make('div', { className: 'sage-free-business-hours-row' });
        row.appendChild(make('dt', {}, name));
        row.appendChild(make('dd', {}, hours));
        list.appendChild(row);
      });
      n.appendChild(list);
      if (b.hoursNote) n.appendChild(make('p', { className: 'sage-free-business-hours-note' }, String(b.hoursNote)));
    } else if (b.type === 'locationmap') {
      n = make('div', { className: 'sage-free-map-editor' });
      const address = String(b.mapAddress || '').trim();
      if (address) {
        n.appendChild(make('strong', {}, String(b.mapTitle || 'Mapa de localização')));
        n.appendChild(make('p', {}, address));
        n.appendChild(make('small', {}, 'O mapa interativo aparece na página publicada.'));
        n.style.minHeight = Math.max(100, Math.min(300, Number(b.mapHeight) || 360) / 2) + 'px';
      } else n.appendChild(make('p', {}, 'Informe um endereço nas configurações do mapa.'));
    } else if (b.type === 'sitelogo') {
      const alignment = ['left', 'center', 'right'].includes(b.logoAlign) ? b.logoAlign : 'left';
      n = make('div', { className: 'sage-free-site-logo sage-free-site-logo-' + alignment });
      const preview = make('div', { className: 'sage-free-site-logo-preview' });
      preview.style.maxWidth = String(Math.max(40, Math.min(600, Number(b.logoWidth) || 180))) + 'px';
      preview.appendChild(make('strong', {}, 'Logotipo do site'));
      preview.appendChild(make('small', {}, 'Imagem real configurada no WordPress; veja a página publicada.'));
      n.appendChild(preview);
    } else if (b.type === 'breadcrumbs') {
      n = make('nav', { className: 'sage-free-breadcrumbs', 'aria-label': 'Breadcrumb' });
      const list = make('ol');
      const showHome = b.crumbShowHome !== false;
      const showCurrent = b.crumbShowCurrent !== false;
      const sep = ({ slash: '/', chevron: '›', dot: '·' })[b.crumbSeparator] || '›';
      const pieces = [];
      if (showHome) pieces.push(String(b.crumbHomeLabel || 'Home'));
      // The page hierarchy is only available during WordPress public rendering.
      pieces.push('…');
      if (showCurrent) pieces.push('Página atual');
      pieces.forEach((piece, index) => {
        if (index) list.appendChild(make('li', { className: 'sage-crumb-separator', 'aria-hidden': 'true' }, sep));
        const li = make('li');
        if (piece === 'Página atual') li.appendChild(make('span', { 'aria-current': 'page' }, piece));
        else li.appendChild(make('span', {}, piece));
        list.appendChild(li);
      });
      n.appendChild(list);
    } else if (b.type === 'blockquote') {
      const variant = ['plain', 'border', 'card'].includes(b.quoteStyle) ? b.quoteStyle : 'border';
      const alignment = ['left', 'center', 'right'].includes(b.quoteAlign) ? b.quoteAlign : 'left';
      n = make('figure', { className: 'sage-free-quote sage-free-quote-' + variant + ' sage-free-quote-align-' + alignment });
      n.style.setProperty('--sage-quote-accent', /^#[0-9a-f]{6}$/i.test(b.quoteColor || '') ? b.quoteColor : '#2563eb');
      const quote = make('blockquote');
      quote.appendChild(make('p', {}, String(b.quoteText || 'Escreva uma citação aqui.')));
      n.appendChild(quote);
      if (b.quoteAuthor || b.quoteSource) {
        const caption = make('figcaption');
        if (b.quoteAuthor) caption.appendChild(make('span', { className: 'sage-free-quote-author' }, String(b.quoteAuthor)));
        if (b.quoteSource) caption.appendChild(make('cite', {}, String(b.quoteSource)));
        n.appendChild(caption);
      }
    } else if (b.type === 'simpletable') {
      n = make('div', { className: 'sage-simple-table-wrap' + (b.tableStriped ? ' sage-simple-table-striped' : '') });
      const table = make('table', { className: 'sage-simple-table' });
      if (b.tableCaption) table.appendChild(make('caption', {}, String(b.tableCaption)));
      const rows = String(b.tableData || '').split(/\r?\n/).slice(0, 20);
      rows.forEach((line, i) => {
        const tr = make('tr');
        line.split('\t').slice(0, 8).forEach(cell => {
          const tag = i === 0 && b.tableHeader !== false ? 'th' : 'td';
          const el = make(tag, {}, String(cell).slice(0, 250));
          if (tag === 'th') el.setAttribute('scope', 'col');
          tr.appendChild(el);
        });
        table.appendChild(tr);
      });
      n.appendChild(table);
    } else if (b.type === 'imagecompare') {
      n = make('div', { className: 'sage-image-compare sage-image-compare-editor' });
      n.dataset.orientation = b.compareOrientation === 'vertical' ? 'vertical' : 'horizontal';
      n.style.setProperty('--sage-compare-pos', String(Math.max(0, Math.min(100, Number(b.comparePosition) || 0))) + '%');
      if (b.compareBefore && b.compareAfter) {
        const scene = make('div', { className: 'sage-image-compare-scene' });
        scene.appendChild(make('img', { className: 'sage-compare-image sage-compare-after', src: b.compareAfter, alt: b.compareAfterAlt || '' }));
        scene.appendChild(make('img', { className: 'sage-compare-image sage-compare-before', src: b.compareBefore, alt: b.compareBeforeAlt || '' }));
        scene.appendChild(make('span', { className: 'sage-compare-caption sage-compare-caption-before' }, b.compareBeforeLabel || 'Antes'));
        scene.appendChild(make('span', { className: 'sage-compare-caption sage-compare-caption-after' }, b.compareAfterLabel || 'Depois'));
        scene.appendChild(make('span', { className: 'sage-compare-divider' }));
        n.appendChild(scene);
      } else {
        n.appendChild(make('p', {}, 'Selecione duas imagens no painel para compará-las.'));
      }
    } else if (b.type === 'starrating') {
      const scale = [5, 10].includes(Number(b.ratingScale)) ? Number(b.ratingScale) : 5;
      const score = Math.max(0, Math.min(scale, Number(b.ratingScore) || 0));
      const label = String(b.ratingLabel || '');
      n = make('div', { className: 'sage-builder-star-rating', role: 'img', 'aria-label': (label ? label + ': ' : '') + score.toFixed(1) + ' / ' + scale });
      if (label) n.appendChild(make('span', { className: 'sage-rating-label', 'aria-hidden': 'true' }, label + ' '));
      const stars = make('span', { className: 'sage-rating-stars', 'aria-hidden': 'true' });
      for (let i = 0; i < scale; i++) {
        const shell = make('span', { className: 'sage-rating-star-shell' }, '☆');
        shell.style.position = 'relative'; shell.style.display = 'inline-block';
        shell.style.fontSize = String(Math.max(16, Math.min(48, Number(b.ratingSize) || 28))) + 'px';
        shell.style.lineHeight = '1'; shell.style.color = '#9ca3af';
        const fill = make('span', { className: 'sage-rating-star-fill', 'aria-hidden': 'true' }, '★');
        fill.style.cssText = 'position:absolute;left:0;top:0;height:100%;overflow:hidden;white-space:nowrap;';
        fill.style.width = String(Math.round(Math.max(0, Math.min(1, score - i)) * 100)) + '%';
        fill.style.color = /^#[0-9a-f]{6}$/i.test(b.ratingColor || '') ? b.ratingColor : '#e5ab22';
        shell.appendChild(fill); stars.appendChild(shell);
      }
      n.appendChild(stars);
      if (b.ratingShowValue !== false) n.appendChild(make('span', { 'aria-hidden': 'true' }, ' ' + score.toFixed(1) + ' / ' + scale));
    } else if (b.type === 'sidebar_drawer') {
      n = sageDrawerPreview(b);
    } else if (b.type === 'socialicons') {
      n = make('div', { className: 'sage-builder-social-icons' });
      if (b.socialHeading) n.appendChild(make('h3', {}, b.socialHeading));
      const links = make('div', { className: 'sage-social-links' });
      [
        ['instagram', 'Instagram'],
        ['facebook', 'Facebook'],
        ['youtube', 'YouTube'],
        ['linkedin', 'LinkedIn'],
        ['whatsapp', 'WhatsApp'],
      ].forEach(([key, label]) => {
        if (!String(b['social_' + key] || '').trim()) return;
        const chip = make(
          'span',
          { className: 'sage-social-icon sage-social-' + key, 'aria-label': label },
          label,
        );
        chip.style.setProperty(
          '--sage-social-color',
          /^#[0-9a-f]{6}$/i.test(b.socialColor || '') ? b.socialColor : '#2563eb',
        );
        links.appendChild(chip);
      });
      if (!links.children.length)
        links.appendChild(
          make(
            'span',
            { className: 'sage-social-placeholder' },
            'Adicione um endereço de rede social no painel.',
          ),
        );
      links.style.color = /^#[0-9a-f]{6}$/i.test(b.socialColor || '') ? b.socialColor : '#2563eb';
      n.appendChild(links);
    } else if (b.type === 'iconlist') {
      n = make('ul', { className: 'sage-builder-icon-list' });
      const symbols = { check: '✓', star: '★', arrow: '➜', heart: '♥' };
      const marker = symbols[b.iconListSymbol] || '✓';
      String(b.iconListItems ?? 'Aulas práticas\nMaterial exclusivo\nSuporte ao aluno')
        .split(/\r?\n/)
        .slice(0, 20)
        .forEach((line) => {
          if (!line.trim()) return;
          const li = make('li');
          const mark = make(
            'span',
            { className: 'sage-icon-list-mark', 'aria-hidden': 'true' },
            marker,
          );
          mark.style.color = /^#[0-9a-f]{6}$/i.test(b.iconListColor || '')
            ? b.iconListColor
            : '#16a34a';
          li.appendChild(mark);
          li.appendChild(make('span', {}, line.trim()));
          n.appendChild(li);
        });
    } else if (b.type === 'iconbox') {
      n = make('div', { className: 'sage-builder-iconbox' });
      const symbols = {
        star: '★',
        check: '✓',
        heart: '♥',
        book: '▤',
        lightbulb: '☀',
        globe: '◎',
        music: '♫',
        plane: '✈',
        mail: '✉',
        phone: '☎',
      };
      const icon = make(
        'span',
        { className: 'sage-iconbox-symbol', 'aria-hidden': 'true' },
        symbols[b.iconBoxIcon] || '★',
      );
      icon.style.color = /^#[0-9a-fA-F]{6}$/.test(b.iconBoxColor || '')
        ? b.iconBoxColor
        : '#2563eb';
      const content = make('div', { className: 'sage-iconbox-content' });
      content.appendChild(make('h3', {}, b.iconBoxTitle || 'Seu título'));
      content.appendChild(make('p', {}, b.iconBoxText || 'Sua descrição aqui.'));
      n.appendChild(icon);
      n.appendChild(content);
    } else if (b.type === 'divider') {
      n = make('div', { className: 'sage-builder-divider' });
      const h = make('hr', {});
      h.style.border = '0';
      h.style.borderTop =
        Math.max(1, Math.min(10, Number(b.dividerThickness) || 2)) +
        'px solid ' +
        (/^#[0-9a-fA-F]{6}$/.test(b.dividerColor || '') ? b.dividerColor : '#ccd8e5');
      h.style.width = Math.max(10, Math.min(100, Number(b.dividerWidth) || 100)) + '%';
      h.style.margin = '14px auto';
      n.appendChild(h);
    } else if (b.type === 'image') {
      const wrapper = make('div', { className: 'sage-image-resize-box' });
      if (/^https?:\/\//i.test(v)) {
        const photo = make('img', { src: v, alt: b.alt || 'Imagem de prévia' });
        photo.draggable = false;
        photo.style.width = Math.max(10, Math.min(100, Number(b.imageWidth) || 100)) + '%';
        photo.style.height = 'auto';
        photo.style.maxHeight = '340px';
        photo.style.maxWidth = '100%';
        photo.style.borderRadius = Math.max(0, Math.min(50, Number(b.radius) || 0)) + 'px';
        const handle = make('span', {
          className: 'sage-image-resize-grip',
          role: 'slider',
          'aria-label': 'Arraste para ajustar a largura da imagem',
          'aria-valuemin': '10',
          'aria-valuemax': '100',
          'aria-valuenow': String(b.imageWidth || 100),
          tabindex: '0',
          title: 'Puxe para alterar a largura da imagem',
        });
        wrapper.style.textAlign = b.align || 'left';
        wrapper.style.position = 'relative';
        wrapper.style.left = Math.max(-120, Math.min(120, Number(b.imageOffsetX) || 0)) + 'px';
        wrapper.style.top = Math.max(-120, Math.min(120, Number(b.imageOffsetY) || 0)) + 'px';
        wrapper.append(photo, handle);
        if (String(b.imageCaption || '').trim()) {
          const cap = make('figcaption', { className: 'sage-image-caption' }, b.imageCaption);
          cap.style.textAlign = ['left', 'center', 'right'].includes(b.imageCaptionAlign)
            ? b.imageCaptionAlign
            : 'center';
          cap.style.fontSize = [12, 14, 16, 18, 20].includes(Number(b.imageCaptionSize))
            ? Number(b.imageCaptionSize) + 'px'
            : '14px';
          cap.style.letterSpacing =
            ([0, 1, 2, 3].includes(Number(b.imageCaptionLetterSpacing))
              ? Number(b.imageCaptionLetterSpacing)
              : 0) + 'px';
          cap.style.lineHeight =
            ([120, 140, 160, 180, 200].includes(Number(b.imageCaptionLineHeight))
              ? Number(b.imageCaptionLineHeight)
              : 140) / 100;
          cap.style.textTransform = ['none', 'uppercase', 'lowercase', 'capitalize'].includes(
            b.imageCaptionTransform,
          )
            ? b.imageCaptionTransform
            : 'none';
          cap.style.fontFamily =
            {
              inherit: 'inherit',
              arial: 'Arial, Helvetica, sans-serif',
              georgia: 'Georgia, serif',
              verdana: 'Verdana, Geneva, sans-serif',
              tahoma: 'Tahoma, Geneva, sans-serif',
              trebuchet: '"Trebuchet MS", Arial, sans-serif',
              times: '"Times New Roman", Times, serif',
              courier: '"Courier New", Courier, monospace',
              palatino: '"Palatino Linotype", "Book Antiqua", Palatino, serif',
              segoe: '"Segoe UI", Arial, sans-serif',
              lucida: '"Lucida Sans Unicode", "Lucida Grande", sans-serif',
              impact: 'Impact, Haettenschweiler, "Arial Narrow Bold", sans-serif',
              system: 'system-ui, -apple-system, "Segoe UI", sans-serif',
            }[b.imageCaptionFont] || 'inherit';
          cap.style.fontWeight = b.imageCaptionWeight === 'bold' ? 'bold' : 'normal';
          cap.style.fontStyle = b.imageCaptionStyle === 'italic' ? 'italic' : 'normal';
          cap.style.textDecoration =
            b.imageCaptionDecoration === 'underline' ? 'underline' : 'none';
          cap.style.marginTop =
            ([0, 4, 8, 12, 16, 24].includes(Number(b.imageCaptionGap))
              ? Number(b.imageCaptionGap)
              : 8) + 'px';
          cap.style.color = /^#[0-9a-fA-F]{6}$/.test(b.imageCaptionColor || '')
            ? b.imageCaptionColor
            : 'inherit';
          cap.style.backgroundColor = /^#[0-9a-fA-F]{6}$/.test(b.imageCaptionBackground || '')
            ? b.imageCaptionBackground
            : 'transparent';
          const capPad = [0, 4, 6, 8, 12, 16].includes(Number(b.imageCaptionPadding))
            ? Number(b.imageCaptionPadding)
            : 6;
          const capPadX = { 0: 0, 4: 6, 6: 10, 8: 12, 12: 18, 16: 24 }[capPad];
          cap.style.padding =
            cap.style.backgroundColor === 'transparent' ? '0' : capPad + 'px ' + capPadX + 'px';
          cap.style.borderRadius =
            ([0, 4, 8, 12, 16, 24].includes(Number(b.imageCaptionRadius))
              ? Number(b.imageCaptionRadius)
              : 0) + 'px';
          cap.style.border = [1, 2, 3].includes(Number(b.imageCaptionBorder))
            ? Number(b.imageCaptionBorder) +
              'px ' +
              (['solid', 'dashed', 'dotted', 'double'].includes(b.imageCaptionBorderStyle)
                ? b.imageCaptionBorderStyle
                : 'solid') +
              ' ' +
              (/^#[0-9a-fA-F]{6}$/.test(b.imageCaptionBorderColor || '')
                ? b.imageCaptionBorderColor
                : '#64748b')
            : '0';
          wrapper.appendChild(cap);
        }
        if (/^https?:\/\//i.test(b.imageLink || '')) {
          photo.title = 'Link: ' + b.imageLink;
          photo.style.cursor = 'pointer';
          photo.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
          });
        }
        const setWidth = (value) => {
          const width = Math.max(10, Math.min(100, Math.round(value)));
          b.imageWidth = width;
          photo.style.width = width + '%';
          handle.setAttribute('aria-valuenow', String(width));
          handle.style.left = width + '%';
          sync();
        };
        handle.style.left = Math.max(10, Math.min(100, Number(b.imageWidth) || 100)) + '%';
        let resizing = false;
        handle.addEventListener('pointerdown', (e) => {
          e.preventDefault();
          e.stopPropagation();
          remember();
          resizing = true;
          handle.setPointerCapture(e.pointerId);
        });
        handle.addEventListener('pointermove', (e) => {
          if (!resizing) return;
          e.preventDefault();
          e.stopPropagation();
          const r = wrapper.getBoundingClientRect();
          setWidth(((e.clientX - r.left) * 100) / Math.max(1, r.width));
        });
        handle.addEventListener('pointerup', (e) => {
          if (!resizing) return;
          resizing = false;
          e.stopPropagation();
          draw();
        });
        handle.addEventListener('pointercancel', () => {
          resizing = false;
          draw();
        });
        handle.addEventListener('keydown', (e) => {
          if (!['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
          e.preventDefault();
          e.stopPropagation();
          remember();
          setWidth((Number(b.imageWidth) || 100) + (e.key === 'ArrowRight' ? 5 : -5));
          draw();
        });
      } else wrapper.appendChild(make('p', {}, 'Escolha uma imagem da biblioteca'));
      n = wrapper;
    } else if (b.type === 'columns' || b.type === 'grid') {
      n = make('div', {
        className:
          b.type === 'grid' ? 'sage-preview-columns sage-preview-grid' : 'sage-preview-columns',
      });
      if (b.type === 'grid') {
        n.style.gridTemplateColumns =
          'repeat(' + Math.max(2, Math.min(4, Number(b.gridCols) || 2)) + ',minmax(0,1fr))';
        n.style.setProperty(
          '--sage-grid-columns',
          String(Math.max(2, Math.min(4, Number(b.gridCols) || 2))),
        );
        n.style.setProperty(
          '--sage-grid-cell-padding',
          Math.max(0, Math.min(40, Number(b.gridCellPadding) || 0)) + 'px',
        );
        n.style.setProperty(
          '--sage-grid-cell-align',
          ['start', 'center', 'end'].includes(b.gridCellAlign) ? b.gridCellAlign : 'start',
        );
      }
      if (b.type === 'columns' && b.contentFlex && !b.equalButtons) {
        n.classList.add('sage-content-flex');
        n.style.setProperty(
          '--sage-content-direction',
          b.contentDirection === 'row' ? 'row' : 'column',
        );
        n.style.setProperty(
          '--sage-content-justify',
          [
            'flex-start',
            'center',
            'flex-end',
            'space-between',
            'space-around',
            'space-evenly',
          ].includes(b.contentJustify)
            ? b.contentJustify
            : 'flex-start',
        );
        n.style.setProperty(
          '--sage-content-align',
          ['stretch', 'flex-start', 'center', 'flex-end'].includes(b.contentAlign)
            ? b.contentAlign
            : 'stretch',
        );
        n.style.setProperty(
          '--sage-content-gap',
          Math.max(0, Math.min(60, Number(b.contentGap ?? 12) || 0)) + 'px',
        );
        n.style.alignItems = 'stretch';
      }
      if (b.type === 'columns') {
        n.classList.add('sage-preview-container');
        if (b.containerLayout === 'flex') {
          n.classList.add('sage-container-flex');
          n.style.justifyContent = [
            'flex-start',
            'center',
            'flex-end',
            'space-between',
            'space-around',
            'space-evenly',
          ].includes(b.containerJustify)
            ? b.containerJustify
            : 'flex-start';
          n.style.alignItems = ['stretch', 'flex-start', 'center', 'flex-end'].includes(
            b.containerAlign,
          )
            ? b.containerAlign
            : 'stretch';
        }
        n.style.setProperty(
          '--sage-container-columns',
          String(Math.max(1, Math.min(6, (b.columns || [[], []]).length))),
        );
        n.style.gridTemplateColumns =
          'repeat(' + Math.max(1, Math.min(6, (b.columns || [[], []]).length)) + ',minmax(0,1fr))';
        if (Array.isArray(b.columnWidths) && b.columnWidths.length === (b.columns || []).length) {
          n.classList.add('sage-custom-widths');
          n.style.gridTemplateColumns = sageColumnWidths(b)
            .map((v) => 'minmax(0,' + v + 'fr)')
            .join(' ');
        }
      }
      n.style.padding = Math.max(0, Math.min(80, Number(b.containerPadding) || 0)) + 'px';
      n.style.borderRadius = Math.max(0, Math.min(48, Number(b.containerRadius) || 0)) + 'px';
      if (/^#[0-9a-f]{6}$/i.test(b.containerBg || '')) n.style.backgroundColor = b.containerBg;
      (b.columns || [[], []]).forEach((col, ci) => {
        let c = make('div', { className: 'sage-preview-column' });
        if (b.type === 'columns' && Array.isArray(b.columnPaddings)) {
          {
            const pad = b.columnPaddings[ci];
            const cap = (x) => Math.max(0, Math.min(80, Number(x) || 0)) + 'px';
            c.style.padding =
              pad && typeof pad === 'object' && !Array.isArray(pad)
                ? [cap(pad.top), cap(pad.right), cap(pad.bottom), cap(pad.left)].join(' ')
                : cap(pad);
          }
        }
        if (
          b.type === 'columns' &&
          Array.isArray(b.columnBackgrounds) &&
          /^#[0-9a-f]{6}$/i.test(b.columnBackgrounds[ci] || '')
        )
          c.style.backgroundColor = b.columnBackgrounds[ci];
        if (b.type === 'columns') {
          const valid = (v) => /^#[0-9a-f]{6}$/i.test(v || '');
          const explicit = (b.columnTextColors || [])[ci];
          const bg = (b.columnBackgrounds || [])[ci];
          if (!valid(explicit) && valid(bg)) {
            const rgb = [1, 3, 5].map((i) => parseInt(bg.slice(i, i + 2), 16));
            const brightness = 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
            c.classList.add('sage-column-has-text-color');
            c.style.setProperty('--sage-col-text-color', brightness < 145 ? '#ffffff' : '#1f2937');
          }
          if (Array.isArray(b.columnTextColors) && valid(b.columnTextColors[ci])) {
            c.classList.add('sage-column-has-text-color');
            c.style.setProperty('--sage-col-text-color', b.columnTextColors[ci]);
          }
          if (Array.isArray(b.columnLinkColors) && valid(b.columnLinkColors[ci])) {
            c.classList.add('sage-column-has-link-color');
            c.style.setProperty('--sage-col-link-color', b.columnLinkColors[ci]);
          }
        }
        if (b.type === 'columns') {
          const bw = Math.max(0, Math.min(12, Number((b.columnBorderWidths || [])[ci]) || 0));
          const radius = Math.max(0, Math.min(60, Number((b.columnBorderRadii || [])[ci]) || 0));
          const borderColor = (b.columnBorderColors || [])[ci] || '#d1d5db';
          if (bw) {
            c.style.border =
              bw + 'px solid ' + (/^#[0-9a-f]{6}$/i.test(borderColor) ? borderColor : '#d1d5db');
          }
          c.style.borderRadius = radius + 'px';
          const shadow = (b.columnShadows || [])[ci] || 'none';
          const shadows = {
            soft: '0 4px 12px rgba(0,0,0,.12)',
            medium: '0 8px 22px rgba(0,0,0,.20)',
            strong: '0 12px 32px rgba(0,0,0,.30)',
          };
          c.style.boxShadow = shadows[shadow] || 'none';
          const hover = (b.columnHoverEffects || [])[ci] || 'none';
          if (['lift', 'shadow', 'scale'].includes(hover))
            c.classList.add('sage-column-hover-' + hover);
          const entrance = (b.columnEntranceEffects || [])[ci] || 'none';
          if (
            [
              'fade',
              'slide',
              'slide-down',
              'slide-left',
              'slide-right',
              'rotate',
              'flip',
              'bounce',
              'pulse',
              'shake',
              'swing',
              'wobble',
              'tada',
              'jello',
              'rubber-band',
              'heartbeat',
              'flash',
              'zoom',
            ].includes(entrance)
          )
            c.dataset.entrancePreview = entrance;
        }
        if (b.type === 'columns' && Array.isArray(b.columnMargins)) {
          const margin = b.columnMargins[ci];
          const cap = (x) => Math.max(0, Math.min(60, Number(x) || 0)) + 'px';
          c.style.margin =
            margin && typeof margin === 'object' && !Array.isArray(margin)
              ? [cap(margin.top), cap(margin.right), cap(margin.bottom), cap(margin.left)].join(' ')
              : cap(margin);
        }
        if (b.type === 'columns' && n.classList.contains('sage-custom-widths'))
          c.style.flex = sageColumnWidths(b)[ci] + ' 1 0%';
        window.SageContainers.apply(c, b, ci, sageResponsiveDevice(b));
        let topIndex = interactive ? items.indexOf(b) : -1;
        n.style.gap = (b.columnGap ?? 20) + 'px';
        if (b.type === 'columns') {
          n.style.setProperty('--sage-columns-gap', (b.columnGap ?? 20) + 'px');
          c.style.setProperty('--sage-column-share', String(sageColumnWidths(b)[ci] / 100));
        }
        n.style.alignItems =
          b.type === 'columns' && (b.equalButtons || b.contentFlex)
            ? 'stretch'
            : b.type === 'columns' && b.containerLayout === 'flex'
              ? (['stretch', 'flex-start', 'center', 'flex-end'].includes(b.containerAlign) ? b.containerAlign : 'stretch')
              : b.verticalAlign || 'start';
        n.style.minHeight = Math.max(0, Math.min(700, Number(b.minHeight) || 0)) + 'px';
        if (b.equalButtons) n.classList.add('sage-equal-buttons');
        if (
          b.type === 'columns' &&
          (b.columns || []).length === 2 &&
          !n.classList.contains('sage-custom-widths')
        ) {
          let ratio = Math.max(20, Math.min(80, Number(b.firstColumnWidth) || 50));
          n.style.setProperty('--sage-col-first-pct', ratio + '%');
          n.style.setProperty('--sage-col-second-pct', 100 - ratio + '%');
          n.style.gridTemplateColumns = ratio + 'fr ' + (100 - ratio) + 'fr';
          n.style.setProperty('--sage-divider-pos', ratio + '%');
          if (device === 'mobile' && b.mobileStack !== false) n.style.gridTemplateColumns = '1fr';
        }
        if (device === 'mobile' && b.mobileStack === false) n.classList.add('sage-keep-mobile');
        if (topIndex >= 0) bindDrop(c, [topIndex, ci, col.length]);
        const cellLabel = (b.type === 'grid' ? 'Célula ' : 'Coluna ') + (ci + 1);
        c.appendChild(make('small', { 'data-sage-i18n-ui': 'cell-label' }, cellLabel));
        if (topIndex >= 0 && (sagePricingSaveAvailable() || structuredTypes.some(structuredSaveAvailable))) {
          const cellPath = [topIndex, ci];
          const target = make('button', { type: 'button', className: 'button button-small', 'data-sage-i18n-ui': 'cell-insert',
            'aria-pressed': String(JSON.stringify(pricingCell) === JSON.stringify(cellPath)) },
          'Inserir Pro em ' + cellLabel);
          target.onclick = event => {
            event.stopPropagation();
            if (!cellPricingReady(cellPath) && !structuredTypes.some(type => structuredReady(type, cellPath))) return alert(structuredPendingMessage);
            pricingCell = cellPath;
            selected = -1;
            selectedExtensionPath = null;
            draw();
            root.querySelector('.sage-palette-search')?.focus();
          };
          c.appendChild(target);
        }
        const hasMedia =
          b.type === 'grid' &&
          col.some(
            (child) =>
              ['image', 'video', 'audio'].includes(child.type) &&
              /^https?:\/\//i.test(child.value || ''),
          );
        const emptyMedia = (child) =>
          hasMedia &&
          ['image', 'video', 'audio'].includes(child.type) &&
          !/^https?:\/\//i.test(child.value || '');
        const emptyCount = col.filter(emptyMedia).length;
        if (emptyCount) {
          const hint = make(
            'small',
            { className: 'sage-grid-empty-media-hint' },
            emptyCount + ' bloco(s) de mídia vazio(s): edite nos controles da célula.',
          );
          c.appendChild(hint);
        }
        col.forEach((child) => {
          let wrap = make('div', {
            className: 'sage-inner-preview' + (emptyMedia(child) ? ' sage-grid-empty-media' : ''),
            draggable: canMoveItem(child) ? 'true' : 'false',
            title: SAGE_FREE_WIDGET_TYPES.has(child.type)
              ? 'Arraste para reordenar ou mover para outra coluna'
              : 'Widget legado Pro protegido',
          });
          wrap.style.order = String(window.SageResponsive.effective(child.sageResponsive, sageResponsiveDevice(child)).order || 0);
          const individualFlex = window.SageResponsive.effective(child.sageResponsive, sageResponsiveDevice(child));
          for (const [key, prop] of Object.entries({flexItemGrow:'flex-grow',flexItemShrink:'flex-shrink',flexItemBasis:'flex-basis',flexItemAlign:'align-self'})) {
            if (individualFlex[key] !== undefined) wrap.style.setProperty(prop, String(individualFlex[key]), 'important');
          }
          const toolbar = make('div', { className: 'sage-column-item-toolbar' });
          toolbar.addEventListener('click', (e) => e.stopPropagation());
          const handle = make(
            'span',
            {
              className: 'sage-column-drag-handle',
              title: 'Segure e arraste para outra coluna',
              'aria-label': 'Arraste este elemento para outra coluna',
            },
            '☰ Arrastar',
          );
          toolbar.appendChild(handle);
          if (topIndex >= 0) {
            const childPosition = col.indexOf(child);
            [
              ['↑ Subir', -1],
              ['↓ Descer', 1],
            ].forEach(([label, direction]) => {
              const control = make(
                'button',
                {
                  type: 'button',
                  className: 'sage-column-order-button',
                  title:
                    direction < 0
                      ? 'Mover para cima na mesma coluna'
                      : 'Mover para baixo na mesma coluna',
                },
                label,
              );
              control.disabled =
                direction < 0 ? childPosition === 0 : childPosition === col.length - 1;
              control.addEventListener('mousedown', (e) => e.stopPropagation());
              control.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                reorderColumnChild(topIndex, ci, col.indexOf(child), direction);
              });
              toolbar.appendChild(control);
            });
          }
          if (topIndex >= 0 && b.columns.length > 1) {
            const transfer = make('select', {
              'aria-label': 'Mover elemento para outra coluna',
              'title': 'Mover elemento para outra coluna',
            });
            transfer.appendChild(make('option', { value: '' }, 'Mover para coluna…'));
            b.columns.forEach((unused, target) => {
              if (target !== ci)
                transfer.appendChild(
                  make('option', { value: String(target) }, 'Coluna ' + (target + 1)),
                );
            });
            transfer.addEventListener('mousedown', (e) => e.stopPropagation());
            transfer.addEventListener('click', (e) => e.stopPropagation());
            transfer.addEventListener('change', (e) => {
              e.stopPropagation();
              const target = Number(transfer.value);
              if (transfer.value !== '') moveColumnChild(topIndex, ci, col.indexOf(child), target);
            });
            toolbar.appendChild(transfer);
          }
          wrap.appendChild(toolbar);
          const childPreview = preview(child);
          if (sageExtension(child) && topIndex >= 0) childPreview.setAttribute('data-sage-extension-path', JSON.stringify([topIndex, ci, col.indexOf(child)]));
          wrap.appendChild(childPreview);
          sageInlineEdit(wrap, child);
          if (topIndex >= 0) {
            if (sageExtension(child)) {
              const choose = () => { pricingCell = [topIndex, ci]; selected = topIndex; selectedExtensionPath = [topIndex, ci, col.indexOf(child)]; draw(); };
              if (structuredTypes.includes(child.type) && pricingOrigins.has(child) && structuredSaveAvailable(child.type)) {
                for (const [action, label] of [['duplicate', 'Duplicar'], ['delete', 'Excluir']]) {
                  const button = make('button', { type: 'button', className: 'button button-small' }, label);
                  button.onclick = event => {
                    event.stopPropagation();
                    structuredAction(child.type, action, [topIndex, ci, col.indexOf(child)]);
                  };
                  toolbar.appendChild(button);
                }
              }
              if (child.type === 'pricing' && pricingOrigins.get(child)?.path && sagePricingSaveAvailable()) {
                for (const action of ['Duplicar', 'Excluir']) {
                  const button = make('button', { type: 'button', className: 'button button-small' }, action);
                  button.onclick = event => {
                    event.stopPropagation();
                    const origin = pricingOrigins.get(child);
                    if (!cellPricingReady([topIndex, ci], true)) return;
                    if ((action === 'Duplicar' || origin.action === 'original') && pricingOperationLimit()) return;
                    if (action === 'Duplicar' && col.length >= 25) return alert(ui("Limite de 25 elementos por célula atingido."));
                    if (action === 'Excluir' && !confirm(ui("Excluir esta Tabela de Preços?"))) return;
                    remember();
                    const index = col.indexOf(child);
                    if (action === 'Duplicar') {
                      col.splice(index + 1, 0, duplicatePricing(child));
                      selected = topIndex;
                      selectedExtensionPath = [topIndex, ci, index + 1];
                    } else {
                      deletePricing(child);
                      col.splice(index, 1);
                      selected = -1;
                      selectedExtensionPath = null;
                    }
                    pricingCell = [topIndex, ci];
                    draw();
                  };
                  toolbar.appendChild(button);
                }
              }
              wrap.setAttribute('tabindex', '0');
              wrap.setAttribute('aria-label', 'Selecionar ' + sageExtension(child).label);
              wrap.addEventListener('click', event => { event.stopPropagation(); choose(); });
              wrap.addEventListener('keydown', event => {
                if (event.target !== wrap || !['Enter', ' '].includes(event.key)) return;
                event.preventDefault();
                event.stopPropagation();
                choose();
                if (structuredTypes.includes(child.type)) focusStructuredSelection();
              });
            }
            wrap.addEventListener('dragstart', (e) => {
              if (!canMoveItem(child)) {
                e.preventDefault();
                return;
              }
              e.stopPropagation();
              dragging = [topIndex, ci, col.indexOf(child)];
              wrap.classList.add('sage-being-dragged');
              e.dataTransfer.effectAllowed = 'move';
              e.dataTransfer.setData('text/plain', 'sage');
            });
            bindDrop(wrap, [topIndex, ci, col.indexOf(child)]);
            wrap.addEventListener('dragend', () => {
              dragging = null;
              clearDropMarks();
            });
          }
          c.appendChild(wrap);
        });
        const emptyHint = c.querySelector('.sage-grid-empty-media-hint');
        if (emptyHint) c.appendChild(emptyHint);
        n.appendChild(c);
      });
      if (b.type === 'columns' && (b.columns || []).length >= 2 && device === 'desktop') {
        // 1.7.53: Independent draggable boundaries, including saved custom proportions.
        const count = b.columns.length;
        const widths = () => sageColumnWidths(b).slice();
        const paintWidths = () => {
          const values = widths();
          n.classList.add('sage-custom-widths');
          n.style.gridTemplateColumns = values.map((v) => 'minmax(0,' + v + 'fr)').join(' ');
          [...n.children]
            .filter((el) => el.classList.contains('sage-preview-column'))
            .forEach((el, i) => {
              el.style.flex = values[i] + ' 1 0%';
              el.style.setProperty('--sage-column-share', String(values[i] / 100));
            });
          return values;
        };
        const cols = () =>
          [...n.children].filter((el) => el.classList.contains('sage-preview-column'));
        for (let boundary = 0; boundary < count - 1; boundary++) {
          const grip = make('div', {
            className: 'sage-column-divider sage-column-divider-pair',
            role: 'separator',
            tabindex: '0',
            'aria-label': 'Redimensionar colunas ' + (boundary + 1) + ' e ' + (boundary + 2),
            title: 'Arraste para ajustar a largura das colunas',
            'aria-valuemin': '10',
            'aria-valuemax': '90',
          });
          const label = make('span', {
            className: 'sage-column-divider-label',
            'aria-hidden': 'true',
          });
          grip.appendChild(label);
          const setPosition = () => {
            const column = cols()[boundary];
            if (!column) return;
            const edge = column.getBoundingClientRect().right;
            grip.style.left =
              edge -
              n.getBoundingClientRect().left +
              Math.max(0, Number(b.columnGap ?? 20)) / 2 +
              'px';
          };
          const display = () => {
            const v = widths();
            grip.setAttribute('aria-valuenow', String(v[boundary]));
            grip.setAttribute('aria-valuetext', v[boundary] + '% / ' + v[boundary + 1] + '%');
            label.textContent = v[boundary] + '% / ' + v[boundary + 1] + '%';
            setPosition();
          };
          let active = false,
            initial = null,
            startX = 0,
            pairPixels = 1;
          const update = (left) => {
            if (!initial) return;
            const pairSum = initial[boundary] + initial[boundary + 1];
            const bounded = Math.max(10, Math.min(pairSum - 10, Math.round(left)));
            const next = initial.slice();
            next[boundary] = bounded;
            next[boundary + 1] = pairSum - bounded;
            b.columnWidths = next;
            if (count === 2) b.firstColumnWidth = bounded;
            paintWidths();
            display();
            sync();
          };
          grip.addEventListener('pointerdown', (e) => {
            if (e.button !== 0) return;
            e.preventDefault();
            e.stopPropagation();
            initial = widths();
            if (initial[boundary] + initial[boundary + 1] < 20) return;
            const pair = cols();
            pairPixels = Math.max(
              1,
              pair[boundary].getBoundingClientRect().width +
                pair[boundary + 1].getBoundingClientRect().width,
            );
            startX = e.clientX;
            active = true;
            remember();
            grip.setPointerCapture(e.pointerId);
            grip.classList.add('sage-resizing');
          });
          grip.addEventListener('pointermove', (e) => {
            if (!active) return;
            e.preventDefault();
            e.stopPropagation();
            const sum = initial[boundary] + initial[boundary + 1];
            update(initial[boundary] + ((e.clientX - startX) * sum) / pairPixels);
          });
          const finish = () => {
            if (!active) return;
            active = false;
            grip.classList.remove('sage-resizing');
            const changed = JSON.stringify(widths()) !== JSON.stringify(initial);
            initial = null;
            if (changed) showDragNotice();
            draw();
          };
          grip.addEventListener('pointerup', finish);
          grip.addEventListener('pointercancel', finish);
          grip.addEventListener('keydown', (e) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
            e.preventDefault();
            e.stopPropagation();
            initial = widths();
            const total = initial[boundary] + initial[boundary + 1];
            if (total < 20) return;
            remember();
            const value =
              e.key === 'Home'
                ? 10
                : e.key === 'End'
                  ? total - 10
                  : initial[boundary] + (e.key === 'ArrowRight' ? 5 : -5);
            update(value);
            initial = null;
            showDragNotice();
            draw();
          });
          n.appendChild(grip);
          display();
        }
      }
    } else {
      n = make('div', { className: 'sage-spacer-preview' }, 'Espaço');
      n.style.height = Math.max(8, Math.min(240, Number(b.height) || 32)) + 'px';
    }
    if (b.type !== 'sidebar_drawer') paint(n, style(b));
    if (b.type === 'button') {
      /* Alinhar o botão em si na prévia, sem expandi-lo a 100% por padrão. */ const bw = Number(
        b.blockWidth,
      );
      n.style.display = 'block';
      n.style.width = bw >= 20 && bw < 100 ? bw + '%' : 'fit-content';
      n.style.marginLeft = b.align === 'center' || b.align === 'right' ? 'auto' : '0';
      n.style.marginRight = b.align === 'center' ? 'auto' : '0';
      if (b.buttonPadX === undefined && b.buttonPadY === undefined) n.style.padding = '10px 20px';
    }
    return n;
  }
  const sageCodePreviews = new WeakMap();
  function sageCodeDocument(html, css) {
    const policy="default-src 'none'; img-src https: http: data:; media-src https: http:; style-src 'unsafe-inline'; font-src https: http: data:; script-src 'none'; object-src 'none'; base-uri 'none'; form-action https: http:";
    return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="Content-Security-Policy" content="'+policy+'"><style>html{overflow-wrap:anywhere}body{margin:8px}img,video,input,textarea,select{max-width:100%;box-sizing:border-box}</style><style>'+css.replace(/<\/style/gi,'<\\/style')+'</style></head><body>'+html+'</body></html>';
  }
  function textField(panel, b, key, title, type = 'text') {
    let label = make('label', {}, title),
      inp = make(
        type === 'textarea' ? 'textarea' : 'input',
        type === 'textarea' ? { rows: '4' } : { type },
      );
    inp.value = b[key] || '';
    if (b.type === 'free_custom_html') inp.addEventListener('focus',()=>remember());
    inp.addEventListener('input', () => {
      b[key] = inp.value;
      sync();
      refreshBlock();
    });
    if (b.type === 'text' && key === 'value') panel.appendChild(sageTextToolbar(inp, b));
    label.appendChild(inp);
    panel.appendChild(label);
    if (b.type === 'button' && key === 'value') {
      const countVisibleCharacters = (value) => {
        const clean = String(value || '').trim();
        if (typeof Intl !== 'undefined' && typeof Intl.Segmenter === 'function') {
          return Array.from(
            new Intl.Segmenter(undefined, { granularity: 'grapheme' }).segment(clean),
          ).length;
        }
        return Array.from(clean).length;
      };
      const liveCount = make('p', { className: 'description', 'aria-live': 'polite' });
      const updateCount = () => {
        const n = countVisibleCharacters(inp.value);
        const wordCount = String(inp.value || '')
          .trim()
          .split(/\s+/u)
          .filter(Boolean).length;
        liveCount.textContent =
          n +
          ' de 60 caracteres recomendados' +
          (n > 60
            ? ' · ' + (n - 60) + ' acima da recomendação. ⚠ Texto longo para telas pequenas.'
            : n === 0
              ? ' · Informe um texto para o botão.'
              : n === 60
                ? ' · Limite recomendado atingido.'
                : ' · Restam ' + (60 - n) + ' caracteres recomendados.') +
          ' · ' +
          wordCount +
          ' ' +
          (wordCount === 1 ? 'palavra' : 'palavras') +
          '.';
        liveCount.style.color = n > 60 || n === 0 ? '#a13b19' : '#16703e';
      };
      const meter = make('div', {
        className: 'sage-button-character-meter',
        role: 'progressbar',
        'aria-label': 'Comprimento recomendado do texto do botão',
        'aria-valuemin': '0',
        'aria-valuemax': '60',
        'aria-valuenow': '0',
      });
      const meterFill = make('div', { className: 'sage-button-character-meter-fill' });
      meter.appendChild(meterFill);
      const updateMeter = () => {
        const n = countVisibleCharacters(inp.value);
        meterFill.style.width = Math.min(100, (n / 60) * 100) + '%';
        meter.classList.toggle('sage-button-character-meter-over', n > 60);
        meter.setAttribute('aria-valuenow', String(Math.min(n, 60)));
        meter.setAttribute('aria-valuetext', n + ' caracteres; recomendação de até 60');
      };
      inp.addEventListener('input', () => {
        updateCount();
        updateMeter();
      });
      updateCount();
      updateMeter();
      panel.appendChild(liveCount);
      panel.appendChild(meter);
    }
    return inp;
  }
  function selectField(panel, b, key, title, opts) {
    let label = make('label', {}, title),
      inp = make('select');
    opts.forEach(([v, t]) => inp.appendChild(make('option', { value: v }, t)));
    inp.value = b[key] || '';
    inp.addEventListener('change', () => {
      if (key === 'containerLayout') remember();
      b[key] = inp.value;
      sync();
      if (key === 'containerLayout') draw(); else refreshBlock();
    });
    label.appendChild(inp);
    panel.appendChild(label);
    return inp;
  }

  const sageFonts = [
    ['', 'Padrão do tema'],
    ['Arial, sans-serif', 'Arial'],
    ['Georgia, serif', 'Georgia'],
    ['Verdana, sans-serif', 'Verdana'],
    ['Tahoma, sans-serif', 'Tahoma'],
    ['Trebuchet MS, sans-serif', 'Trebuchet MS'],
    ['Times New Roman, serif', 'Times New Roman'],
    ['Courier New, monospace', 'Courier New'],
    ['Palatino Linotype, Book Antiqua, Palatino, serif', 'Palatino Linotype'],
  ];
  function typographyControls(panel, item) {
    let headline = make('h4', {}, 'Tipografia avançada');
    panel.appendChild(headline);
    selectField(panel, item, 'fontFamily', 'Fonte', sageFonts);
    for (const [key, title, min, max, step] of [
      ['lineHeight', 'Espaçamento entre linhas (ex.: 1.5)', 1, 3, 0.1],
      ['letterSpacing', 'Espaçamento entre letras (px)', -2, 10, 0.5],
    ]) {
      let label = make('label', {}, title),
        inp = make('input', {
          type: 'number',
          min: String(min),
          max: String(max),
          step: String(step),
          placeholder: 'Padrão',
        });
      inp.value = item[key] ?? '';
      inp.addEventListener('input', () => {
        if (inp.value === '') delete item[key];
        else item[key] = Math.max(min, Math.min(max, Number(inp.value) || 0));
        sync();
        refreshBlock();
      });
      label.appendChild(inp);
      panel.appendChild(label);
    }
    let label = make('label', {}, 'Itálico'),
      check = make('input', { type: 'checkbox' });
    check.checked = !!item.italic;
    check.style.width = 'auto';
    check.addEventListener('change', () => {
      item.italic = check.checked;
      sync();
      refreshBlock();
    });
    label.appendChild(check);
    panel.appendChild(label);
  }
  const templates = {
    course: [
      {
        type: 'heading',
        value: 'Learn English with Sage',
        size: 40,
        color: '#981b1e',
        align: 'center',
        padding: 18,
      },
      {
        type: 'text',
        value: 'Practical English classes for real conversations.',
        size: 20,
        align: 'center',
      },
      {
        type: 'columns',
        value: '',
        mobileStack: true,
        columnGap: 24,
        equalButtons: true,
        verticalAlign: 'stretch',
        columns: [
          [
            { type: 'heading', value: 'English Courses', size: 25 },
            { type: 'text', value: 'Explore lessons and improve your fluency.' },
            { type: 'button', value: 'View courses', url: '' },
          ],
          [
            { type: 'heading', value: 'Online Lessons', size: 25 },
            { type: 'text', value: 'Study from anywhere with personalized guidance.' },
            { type: 'button', value: 'Contact us', url: '' },
          ],
        ],
      },
    ],
    teacher: [
      {
        type: 'heading',
        value: 'Meet Your English Teacher',
        size: 36,
        color: '#981b1e',
        align: 'center',
      },
      {
        type: 'columns',
        value: '',
        columnGap: 24,
        mobileStack: true,
        columns: [
          [{ type: 'image', value: '', alt: 'Add a photo of your teacher' }],
          [
            { type: 'heading', value: 'Learn with confidence', size: 26 },
            {
              type: 'text',
              value: 'Personalized English lessons tailored to your goals, interests and level.',
            },
            { type: 'button', value: 'Get in touch', url: '' },
          ],
        ],
      },
    ],
    testimonial: [
      {
        type: 'heading',
        value: 'What Our Students Say',
        size: 34,
        color: '#981b1e',
        align: 'center',
      },
      {
        type: 'columns',
        value: '',
        columnGap: 24,
        mobileStack: true,
        columns: [
          [
            {
              type: 'text',
              value: '“Add an authentic student testimonial here.”',
              size: 18,
              italic: true,
            },
            { type: 'text', value: '— Student name' },
          ],
          [
            {
              type: 'text',
              value: '“Add a second authentic student testimonial here.”',
              size: 18,
              italic: true,
            },
            { type: 'text', value: '— Student name' },
          ],
        ],
      },
    ],
    contact: [
      {
        type: 'heading',
        value: 'Contact Sage English',
        size: 36,
        color: '#981b1e',
        align: 'center',
      },
      {
        type: 'text',
        value: 'Ready to improve your English? Contact us to learn more about available classes.',
        align: 'center',
      },
      { type: 'button', value: 'Contact us', url: '', align: 'center' },
    ],
    article: [
      { type: 'heading', value: 'Your article headline', size: 36, color: '#981b1e' },
      { type: 'text', value: 'Write a short introduction to your article here.', size: 19 },
      { type: 'image', value: '', alt: 'Featured image' },
      {
        type: 'text',
        value:
          'Write the main article content here. Replace this example text with your own story.',
      },
    ],
  };
  function addTemplate() {
    const catalog = [
      ['course', 'Cursos de inglês', 'Título, descrição e duas colunas com botões alinhados'],
      ['teacher', 'Sobre o professor', 'Apresentação com espaço para fotografia e contato'],
      [
        'testimonial',
        'Depoimentos',
        'Duas citações editáveis de alunos, sem depoimentos inventados',
      ],
      ['contact', 'Contato', 'Chamada de contato com botão personalizável'],
      ['article', 'Artigo', 'Título, introdução, imagem e corpo de texto'],
    ];
    let overlay = make('div', { className: 'sage-modal-overlay' }),
      dialog = make('section', {
        className: 'sage-modal',
        'role': 'dialog',
        'aria-modal': 'true',
        'aria-label': 'Biblioteca de blocos Sage',
      });
    dialog.appendChild(make('h2', {}, 'Biblioteca de blocos Sage'));
    dialog.appendChild(
      make(
        'p',
        {},
        'Escolha um bloco pronto. Ele será adicionado ao final da página e poderá ser editado ou desfeito.',
      ),
    );
    catalog.forEach(([key, name, description]) => {
      let row = make('div', { className: 'sage-template-row' }),
        info = make('div');
      info.appendChild(make('strong', {}, name));
      info.appendChild(make('p', {}, description));
      let insert = make(
        'button',
        { type: 'button', className: 'button button-primary' },
        'Inserir bloco',
      );
      insert.onclick = () => {
        if (items.length + templates[key].length > 150) {
          alert('Limite de elementos atingido.');
          return;
        }
        remember();
        items.push(...clone(templates[key]));
        selected = -1; selectedExtensionPath = null; extensionSession = null;
        sync();
        draw();
        showDragNotice();
        overlay.remove();
      };
      row.append(info, insert);
      dialog.appendChild(row);
    });
    let close = make('button', { type: 'button', className: 'button' }, 'Fechar');
    close.onclick = () => overlay.remove();
    dialog.appendChild(close);
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) overlay.remove();
    });
    overlay.appendChild(dialog);
    document.body.appendChild(overlay);
    close.focus();
  }

  async function templatesRequest(task, extra = {}) {
    if (!window.SageBuilder08) throw Error(ui("Serviço indisponível"));
    let f = new FormData();
    f.append('action', 'sage_builder_templates');
    f.append('nonce', SageBuilder08.nonce);
    f.append('task', task);
    Object.entries(extra).forEach(([k, v]) => f.append(k, v));
    let r = await fetch(SageBuilder08.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: f,
    });
    let data = await r.json();
    if (!r.ok || !data.success)
      throw Error(typeof data.data === 'string' ? data.data : ui("Não foi possível concluir"));
    return data.data;
  }
  async function savePersonalTemplate() {
    if (!items.length) return alert('Adicione elementos antes de salvar um modelo.');
    let name = prompt('Nome do modelo que deseja salvar:');
    if (name === null) return;
    name = name.trim();
    if (!name) return alert('Informe um nome.');
    try {
      await templatesRequest('save', { name, layout: JSON.stringify(items) });
      alert('Modelo salvo na sua conta do WordPress!');
    } catch (e) {
      alert(e.message);
    }
  }
  async function loadPersonalTemplates() {
    try {
      let all = await templatesRequest('list');
      let entries = Object.entries(all);
      let overlay = make('div', { className: 'sage-modal-overlay' }),
        dialog = make('section', {
          className: 'sage-modal',
          'role': 'dialog',
          'aria-modal': 'true',
          'aria-label': 'Meus modelos',
        });
      let heading = make('h2', {}, 'Meus modelos salvos');
      dialog.appendChild(heading);
      let close = make('button', { type: 'button', className: 'button' }, 'Fechar');
      close.onclick = () => overlay.remove();
      if (!entries.length) dialog.appendChild(make('p', {}, ui("Você ainda não salvou modelos.")));
      entries.forEach(([id, t]) => {
        let row = make('div', { className: 'sage-template-row' }),
          info = make('div');
        info.appendChild(make('strong', {}, t.name));
        info.appendChild(make('small', {}, (t.items || []).length + ' elementos'));
        let insert = make(
          'button',
          { type: 'button', className: 'button button-primary' },
          'Inserir',
        );
        insert.onclick = () => {
          if (items.length + (t.items || []).length > 150)
            return alert('Limite de elementos atingido.');
          if (!confirm('Adicionar ' + t.name + ' ao fim desta página?')) return;
          remember();
          items.push(...clone(t.items));
          selected = -1; selectedExtensionPath = null; extensionSession = null;
          overlay.remove();
          draw();
        };
        let remove = make('button', { type: 'button', className: 'button' }, 'Excluir');
        remove.onclick = async () => {
          if (!confirm('Excluir definitivamente o modelo ' + t.name + '?')) return;
          try {
            await templatesRequest('delete', { id });
            row.remove();
          } catch (e) {
            alert(e.message);
          }
        };
        row.append(info, insert, remove);
        dialog.appendChild(row);
      });
      dialog.appendChild(close);
      overlay.appendChild(dialog);
      overlay.addEventListener('click', (e) => {
        if (e.target === overlay) overlay.remove();
      });
      document.body.appendChild(overlay);
      close.focus();
    } catch (e) {
      alert(e.message);
    }
  }

  let canvas;
  function refreshBlock() {
    if (selected < 0) return;
    let node = canvas?.querySelector('[data-index="' + selected + '"] .sage-block-render');
    if (node) node.replaceChildren(preview(items[selected]));
  }
  function duplicateSectionRange() {
    if (!items.length) return alert('Adicione um elemento antes de duplicar um trecho.');
    const startRaw = window.prompt(
      'Duplicar trecho da página\nNúmero do PRIMEIRO elemento (1 a ' +
        items.length +
        ').\nOs números aparecem à esquerda de cada elemento.',
      String(selected >= 0 ? selected + 1 : 1),
    );
    if (startRaw === null) return;
    if (!/^[0-9]+$/.test(startRaw.trim())) return alert(ui("Digite um número inteiro válido."));
    const start = Number(startRaw) - 1;
    if (start < 0 || start >= items.length) return alert(ui("O primeiro elemento não existe."));
    const endRaw = window.prompt(
      'Número do ÚLTIMO elemento do trecho (de ' + (start + 1) + ' até ' + items.length + ').',
      String(start + 1),
    );
    if (endRaw === null) return;
    if (!/^[0-9]+$/.test(endRaw.trim())) return alert(ui("Digite um número inteiro válido."));
    const end = Number(endRaw) - 1;
    if (end < start || end >= items.length)
      return alert(ui("O último elemento deve ser igual ou posterior ao primeiro."));
    const count = end - start + 1;
    if (!mixedSaveEnabled() && items.slice(start, end + 1).some(item => protectsPro(item)))
      return alert(ui("Duplique os widgets Pro pelo cartão para preservar seus dados."));
    if (items.length + count > 150) return alert('O limite de 150 elementos seria ultrapassado.');
    if (
      !window.confirm(
        'Duplicar ' +
          count +
          ' elemento(s), do ' +
          (start + 1) +
          ' ao ' +
          (end + 1) +
          '? A cópia será inserida logo após o trecho original.',
      )
    )
      return;
    remember();
    const copies = clone(items.slice(start, end + 1));
    items.splice(end + 1, 0, ...copies);
    selected = end + 1;
    draw();
    sync();
    showDragNotice();
    let notice = document.getElementById('sage-drag-status');
    if (notice)
      notice.textContent =
        'Trecho duplicado. Confira a cópia e clique em Salvar no Sage Builder para gravar.';
  }
  let lastPersonalPaletteName = '';
  const sageNavigatorExpansion = new WeakMap();
  function draw() {
    paletteInsert=(dest,entry)=>{
      if(entry.type!=='shared_component'||!window.SageComponentStudioConfig?.canManage)return;
      const list=dest.length===1?items:take(dest.slice(0,-2))?.columns?.[dest[dest.length-2]];
      if(!Array.isArray(list)||list.length>=(dest.length===1?150:25))return;
      remember();list.splice(Math.min(dest[dest.length-1],list.length),0,{type:'shared_component',value:''});selected=dest[0];selectedExtensionPath=null;sync();draw();
    };

    extensionSession = null;
    if (selectedExtensionPath && (selectedExtensionPath[0] !== selected || !sageExtension(take(selectedExtensionPath)))) selectedExtensionPath = null;
    const priorSidebar = root.querySelector('.sage-sidebar');
    const priorStage = root.querySelector('.sage-preview-stage');
    const sidebarScroll = priorSidebar ? priorSidebar.scrollTop : 0;
    const stageScroll = priorStage ? priorStage.scrollTop : 0;
    sync();
    root.replaceChildren();
    const bar = make('div', { className: 'sage-toolbar' });
    const addItem = (type, provider = 'pro') => {
      if (structuredTypes.includes(type) && !(type === 'divider' && provider === 'free')) return structuredAction(type, 'insert', pricingCell || []);
      if (type === 'pricing') {
        if (!mixedSaveEnabled() && hasStructuredOperations() && !pendingProAppendQueue()) return alert(structuredPendingMessage);
        const adapter = sageAdapter(type);
        if (!adapter || !sagePricingSaveAvailable() || pricingOperationLimit()) return;
        if (pricingCell) {
          if (!cellPricingReady(pricingCell, true)) return;
          const [container, cell] = pricingCell;
          const children = items[container].columns[cell];
          if (children.length >= 25) return alert(ui("Limite de 25 elementos por célula atingido."));
          remember();
          const item = { type, ...adapter.read({}) };
          pricingOrigins.set(item, { action: 'insert', path: pricingCell.slice() });
          children.push(item);
          selected = container;
          selectedExtensionPath = [container, cell, children.length - 1];
          draw();
          return;
        }
        if (items.length >= 150) return alert('Limite de 150 elementos atingido.');
        remember();
        const item = { type, ...adapter.read({}) };
        pricingOrigins.set(item, { action: 'insert' });
        items.push(item);
        selected = items.length - 1;
        selectedExtensionPath = [selected];
        draw();
        return;
      }
      if (
        ![
          'heading',
          'text',
          'button',
          'image',
          'gallery',
          'divider',
          'spacer',
          'columns',
          'grid',
          'video',
          'audio',
          'iconbox',
          'iconlist',
          'socialicons',
          'starrating',
          'imagecompare',
          'simpletable',
          'blockquote',
          'breadcrumbs',
          'sitelogo',
          'locationmap',
          'businesshours',
          'contactcard',
          'backtotop',
          'sectionanchor',
          'eventcard',
          'printpage',
          'sectionindex',
          'simplefaq',
          'noticebox',
          'teamprofile',
          'simplesteps',
          'filedownload',
          'codesnippet',
    'free_custom_html',
    'free_shortcode',
    'shared_component',
          'sidebar_drawer',
        ].includes(type)
      ) {
        alert(ui("Este elemento está reservado para outra edição do Sage Page Builder."));
        return;
      }
      if(type==='shared_component'&&!window.SageComponentStudioConfig?.canManage)return;
      remember();
      items.push({
        type,
        value:
          type === 'heading'
            ? 'Seu título'
            : type === 'text'
              ? 'Escreva seu texto aqui.'
              : type === 'button'
                ? 'Saiba mais'
                : '',
        ...(type === 'sidebar_drawer'
          ? {
              sidebarTitle: 'Menu lateral',
              sidebarButton: 'Abrir menu',
              sidebarText: '',
              sidebarLinks: 'Início | /',
              sidebarSide: 'left',
              sidebarScope: 'page',
              sidebarWidth: 300,
            }
          : {}),
        ...(type === 'button' ? { url: '' } : {}),
        ...(type === 'gallery' ? { galleryImages: [], galleryColumns: 3 } : {}),
        ...(type === 'divider'
          ? { dividerThickness: 2, dividerWidth: 100, dividerColor: '#ccd8e5' }
          : {}),
        ...(type === 'codesnippet' ? { snippetTitle: 'Exemplo de código', snippetLanguage: 'HTML', snippetContent: '<p>Olá, mundo!</p>' } : {}),
        ...(type === 'filedownload' ? { downloadTitle: 'Material para download', downloadDescription: 'Arquivo disponível para consulta.', downloadLabel: 'Baixar arquivo', downloadUrl: '' } : {}),
        ...(type === 'simplesteps' ? { stepsTitle: 'Como funciona', stepsItems: 'Primeiro passo | Descreva esta etapa.\nSegundo passo | Explique a próxima etapa.\nTerceiro passo | Finalize o processo.' } : {}),
        ...(type === 'teamprofile' ? { teamName: 'Nome da pessoa', teamRole: 'Cargo ou especialidade', teamBio: 'Breve apresentação profissional.', teamPhoto: '', teamLink: '' } : {}),
        ...(type === 'noticebox' ? { noticeTitle: 'Informação importante', noticeMessage: 'Escreva seu aviso aqui.', noticeKind: 'info' } : {}),
        ...(type === 'simplefaq' ? { faqTitle: 'Perguntas frequentes', faqEntries: 'Como funciona? | Adicione aqui sua resposta.\nComo entrar em contato? | Use a página de contato.' } : {}),
        ...(type === 'sectionindex' ? { indexTitle: 'Nesta página', indexLinks: 'Introdução | #introducao\nContato | #contato' } : {}),
        ...(type === 'printpage' ? { printLabel: 'Imprimir página', printAlign: 'center' } : {}),
        ...(type === 'eventcard' ? { eventTitle: 'Novo evento', eventDate: '', eventPlace: '', eventDetails: '' } : {}),
        ...(type === 'sectionanchor' ? { anchorId: 'minha-secao' } : {}),
        ...(type === 'backtotop' ? { topLabel: 'Voltar ao topo', topAlign: 'right', topVariant: 'solid' } : {}),
        ...(type === 'contactcard' ? { contactName: 'Entre em contato', contactPhone: '', contactEmail: '', contactAddress: '' } : {}),
        ...(type === 'businesshours' ? { hoursTitle: 'Horário de funcionamento', hoursRows: 'Segunda a sexta | 09:00–18:00\nSábado | 09:00–13:00\nDomingo | Fechado', hoursNote: '' } : {}),
        ...(type === 'locationmap' ? { mapAddress: '', mapHeight: 360, mapTitle: 'Mapa de localização' } : {}),
        ...(type === 'sitelogo' ? { logoWidth: 180, logoAlign: 'left', logoLinkHome: true } : {}),
        ...(type === 'breadcrumbs' ? {
          crumbShowHome: true, crumbShowCurrent: true, crumbHomeLabel: '', crumbSeparator: 'chevron'
        } : {}),
        ...(type === 'blockquote' ? {
          quoteText: 'Uma boa ideia merece ser compartilhada.', quoteAuthor: 'Nome do autor',
          quoteSource: '', quoteStyle: 'border', quoteAlign: 'left', quoteColor: '#2563eb'
        } : {}),
        ...(type === 'simpletable' ? {
          tableData: 'Produto\tDescrição\tPreço\nItem A\tExemplo\tR$ 100\nItem B\tExemplo\tR$ 200',
          tableHeader: true, tableCaption: '', tableStriped: true
        } : {}),
        ...(type === 'imagecompare' ? {
          compareBefore: '', compareAfter: '', compareBeforeAlt: '', compareAfterAlt: '',
          compareBeforeLabel: 'Antes', compareAfterLabel: 'Depois',
          comparePosition: 50, compareOrientation: 'horizontal'
        } : {}),
        ...(type === 'starrating'
          ? { ratingScore: 4.5, ratingScale: 5, ratingLabel: 'Avaliação editorial', ratingShowValue: true, ratingColor: '#e5ab22', ratingSize: 28 }
          : {}),
        ...(type === 'socialicons'
          ? {
              socialHeading: 'Follow us',
              socialColor: '#2563eb',
              social_instagram: '',
              social_facebook: '',
              social_youtube: '',
              social_linkedin: '',
              social_whatsapp: '',
            }
          : {}),
        ...(type === 'iconlist'
          ? {
              iconListItems: 'Aulas práticas\nMaterial exclusivo\nSuporte ao aluno',
              iconListSymbol: 'check',
              iconListColor: '#16a34a',
            }
          : {}),
        ...(type === 'iconbox'
          ? {
              iconBoxIcon: 'star',
              iconBoxTitle: 'Seu título',
              iconBoxText: 'Sua descrição aqui.',
              iconBoxColor: '#2563eb',
            }
          : {}),
        ...(type === 'spacer' ? { height: 32 } : {}),
        ...(type === 'columns' ? { columns: [[], []] } : {}),
        ...(type === 'grid'
          ? {
              columns: [[], [], [], []],
              gridCols: 2,
              gridRows: 2,
              columnGap: 16,
              mobileStack: true,
            }
          : {}),
      });
      selected = items.length - 1;
      draw();
    };
    let copyRange = make(
      'button',
      { type: 'button', className: 'button button-secondary' },
      '⧉ Duplicar trecho',
    );
    copyRange.title =
      'Copiar vários elementos consecutivos, com conteúdos e estilos, logo abaixo dos originais';
    copyRange.onclick = duplicateSectionRange;
    bar.appendChild(copyRange);
    let saveTemplateButton = make(
      'button',
      { type: 'button', className: 'button button-secondary' },
      '♡ Salvar modelo',
    );
    saveTemplateButton.onclick = savePersonalTemplate;
    bar.appendChild(saveTemplateButton);
    let personalButton = make(
      'button',
      { type: 'button', className: 'button button-secondary' },
      '▤ Meus modelos',
    );
    personalButton.onclick = loadPersonalTemplates;
    bar.appendChild(personalButton);
    let templateButton = make(
      'button',
      { type: 'button', className: 'button button-secondary' },
      '▦ Biblioteca de blocos',
    );
    templateButton.onclick = addTemplate;
    bar.appendChild(templateButton);
    let undo = make('button', { type: 'button', className: 'button' }, '↶ Desfazer');
    undo.setAttribute('data-sage-history', 'undo');
    undo.disabled = !history.length;
    undo.onclick = () => applyHistory(history, future, 'undo');
    bar.appendChild(undo);
    let redo = make('button', { type: 'button', className: 'button' }, '↷ Refazer');
    redo.setAttribute('data-sage-history', 'redo');
    redo.disabled = !future.length;
    redo.onclick = () => applyHistory(future, history, 'redo');
    bar.appendChild(redo);
    let devices = make('div', {
      className: 'sage-devices',
      role: 'group',
      'aria-label': ui("Prévia responsiva"),
    });
    [
      ['desktop', 'Computador', '▣'],
      ['tablet', 'Tablet', '▤'],
      ['mobile', 'Celular', '▯'],
    ].forEach(([v, t, ico]) => {
      const b = make(
        'button',
        {
          type: 'button',
          className: 'button sage-device-toggle' + (device === v ? ' button-primary' : ''),
          'aria-pressed': device === v ? 'true' : 'false',
          'data-device': v,
        },
        ico + ' ' + t,
      );
      b.onclick = () => {
        if (device === v) return;
        device = v;
        draw();
      };
      devices.appendChild(b);
    });
    bar.appendChild(devices);
    const liveToggle=make('button',{type:'button',className:'button sage-live-preview-toggle','aria-pressed':String(sagePublicLive)},sagePublicLive?'Voltar ao canvas':'Prévia pública ao vivo');
    liveToggle.onclick=()=>{sagePublicLive=!sagePublicLive;if(!sagePublicLive){clearTimeout(sageLiveTimer);sageLiveAbort?.abort();}draw();};
    bar.appendChild(liveToggle);
    const previewWidthLabel=make('label', {}, 'Largura da prévia (px) ');
    const previewWidth=make('input',{type:'number',min:'320',max:'2560','aria-label':'Largura da prévia (px)'});
    previewWidth.value=String(sagePreviewWidths[device]);
    previewWidth.onchange=()=>{const value=Number(previewWidth.value);if(Number.isInteger(value)&&value>=320&&value<=2560){sagePreviewWidths[device]=value;draw();}};
    previewWidthLabel.appendChild(previewWidth);bar.appendChild(previewWidthLabel);
    // Quick visual review: no post update and no modification to stored layout.
    const quickPreviewButton = make(
      'button',
      {
        type: 'button',
        className: 'button sage-quick-preview-trigger',
        'aria-label': ui("Prévia rápida sem salvar"),
        title: 'Visualizar o layout atual sem salvar',
      },
      ui("◉ Prévia rápida (sem salvar)"),
    );
    quickPreviewButton.onclick = () => {
      const opener = document.activeElement instanceof HTMLElement ? document.activeElement : quickPreviewButton;
      const overlay = make('div', {
        className: 'sage-quick-preview-overlay',
        role: 'dialog',
        'aria-modal': 'true',
        'aria-label': ui("Prévia rápida sem salvar"),
        tabindex: '-1',
      });
      const shell = make('div', { className: 'sage-quick-preview-shell' });
      const head = make('div', { className: 'sage-quick-preview-head' });
      const hint = make(
        'span',
        {},
        ui("PRÉVIA RÁPIDA DO SAGE — NÃO É A PÁGINA PUBLICADA · alterações não salvas incluídas"),
      );
      const close = make(
        'button',
        { type: 'button', className: 'button button-primary', 'aria-label': ui("Fechar prévia") },
        '✕ Fechar',
      );
      const background = new Map();
      const isolate = (element) => {
        if (!(element instanceof HTMLElement) || element === overlay || background.has(element)) return;
        background.set(element, element.getAttribute('inert'));
        element.inert = true;
      };
      const backgroundObserver = new MutationObserver((records) => {
        records.forEach((record) => record.addedNodes.forEach((element) => {
          if (element.parentElement === document.body) isolate(element);
        }));
      });
      const focusable = () => Array.from(overlay.querySelectorAll(
        'a[href], area[href], button, input:not([type="hidden"]), select, textarea, iframe, [contenteditable="true"], [tabindex]',
      )).filter((element) => element.tabIndex >= 0 && !element.matches(':disabled')
        && !element.closest('[inert]') && element.getClientRects().length
        && getComputedStyle(element).visibility !== 'hidden');
      const focusInside = () => (focusable()[0] || overlay).focus();
      const onFocus = (e) => {
        if (!overlay.contains(e.target)) {
          e.stopPropagation();
          focusInside();
        }
      };
      let closed = false;
      const closePreview = () => {
        if (closed) return;
        closed = true;
        backgroundObserver.disconnect();
        document.removeEventListener('keydown', onKey, true);
        document.removeEventListener('focusin', onFocus, true);
        overlay.remove();
        background.forEach((value, element) => {
          if (value === null) element.removeAttribute('inert');
          else element.setAttribute('inert', value);
        });
        if (opener.isConnected) opener.focus();
        else if (quickPreviewButton.isConnected) quickPreviewButton.focus();
      };
      const onKey = (e) => {
        if (e.target.closest?.('dialog[data-sage-gallery-dialog][open]')) return;
        if (e.key === 'Escape') {
          if (window.SageMenuView?.escape(e.target)) { e.preventDefault(); e.stopPropagation(); return; }
          e.preventDefault();
          e.stopPropagation();
          closePreview();
        } else if (e.key === 'Tab') {
          const targets = focusable();
          const first = targets[0];
          const last = targets[targets.length - 1];
          if (!first || !overlay.contains(document.activeElement)
            || (e.shiftKey ? document.activeElement === first : document.activeElement === last)
            || document.activeElement === overlay) {
            e.preventDefault();
            (e.shiftKey ? last || overlay : first || overlay).focus();
          }
        }
      };
      close.onclick = closePreview;
      overlay.addEventListener('click', (e) => {
        if (e.target === overlay) closePreview();
      });
      head.append(hint, close);
      const stage = make('div', {
        className: 'sage-quick-preview-stage',
        role: 'region',
        'aria-label': ui("Conteúdo da prévia"),
        tabindex: '0',
        'data-sage-device': device,
      });
      const page = make('div', { className: 'sage-quick-preview-page' });
      const notice = make(
        'p',
        { className: 'sage-quick-preview-safety-note', role: 'note' },
        ui("Visualização interna do Sage. Nenhum bloco será salvo ou publicado nesta janela."),
      );
      page.appendChild(notice);
      // Reuse the already rendered block previews, without controls or drag markers.
      // Clones do not carry editor event handlers and cannot change layout data.
      items.forEach((item) => {
        const row = make('div', { className: 'sage-quick-preview-item' });
        row.appendChild(preview(item, false));
        page.appendChild(row);
      });
      stage.appendChild(page);
      shell.append(head, stage);
      overlay.appendChild(shell);
      document.body.appendChild(overlay);
      Array.from(document.body.children).forEach(isolate);
      backgroundObserver.observe(document.body, { childList: true });
      document.addEventListener('keydown', onKey, true);
      document.addEventListener('focusin', onFocus, true);
      close.focus();
    };
    bar.appendChild(quickPreviewButton);
    root.appendChild(bar);
    let body = make('div', { className: 'sage-editor-body' });
    let palette = make('aside', {
      className: 'sage-element-palette',
      'aria-label': 'Biblioteca de elementos',
    });
    let heading = make('div', { className: 'sage-palette-header' });
    heading.appendChild(make('strong', {}, 'SAGE  •  Elementos'));
    heading.appendChild(make('p', {}, 'Escolha um bloco para inserir na página.'));
    if (pricingCell) {
      const [container, cell] = pricingCell;
      heading.appendChild(make('p', {}, 'Destino Pro: bloco ' + (container + 1) + ', célula ' + (cell + 1)));
      const clearTarget = make('button', { type: 'button', className: 'button button-small' }, ui("Inserir Pro no nível principal"));
      clearTarget.onclick = () => { pricingCell = null; draw(); };
      heading.appendChild(clearTarget);
    }
    palette.appendChild(heading);
    let search = make('input', {
      type: 'search',
      className: 'sage-palette-search',
      placeholder: 'Pesquisar elemento…',
      'aria-label': 'Pesquisar elemento',
    });
    let searchWrap = make('div', { className: 'sage-palette-search-wrap' });
    let searchClear = make(
      'button',
      {
        type: 'button',
        className: 'sage-palette-clear',
        'aria-label': 'Clear search / Limpar pesquisa',
        title: 'Clear / Limpar',
      },
      '×',
    );
    searchClear.hidden = true;
    searchClear.onclick = () => {
      search.value = '';
      search.oninput();
      search.focus();
    };
    searchWrap.appendChild(search);
    searchWrap.appendChild(searchClear);
    palette.appendChild(searchWrap);
    let categories = [
      ['Estrutura', ['columns', 'grid', 'spacer', 'divider', 'sidebar_drawer']],
      ['Conteúdo', ['heading', 'text', 'button', 'image', 'iconbox', 'iconlist', 'socialicons', 'starrating', 'imagecompare', 'simpletable', 'blockquote', 'breadcrumbs', 'sitelogo', 'businesshours', 'contactcard', 'backtotop', 'sectionanchor', 'eventcard', 'printpage', 'sectionindex', 'simplefaq', 'noticebox', 'teamprofile', 'simplesteps', 'filedownload', 'codesnippet', 'free_custom_html', 'free_shortcode']],
      ['Mídia', ['gallery', 'video', 'audio', 'locationmap']],
    ];
    if(window.SageComponentStudioConfig?.canManage)categories.push(['Componentes sincronizados',['shared_component']]);
    const proWidgets = [];
    const catalogAvailable = type => {
      const entry = window.SageBuilderResourceManifest?.[type];
      const flag = window.SageBuilder08?.[structuredKey(type) + 'Save'];
      return entry && (flag === true || flag === '1')
        && /^[a-f0-9]{64}$/.test(field.closest('form')?.querySelector('[name="sage_layout_base"]')?.value || '')
        && /^(?:0|[a-f0-9]{32})$/.test(field.closest('form')?.querySelector('[name="sage_layout_revision"]')?.value || '');
    };
    if (sagePricingSaveAvailable() || catalogAvailable('pricing')) proWidgets.push('pricing');
    proWidgets.push(...structuredTypes.filter(type => structuredSaveAvailable(type) || catalogAvailable(type)));
    if (proWidgets.length) categories.push(['Pro', proWidgets]);
    let paletteGroups = make('div', { className: 'sage-palette-groups' });
    palette.appendChild(
      make(
        'p',
        { className: 'description sage-editor-version' },
        'Sage Free Beta ' +
          String(
            (typeof SageBuilder08 !== 'undefined' && SageBuilder08.version) || '0.1.5-alpha',
          ).replace(/-alpha$/, '') +
          ' · 37 widgets Free (incluindo Sidebar) · recursos avançados no Pro',
      ),
    );
    let iconMap = {
      sidebar_drawer: '☰',
      grid: '▦',
      columns: '▥',
      spacer: '↕',
      divider: '─',
      iconbox: '★',
      iconlist: '☑',
      socialicons: '◎',
      starrating: '★',
      imagecompare: '◐',
      simpletable: '▦',
      blockquote: '❝',
      breadcrumbs: '›',
      sitelogo: '▧',
      locationmap: '⌖',
      businesshours: '◷',
      contactcard: '☎',
      backtotop: '↑',
      sectionanchor: '⚓',
      eventcard: '▣',
      printpage: '🖨',
      sectionindex: '☷',
      simplefaq: '?',
      noticebox: '!',
      teamprofile: '👤',
      simplesteps: '1.',
      filedownload: '↓',
      codesnippet: '</>',
      heading: 'H',
      text: '≡',
      button: '▣',
      image: '▧',
      gallery: '▦',
      video: '▶',
      audio: '♫',
    };
    categories.forEach(([category, types]) => {
      let group = make('section', { className: 'sage-palette-group' });
      group.appendChild(make('h4', {}, category));
      let tiles = make('div', { className: 'sage-palette-grid' });
      types.forEach((type) => {
        if (!labels[type]) return;
        const provider = category === 'Pro' ? 'pro' : 'free';
        const paletteLabel = type === 'divider' && provider === 'free' ? 'Divisor' : labels[type];
        let btn = make('button', {
          type: 'button',
          className: 'sage-palette-tile',
          'data-sage-type': type,
          'data-sage-provider': provider,
          'data-search': (paletteLabel + ' ' + category).toLowerCase(),
        });
        if(type==='shared_component'){
          btn.draggable=true;btn.ondragstart=e=>{if(!window.SageComponentStudioConfig?.canManage){e.preventDefault();return;}dragging=null;paletteDragging={type,provider};e.dataTransfer.effectAllowed='copy';e.dataTransfer.setData('text/plain','sage-component-widget');};
          btn.ondragend=()=>{paletteDragging=null;clearDropMarks();};
        }
        btn.appendChild(
          make(
            'span',
            { className: 'sage-palette-icon', 'aria-hidden': 'true' },
            iconMap[type] || '+',
          ),
        );
        btn.appendChild(make('span', {}, paletteLabel));
        btn.onclick = async () => {
          if (btn.disabled) return;
          btn.disabled = true; btn.setAttribute('aria-busy','true');
          try {
            if (provider === 'pro') await window.SageBuilderResources?.ensure(type);
            addItem(type, provider);
          } catch(error) { alert(error.message); }
          finally { btn.disabled=false; btn.removeAttribute('aria-busy'); }
        };
        tiles.appendChild(btn);
      });
      group.appendChild(tiles);
      paletteGroups.appendChild(group);
    });
    // Search indexes both English and Portuguese labels without changing the stored blocks.
    const sageNormalizeSearch = (value) =>
      String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
    const sageSearchAliases = {
      heading: 'titulo',
      title: 'titulo',
      text: 'texto',
      button: 'botao',
      image: 'imagem',
      photo: 'imagem',
      gallery: 'galeria',
      photos: 'galeria',
      divider: 'divisor',
      iconbox: 'caixa icone icon box',
      iconlist: 'lista icones vantagens',
      socialicons: 'redes sociais',
      starrating: 'avaliacao estrelas rating review stars',
      imagecompare: 'comparacao antes depois imagens before after',
      simpletable: 'tabela simples rows columns table grid dados',
      blockquote: 'citacao frase autor fonte quote blockquote',
      breadcrumbs: 'breadcrumbs trilha navegacao caminho paginas hierarchy',
      sitelogo: 'logo logotipo marca identidade site branding',
      locationmap: 'mapa localizacao endereco map location google maps',
      businesshours: 'horario funcionamento atendimento abertura fechamento schedule business hours',
      contactcard: 'contato telefone email endereco cartao contact card',
      backtotop: 'voltar ao topo voltar para cima scroll up top botao navegacao',
      sectionanchor: 'ancora anchor marcador secao navegação link interno',
      eventcard: 'evento data local programacao agenda event card',
      printpage: 'imprimir impressora pagina print imprimir pagina',
      sectionindex: 'indice navegacao sumario ancora secao links internos',
      simplefaq: 'perguntas frequentes faq respostas duvidas',
      noticebox: 'aviso informativo alerta mensagem importante notificacao',
      teamprofile: 'perfil equipe pessoa profissional cargo foto biografia',
      simplesteps: 'passo a passo etapas processo instrucoes como funciona',
      filedownload: 'arquivo download pdf documento baixar material',
      codesnippet: 'código exemplo snippet html css javascript preformatado',
      video: 'video',
      audio: 'audio',
      columns: 'colunas',
      grid: 'grade',
      column: 'colunas',
      spacer: 'espaco',
      space: 'espaco',
      structure: 'estrutura',
      content: 'conteudo',
      media: 'midia',
    };
    // A polite empty state helps users understand when a term matches no widgets.
    const sageNoResults = make(
      'p',
      { className: 'sage-palette-no-results', role: 'status', 'aria-live': 'polite' },
      'Nenhum elemento encontrado.',
    );
    sageNoResults.hidden = true;
    search.onkeydown = (event) => {
      if (event.key === 'Escape' && search.value) {
        search.value = '';
        search.oninput();
        event.preventDefault();
      }
    };
    search.oninput = () => {
      const q = sageNormalizeSearch(search.value);
      let totalVisible = 0;
      paletteGroups.querySelectorAll('.sage-palette-group').forEach((group) => {
        let visible = 0;
        group.querySelectorAll('.sage-palette-tile').forEach((tile) => {
          // Match direct labels and category names, or a translated alias attached to this tile.
          const original = sageNormalizeSearch(tile.dataset.search || '');
          const translated = Object.entries(sageSearchAliases).some(
            ([en, pt]) =>
              (original.includes(pt) || original.includes(en)) &&
              (en.includes(q) || pt.includes(q)),
          );
          const show =
            !q ||
            original.includes(q) ||
            sageNormalizeSearch(tile.textContent).includes(q) ||
            translated;
          tile.hidden = !show;
          if (show) {
            visible++;
            totalVisible++;
          }
        });
        group.hidden = !visible;
      });
      sageNoResults.hidden = !q || totalVisible > 0;
      // Diagnostic only: does not modify the layout, registry, or save behavior.
      let syncDiagnostic = palette.querySelector('.sage-sync-diagnostic');
      if (q.includes('sincron') && totalVisible === 0) {
        if (!syncDiagnostic) {
          syncDiagnostic = make('p', { className: 'sage-sync-diagnostic', role: 'status' }, '');
          syncDiagnostic.style.cssText = 'font-size:12px;line-height:1.6;padding:10px;border:1px solid #ccd4dd;border-radius:7px;overflow-wrap:anywhere;';
          sageNoResults.insertAdjacentElement('afterend', syncDiagnostic);
        }
        const registry = window.SageBuilderExtensions;
        const registered = !!registry?.get?.('sage-pro/syncstatus');
        const editorReady = !!registry?.getEditor?.('sage-pro/syncstatus');
        const saveFlag = window.SageBuilder08?.syncstatusSave;
        const baseline = field.closest('form')?.querySelector('[name="sage_layout_base"]')?.value || '';
        const revision = field.closest('form')?.querySelector('[name="sage_layout_revision"]')?.value || '';
        syncDiagnostic.textContent = 'Diagnóstico Sincronização — Registro JS: ' + (registered?'SIM':'NÃO') + ' | Editor JS: ' + (editorReady?'SIM':'NÃO') + ' | Salvamento PHP: ' + ((saveFlag === true || saveFlag === '1')?'SIM':'NÃO') + ' | Layout válido: ' + (/^[a-f0-9]{64}$/.test(baseline)?'SIM':'NÃO') + ' | Revisão válida: ' + (/^(?:0|[a-f0-9]{32})$/.test(revision)?'SIM':'NÃO') + ' | Catálogo fechado: ' + (registry?.isSealed?.()?'SIM':'NÃO');
        syncDiagnostic.hidden = false;
      } else if (syncDiagnostic) syncDiagnostic.hidden = true;
      searchClear.hidden = !search.value;
    };
    palette.appendChild(paletteGroups);
    palette.appendChild(sageNoResults);
    canvas = make('div', { className: 'sage-canvas sage-device-' + device });
    canvas.style.width=sagePreviewWidths[device]+'px';canvas.style.maxWidth='none';
    canvas.appendChild(make('h3', {style:'order:-1001'}, 'Prévia da página'));
    items.forEach((item, i) => {
      let row = make('div', {
        className: 'sage-block' + (selected === i ? ' selected' : ''),
        draggable: 'true',
        'data-index': i,
      });
      let top = make(
        'div',
        { className: 'sage-block-label' },
        '☰ ' + (i + 1) + ' · ' + (sageExtension(item) ? sageExtension(item).label : 'Arrastar · ' + widgetLabel(item)),
      );
      let duplicate = make(
        'button',
        { type: 'button', className: 'button button-small' },
        'Duplicar',
      );
      const pricingActions = item.type === 'pricing' && pricingOrigins.has(item) && sagePricingSaveAvailable();
      const structuredActions = structuredTypes.includes(item.type) && pricingOrigins.has(item) && structuredSaveAvailable(item.type);
      const cardActions = item.type==='shared_component'&&!window.SageComponentStudioConfig?.canManage?false:(SAGE_FREE_WIDGET_TYPES.has(item.type) && (mixedSaveEnabled() || !protectsPro(item))) || pricingActions || structuredActions;
      duplicate.disabled = !cardActions;
      duplicate.title = duplicate.disabled
        ? ui("Widget legado disponível somente para visualização na edição Free")
        : '';
      duplicate.onclick = (e) => {
        e.stopPropagation();
        if (structuredActions) return structuredAction(item.type, 'duplicate', [i]);
        if (!mixedSaveEnabled() && pricingActions && hasStructuredOperations()) return alert(structuredPendingMessage);
        if (!cardActions || (pricingActions && pricingOperationLimit())) return;
        if (items.length >= 150) return alert('Limite de 150 elementos atingido.');
        remember();
        items.splice(i + 1, 0, pricingActions ? duplicatePricing(item) : clone(item));
        selected = i + 1;
        selectedExtensionPath = pricingActions ? [selected] : null;
        draw();
        sync();
        showDragNotice();
      };
      for (const [direction, title] of [[-1, 'Subir'], [1, 'Descer']]) {
        const order = make('button', { type: 'button', className: 'button button-small sage-root-order',
          'data-sage-order': String(direction), 'aria-label': title + ' ' + widgetLabel(item) + ', bloco ' + (i + 1) }, title);
        order.disabled = !canMoveItem(item) || i + direction < 0 || i + direction >= items.length;
        order.onclick = event => {
          event.stopPropagation();
          if (order.disabled) return;
          remember();
          items.splice(i, 1); items.splice(i + direction, 0, item);
          pricingCell = null; selected = i + direction;
          selectedExtensionPath = sageExtension(item) ? [selected] : null;
          draw(); sync(); showDragNotice();
          root.querySelector('.sage-block[data-index="' + selected + '"]')?.focus({ preventScroll: true });
        };
        top.appendChild(order);
      }
      top.appendChild(duplicate);
      let del = make('button', { type: 'button', className: 'button-link-delete' }, 'Excluir');
      del.disabled = !cardActions;
      del.title = del.disabled
        ? ui("Widget legado protegido contra exclusão acidental no editor Free")
        : '';
      del.onclick = (e) => {
        e.stopPropagation();
        if (structuredActions) return structuredAction(item.type, 'delete', [i]);
        if (!mixedSaveEnabled() && pricingActions && hasStructuredOperations()) return alert(structuredPendingMessage);
        if (!cardActions || (pricingOrigins.get(item)?.action === 'original' && pricingOperationLimit())) return;
        if (!confirm('Excluir este elemento?')) return;
        remember();
        if (pricingActions) deletePricing(item);
        items.splice(i, 1);
        selected = -1; selectedExtensionPath = null; extensionSession = null;
        draw();
      };
      top.appendChild(del);
      row.style.order = String(window.SageResponsive.effective(item.sageResponsive, sageResponsiveDevice(item)).order || 0);
      row.appendChild(top);
      let render = make('div', { className: 'sage-block-render' });
      if (sageExtension(item)) render.setAttribute('data-sage-extension-path', JSON.stringify([i]));
      render.appendChild(preview(item));
      sageInlineEdit(render, item);
      row.appendChild(render);
      row.onclick = () => {
        pricingCell = null;
        selectedExtensionPath = sageExtension(item) ? [i] : null;
        selected = SAGE_FREE_WIDGET_TYPES.has(item.type) || selectedExtensionPath ? i : -1;
        draw();
      };
      row.setAttribute('tabindex', '0');
      row.setAttribute('aria-label', 'Selecionar ' + widgetLabel(item) + ', bloco ' + (i + 1));
      row.addEventListener('keydown', event => {
        if (event.target !== row || !['Enter', ' '].includes(event.key)) return;
        event.preventDefault();
        row.onclick();
        if (sageExtension(item)) {
          if (structuredTypes.includes(item.type)) focusStructuredSelection();
          else root.querySelector('.sage-properties input:enabled, .sage-properties textarea:enabled, .sage-properties select:enabled')?.focus();
        } else {
          const control = root.querySelector('.sage-properties input:enabled, .sage-properties textarea:enabled, .sage-properties select:enabled');
          (control || root.querySelector('.sage-block[data-index="' + i + '"]'))?.focus({ preventScroll: true });
        }
      });
      row.ondragstart = (e) => {
        if (!canMoveItem(item)) {
          e.preventDefault();
          return;
        }
        e.stopPropagation();
        dragging = [i];
        row.classList.add('sage-being-dragged');
        e.dataTransfer.setData('text/plain', 'sage');
        e.dataTransfer.effectAllowed = 'move';
      };
      bindDrop(row, [i]);
      row.addEventListener('dragend', () => {
        dragging = null;
        clearDropMarks();
      });
      canvas.appendChild(row);
    });
    let bottom = make(
      'div',
      { className: 'sage-drop-bottom' },
      'Solte aqui para colocar no fim da página',
    );
    bindDrop(bottom, [items.length]);
    canvas.appendChild(bottom);
    let panel = make('div', { className: 'sage-properties' });
    panel.appendChild(
      make(
        'p',
        { className: 'description sage-editor-version' },
        'Sage Page Builder · editor ' +
          (typeof SageBuilder08 !== 'undefined' && SageBuilder08.version
            ? SageBuilder08.version
            : ui("versão atual")),
      ),
    );
    // Sage 1.6.7: editor properties and widget library share the same left sidebar.
    let editorBack = make(
      'button',
      { type: 'button', className: 'sage-back-to-elements' },
      '← Voltar aos elementos',
    );
    editorBack.addEventListener('click', () => {
      selected = -1; selectedExtensionPath = null; extensionSession = null;
      draw();
    });
    panel.appendChild(editorBack);
    panel.appendChild(make('h3', {}, 'Editar elemento'));
    const extensionSelection = selectedExtensionPath ? take(selectedExtensionPath) : null;
    const selectedExtension = sageExtension(extensionSelection);
    if (selectedExtension) {
      panel.appendChild(make('p', { className: 'sage-selected-name' }, selectedExtension.label));
      const type = extensionSelection.type;
      const isStructured = structuredTypes.includes(type);
      const canSave = isStructured ? structuredSaveAvailable(type) : sagePricingSaveAvailable();
      panel.appendChild(make('p', { className: 'description' }, canSave ? ui("Alterações locais. Clique em Salvar para gravar e confirmar no WordPress.") : ui("Prévia local: salvamento Pro indisponível.")));
      try { panel.appendChild(selectedExtension.renderControls(clone(extensionSelection), isStructured ? structuredCommands(type, selectedExtensionPath.slice()) : sageExtensionCommands(selectedExtensionPath.slice()))); }
      catch (error) { panel.appendChild(make('p', { role: 'alert' }, ui("Controles Pro indisponíveis. Os dados foram preservados."))); }
    } else {
    if (selected >= 0 && items[selected])
      panel.appendChild(
        make(
          'p',
          { className: 'sage-selected-name' },
          (selectedExtensionPath || [selected]).map(n => n + 1).join('.') + ' · ' + widgetLabel(extensionSelection || items[selected]),
        ),
      );
    if (selected < 0 || !items[selected])
      panel.appendChild(make('p', {}, 'Clique em um elemento para editar.'));
    else {
      let b = extensionSelection || items[selected];
      if (b.type === 'columns' || b.type === 'grid') {
        panel.appendChild(window.SageContainers.controls(b, {device: sageResponsiveDevice(b), change(next) { remember(); b.sageCells=next; sync(); draw(); }}));
        let quick = make('div', { className: 'sage-layout-quick' });
        quick.appendChild(make('h3', {}, '⚙ Layout das colunas — ALINHAMENTO'));
        quick.appendChild(
          make(
            'p',
            { className: 'description' },
            'Estas opções controlam a posição vertical e os botões das colunas.',
          ),
        );
        let vertical = make('label', {}, 'ALINHAMENTO VERTICAL DAS COLUNAS');
        let choose = make('select', {});
        [
          ['start', 'Topo'],
          ['center', 'Centro'],
          ['end', 'Base'],
          ['stretch', 'Esticar (mesma altura)'],
        ].forEach(([v, t]) => {
          let opt = make('option', { value: v }, t);
          choose.appendChild(opt);
        });
        choose.value = b.verticalAlign || 'start';
        choose.onchange = () => {
          remember();
          b.verticalAlign = choose.value;
          sync();
          refreshBlock();
        };
        vertical.appendChild(choose);
        quick.appendChild(vertical);
        let min = make('label', {}, 'ALTURA MÍNIMA DA SEÇÃO (px)');
        let minInput = make('input', { type: 'number', min: '0', max: '700', step: '10' });
        minInput.value = String(b.minHeight ?? 0);
        minInput.oninput = () => {
          b.minHeight = Math.min(700, Math.max(0, Number(minInput.value) || 0));
          sync();
          refreshBlock();
        };
        minInput.onchange = () => {
          b.minHeight = Math.min(700, Math.max(0, Number(minInput.value) || 0));
          sync();
          refreshBlock();
        };
        min.appendChild(minInput);
        quick.appendChild(min);
        let row = make(
          'label',
          { className: 'sage-equal-toggle' },
          'ALINHAR BOTÕES NA BASE DAS COLUNAS ',
        );
        let check = make('input', { type: 'checkbox' });
        check.checked = !!b.equalButtons;
        check.onchange = () => {
          remember();
          b.equalButtons = check.checked;
          sync();
          refreshBlock();
        };
        row.appendChild(check);
        quick.appendChild(row);
        panel.appendChild(quick);
      }
      if(b.type==='shared_component'){
        const label=make('label',{},'Origem do componente sincronizado'),select=make('select',{'aria-label':'Origem do componente sincronizado'}),blank=make('option',{value:''},'Selecione um componente');select.append(blank);
        const sources=window.SageComponentStudioConfig?.sources||[];for(const source of sources)select.append(make('option',{value:String(source.id)},source.title+' (#'+source.id+')'));
        if(b.value&&!sources.some(source=>String(source.id)===b.value))select.append(make('option',{value:b.value},'Origem #'+b.value));select.value=b.value||'';select.disabled=!window.SageComponentStudioConfig?.canManage;
        select.onchange=()=>{remember();b.value=select.value;sync();refreshBlock();};label.append(select);panel.append(label);
        if(window.SageComponentStudio){const detach=make('button',{type:'button'},'Converter em conteúdo independente');detach.disabled=!window.SageComponentStudioConfig?.canManage||!b.value;detach.onclick=async()=>{try{const layout=await window.SageComponentStudio.api('detach',{id:b.value});if(!layout.length||layout.length>25)throw new Error('Estrutura incompatível para desvincular aqui.');const path=selectedExtensionPath?.slice()||[selected];if(take(path)!==b)throw new Error('A seleção mudou.');const list=path.length===1?items:take(path.slice(0,-2))?.columns[path[path.length-2]];if(!list||list.length-1+layout.length>(path.length===1?150:25))throw new Error('Limite de elementos.');remember();list.splice(path[path.length-1],1,...layout);selectedExtensionPath=null;sync();draw();}catch(error){alert(error.message);}};panel.append(detach);}
      }
      if (['free_custom_html','free_shortcode'].includes(b.type)) {
        const codeLabel=make('label',{},b.type==='free_shortcode'?'Shortcode':'HTML (aceita blocos <style>)');
        const code=make('textarea',{rows:'12',spellcheck:'false'});code.value=b.value||'';
        code.style.fontFamily='monospace';
        code.addEventListener('focus',()=>remember());
        code.addEventListener('input',()=>{b.value=code.value;sageCodePreviews.delete(b);sync();refreshBlock();});
        codeLabel.appendChild(code);panel.appendChild(codeLabel);
        if(b.type==='free_custom_html') {
          textField(panel,b,'htmlCss','CSS adicional','textarea');
          textField(panel,b,'htmlHeight','Altura da área HTML (120–2000 px)','number');
          panel.appendChild(make('p',{},'JavaScript não é executado. HTML/CSS completo exige a permissão unfiltered_html do WordPress. Sem essa permissão, o conteúdo será filtrado e o CSS removido ao salvar.'));
        } else {
          const preview=make('button',{type:'button'},'Pré-visualizar shortcode');
          const status=make('p',{'aria-live':'polite'},'A prévia é isolada; scripts e recursos de plugins podem exigir a página publicada.');
          preview.onclick=async()=>{
            preview.disabled=true;
            try {
              const data=new FormData();data.append('action','sage_free_code_preview');data.append('nonce',SageBuilder08.codeNonce);
              data.append('post_id',field.closest('form')?.querySelector('[name="sage_page_id"]')?.value||'');data.append('value',b.value||'');
              const result=await fetch(SageBuilder08.ajaxUrl,{method:'POST',body:data,credentials:'same-origin'}).then(r=>r.json());
              if(!result.success)throw new Error(result.data?.message||'Não foi possível gerar a prévia.');
              sageCodePreviews.set(b,result.data.html);status.textContent='Prévia atualizada.';refreshBlock();
            }catch(error){status.textContent=error.message;}finally{preview.disabled=false;}
          };
          panel.appendChild(preview);panel.appendChild(status);
          document.dispatchEvent(new CustomEvent('sage:shortcode-controls',{detail:{panel,textarea:code,preview}}));
        }
      }
      if (b.type === 'heading') {
        const label=make('label',{},'Nível semântico do título'),select=make('select');
        for(let level=1;level<=6;level++){const option=make('option',{value:String(level)},'H'+level);option.selected=level===(Number(b.headingLevel)||2);select.appendChild(option);}
        select.onchange=()=>{remember();b.headingLevel=Number(select.value);sync();refreshBlock();};label.appendChild(select);panel.appendChild(label);
      }
      if (b.type === 'button') textField(panel,b,'ariaLabel','Rótulo acessível (opcional)');
      if (['heading', 'text', 'button', 'image', 'video', 'audio'].includes(b.type))
        textField(
          panel,
          b,
          'value',
          b.type === 'image' ? 'URL da imagem' : 'Conteúdo',
          b.type === 'text' ? 'textarea' : 'text',
        );

      function sageVideoControls(parent, b) {
        const heading = make('h4', {}, 'Configurações de vídeo');
        parent.appendChild(heading);
        const source = make('label', {}, 'Fonte do vídeo'),
          sel = make('select');
        [
          ['auto', 'Detectar pela URL'],
          ['youtube', 'YouTube'],
          ['vimeo', 'Vimeo'],
          ['dailymotion', 'Dailymotion'],
          ['videopress', 'VideoPress'],
          ['hosted', 'Auto-hospedado (MP4/WebM)'],
        ].forEach(([v, t]) => sel.appendChild(make('option', { value: v }, t)));
        sel.value = b.videoSource || 'auto';
        sel.onchange = () => {
          remember();
          b.videoSource = sel.value;
          sync();
          refreshBlock();
        };
        source.appendChild(sel);
        parent.appendChild(source);
        const aspect = make('label', {}, 'Proporção'),
          as = make('select');
        [
          ['16:9', '16:9 — horizontal'],
          ['4:3', '4:3 — clássico'],
          ['auto', 'Original'],
        ].forEach(([v, t]) => as.appendChild(make('option', { value: v }, t)));
        as.value = b.videoAspect || '16:9';
        as.onchange = () => {
          remember();
          b.videoAspect = as.value;
          sync();
          refreshBlock();
        };
        aspect.appendChild(as);
        parent.appendChild(aspect);
        [
          ['videoStart', 'Início (segundos)'],
          ['videoEnd', 'Término (segundos)'],
        ].forEach(([k, t]) => {
          let l = make('label', {}, t),
            inp = make('input', { type: 'number', min: '0', max: '86400' });
          inp.value = b[k] || 0;
          inp.onchange = () => {
            remember();
            b[k] = Math.max(0, Math.min(86400, Number(inp.value) || 0));
            sync();
            refreshBlock();
          };
          l.appendChild(inp);
          parent.appendChild(l);
        });
        [
          ['videoAutoplay', 'Reprodução automática', false],
          ['videoMuted', 'Sem som', false],
          ['videoLoop', 'Repetir vídeo', false],
          ['videoControls', 'Controles do reprodutor', true],
          ['videoCaptions', 'Legendas', false],
          ['videoPrivacy', 'Privacidade aprimorada (YouTube)', false],
        ].forEach(([k, t, defaultOn]) => {
          let l = make('label', { className: 'sage-video-switch' }),
            inp = make('input', { type: 'checkbox' });
          inp.checked = b[k] === undefined ? defaultOn : !!b[k];
          inp.onchange = () => {
            remember();
            b[k] = inp.checked;
            sync();
            refreshBlock();
          };
          l.appendChild(inp);
          l.appendChild(make('span', {}, t));
          parent.appendChild(l);
        });
        let l = make('label', {}, 'URL das legendas .vtt (vídeo hospedado)'),
          inp = make('input', { type: 'url', placeholder: 'https://site.com/legendas.vtt' });
        inp.value = b.videoCaptionsUrl || '';
        inp.onchange = () => {
          remember();
          b.videoCaptionsUrl = inp.value;
          sync();
        };
        l.appendChild(inp);
        parent.appendChild(l);
        parent.appendChild(
          make(
            'p',
            { className: 'description' },
            'Algumas opções dependem da plataforma. Reprodução automática geralmente exige vídeo sem som. Horário de término funciona no YouTube; as demais plataformas têm limitações próprias.',
          ),
        );
      }
      if (['audio', 'video'].includes(b.type)) {
        if (b.type === 'audio')
          panel.appendChild(
            make(
              'p',
              { className: 'description' },
              'Áudio MP3: cole a URL de um arquivo .mp3 no campo Conteúdo acima ou use Selecionar MP3 na biblioteca. Depois de escolher, o player aparecerá na prévia. Outros formatos de áudio compatíveis também são aceitos.',
            ),
          );
        textField(panel, b, 'mediaTitle', 'Título acessível', 'text');
        let width = textField(panel, b, 'mediaWidth', 'Largura do player (%)', 'number');
        width.min = '20';
        width.max = '100';
        width.value = b.mediaWidth ?? 100;
        selectField(panel, b, 'align', 'Alinhamento', [
          ['left', 'Esquerda'],
          ['center', 'Centro'],
          ['right', 'Direita'],
        ]);
        if (b.type === 'video') {
          sageVideoControls(panel, b);
          textField(panel, b, 'videoPoster', 'URL da imagem de capa (MP4 opcional)', 'url');
        }
        let pick = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Selecionar ' + (b.type === 'audio' ? 'MP3 / áudio' : 'vídeo') + ' na biblioteca',
        );
        pick.onclick = () => {
          if (!window.wp || !wp.media) return alert('Biblioteca indisponível');
          let f = wp.media({
            title: b.type === 'audio' ? 'Escolher MP3 ou áudio' : 'Escolher vídeo',
            button: { text: 'Usar este arquivo' },
            multiple: false,
            library: { type: b.type },
          });
          f.on('select', () => {
            let a = f.state().get('selection').first();
            if (!a) return;
            let url = a.toJSON().url || '';
            if (!url) return alert(ui("Não foi possível obter a URL do arquivo."));
            remember();
            b.value = url;
            sync();
            draw();
          });
          f.open();
        };
        panel.appendChild(pick);
      }
      if (b.type === 'codesnippet') {
        const section = make('div', { className: 'sage-code-snippet-controls' });
        textField(section, b, 'snippetTitle', 'Título do bloco');
        textField(section, b, 'snippetLanguage', 'Linguagem (rótulo)');
        textField(section, b, 'snippetContent', 'Código (não será executado)', 'textarea');
        panel.appendChild(section);
      }
      if (b.type === 'filedownload') {
        const section = make('div', { className: 'sage-file-download-controls' });
        textField(section, b, 'downloadTitle', 'Título do arquivo');
        textField(section, b, 'downloadDescription', 'Descrição', 'textarea');
        textField(section, b, 'downloadLabel', 'Texto do botão');
        textField(section, b, 'downloadUrl', 'URL do arquivo (https://)');
        panel.appendChild(section);
      }
      if (b.type === 'simplesteps') {
        const section = make('div', { className: 'sage-simple-steps-controls' });
        textField(section, b, 'stepsTitle', 'Título');
        textField(section, b, 'stepsItems', 'Etapas (uma por linha: Título | Descrição)', 'textarea');
        panel.appendChild(section);
      }
      if (b.type === 'teamprofile') {
        const section = make('div', { className: 'sage-team-profile-controls' });
        textField(section, b, 'teamName', 'Nome');
        textField(section, b, 'teamRole', 'Cargo ou especialidade');
        textField(section, b, 'teamBio', 'Apresentação', 'textarea');
        textField(section, b, 'teamPhoto', 'URL da foto (https://)');
        textField(section, b, 'teamLink', 'Link profissional (https://)');
        panel.appendChild(section);
      }
      if (b.type === 'noticebox') {
        const section = make('div', { className: 'sage-noticebox-controls' });
        textField(section, b, 'noticeTitle', 'Título do aviso');
        textField(section, b, 'noticeMessage', 'Mensagem', 'textarea');
        const kindRow = make('label', {}, 'Tipo de aviso');
        const kindSelect = make('select');
        [['info','Informação'],['success','Sucesso'],['warning','Atenção'],['error','Erro']].forEach(([v, label]) => {
          const option = make('option', { value: v }, label);
          kindSelect.appendChild(option);
        });
        kindSelect.value = ['info','success','warning','error'].includes(b.noticeKind) ? b.noticeKind : 'info';
        kindSelect.addEventListener('change', () => { remember(); b.noticeKind = kindSelect.value; sync(); refreshBlock(); });
        kindRow.appendChild(kindSelect);
        section.appendChild(kindRow);
        panel.appendChild(section);
      }
      if (b.type === 'simplefaq') {
        const section = make('div', { className: 'sage-simple-faq-controls' });
        section.appendChild(make('p', {}, 'Uma pergunta por linha, no formato: Pergunta | Resposta. Até 12 perguntas.'));
        textField(section, b, 'faqTitle', 'Título da seção');
        textField(section, b, 'faqEntries', 'Perguntas e respostas', 'textarea');
        panel.appendChild(section);
      }
      if (b.type === 'sectionindex') {
        const section = make('div', { className: 'sage-section-index-controls' });
        section.appendChild(make('p', {}, 'Uma linha por link: Nome da seção | #identificador. Crie o identificador com o widget Marcador de Âncora.'));
        textField(section, b, 'indexTitle', 'Título do índice');
        textField(section, b, 'indexLinks', 'Links internos', 'textarea');
        panel.appendChild(section);
      }
      if (b.type === 'printpage') {
        const section = make('div', { className: 'sage-print-page-controls' });
        textField(section, b, 'printLabel', 'Texto do botão');
        selectField(section, b, 'printAlign', 'Alinhamento', [['left','Esquerda'],['center','Centro'],['right','Direita']]);
        panel.appendChild(section);
      }
      if (b.type === 'eventcard') {
        const section = make('div', { className: 'sage-event-card-controls' });
        textField(section, b, 'eventTitle', 'Título do evento');
        textField(section, b, 'eventDate', 'Data e horário');
        textField(section, b, 'eventPlace', 'Local ou endereço');
        textField(section, b, 'eventDetails', 'Descrição');
        panel.appendChild(section);
      }
      if (b.type === 'sectionanchor') {
        const section = make('div', { className: 'sage-section-anchor-controls' });
        section.appendChild(make('p', {}, 'Crie um endereço interno. Em outro botão ou link, use #minha-secao. Use um nome diferente para cada âncora.'));
        textField(section, b, 'anchorId', 'Identificador (sem #)');
        panel.appendChild(section);
      }
      if (b.type === 'backtotop') {
        const section = make('div', { className: 'sage-back-to-top-controls' });
        textField(section, b, 'topLabel', 'Texto do botão');
        selectField(section, b, 'topAlign', 'Alinhamento', [['left','Esquerda'],['center','Centro'],['right','Direita']]);
        selectField(section, b, 'topVariant', 'Estilo', [['solid','Preenchido'],['outline','Contorno']]);
        panel.appendChild(section);
      }
      if (b.type === 'contactcard') {
        const section = make('div', { className: 'sage-contact-card-controls' });
        textField(section, b, 'contactName', 'Nome ou título');
        textField(section, b, 'contactPhone', 'Telefone (inclua DDD)');
        textField(section, b, 'contactEmail', 'E-mail');
        textField(section, b, 'contactAddress', 'Endereço');
        panel.appendChild(section);
      }
      if (b.type === 'businesshours') {
        const section = make('div', { className: 'sage-business-hours-controls' });
        section.appendChild(make('p', {}, 'Uma linha por período no formato Dia | Horário. Máximo: 14 linhas.'));
        textField(section, b, 'hoursTitle', 'Título');
        const scheduleLabel = make('label', {}, 'Dias e horários');
        const schedule = make('textarea', { rows: 6, placeholder: 'Segunda a sexta | 09:00–18:00' });
        schedule.value = String(b.hoursRows || '');
        schedule.onchange = () => { remember(); b.hoursRows = schedule.value.slice(0,1800); sync(); refreshBlock(); };
        scheduleLabel.appendChild(schedule); section.appendChild(scheduleLabel);
        textField(section, b, 'hoursNote', 'Observação (opcional)');
        panel.appendChild(section);
      }
      if (b.type === 'locationmap') {
        const section = make('div', { className: 'sage-location-map-controls' });
        section.appendChild(make('p', {}, 'Mapa do Google Maps baseado no endereço informado.'));
        textField(section, b, 'mapAddress', 'Endereço ou estabelecimento');
        textField(section, b, 'mapTitle', 'Título acessível do mapa');
        const heightRow = make('label', {}, 'Altura (180–700 px)');
        const heightInput = make('input', { type: 'number', min: '180', max: '700', step: '10' });
        heightInput.value = String(b.mapHeight || 360);
        heightInput.onchange = () => {
          remember(); b.mapHeight = Math.min(700, Math.max(180, Number(heightInput.value) || 360));
          heightInput.value = String(b.mapHeight); sync(); refreshBlock();
        };
        heightRow.appendChild(heightInput); section.appendChild(heightRow);
        panel.appendChild(section);
      }
      if (b.type === 'sitelogo') {
        const section = make('div', { className: 'sage-site-logo-controls' });
        section.appendChild(make('p', {}, 'Usa o logotipo definido no WordPress. Se não houver imagem, mostra o nome do site.'));
        const widthRow = make('label', {}, 'Largura do logotipo (40–600 px)');
        const widthInput = make('input', { type: 'number', min: '40', max: '600', step: '1' });
        widthInput.value = String(b.logoWidth || 180);
        widthInput.onchange = () => { remember(); b.logoWidth = Math.max(40, Math.min(600, Number(widthInput.value) || 180)); widthInput.value = String(b.logoWidth); sync(); refreshBlock(); };
        widthRow.appendChild(widthInput); section.appendChild(widthRow);
        const alignRow = make('label', {}, 'Alinhamento');
        const alignSelect = make('select');
        [['left', 'Esquerda'], ['center', 'Centro'], ['right', 'Direita']].forEach(([value,label]) => alignSelect.appendChild(make('option', { value }, label)));
        alignSelect.value = b.logoAlign || 'left';
        alignSelect.onchange = () => { remember(); b.logoAlign = alignSelect.value; sync(); refreshBlock(); };
        alignRow.appendChild(alignSelect); section.appendChild(alignRow);
        const linkRow = make('label', {}, 'Vincular à página inicial');
        const linkInput = make('input', { type: 'checkbox' });
        linkInput.checked = b.logoLinkHome !== false;
        linkInput.onchange = () => { remember(); b.logoLinkHome = linkInput.checked; sync(); refreshBlock(); };
        linkRow.prepend(linkInput); section.appendChild(linkRow);
        panel.appendChild(section);
      }
      if (b.type === 'breadcrumbs') {
        const section = make('div', { className: 'sage-breadcrumbs-controls' });
        const note = make('p', {}, 'A hierarquia real das páginas aparece na página publicada. O editor mostra um exemplo.');
        section.appendChild(note);
        [['crumbShowHome', 'Exibir página inicial'], ['crumbShowCurrent', 'Exibir página atual']].forEach(([key, title]) => {
          const row = make('label', {}, title);
          const input = make('input', { type: 'checkbox' });
          input.checked = b[key] !== false;
          input.onchange = () => { remember(); b[key] = input.checked; sync(); refreshBlock(); };
          row.prepend(input); section.appendChild(row);
        });
        const homeRow = make('label', {}, 'Texto para página inicial (opcional)');
        const home = make('input', { type: 'text' });
        home.maxLength = 80; home.value = String(b.crumbHomeLabel || '');
        home.onchange = () => { remember(); b.crumbHomeLabel = home.value.slice(0, 80); sync(); refreshBlock(); };
        homeRow.appendChild(home); section.appendChild(homeRow);
        const separatorRow = make('label', {}, 'Separador');
        const separator = make('select');
        [['chevron', 'Seta ›'], ['slash', 'Barra /'], ['dot', 'Ponto ·']].forEach(([value, label]) => {
          separator.appendChild(make('option', { value }, label));
        });
        separator.value = b.crumbSeparator || 'chevron';
        separator.onchange = () => { remember(); b.crumbSeparator = separator.value; sync(); refreshBlock(); };
        separatorRow.appendChild(separator); section.appendChild(separatorRow);
        panel.appendChild(section);
      }
      if (b.type === 'blockquote') {
        const section = make('div', { className: 'sage-free-quote-controls' });
        const edit = (key, title, multiline = false) => {
          const row = make('label', {}, title);
          const input = make(multiline ? 'textarea' : 'input', multiline ? { rows: '4' } : { type: 'text' });
          input.maxLength = key === 'quoteText' ? 2500 : key === 'quoteSource' ? 180 : 150;
          input.value = String(b[key] || '');
          input.onchange = () => { remember(); b[key] = input.value.slice(0, input.maxLength); sync(); refreshBlock(); };
          row.appendChild(input); section.appendChild(row);
        };
        edit('quoteText', 'Texto da citação', true);
        edit('quoteAuthor', 'Autor');
        edit('quoteSource', 'Fonte ou cargo (opcional)');
        const option = (key, title, values, fallback) => {
          const row = make('label', {}, title);
          const select = make('select');
          values.forEach(([value, label]) => select.appendChild(make('option', { value }, label)));
          select.value = b[key] || fallback;
          select.onchange = () => { remember(); b[key] = select.value; sync(); refreshBlock(); };
          row.appendChild(select); section.appendChild(row);
        };
        option('quoteStyle', 'Estilo', [['plain', 'Simples'], ['border', 'Com borda'], ['card', 'Cartão']], 'border');
        option('quoteAlign', 'Alinhamento', [['left', 'Esquerda'], ['center', 'Centro'], ['right', 'Direita']], 'left');
        const colorRow = make('label', {}, 'Cor de destaque');
        const color = make('input', { type: 'color' });
        color.value = /^#[0-9a-f]{6}$/i.test(b.quoteColor || '') ? b.quoteColor : '#2563eb';
        color.onchange = () => { remember(); b.quoteColor = color.value; sync(); refreshBlock(); };
        colorRow.appendChild(color); section.appendChild(colorRow);
        panel.appendChild(section);
      }
      if (b.type === 'simpletable') {
        const section = make('div', { className: 'sage-simple-table-controls' });
        const hint = make('p', {}, 'Uma linha por registro; separe as colunas com TAB. Máximo: 20 linhas e 8 colunas. Você pode colar dados de uma planilha.');
        section.appendChild(hint);
        const row = make('label', {}, 'Dados da tabela (TAB entre colunas)');
        const data = make('textarea');
        data.rows = 7;
        data.value = String(b.tableData || '');
        data.onchange = () => {
          remember();
          b.tableData = data.value.split(/\r?\n/).slice(0, 20).map(line => line.split('\t').slice(0, 8).map(cell => cell.slice(0, 250)).join('\t')).join('\n');
          sync(); refreshBlock();
        };
        row.appendChild(data); section.appendChild(row);
        const captionRow = make('label', {}, 'Legenda da tabela (opcional)');
        const caption = make('input', { type: 'text' });
        caption.maxLength = 180; caption.value = String(b.tableCaption || '');
        caption.onchange = () => { remember(); b.tableCaption = caption.value; sync(); refreshBlock(); };
        captionRow.appendChild(caption); section.appendChild(captionRow);
        [['tableHeader', 'Primeira linha como cabeçalho', true], ['tableStriped', 'Linhas alternadas', false]].forEach(([key, title, initial]) => {
          const toggle = make('label', {}, title);
          const check = make('input', { type: 'checkbox' });
          check.checked = b[key] === undefined ? initial : !!b[key];
          check.onchange = () => { remember(); b[key] = check.checked; sync(); refreshBlock(); };
          toggle.prepend(check); section.appendChild(toggle);
        });
        panel.appendChild(section);
      }
      if (b.type === 'imagecompare') {
        const section = make('div', { className: 'sage-image-compare-controls' });
        const txt = (key, title, type = 'text') => {
          const row = make('label', {}, title);
          const input = make('input', { type });
          input.value = String(b[key] ?? '');
          input.onchange = () => {
            remember(); b[key] = input.value; sync(); refreshBlock();
          };
          row.appendChild(input);
          section.appendChild(row);
          return input;
        };
        const choose = (key, altKey, text) => {
          const row = make('div', {});
          const pick = make('button', { type: 'button', className: 'button button-secondary' }, text);
          pick.onclick = () => {
            if (!window.wp || typeof window.wp.media !== 'function') {
              alert(ui("Biblioteca indisponível. Informe a URL da imagem manualmente.")); return;
            }
            const frame = window.wp.media({ title: text, button: { text: 'Usar imagem' }, multiple: false, library: { type: 'image' } });
            frame.on('select', () => {
              const item = frame.state().get('selection').first()?.toJSON();
              if (!item?.url) return;
              remember(); b[key] = item.url; b[altKey] = item.alt || '';
              sync(); draw();
            });
            frame.open();
          };
          row.appendChild(pick); section.appendChild(row);
          txt(key, text + ' — URL');
          txt(altKey, text + ' — texto alternativo');
        };
        choose('compareBefore', 'compareBeforeAlt', 'Imagem Antes');
        choose('compareAfter', 'compareAfterAlt', 'Imagem Depois');
        txt('compareBeforeLabel', 'Legenda Antes');
        txt('compareAfterLabel', 'Legenda Depois');
        const label = make('label', {}, 'Posição inicial da divisória (%)');
        const pos = make('input', { type: 'range', min: '0', max: '100', step: '1' });
        pos.value = String(Math.max(0, Math.min(100, Number(b.comparePosition ?? 50))));
        pos.oninput = () => {
          b.comparePosition = Number(pos.value);
          const preview = root.querySelector('.sage-image-compare-editor');
          if (preview) preview.style.setProperty('--sage-compare-pos', pos.value + '%');
        };
        pos.onchange = () => { remember(); b.comparePosition = Number(pos.value); sync(); refreshBlock(); };
        label.appendChild(pos); section.appendChild(label);
        const orient = make('label', {}, 'Direção da comparação');
        const select = make('select');
        [['horizontal', 'Esquerda / direita'], ['vertical', 'Cima / baixo']].forEach(([value, caption]) => select.appendChild(make('option', { value }, caption)));
        select.value = b.compareOrientation || 'horizontal';
        select.onchange = () => { remember(); b.compareOrientation = select.value; sync(); refreshBlock(); };
        orient.appendChild(select); section.appendChild(orient);
        panel.appendChild(section);
      }
      if (b.type === 'starrating') {
        const section = make('div', { className: 'sage-rating-controls' });
        function ratingInput(key, title, kind, min, max, step) {
          const row = make('label', {}, title);
          const input = make('input', { type: kind });
          input.value = String(b[key] ?? (key === 'ratingScore' ? 4.5 : ''));
          if (min !== undefined) input.min = String(min);
          if (max !== undefined) input.max = String(max);
          if (step !== undefined) input.step = String(step);
          if (kind === 'text') input.maxLength = 160;
          if (kind === 'color' && !/^#[0-9a-f]{6}$/i.test(input.value)) input.value = '#e5ab22';
          input.onchange = () => {
            remember();
            b[key] = kind === 'number' ? Number(input.value) : input.value;
            if (key === 'ratingScore') b[key] = Math.round(Math.max(0, Math.min(Number(b.ratingScale) || 5, Number(b[key]) || 0)) * 2) / 2;
            sync(); refreshBlock();
          };
          row.appendChild(input); section.appendChild(row);
        }
        ratingInput('ratingLabel', 'Descrição da avaliação', 'text');
        ratingInput('ratingScore', 'Pontuação', 'number', 0, b.ratingScale || 5, 0.5);
        const row = make('label', {}, 'Escala');
        const scale = make('select');
        [[5, '5 estrelas'], [10, '10 estrelas']].forEach(([v, text]) => scale.appendChild(make('option', { value: String(v) }, text)));
        scale.value = String(b.ratingScale || 5);
        scale.onchange = () => { remember(); b.ratingScale = Number(scale.value); b.ratingScore = Math.min(b.ratingScale, Number(b.ratingScore) || 0); sync(); draw(); };
        row.appendChild(scale); section.appendChild(row);
        ratingInput('ratingSize', 'Tamanho das estrelas (px)', 'number', 16, 48, 1);
        ratingInput('ratingColor', 'Cor das estrelas', 'color');
        const toggle = make('label', {}, ' Mostrar pontuação numérica');
        const checked = make('input', { type: 'checkbox' });
        checked.checked = b.ratingShowValue !== false;
        checked.onchange = () => { remember(); b.ratingShowValue = checked.checked; sync(); refreshBlock(); };
        toggle.prepend(checked); section.appendChild(toggle);
        panel.appendChild(section);
      }
      if (b.type === 'sidebar_drawer') {
        sageDrawerModelControls(panel, b);
        panel.appendChild(
          make(
            'p',
            { className: 'description' },
            'Barra para o visitante abrir e fechar no site. Os 14 widgets originais continuam disponíveis.',
          ),
        );
        textField(panel, b, 'sidebarTitle', 'Título da barra');
        textField(panel, b, 'sidebarButton', 'Nome acessível do botão');
        textField(panel, b, 'sidebarText', 'Descrição', 'textarea');
        textField(panel, b, 'sidebarLinks', 'Links: um por linha, Nome | /endereco/', 'textarea');
        selectField(panel, b, 'sidebarSide', 'Lado de abertura', [
          ['left', 'Esquerda'],
          ['right', 'Direita'],
        ]);
        selectField(panel, b, 'sidebarScope', 'Onde exibir', [
          ['page', 'Somente nesta página'],
          ['site', 'Em todo o site'],
        ]);
        panel.appendChild(
          make(
            'p',
            { className: 'description' },
            'Menu global: apenas um ativo. Um administrador deve salvar a página pelo botão Salvar no Sage Builder. A origem precisa estar publicada e sem senha. Importar ou restaurar não ativa um novo menu global. Em colunas, a barra é sempre local.',
          ),
        );
        const widthMax = b.sidebarDesign === 'cards' ? 640 : 420;
        const widthLabel = make('label', {}, 'Largura (220 a ' + widthMax + ' px)');
        const widthInput = make('input', {
          type: 'number',
          min: '220',
          max: String(widthMax),
          step: '10',
        });
        widthInput.value = String(b.sidebarWidth || 300);
        widthInput.onchange = () => {
          remember();
          b.sidebarWidth = Math.max(220, Math.min(widthMax, Number(widthInput.value) || 300));
          widthInput.value = String(b.sidebarWidth);
          sync();
          refreshBlock();
        };
        widthLabel.appendChild(widthInput);
        panel.appendChild(widthLabel);
      }
      if (b.type === 'socialicons') {
        const wrap = make('div', { className: 'sage-social-controls' });
        [
          ['socialHeading', 'Título', 'text'],
          ['social_instagram', 'Instagram URL', 'url'],
          ['social_facebook', 'Facebook URL', 'url'],
          ['social_youtube', 'YouTube URL', 'url'],
          ['social_linkedin', 'LinkedIn URL', 'url'],
          ['social_whatsapp', 'WhatsApp URL', 'url'],
          ['socialColor', 'Cor dos ícones', 'color'],
        ].forEach(([key, label, kind]) => {
          const row = make('label', {}, label),
            input = make('input', { type: kind });
          input.value = b[key] ?? (kind === 'color' ? '#2563eb' : '');
          input.maxLength = kind === 'url' ? 1000 : 120;
          let started = false;
          input.oninput = () => {
            if (!started) {
              remember();
              started = true;
            }
            b[key] = input.value;
            sync();
            refreshBlock();
          };
          input.onchange = () => {
            started = false;
            sync();
            refreshBlock();
          };
          row.appendChild(input);
          wrap.appendChild(row);
        });
        panel.appendChild(wrap);
      }
      if (b.type === 'iconlist') {
        const wrap = make('div', { className: 'sage-icon-list-controls' });
        const row = make('label', {}, 'Itens (um por linha)');
        const area = make('textarea', { rows: '6', maxLength: '1800' });
        area.value = b.iconListItems ?? '';
        let started = false;
        area.oninput = () => {
          if (!started) {
            remember();
            started = true;
          }
          b.iconListItems = area.value;
          sync();
          refreshBlock();
        };
        area.onchange = () => {
          started = false;
          sync();
          refreshBlock();
        };
        row.appendChild(area);
        wrap.appendChild(row);
        const symbolRow = make('label', {}, 'Ícone');
        const sel = make('select');
        [
          ['check', '✓ Check'],
          ['star', '★ Star'],
          ['arrow', '➜ Arrow'],
          ['heart', '♥ Heart'],
        ].forEach(([value, label]) => sel.appendChild(make('option', { value }, label)));
        sel.value = b.iconListSymbol || 'check';
        sel.onchange = () => {
          remember();
          b.iconListSymbol = sel.value;
          sync();
          refreshBlock();
        };
        symbolRow.appendChild(sel);
        wrap.appendChild(symbolRow);
        const colorRow = make('label', {}, 'Cor do ícone');
        const color = make('input', { type: 'color' });
        color.value = b.iconListColor || '#16a34a';
        color.oninput = () => {
          b.iconListColor = color.value;
          sync();
          refreshBlock();
        };
        colorRow.appendChild(color);
        wrap.appendChild(colorRow);
        panel.appendChild(wrap);
      }
      if (b.type === 'iconbox') {
        const wrap = make('div', { className: 'sage-iconbox-controls' });
        const symbols = [
          ['star', '★ Star'],
          ['check', '✓ Check'],
          ['heart', '♥ Heart'],
          ['book', '▤ Book'],
          ['lightbulb', '☀ Light'],
          ['globe', '◎ Globe'],
          ['music', '♫ Music'],
          ['plane', '✈ Plane'],
          ['mail', '✉ Mail'],
          ['phone', '☎ Phone'],
        ];
        const iconLabel = make('label', {}, 'Ícone');
        const pick = make('select', {});
        symbols.forEach(([val, label]) => pick.appendChild(make('option', { value: val }, label)));
        pick.value = b.iconBoxIcon || 'star';
        pick.onchange = () => {
          remember();
          b.iconBoxIcon = pick.value;
          sync();
          draw();
        };
        iconLabel.appendChild(pick);
        wrap.appendChild(iconLabel);
        const title = make('label', {}, 'Título');
        const titleInput = make('input', { type: 'text', maxlength: '160' });
        titleInput.value = b.iconBoxTitle || '';
        titleInput.oninput = () => {
          b.iconBoxTitle = titleInput.value;
          sync();
        };
        titleInput.onchange = () => draw();
        title.appendChild(titleInput);
        wrap.appendChild(title);
        const desc = make('label', {}, 'Descrição');
        const descInput = make('textarea', { rows: '5', maxlength: '2000' });
        descInput.value = b.iconBoxText || '';
        descInput.oninput = () => {
          b.iconBoxText = descInput.value;
          sync();
        };
        descInput.onchange = () => draw();
        desc.appendChild(descInput);
        wrap.appendChild(desc);
        const color = make('label', {}, 'Cor do ícone');
        const colorInput = make('input', { type: 'color' });
        colorInput.value = /^#[0-9a-fA-F]{6}$/.test(b.iconBoxColor || '')
          ? b.iconBoxColor
          : '#2563eb';
        colorInput.onchange = () => {
          remember();
          b.iconBoxColor = colorInput.value;
          sync();
          draw();
        };
        color.appendChild(colorInput);
        wrap.appendChild(color);
        panel.appendChild(wrap);
      }
      if (b.type === 'divider') {
        const wrap = make('div', { className: 'sage-divider-controls' });
        const thickness = make('label', {}, 'Espessura (px)');
        const t = make('input', { type: 'number', min: '1', max: '10' });
        t.value = String(b.dividerThickness || 2);
        t.onchange = () => {
          remember();
          b.dividerThickness = Math.max(1, Math.min(10, Number(t.value) || 2));
          sync();
          draw();
        };
        thickness.appendChild(t);
        wrap.appendChild(thickness);
        const width = make('label', {}, 'Largura (%)');
        const w = make('input', { type: 'number', min: '10', max: '100' });
        w.value = String(b.dividerWidth || 100);
        w.onchange = () => {
          remember();
          b.dividerWidth = Math.max(10, Math.min(100, Number(w.value) || 100));
          sync();
          draw();
        };
        width.appendChild(w);
        wrap.appendChild(width);
        const color = make('label', {}, 'Cor da linha');
        const c = make('input', { type: 'color' });
        c.value = /^#[0-9a-fA-F]{6}$/.test(b.dividerColor || '') ? b.dividerColor : '#ccd8e5';
        c.onchange = () => {
          remember();
          b.dividerColor = c.value;
          sync();
          draw();
        };
        color.appendChild(c);
        wrap.appendChild(color);
        panel.appendChild(wrap);
      }
      if (b.type === 'image') {
        const mediaActions = make('div', { className: 'sage-image-media-actions' });
        mediaActions.style.cssText =
          'border:1px solid #b6cff0;background:#eff6ff;border-radius:6px;padding:12px;margin:10px 0 16px;display:grid;gap:8px;';
        mediaActions.appendChild(make('strong', {}, 'Imagem do WordPress'));
        const chooseImage = make(
          'button',
          { type: 'button', className: 'button button-primary' },
          'Selecionar imagem da biblioteca WordPress',
        );
        chooseImage.style.cssText =
          'height:auto;min-height:38px;white-space:normal;text-align:center;padding:8px;line-height:1.4;';
        const status = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          b.value
            ? ui("Imagem selecionada. Você pode substituí-la.")
            : 'Abre a janela de mídia do WordPress, na aba Biblioteca de mídia. Para enviar, use a aba Enviar arquivos dessa janela.',
        );
        chooseImage.addEventListener('click', (event) => {
          event.preventDefault();
          event.stopPropagation();
          status.textContent = ui("Abrindo a biblioteca de mídia do WordPress...");
          if (!window.wp || typeof window.wp.media !== 'function') {
            status.textContent =
              ui("Biblioteca do WordPress indisponível. Atualize o editor (Ctrl+F5) e tente novamente.");
            return;
          }
          try {
            // Force the LIBRARY state. Never open a browser file chooser directly.
            const frame = window.wp.media({
              frame: 'select',
              state: 'library',
              title: ui("Biblioteca de mídia do WordPress — escolher imagem"),
              button: { text: 'Inserir imagem selecionada' },
              multiple: false,
              library: { type: 'image' },
            });
            frame.on('open', () => {
              if (frame.state('library')) frame.setState('library');
              status.textContent =
                'Biblioteca aberta. Escolha uma imagem; para enviar do computador, use a aba Enviar arquivos.';
            });
            frame.on('select', () => {
              const state = frame.state();
              const selection = state && state.get('selection');
              const attachment = selection && selection.first();
              if (!attachment) {
                status.textContent = 'Nenhuma imagem selecionada.';
                return;
              }
              const image = attachment.toJSON();
              if (!image || typeof image.url !== 'string' || !image.url) {
                status.textContent = 'Arquivo sem URL de imagem.';
                return;
              }
              remember();
              b.value = image.url;
              b.alt = typeof image.alt === 'string' ? image.alt : '';
              sync();
              draw();
            });
            frame.open();
          } catch (error) {
            status.textContent =
              ui("Não foi possível abrir a biblioteca: ") +
              String((error && error.message) || 'erro desconhecido');
          }
        });
        mediaActions.appendChild(chooseImage);
        const clearImage = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Remover imagem deste widget',
        );
        clearImage.disabled = !b.value;
        clearImage.onclick = () => {
          remember();
          b.value = '';
          sync();
          draw();
        };
        mediaActions.appendChild(clearImage);
        mediaActions.appendChild(status);
        panel.appendChild(mediaActions);
      }

      if (b.type === 'gallery') {
        const gl = make('div', { className: 'sage-gallery-controls' });
        const pick = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Selecionar imagens',
        );
        const status = make(
          'p',
          {
            className: 'description sage-gallery-feedback',
            'role': 'status',
            'aria-live': 'polite',
          },
          '',
        );
        pick.onclick = (event) => {
          event.preventDefault();
          event.stopPropagation();
          status.textContent = ui("Abrindo biblioteca de mídia...");
          if (!window.wp || typeof window.wp.media !== 'function') {
            status.textContent =
              ui("Biblioteca de mídia indisponível nesta tela. Utilize a opção de URLs abaixo.");
            return;
          }
          try {
            const frame = window.wp.media({
              frame: 'select',
              state: 'library',
              title: ui("GALERIA — selecione várias imagens"),
              button: { text: ui("Adicionar imagens à galeria") },
              multiple: 'add',
              library: { type: 'image' },
            });
            // Garantir seleção múltipla mesmo se outra janela de mídia tiver sido aberta antes.
            frame.on('open', () => {
              const state = frame.state('library');
              if (state) {
                const selection = state.get('selection');
                if (selection) {
                  selection.multiple = 'add';
                }
              }
            });
            frame.on('select', () => {
              try {
                const selection = frame.state().get('selection').toJSON();
                if (!selection.length) {
                  status.textContent = 'Nenhuma imagem selecionada.';
                  return;
                }
                remember();
                b.galleryImages = selection
                  .slice(0, 24)
                  .map((a) => ({
                    url: a.url || '',
                    alt: a.alt || '',
                    caption: typeof a.caption === 'string' ? a.caption : '',
                  }));
                sync();
                draw();
              } catch (err) {
                status.textContent =
                  ui("Não foi possível ler as imagens selecionadas: ") + (err.message || String(err));
              }
            });
            frame.open();
            status.textContent =
              ui("Na janela GALERIA, clique em várias imagens e depois em Adicionar imagens à galeria.");
          } catch (err) {
            status.textContent = 'Erro ao abrir biblioteca: ' + (err.message || String(err));
          }
        };
        gl.appendChild(pick);
        gl.appendChild(status);
        const urlLabel = make(
          'label',
          {},
          ui("URLs de imagens (uma por linha — alternativa à biblioteca)"),
        );
        const urls = make('textarea', {
          rows: '4',
          placeholder:
            'https://seu-site.com/wp-content/uploads/foto1.jpg\nhttps://seu-site.com/wp-content/uploads/foto2.jpg',
        });
        urls.value = (b.galleryImages || []).map((a) => a.url || '').join('\n');
        urlLabel.appendChild(urls);
        gl.appendChild(urlLabel);
        const applyURLs = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Aplicar URLs',
        );
        applyURLs.onclick = () => {
          const raw = urls.value
            .split(/\r?\n/)
            .map((x) => x.trim())
            .filter(Boolean)
            .slice(0, 24);
          if (raw.some((u) => !/^https?:\/\//i.test(u))) {
            status.textContent = ui("Cada URL deve começar com https:// ou http://.");
            return;
          }
          remember();
          const previous = new Map((b.galleryImages || []).map((x) => [x.url, x]));
          b.galleryImages = raw.map((url) => previous.get(url) || { url, alt: '', caption: '' });
          sync();
          draw();
        };
        gl.appendChild(applyURLs);
        const count = make(
          'p',
          { className: 'description' },
          String((b.galleryImages || []).length) + ' imagens (máximo de 24)',
        );
        gl.appendChild(count);
        const columnsLabel = make('label', {}, 'Colunas da galeria');
        const columns = make('select', {});
        [2, 3, 4].forEach((v) =>
          columns.appendChild(make('option', { value: String(v) }, String(v))),
        );
        columns.value = String(b.galleryColumns || 3);
        columns.onchange = () => {
          remember();
          b.galleryColumns = Number(columns.value);
          sync();
          draw();
        };
        columnsLabel.appendChild(columns);
        gl.appendChild(columnsLabel);
        const clear = make('button', { type: 'button', className: 'button' }, 'Limpar galeria');
        clear.onclick = () => {
          if (!confirm('Remover as imagens deste bloco?')) return;
          remember();
          b.galleryImages = [];
          sync();
          draw();
        };
        gl.appendChild(clear);
        panel.appendChild(gl);
      }
      if (b.type === 'image') {
        // A biblioteca de mídia é oferecida logo abaixo do campo URL, acima das opções avançadas.

        const sageAltSection = make(
          'p',
          { role: 'heading', 'aria-level': '3' },
          '1 · TEXTO ALTERNATIVO — acessibilidade (não aparece na foto)',
        );
        sageAltSection.classList.add('sage-image-field-alt');
        sageAltSection.style.cssText =
          'border-left:4px solid #2563eb;background:#eff6ff;padding:8px 10px;font-weight:700;font-size:12px;margin:14px 0 8px;line-height:1.5;';
        panel.appendChild(sageAltSection);
        textField(panel, b, 'alt', 'Texto alternativo da imagem');
        const sageAltInput = panel.lastElementChild.querySelector('input');
        const sageAltOriginalText = sageAltInput.value;
        // 1.7.309: ligação direta ao foco dos campos, sem depender do seletor CSS :has().
        const sageAttachImageFieldFocus = (input, heading, color) => {
          const marker = make(
            'span',
            { className: 'sage-image-editing-indicator' },
            ' · EM EDIÇÃO · ESC VOLTA',
          );
          marker.style.cssText = 'display:none;font-weight:800;color:' + color + ';';
          heading.appendChild(marker);
          // 1.7.311: expor a faixa clicável como controle acessível ao teclado e leitor de tela.
          heading.tabIndex = 0;
          heading.setAttribute('role', 'button');
          heading.setAttribute(
            'aria-label',
            heading === sageAltSection
              ? 'Editar texto alternativo da imagem'
              : 'Editar legenda da imagem',
          );
          heading.setAttribute('aria-keyshortcuts', 'Enter Space');
          // 1.7.317: vínculo explícito entre faixa e campo para tecnologia assistiva.
          if (!input.id)
            input.id =
              'sage-image-field-' +
              (heading === sageAltSection ? 'alt' : 'caption') +
              '-' +
              String(b.id || 'widget').replace(/[^a-zA-Z0-9_-]/g, '');
          heading.setAttribute('aria-controls', input.id);
          input.setAttribute('aria-keyshortcuts', 'Escape');
          heading.title = 'Clique ou pressione Enter ou Espaço para editar este campo';
          heading.style.cursor = 'pointer';
          // 1.7.312: indicar visualmente como ativar uma faixa selecionada pelo teclado.
          const keyboardHint = make(
            'span',
            { className: 'sage-image-keyboard-hint' },
            ' · ENTER OU ESPAÇO · ESC SAI',
          );
          keyboardHint.style.cssText = 'display:none;font-weight:800;color:' + color + ';';
          heading.appendChild(keyboardHint);
          heading.addEventListener('focus', () => {
            keyboardHint.style.display = 'inline';
            heading.style.outline = '2px dashed ' + color;
            heading.style.outlineOffset = '2px';
          });
          heading.addEventListener('blur', () => {
            keyboardHint.style.display = 'none';
            if (document.activeElement !== input) {
              heading.style.outline = '';
              heading.style.outlineOffset = '';
            }
          });
          heading.addEventListener('click', () => input.focus());
          heading.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
              event.preventDefault();
              input.focus();
            }
            // 1.7.313: Esc retira o foco da faixa, sem alterar o conteúdo dos campos.
            else if (event.key === 'Escape') {
              event.preventDefault();
              heading.blur();
            }
          });
          const show = () => {
            keyboardHint.style.display = 'none';
            marker.style.display = 'inline';
            heading.style.outline = '2px solid ' + color;
            heading.style.outlineOffset = '2px';
          };
          const hide = () => {
            marker.style.display = 'none';
            heading.style.outline = '';
            heading.style.outlineOffset = '';
          };
          // 1.7.315: Esc dentro do campo retorna à faixa correspondente, sem mudar o texto.
          input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
              event.preventDefault();
              event.stopPropagation();
              heading.focus();
            }
          });
          input.addEventListener('focus', show);
          input.addEventListener('blur', hide);
          if (document.activeElement === input) show();
        };
        sageAttachImageFieldFocus(sageAltInput, sageAltSection, '#1d4ed8');
        const sageAltCount = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        // 1.7.318: a faixa azul também mostra a contagem do texto alternativo.
        const sageAltCountInHeading = make('span', { className: 'sage-image-alt-count' }, '');
        sageAltCountInHeading.style.cssText =
          'display:block;font-weight:600;font-size:11px;color:#1d4ed8;margin-top:3px;';
        sageAltSection.appendChild(sageAltCountInHeading);
        const sageAltStatus = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        sageAltStatus.style.cssText = 'font-size:12px;margin:3px 0 6px;color:#475569;';
        const sageUpdateAltCount = () => {
          const value = sageAltInput.value || '';
          const count = Array.from(value).length;
          const words = value.trim() ? value.trim().split(/\s+/u).length : 0;
          const summary =
            count +
            ' ' +
            (count === 1 ? 'caractere' : 'caracteres') +
            ' · ' +
            words +
            ' ' +
            (words === 1 ? 'palavra' : 'palavras');
          sageAltCount.textContent = 'Texto alternativo: ' + summary + '.';
          sageAltCountInHeading.textContent = summary + ' no texto alternativo';
          sageAltStatus.textContent = value.trim()
            ? '✓ ACESSIBILIDADE: descrição preenchida.'
            : 'ℹ ACESSIBILIDADE: sem descrição. Imagens informativas precisam de texto alternativo; imagens decorativas podem ficar sem texto.';
          sageAltStatus.style.color = value.trim() ? '#15803d' : '#92400e';
          sageAltStatus.style.fontWeight = '600';
        };
        sageAltInput.addEventListener('input', sageUpdateAltCount);
        sageUpdateAltCount();
        panel.appendChild(sageAltCount);
        panel.appendChild(sageAltStatus);
        // 1.7.329: diferença de caracteres no texto alternativo nesta sessão.
        const sageAltDifference = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        sageAltDifference.style.cssText = 'font-size:12px;color:#475569;margin:3px 0 8px;';
        // 1.7.333: sinalizar alterações de conteúdo, mesmo sem alteração nas contagens.
        const sageAltContentState = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        sageAltContentState.style.cssText = 'font-size:12px;margin:3px 0 8px;font-weight:600;';
        const sageUpdateAltContentState = () => {
          const changed = sageAltInput.value !== sageAltOriginalText;
          sageAltContentState.textContent = changed
            ? 'Texto alternativo: diferente do início da edição.'
            : 'Texto alternativo: igual ao início da edição.';
          sageAltContentState.style.color = changed ? '#92400e' : '#15803d';
        };
        sageAltInput.addEventListener('input', sageUpdateAltContentState);
        sageUpdateAltContentState();
        panel.appendChild(sageAltContentState);
        const sageOriginalAltLength = Array.from(sageAltOriginalText).length;
        // 1.7.330: comparar também a quantidade de palavras desta sessão.
        const sageCountAltWords = (value) => (value.trim() ? value.trim().split(/\s+/u).length : 0);
        const sageOriginalAltWords = sageCountAltWords(sageAltOriginalText);
        const sageUpdateAltDifference = () => {
          const difference = Array.from(sageAltInput.value || '').length - sageOriginalAltLength;
          const wordDifference = sageCountAltWords(sageAltInput.value || '') - sageOriginalAltWords;
          const characterMessage =
            difference === 0
              ? 'nenhuma diferença de caracteres'
              : Math.abs(difference) +
                ' ' +
                (Math.abs(difference) === 1 ? 'caractere' : 'caracteres') +
                (difference > 0
                  ? ' acrescentado' + (Math.abs(difference) === 1 ? '' : 's')
                  : ' removido' + (Math.abs(difference) === 1 ? '' : 's'));
          const wordMessage =
            wordDifference === 0
              ? 'nenhuma diferença de palavras'
              : Math.abs(wordDifference) +
                ' ' +
                (Math.abs(wordDifference) === 1 ? 'palavra' : 'palavras') +
                (wordDifference > 0
                  ? ' acrescentada' + (Math.abs(wordDifference) === 1 ? '' : 's')
                  : ' removida' + (Math.abs(wordDifference) === 1 ? '' : 's'));
          sageAltDifference.textContent =
            'Texto alternativo: ' +
            characterMessage +
            '; ' +
            wordMessage +
            ' nesta sessão.' +
            (sageAltInput.value !== sageAltOriginalText && difference === 0 && wordDifference === 0
              ? ' O texto foi modificado, embora as contagens sejam iguais.'
              : '');
        };
        sageAltInput.addEventListener('input', sageUpdateAltDifference);
        sageUpdateAltDifference();
        panel.appendChild(sageAltDifference);
        // 1.7.327: restaurar somente o texto alternativo inicial da sessão, sem salvar.
        const sageRestoreAltButton = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Restaurar texto alternativo',
        );
        // 1.7.337: o rótulo de alterações pendentes deve caber em painéis estreitos.
        sageRestoreAltButton.style.cssText =
          'display:block;max-width:100%;width:100%;height:auto;min-height:36px;white-space:normal;overflow-wrap:anywhere;line-height:1.4;padding:8px 10px;text-align:center;box-sizing:border-box;';
        const sageRestoreAltHelp = make(
          'p',
          { className: 'description' },
          'Restaura o texto alternativo de quando este widget foi aberto. Não altera a legenda.',
        );
        // 1.7.328: confirmação acessível, apresentada somente após restaurar.
        const sageRestoreAltFeedback = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        sageRestoreAltFeedback.style.cssText = 'color:#15803d;font-weight:600;margin:4px 0;';
        sageAltInput.addEventListener('input', () => {
          sageRestoreAltFeedback.textContent = '';
        });
        // 1.7.334: a disponibilidade do botão depende do conteúdo real,
        // não da quantidade de caracteres ou palavras.
        const sageUpdateRestoreAltButton = () => {
          const changed = sageAltInput.value !== sageAltOriginalText;
          sageRestoreAltButton.disabled = !changed;
          // 1.7.336: explicitar no próprio botão quando há conteúdo a restaurar.
          sageRestoreAltButton.textContent = changed
            ? 'Restaurar texto alternativo · alterações pendentes'
            : 'Restaurar texto alternativo';
          sageRestoreAltButton.setAttribute('aria-disabled', changed ? 'false' : 'true');
        };
        sageAltInput.addEventListener('input', () => {
          sageUpdateAltContentState();
          sageUpdateRestoreAltButton();
        });
        sageRestoreAltButton.addEventListener('click', () => {
          // 1.7.331: acionar o mesmo fluxo de atualização usado ao digitar,
          // incluindo contadores, diferença de palavras, estado do botão e prévia.
          sageAltInput.value = sageAltOriginalText;
          sageAltInput.dispatchEvent(new Event('input', { bubbles: true }));
          // 1.7.335: confirmar também os valores recuperados, mantendo o retorno acessível.
          const restoredCount = Array.from(sageAltInput.value || '').length;
          const restoredWords = sageCountAltWords(sageAltInput.value || '');
          sageRestoreAltFeedback.textContent =
            '✓ Texto alternativo restaurado · ' +
            restoredCount +
            ' ' +
            (restoredCount === 1 ? 'caractere' : 'caracteres') +
            ' · ' +
            restoredWords +
            ' ' +
            (restoredWords === 1 ? 'palavra' : 'palavras') +
            '.';
        });
        sageAltInput.addEventListener('focus', sageUpdateRestoreAltButton);
        sageUpdateRestoreAltButton();
        panel.appendChild(sageRestoreAltButton);
        panel.appendChild(sageRestoreAltFeedback);
        panel.appendChild(sageRestoreAltHelp);
        // 1.7.326: orientação única, sem repetição, distinguindo descrição e legenda.
        panel.appendChild(
          make(
            'p',
            { className: 'description' },
            'DICA DE ACESSIBILIDADE: descreva com clareza o conteúdo importante da imagem para leitores de tela. Não há limite obrigatório de caracteres. Esse texto não aparece como legenda abaixo da foto.',
          ),
        );
        const sageCaptionSection = make(
          'p',
          { role: 'heading', 'aria-level': '3' },
          '2 · LEGENDA — texto visível abaixo da foto',
        );
        sageCaptionSection.classList.add('sage-image-field-caption');
        sageCaptionSection.style.cssText =
          'border-left:4px solid #15803d;background:#f0fdf4;padding:8px 10px;font-weight:700;font-size:12px;margin:16px 0 8px;line-height:1.5;';
        panel.appendChild(sageCaptionSection);
        textField(panel, b, 'imageCaption', 'Legenda da imagem (visível abaixo da foto)');
        const sageCaptionTextInput = panel.lastElementChild.querySelector('input');
        sageAttachImageFieldFocus(sageCaptionTextInput, sageCaptionSection, '#166534');
        // 1.7.319: mesma contagem da legenda, visível também na faixa verde.
        const sageCaptionCountInHeading = make(
          'span',
          { className: 'sage-image-caption-count' },
          '',
        );
        sageCaptionCountInHeading.style.cssText =
          'display:block;font-weight:600;font-size:11px;color:#166534;margin-top:3px;';
        sageCaptionSection.appendChild(sageCaptionCountInHeading);
        const sageCaptionInitialText = sageCaptionTextInput.value;

        const sageCaptionCharCount = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        const sageCaptionLengthAdvice = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        const sageCaptionRemaining = make('p', { className: 'description' }, '');
        // 1.7.288: situação explícita do comprimento para facilitar a leitura.
        const sageCaptionStatus = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        const sageCaptionProgress = make('div', {
          role: 'progressbar',
          'aria-label': 'Comprimento da legenda',
          'aria-valuemin': '0',
          'aria-valuemax': '80',
          'aria-valuenow': '0',
        });
        sageCaptionProgress.style.cssText =
          'width:100%;height:10px;border-radius:5px;background:#e2e8f0;overflow:hidden;margin:6px 0;';
        const sageCaptionProgressFill = make('div', {});
        sageCaptionProgressFill.style.cssText =
          'height:100%;width:0%;background:#15803d;transition:width .15s ease;';
        sageCaptionProgress.appendChild(sageCaptionProgressFill);
        // 1.7.291: dica visível e acessível, independente do tooltip nativo do browser.
        const sageCaptionProgressTip = make('p', { className: 'description', role: 'status' }, '');
        sageCaptionProgressTip.style.cssText =
          'display:none;padding:7px 9px;margin:2px 0 6px;background:#eff6ff;border:1px solid #93c5fd;border-radius:5px;color:#1e40af;font-size:12px;line-height:1.4;overflow-wrap:anywhere;';
        // 1.7.298: estado legível da dica, sem depender exclusivamente de cores.
        const sageCaptionTipState = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          'Dica fechada',
        );
        sageCaptionTipState.style.cssText = 'font-size:12px;color:#475569;margin:2px 0 4px;';
        const sageShowProgressTip = () => {
          sageCaptionProgressTip.textContent =
            sageCaptionProgress.getAttribute('data-sage-hint') || '';
          sageCaptionProgressTip.style.display = 'block';
          sageCaptionProgress.setAttribute('aria-expanded', 'true');
          sageCaptionTipState.textContent =
            'Dica aberta · ' +
            Array.from(String(sageCaptionTextInput.value || '')).length +
            ' caracteres · ' +
            String(sageCaptionTextInput.value || '')
              .trim()
              .split(/\s+/u)
              .filter(Boolean).length +
            ' palavras';
        };
        const sageHideProgressTip = () => {
          sageCaptionProgressTip.style.display = 'none';
          sageCaptionProgress.setAttribute('aria-expanded', 'false');
          sageCaptionTipState.textContent =
            'Dica fechada · ' +
            Array.from(String(sageCaptionTextInput.value || '')).length +
            ' caracteres · ' +
            String(sageCaptionTextInput.value || '')
              .trim()
              .split(/\s+/u)
              .filter(Boolean).length +
            ' palavras';
        };
        // 1.7.297: o estado aberto/fechado da dica também é comunicado a leitores de tela.
        sageCaptionProgress.setAttribute('aria-expanded', 'false');
        sageCaptionProgress.tabIndex = 0;
        sageCaptionProgress.addEventListener('mouseenter', sageShowProgressTip);
        sageCaptionProgress.addEventListener('mouseleave', sageHideProgressTip);
        sageCaptionProgress.addEventListener('focus', () => {
          sageShowProgressTip();
          sageCaptionProgress.style.outline = '2px solid #2563eb';
          sageCaptionProgress.style.outlineOffset = '3px';
        });
        sageCaptionProgress.addEventListener('blur', () => {
          sageHideProgressTip();
          sageCaptionProgress.style.outline = '';
          sageCaptionProgress.style.outlineOffset = '';
        });
        // 1.7.292: Esc oculta a dica com a barra focada, sem afetar o valor do campo.
        sageCaptionProgress.addEventListener('keydown', (e) => {
          if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            sageHideProgressTip();
          }
          // 1.7.296: Enter e Espaço permitem reabrir/fechar a dica sem mouse.
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            e.stopPropagation();
            if (sageCaptionProgressTip.style.display === 'none') sageShowProgressTip();
            else sageHideProgressTip();
          }
        });
        // 1.7.293: instrução visível de uso da dica, inclusive por teclado.
        const sageCaptionProgressHelp = make(
          'p',
          { className: 'description' },
          'Dica da barra: passe o mouse ou use Tab para ver a contagem. Enter ou Espaço alternam a dica; Esc fecha.',
        );
        sageCaptionProgressHelp.style.cssText =
          'font-size:12px;color:#475569;margin:2px 0 7px;line-height:1.4;';
        const sageRefreshCaptionCount = () => {
          const count = Array.from(String(sageCaptionTextInput.value || '')).length;
          sageCaptionCharCount.textContent =
            count + ' caractere' + (count === 1 ? '' : 's') + ' na legenda';
          // 1.7.320: mostrar caracteres e palavras juntos na identificação verde.
          const headingWords = String(sageCaptionTextInput.value || '')
            .trim()
            .split(/\s+/u)
            .filter(Boolean).length;
          sageCaptionCountInHeading.textContent =
            count +
            ' caractere' +
            (count === 1 ? '' : 's') +
            ' · ' +
            headingWords +
            ' palavra' +
            (headingWords === 1 ? '' : 's') +
            ' na legenda';
          sageCaptionProgressFill.style.width = Math.min(100, (count / 80) * 100) + '%';
          sageCaptionProgressFill.style.backgroundColor =
            count > 80 ? '#b91c1c' : count >= 65 ? '#ca8a04' : '#15803d';
          // 1.7.289: leitores de tela recebem o valor real mesmo acima da referência.
          sageCaptionProgress.setAttribute('aria-valuemax', String(Math.max(80, count)));
          sageCaptionProgress.setAttribute('aria-valuenow', String(count));
          // 1.7.290: dica visivel ao passar o mouse e descricao acessivel da quantidade real.
          const sageProgressState =
            count > 80
              ? 'acima da recomendação'
              : count === 80
                ? 'no valor recomendado'
                : 'dentro da recomendação';
          const sageTipWords = String(sageCaptionTextInput.value || '')
            .trim()
            .split(/\s+/u)
            .filter(Boolean).length;
          const sageProgressHint =
            count +
            ' caracteres · ' +
            sageTipWords +
            ' palavra' +
            (sageTipWords === 1 ? '' : 's') +
            ' — ' +
            sageProgressState +
            ' (80 é apenas uma referência).';
          // 1.7.294: dica própria, sem o tooltip nativo duplicado.
          sageCaptionProgress.removeAttribute('title');
          sageCaptionProgress.setAttribute('data-sage-hint', sageProgressHint);
          if (sageCaptionProgressTip.style.display !== 'none')
            sageCaptionProgressTip.textContent = sageProgressHint;
          sageCaptionTipState.textContent =
            (sageCaptionProgressTip.style.display !== 'none'
              ? 'Dica aberta · '
              : 'Dica fechada · ') +
            count +
            ' caracteres · ' +
            sageTipWords +
            ' palavras';
          sageCaptionProgress.setAttribute(
            'aria-valuetext',
            count +
              ' caracteres; recomendação de até 80' +
              (count > 80 ? '; ' + (count - 80) + ' acima da recomendação' : '') +
              '.',
          );
          const tooLong = count > 80;
          sageCaptionStatus.textContent = tooLong
            ? 'SITUAÇÃO: acima da recomendação'
            : count === 80
              ? 'SITUAÇÃO: no valor recomendado'
              : 'SITUAÇÃO: dentro da recomendação';
          sageCaptionStatus.style.color = tooLong
            ? '#a12a22'
            : count === 80
              ? '#92400e'
              : '#15803d';
          sageCaptionStatus.style.fontWeight = '700';
          sageCaptionLengthAdvice.textContent = tooLong
            ? 'Legenda longa: considere resumir. Você pode continuar escrevendo; 80 caracteres é apenas uma recomendação.'
            : count === 80
              ? 'Você atingiu exatamente os 80 caracteres recomendados. Este valor não impede a digitação.'
              : 'Até 80 caracteres é uma boa referência.';
          sageCaptionRemaining.textContent = tooLong
            ? count - 80 + ' caractere' + (count - 80 === 1 ? '' : 's') + ' acima da recomendação.'
            : 80 -
              count +
              ' caractere' +
              (80 - count === 1 ? '' : 's') +
              ' até a recomendação de 80.';
          sageCaptionLengthAdvice.style.color = tooLong ? '#a12a22' : '';
          sageCaptionLengthAdvice.style.fontWeight = tooLong ? '700' : 'normal';
          sageCaptionLengthAdvice.style.marginTop = '2px';
        };
        sageCaptionTextInput.addEventListener('input', () => {
          sageRefreshCaptionCount();
          if (sageCaptionProgress.getAttribute('aria-expanded') === 'true') sageShowProgressTip();
          else sageHideProgressTip();
        });
        panel.appendChild(
          make(
            'p',
            { className: 'description sage-caption-metric-label' },
            'CARACTERES · referência de até 80',
          ),
        );
        panel.appendChild(sageCaptionCharCount);
        panel.appendChild(sageCaptionProgress);
        panel.appendChild(sageCaptionProgressTip);
        panel.appendChild(sageCaptionTipState);
        panel.appendChild(sageCaptionProgressHelp);
        panel.appendChild(sageCaptionStatus);
        panel.appendChild(sageCaptionLengthAdvice);
        panel.appendChild(sageCaptionRemaining);
        sageRefreshCaptionCount();
        sageHideProgressTip();
        // 1.7.283: contador de palavras apenas na interface; não modifica a legenda salva.
        const sageCaptionWordCount = make(
          'p',
          { className: 'description', 'aria-live': 'polite' },
          '',
        );
        const sageRefreshCaptionWords = () => {
          const value = String(sageCaptionTextInput.value || '').trim();
          const words = value ? value.split(/\s+/u).length : 0;
          sageCaptionWordCount.textContent =
            words + ' palavra' + (words === 1 ? '' : 's') + ' na legenda';
        };
        sageCaptionTextInput.addEventListener('input', sageRefreshCaptionWords);
        panel.appendChild(
          make(
            'p',
            { className: 'description sage-caption-metric-label' },
            'PALAVRAS · contagem e diferença',
          ),
        );
        panel.appendChild(sageCaptionWordCount);
        sageRefreshCaptionWords();
        // 1.7.284: diferenca de palavras em relacao ao texto quando o widget foi aberto.
        const sageCaptionInitialWords = String(sageCaptionInitialText || '')
          .trim()
          .split(/\s+/u)
          .filter(Boolean).length;
        const sageCaptionWordDelta = make('p', { className: 'description' }, '');
        const sageRefreshCaptionWordDelta = () => {
          const current = String(sageCaptionTextInput.value || '')
            .trim()
            .split(/\s+/u)
            .filter(Boolean).length;
          const delta = current - sageCaptionInitialWords;
          sageCaptionWordDelta.textContent =
            delta === 0
              ? 'Mesma quantidade de palavras ao abrir o widget.'
              : delta > 0
                ? delta +
                  ' palavra' +
                  (delta === 1 ? ' acrescentada' : 's acrescentadas') +
                  ' neste painel.'
                : -delta +
                  ' palavra' +
                  (delta === -1 ? ' removida' : 's removidas') +
                  ' neste painel.';
        };
        sageCaptionTextInput.addEventListener('input', sageRefreshCaptionWordDelta);
        panel.appendChild(sageCaptionWordDelta);
        sageRefreshCaptionWordDelta();
        const sageCaptionUndoTest = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Desfazer texto de teste',
        );
        // 1.7.278: indica quando a restauração é útil; nunca altera outros campos.
        const sageUpdateUndoAvailability = () => {
          sageCaptionUndoTest.disabled = sageCaptionTextInput.value === sageCaptionInitialText;
          sageCaptionUndoTest.title = sageCaptionUndoTest.disabled
            ? 'A legenda ainda não foi alterada neste painel.'
            : 'Restaurar a legenda de quando este widget foi aberto.';
        };
        const sageUndoStatus = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          '',
        );
        // 1.7.282: diferença de tamanho em relação ao texto ao abrir o widget.
        const sageCaptionChangeDelta = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          'Nenhuma alteração de caracteres nesta sessão.',
        );
        const sageUpdateCaptionDelta = () => {
          const difference =
            Array.from(sageCaptionTextInput.value).length -
            Array.from(sageCaptionInitialText).length;
          sageCaptionChangeDelta.textContent =
            difference === 0
              ? sageCaptionTextInput.value === sageCaptionInitialText
                ? 'Nenhuma alteração de caracteres nesta sessão.'
                : 'Texto modificado, mantendo a mesma quantidade de caracteres.'
              : difference > 0
                ? difference +
                  ' caractere' +
                  (difference === 1 ? ' acrescentado.' : 's acrescentados.')
                : -difference + ' caractere' + (difference === -1 ? ' removido.' : 's removidos.');
        };
        sageCaptionTextInput.addEventListener('input', () => {
          sageUpdateUndoAvailability();
          sageUpdateCaptionDelta();
          sageUndoStatus.textContent = sageCaptionUndoTest.disabled
            ? ''
            : 'Texto alterado neste painel. Use Desfazer texto de teste para restaurar.';
        });
        sageCaptionUndoTest.addEventListener('click', () => {
          if (sageCaptionUndoTest.disabled) return;
          sageCaptionTextInput.value = sageCaptionInitialText;
          sageCaptionTextInput.dispatchEvent(new Event('input', { bubbles: true }));
          sageRefreshCaptionCount();
          sageUpdateUndoAvailability();
          sageUndoStatus.textContent =
            'Legenda restaurada para o texto de quando este widget foi aberto.';
          // 1.7.280: devolve o foco ao campo para continuar editando sem outro clique.
          sageCaptionTextInput.focus();
          sageCaptionTextInput.setSelectionRange(
            sageCaptionTextInput.value.length,
            sageCaptionTextInput.value.length,
          );
        });
        sageUpdateUndoAvailability();
        panel.appendChild(sageCaptionUndoTest);
        panel.appendChild(sageUndoStatus);
        panel.appendChild(sageCaptionChangeDelta);
        panel.appendChild(
          make(
            'p',
            { className: 'description' },
            'Restaura o texto que estava na legenda quando você abriu este widget. Para guardar a alteração, use Salvar.',
          ),
        );

        const sageCaptionAlignSelect = selectField(
          panel,
          b,
          'imageCaptionAlign',
          'Alinhamento da legenda',
          [
            ['center', 'Centralizada'],
            ['left', 'À esquerda'],
            ['right', 'À direita'],
          ],
        );
        selectField(panel, b, 'imageCaptionSize', 'Tamanho da legenda', [
          ['12', 'Pequeno (12 px)'],
          ['14', 'Normal (14 px)'],
          ['16', 'Médio (16 px)'],
          ['18', 'Grande (18 px)'],
          ['20', 'Extra grande (20 px)'],
        ]);
        selectField(panel, b, 'imageCaptionLetterSpacing', 'Espaçamento entre letras da legenda', [
          ['0', 'Normal (0 px)'],
          ['1', 'Leve (1 px)'],
          ['2', 'Médio (2 px)'],
          ['3', 'Amplo (3 px)'],
        ]);
        selectField(panel, b, 'imageCaptionLineHeight', 'Altura da linha da legenda', [
          ['120', 'Compacta (1,2)'],
          ['140', 'Padrão (1,4)'],
          ['160', 'Confortável (1,6)'],
          ['180', 'Ampla (1,8)'],
          ['200', 'Extra ampla (2,0)'],
        ]);
        const sageCaptionFontSelect = selectField(
          panel,
          b,
          'imageCaptionFont',
          'Fonte da legenda',
          [
            ['inherit', 'Padrão do tema'],
            ['arial', 'Arial'],
            ['georgia', 'Georgia'],
            ['verdana', 'Verdana'],
            ['tahoma', 'Tahoma'],
            ['trebuchet', 'Trebuchet MS'],
            ['times', 'Times New Roman'],
            ['courier', 'Courier New'],
            ['palatino', 'Palatino Linotype'],
            ['segoe', 'Segoe UI'],
            ['lucida', 'Lucida Sans Unicode'],
            ['impact', 'Impact'],
            ['system', 'Fonte do sistema (automática)'],
          ],
        );
        // 1.7.259: amostra visual da fonte no painel, sem alterar o conteúdo salvo.
        const sageFontPreview = make('div', { className: 'sage-caption-font-preview' }, '');
        let sageCaptionCompareOriginal = false;
        const sageFontFamilies = {
          inherit: 'inherit',
          arial: 'Arial, sans-serif',
          georgia: 'Georgia, serif',
          verdana: 'Verdana, sans-serif',
          tahoma: 'Tahoma, sans-serif',
          trebuchet: '"Trebuchet MS", sans-serif',
          times: '"Times New Roman", serif',
          courier: '"Courier New", monospace',
          palatino: '"Palatino Linotype", Palatino, serif',
          segoe: '"Segoe UI", sans-serif',
          lucida: '"Lucida Sans Unicode", sans-serif',
          impact: 'Impact, sans-serif',
          system: 'system-ui, sans-serif',
        };
        const sageUpdateFontPreview = () => {
          sageFontPreview.style.fontFamily =
            sageFontFamilies[sageCaptionFontSelect.value] || 'inherit';
          sageFontPreview.style.textAlign = ['left', 'center', 'right'].includes(
            sageCaptionAlignSelect.value,
          )
            ? sageCaptionAlignSelect.value
            : 'center';
          sageFontPreview.style.color = /^#[0-9a-fA-F]{6}$/.test(b.imageCaptionColor || '')
            ? b.imageCaptionColor
            : 'inherit';
          sageFontPreview.style.backgroundColor = /^#[0-9a-fA-F]{6}$/.test(
            b.imageCaptionBackground || '',
          )
            ? b.imageCaptionBackground
            : 'transparent';
          sageFontPreview.textContent =
            String(b.imageCaption || '').trim() || 'Sage Page Builder — exemplo de legenda';
          sageFontPreview.style.fontWeight = b.imageCaptionWeight === 'bold' ? 'bold' : 'normal';
          sageFontPreview.style.fontStyle = b.imageCaptionStyle === 'italic' ? 'italic' : 'normal';
          sageFontPreview.style.textTransform = b.imageCaptionTransform || 'none';
          sageFontPreview.style.textDecoration =
            b.imageCaptionDecoration === 'underline' ? 'underline' : 'none';
          sageFontPreview.style.letterSpacing =
            Math.max(0, Math.min(3, Number(b.imageCaptionLetterSpacing) || 0)) + 'px';
          sageFontPreview.style.lineHeight = (
            Math.max(100, Math.min(250, Number(b.imageCaptionLineHeight) || 140)) / 100
          ).toString();
          sageFontPreview.style.padding =
            Math.max(0, Math.min(16, Number(b.imageCaptionPadding) || 0)) + 'px';
          sageFontPreview.style.borderRadius =
            Math.max(0, Math.min(24, Number(b.imageCaptionRadius) || 0)) + 'px';
          const sageBorderWidth = Math.max(0, Math.min(3, Number(b.imageCaptionBorder) || 0));
          sageFontPreview.style.border =
            sageBorderWidth +
            'px ' +
            (['solid', 'dashed', 'dotted', 'double'].includes(b.imageCaptionBorderStyle)
              ? b.imageCaptionBorderStyle
              : 'solid') +
            ' ' +
            (/^#[0-9a-fA-F]{6}$/.test(b.imageCaptionBorderColor || '')
              ? b.imageCaptionBorderColor
              : '#64748b');
          sageFontPreview.style.boxSizing = 'border-box';
          if (sageCaptionCompareOriginal) {
            sageFontPreview.style.fontFamily = 'inherit';
            sageFontPreview.style.fontWeight = 'normal';
            sageFontPreview.style.fontStyle = 'normal';
            sageFontPreview.style.textDecoration = 'none';
            sageFontPreview.style.textTransform = 'none';
            sageFontPreview.style.letterSpacing = 'normal';
            sageFontPreview.style.lineHeight = '1.4';
            sageFontPreview.style.color = 'inherit';
            sageFontPreview.style.backgroundColor = 'transparent';
            sageFontPreview.style.border = 'none';
            sageFontPreview.style.borderRadius = '0';
            sageFontPreview.style.padding = '0';
            sageFontPreview.style.textAlign = 'left';
          }
        };
        sageCaptionFontSelect.addEventListener('change', sageUpdateFontPreview);
        sageCaptionAlignSelect.addEventListener('change', sageUpdateFontPreview);
        panel.appendChild(sageFontPreview);
        sageUpdateFontPreview();
        const sageCaptionModeLabel = make(
          'p',
          { className: 'description', role: 'status', 'aria-live': 'polite' },
          'Visualizando: aparência personalizada',
        );
        panel.appendChild(sageCaptionModeLabel);
        const sageCompareCaptionBtn = make(
          'button',
          {
            type: 'button',
            className: 'button button-secondary sage-caption-compare-button',
            'aria-pressed': 'false',
            'aria-describedby': 'sage-caption-compare-help',
          },
          'Comparar com aparência original',
        );
        sageCompareCaptionBtn.addEventListener('click', () => {
          sageCaptionCompareOriginal = !sageCaptionCompareOriginal;
          sageCompareCaptionBtn.textContent = sageCaptionCompareOriginal
            ? 'Voltar à prévia personalizada'
            : 'Comparar com aparência original';
          sageCompareCaptionBtn.setAttribute(
            'aria-pressed',
            sageCaptionCompareOriginal ? 'true' : 'false',
          );
          sageCaptionModeLabel.textContent = sageCaptionCompareOriginal
            ? 'Visualizando: aparência original (comparação)'
            : 'Visualizando: aparência personalizada';
          sageUpdateFontPreview();
        });
        sageCompareCaptionBtn.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && sageCaptionCompareOriginal) {
            e.preventDefault();
            e.stopPropagation();
            sageCaptionCompareOriginal = false;
            sageCompareCaptionBtn.textContent = 'Comparar com aparência original';
            sageCompareCaptionBtn.setAttribute('aria-pressed', 'false');
            sageCaptionModeLabel.textContent = 'Visualizando: aparência personalizada';
            sageUpdateFontPreview();
          }
        });
        panel.appendChild(sageCompareCaptionBtn);
        panel.appendChild(
          make(
            'p',
            { className: 'description', id: 'sage-caption-compare-help' },
            'A comparação altera apenas a amostra; não muda a legenda salva. Tab e Enter alternam os modos; Esc retorna à aparência personalizada.',
          ),
        );
        panel.addEventListener('change', () => queueMicrotask(sageUpdateFontPreview));
        let sageResetCaptionFont = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Restaurar fonte padrão da legenda',
        );
        sageResetCaptionFont.addEventListener('click', () => {
          b.imageCaptionFont = 'inherit';
          sageCaptionFontSelect.value = 'inherit';
          sageUpdateFontPreview();
          sync();
          refreshBlock();
        });
        panel.appendChild(sageResetCaptionFont);
        selectField(panel, b, 'imageCaptionTransform', 'Maiúsculas e minúsculas da legenda', [
          ['none', 'Original'],
          ['uppercase', 'MAIÚSCULAS'],
          ['lowercase', 'minúsculas'],
          ['capitalize', 'Iniciais maiúsculas'],
        ]);
        selectField(panel, b, 'imageCaptionWeight', 'Peso da legenda', [
          ['normal', 'Normal'],
          ['bold', 'Negrito'],
        ]);
        selectField(panel, b, 'imageCaptionStyle', 'Estilo da legenda', [
          ['normal', 'Normal'],
          ['italic', 'Itálico'],
        ]);
        selectField(panel, b, 'imageCaptionDecoration', 'Sublinhado da legenda', [
          ['none', 'Sem sublinhado'],
          ['underline', 'Sublinhado'],
        ]);
        selectField(panel, b, 'imageCaptionGap', 'Espaço entre imagem e legenda', [
          ['0', 'Sem espaço (0 px)'],
          ['4', 'Muito pequeno (4 px)'],
          ['8', 'Padrão (8 px)'],
          ['12', 'Médio (12 px)'],
          ['16', 'Grande (16 px)'],
          ['24', 'Extra grande (24 px)'],
        ]);
        selectField(panel, b, 'imageCaptionPadding', 'Espaçamento interno da legenda', [
          ['0', 'Sem espaço (0 px)'],
          ['4', 'Pequeno (4 px)'],
          ['6', 'Padrão (6 px)'],
          ['8', 'Médio (8 px)'],
          ['12', 'Grande (12 px)'],
          ['16', 'Extra grande (16 px)'],
        ]);
        selectField(panel, b, 'imageCaptionRadius', 'Cantos arredondados da legenda', [
          ['0', 'Retos (0 px)'],
          ['4', 'Suave (4 px)'],
          ['8', 'Pequeno (8 px)'],
          ['12', 'Médio (12 px)'],
          ['16', 'Grande (16 px)'],
          ['24', 'Muito arredondado (24 px)'],
        ]);
        selectField(panel, b, 'imageCaptionBorder', 'Borda da legenda', [
          ['0', 'Sem borda'],
          ['1', 'Fina (1 px)'],
          ['2', 'Média (2 px)'],
          ['3', 'Grossa (3 px)'],
        ]);
        selectField(panel, b, 'imageCaptionBorderStyle', 'Estilo da borda da legenda', [
          ['solid', 'Contínua'],
          ['dashed', 'Tracejada'],
          ['dotted', 'Pontilhada'],
          ['double', 'Dupla'],
        ]);
        {
          const borderLine = make('label', {}, 'Cor da borda da legenda (HEX)');
          const current = /^#[0-9a-fA-F]{6}$/.test(b.imageCaptionBorderColor || '')
            ? b.imageCaptionBorderColor
            : '#64748b';
          const picker = make('input', { type: 'color' });
          picker.value = current;
          const hex = make('input', { type: 'text', placeholder: '#64748B', maxlength: '7', 'aria-label': 'Cor da borda da legenda em hexadecimal' });
          hex.value = current;
          borderLine.appendChild(picker);
          borderLine.appendChild(hex);
          panel.appendChild(borderLine);
          const applyBorderColor = (v) => {
            if (!/^#[0-9a-fA-F]{6}$/.test(v)) return;
            b.imageCaptionBorderColor = v;
            picker.value = v;
            hex.value = v;
            sync();
            refreshBlock();
          };
          picker.addEventListener('input', () => applyBorderColor(picker.value));
          hex.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
              e.preventDefault();
              e.stopPropagation();
              hex.blur();
            }
          });
          hex.addEventListener('change', () => {
            let v = hex.value.trim();
            if (/^[0-9a-fA-F]{6}$/.test(v)) v = '#' + v;
            if (/^#[0-9a-fA-F]{6}$/.test(v)) applyBorderColor(v);
            else hex.value = b.imageCaptionBorderColor || '#64748b';
          });
        }
        panel.appendChild(
          make(
            'p',
            { className: 'description sage-caption-color-help' },
            'FUNDO: altera a faixa atras das palavras, nao as letras.',
          ),
        );
        selectField(panel, b, 'imageCaptionBackground', 'Fundo da legenda', [
          ['transparent', 'Sem fundo'],
          ['#fff3cd', 'Amarelo suave'],
          ['#e8f3ff', 'Azul claro'],
          ['#f0f0f0', 'Cinza claro'],
          ['custom', 'Personalizada (HEX)'],
        ]);
        {
          const chosenBg = b.imageCaptionBackground || 'transparent';
          const bgLabel = Array.from(panel.querySelectorAll('label')).find(
            (el) => el.textContent.indexOf('Fundo da legenda') === 0,
          );
          const bgSelect = bgLabel && bgLabel.querySelector('select');
          if (bgSelect) {
            const bgPresets = ['#fff3cd', '#e8f3ff', '#f0f0f0'];
            if (/^#[0-9a-fA-F]{6}$/.test(chosenBg) && !bgPresets.includes(chosenBg.toLowerCase()))
              bgSelect.value = 'custom';
            const bgLine = make('label', {}, 'Cor personalizada do fundo (HEX #RRGGBB)');
            const bgPicker = make('input', { type: 'color' });
            bgPicker.value = /^#[0-9a-fA-F]{6}$/.test(chosenBg) ? chosenBg : '#fff3cd';
            const bgHex = make('input', { type: 'text', placeholder: '#FFF3CD', maxlength: '7', 'aria-label': 'Cor personalizada do fundo da legenda em hexadecimal' });
            bgHex.value = /^#[0-9a-fA-F]{6}$/.test(chosenBg) ? chosenBg : '';
            bgLine.appendChild(bgPicker);
            bgLine.appendChild(bgHex);
            panel.appendChild(bgLine);
            const applyBg = (value) => {
              if (!/^#[0-9a-fA-F]{6}$/.test(value)) return;
              b.imageCaptionBackground = value;
              bgPicker.value = value;
              bgHex.value = value;
              bgSelect.value = 'custom';
              sageUpdateFontPreview();
              sync();
              refreshBlock();
            };
            bgPicker.addEventListener('input', () => applyBg(bgPicker.value));
            bgHex.addEventListener('keydown', (e) => {
              if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                bgHex.blur();
              }
            });
            bgHex.addEventListener('change', () => {
              let v = bgHex.value.trim();
              if (/^[0-9a-fA-F]{6}$/.test(v)) v = '#' + v;
              if (/^#[0-9a-fA-F]{6}$/.test(v)) applyBg(v);
              else
                bgHex.value = /^#[0-9a-fA-F]{6}$/.test(b.imageCaptionBackground || '')
                  ? b.imageCaptionBackground
                  : '';
            });
            bgSelect.addEventListener('change', () => {
              if (bgSelect.value === 'custom') {
                applyBg(/^#[0-9a-fA-F]{6}$/.test(bgHex.value) ? bgHex.value : '#fff3cd');
              } else {
                bgHex.value = bgSelect.value === 'transparent' ? '' : bgSelect.value;
                bgPicker.value = bgSelect.value === 'transparent' ? '#fff3cd' : bgSelect.value;
                setTimeout(sageUpdateFontPreview, 0);
              }
            });
          }
        }
        panel.appendChild(
          make(
            'p',
            { className: 'description sage-caption-color-help' },
            'TEXTO: altera as letras da legenda, nao a faixa de fundo.',
          ),
        );
        selectField(panel, b, 'imageCaptionColor', 'Cor da legenda', [
          ['inherit', 'Padrão'],
          ['#222222', 'Preto'],
          ['#666666', 'Cinza'],
          ['#1469a8', 'Azul'],
          ['#b91c1c', 'Vermelho'],
          ['custom', 'Personalizada (HEX)'],
        ]);
        {
          const chosen = b.imageCaptionColor || 'inherit';
          const labels = panel.querySelectorAll('label');
          const lastSelect = Array.from(labels).find(
            (el) => el.textContent.indexOf('Cor da legenda') === 0,
          );
          const sel = lastSelect && lastSelect.querySelector('select');
          if (sel) {
            if (
              /^#[0-9a-fA-F]{6}$/.test(chosen) &&
              !['#222222', '#666666', '#1469a8', '#b91c1c'].includes(chosen)
            )
              sel.value = 'custom';
            const line = make('label', {}, 'Escolher cor ou digitar código HEX (#RRGGBB)');
            const picker = make('input', { type: 'color' });
            picker.value = /^#[0-9a-fA-F]{6}$/.test(chosen) ? chosen : '#1469a8';
            const hex = make('input', { type: 'text', placeholder: '#1469a8', maxlength: '7', 'aria-label': 'Cor da legenda em hexadecimal' });
            hex.value = /^#[0-9a-fA-F]{6}$/.test(chosen) ? chosen : '';
            line.appendChild(picker);
            line.appendChild(hex);
            panel.appendChild(line);
            const applyColor = (value) => {
              if (!/^#[0-9a-fA-F]{6}$/.test(value)) return;
              b.imageCaptionColor = value;
              picker.value = value;
              hex.value = value;
              sel.value = 'custom';
              sageUpdateFontPreview();
              sync();
              refreshBlock();
            };
            picker.addEventListener('input', () => applyColor(picker.value));
            // Evita que Enter submeta o formulario do WordPress e saia do editor.
            hex.addEventListener('keydown', (e) => {
              if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                hex.blur();
              }
            });
            hex.addEventListener('change', () => {
              let v = hex.value.trim();
              if (/^[0-9a-fA-F]{6}$/.test(v)) v = '#' + v;
              if (/^#[0-9a-fA-F]{6}$/.test(v)) applyColor(v);
              else
                hex.value = /^#[0-9a-fA-F]{6}$/.test(b.imageCaptionColor || '')
                  ? b.imageCaptionColor
                  : '';
            });
            sel.addEventListener('change', () => {
              if (sel.value === 'custom') {
                applyColor(/^#[0-9a-fA-F]{6}$/.test(hex.value) ? hex.value : '#1469a8');
              } else {
                hex.value = sel.value === 'inherit' ? '' : sel.value;
                picker.value = sel.value === 'inherit' ? '#1469a8' : sel.value;
                sageUpdateFontPreview();
              }
            });
          }
        }
        textField(panel, b, 'imageLink', 'Link da imagem (URL de destino)', 'url');
        let w = textField(panel, b, 'imageWidth', 'Largura da imagem (%: 10 a 100)', 'number');
        w.min = '10';
        w.max = '100';
        w.value = b.imageWidth || 100;
        selectField(panel, b, 'align', 'Alinhamento da imagem', [
          ['left', 'Esquerda'],
          ['center', 'Centro'],
          ['right', 'Direita'],
        ]);
        let moveBox = make('div', { className: 'sage-image-position-controls' });
        moveBox.appendChild(make('strong', {}, 'Posição da imagem (ajuste fino)'));
        let moveRow = make('div', { className: 'sage-image-position-buttons' });
        const moveImage = (dx, dy) => {
          remember();
          b.imageOffsetX = Math.max(-120, Math.min(120, (Number(b.imageOffsetX) || 0) + dx));
          b.imageOffsetY = Math.max(-120, Math.min(120, (Number(b.imageOffsetY) || 0) + dy));
          sync();
          draw();
        };
        [
          ['←', -10, 0, 'Mover para esquerda'],
          ['→', 10, 0, 'Mover para direita'],
          ['↑', 0, -10, 'Mover para cima'],
          ['↓', 0, 10, 'Mover para baixo'],
        ].forEach(([symbol, dx, dy, label]) => {
          let button = make(
            'button',
            {
              type: 'button',
              className: 'button button-secondary',
              title: label,
              'aria-label': label,
            },
            symbol,
          );
          button.onclick = (e) => {
            e.preventDefault();
            moveImage(dx, dy);
          };
          moveRow.appendChild(button);
        });
        moveBox.appendChild(moveRow);
        const offsetField = (key, title) => {
          let input = make('input', { type: 'number', min: '-120', max: '120', step: '5' });
          input.value = String(b[key] || 0);
          let label = make('label', {}, title);
          label.appendChild(input);
          input.addEventListener('input', () => {
            b[key] = Math.max(-120, Math.min(120, Number(input.value) || 0));
            sync();
            refreshBlock();
          });
          moveBox.appendChild(label);
        };
        offsetField('imageOffsetX', 'Horizontal (px)');
        offsetField('imageOffsetY', 'Vertical (px)');
        let reset = make('button', { type: 'button', className: 'button' }, 'Restaurar posição');
        reset.onclick = () => {
          remember();
          b.imageOffsetX = 0;
          b.imageOffsetY = 0;
          sync();
          draw();
        };
        moveBox.appendChild(reset);
        panel.appendChild(moveBox);
        panel.appendChild(
          make(
            'p',
            { className: 'description' },
            'Arraste a alça azul na borda da imagem para ajustar sua largura. Use as setas do teclado na alça para ajustes de 5%.',
          ),
        );
      }
      if (b.type === 'button') {
        const checkText = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Verificar texto do botão',
        );
        const textFeedback = make('p', { className: 'description', 'aria-live': 'polite' });
        checkText.onclick = () => {
          const label = String(b.value || '').trim();
          const empty = !label;
          const length = Array.from(label).length;
          const long = !empty && length > 60;
          textFeedback.textContent = empty
            ? '⚠ O botão está sem texto. Preencha o campo Conteúdo para que o visitante entenda sua ação.'
            : long
              ? '⚠ Texto do botão preenchido (' +
                length +
                ' caractere(s)), mas pode ficar longo em telas pequenas. Considere um rótulo mais curto.'
              : '✓ Texto do botão preenchido (' + length + ' caractere(s)).';
          textFeedback.style.color = empty || long ? '#a13b19' : '#16703e';
        };
        panel.appendChild(checkText);
        panel.appendChild(textFeedback);
        textField(panel, b, 'url', 'Link do botão', 'url');
        const verify = make(
          'button',
          { type: 'button', className: 'button button-secondary' },
          'Verificar link do botão',
        );
        const feedback = make('p', { className: 'description', 'aria-live': 'polite' });
        verify.onclick = () => {
          const value = String(b.url || '').trim();
          let message = '';
          let valid = false;
          if (!value) message = 'Informe um endereço para o botão.';
          else if (/\s/.test(value)) message = 'O endereço contém espaços. Confira a URL.';
          else if (value.startsWith('/')) {
            valid = true;
            message = 'Caminho interno com formato válido.';
          } else if (value.startsWith('#') && value.length > 1) {
            valid = true;
            message = 'Âncora com formato válido.';
          } else {
            try {
              const u = new URL(value);
              valid =
                ['http:', 'https:'].includes(u.protocol) &&
                !!u.hostname &&
                u.hostname.includes('.') &&
                !u.hostname.startsWith('.');
              message = valid
                ? 'Endereço HTTP(S) com formato válido.'
                : 'Informe uma URL completa com domínio (https://exemplo.com/).';
            } catch (e) {
              message = 'Link incompleto. Use https://exemplo.com/, /caminho/ ou #secao.';
            }
          }
          feedback.textContent =
            (valid ? '✓ ' : '⚠ ') + message + ' Esta verificação não testa se a página existe.';
          feedback.style.color = valid ? '#16703e' : '#a13b19';
        };
        panel.appendChild(verify);
        panel.appendChild(feedback);
        let label = make('label', {}, 'Abrir link em nova aba');
        let cb = make('input', { type: 'checkbox' });
        cb.checked = !!b.newTab;
        cb.style.width = 'auto';
        const tabHint = make('p', { className: 'description', 'aria-live': 'polite' });
        const updateTabHint = () => {
          tabHint.textContent = cb.checked
            ? '✓ Este botão abrirá o link em uma nova aba.'
            : 'Este botão abrirá o link na mesma aba.';
          tabHint.style.color = cb.checked ? '#16703e' : '';
        };
        cb.onchange = () => {
          b.newTab = cb.checked;
          sync();
          updateTabHint();
        };
        label.appendChild(cb);
        panel.appendChild(label);
        panel.appendChild(tabHint);
        updateTabHint();
      }
      if (b.type === 'columns' || b.type === 'grid') {
        if (b.type === 'columns') {
          const layoutLabel = make('label', {}, 'Número de colunas do contêiner');
          const layoutSelect = make('select', { 'data-sage-container-columns': 'true' });
          [1, 2, 3, 4, 5, 6].forEach((count) =>
            layoutSelect.appendChild(
              make(
                'option',
                { value: String(count) },
                String(count) + (count === 1 ? ' coluna' : ' colunas'),
              ),
            ),
          );
          layoutSelect.value = String((b.columns || [[], []]).length);
          layoutSelect.onchange = () => {
            const count = Number(layoutSelect.value),
              columns = b.columns || [[], []];
            if (columns.slice(count).some(containsPro)) {
              layoutSelect.value = String(columns.length);
              return alert(ui("Remova os widgets Pro das colunas afetadas antes de reduzir o contêiner."));
            }
            if (
              count < columns.length &&
              columns.slice(count - 1).reduce((total, col) => total + col.length, 0) > 25
            ) {
              alert(
                ui("A última coluna restante excederia 25 elementos. Mova alguns elementos para outro contêiner antes de reduzir."),
              );
              layoutSelect.value = String(columns.length);
              return;
            }
            remember();
            b.columns = columns;
            if (count > columns.length) {
              while (b.columns.length < count) b.columns.push([]);
            } else if (count < columns.length) {
              b.columns[count - 1].push(...b.columns.slice(count).flat());
              b.columns.length = count;
            }
            window.SageContainers.resize(b);
            delete b.columnWidths;
            sync();
            draw();
          };
          layoutLabel.appendChild(layoutSelect);
          panel.appendChild(layoutLabel);
          panel.appendChild(
            make(
              'p',
              { className: 'description' },
              'Escolha de uma a seis colunas. Ao reduzir, o conteúdo das colunas removidas passa para o fim da última coluna restante (até 25 elementos). Use Desfazer para restaurar.',
            ),
          );
          const starter = make(
            'button',
            { type: 'button', className: 'button', 'data-sage-container-starter': 'true' },
            'Criar contêiner: Imagem · Texto · Botão',
          );
          starter.onclick = () => {
            const targetPath = selectedExtensionPath || [selected];
            const siblings = targetPath.length === 1 ? items : take(targetPath.slice(0,-2)).columns[targetPath[targetPath.length-2]];
            if (siblings.length >= (targetPath.length === 1 ? 150 : 25)) return;
            remember();
            siblings.splice(targetPath[targetPath.length-1] + 1, 0, {
              type: 'columns',
              value: '',
              columns: [
                [{ type: 'image', value: '' }],
                [
                  { type: 'heading', value: 'Seu título' },
                  { type: 'text', value: 'Escreva seu texto aqui.' },
                ],
                [{ type: 'button', value: 'Saiba mais', url: '#' }],
              ],
              columnGap: 24,
              mobileStack: true,
              verticalAlign: 'start',
            });
            if (selectedExtensionPath) selectedExtensionPath = [...selectedExtensionPath.slice(0,-1), selectedExtensionPath[selectedExtensionPath.length-1] + 1];
            else selected++;
            sync();
            draw();
          };
          panel.appendChild(starter);
        }
        if (b.type === 'grid') {
          let gl = make('h4', {}, 'Grade — Layout');
          panel.appendChild(gl);
          let cols = make('label', {}, 'Número de colunas (2–4)'),
            colInput = make('select', {});
          [2, 3, 4].forEach((n) =>
            colInput.appendChild(make('option', { value: String(n) }, String(n))),
          );
          colInput.value = String(b.gridCols || 2);
          colInput.onchange = () => {
            if (b.columns.slice(Number(colInput.value) * (b.gridRows || 2)).some(containsPro)) {
              colInput.value = String(b.gridCols || 2);
              return alert(ui("Remova os widgets Pro das células afetadas antes de reduzir a grade."));
            }
            remember();
            b.gridCols = Number(colInput.value);
            let minCells = b.gridCols * (b.gridRows || 2);
            while (b.columns.length < minCells) b.columns.push([]);
            window.SageContainers.resize(b);
            sync();
            draw();
          };
          cols.appendChild(colInput);
          panel.appendChild(cols);
          let rows = make('label', {}, 'Número de linhas (1–3)'),
            rowInput = make('select', {});
          [1, 2, 3].forEach((n) =>
            rowInput.appendChild(make('option', { value: String(n) }, String(n))),
          );
          rowInput.value = String(b.gridRows || 2);
          rowInput.onchange = () => {
            if (b.columns.slice((b.gridCols || 2) * Number(rowInput.value)).some(containsPro)) {
              rowInput.value = String(b.gridRows || 2);
              return alert(ui("Remova os widgets Pro das células afetadas antes de reduzir a grade."));
            }
            remember();
            b.gridRows = Number(rowInput.value);
            let count = b.gridCols * b.gridRows;
            while (b.columns.length < count) b.columns.push([]);
            if (b.columns.length > count) {
              let extra = b.columns.slice(count).flat();
              b.columns = b.columns.slice(0, count);
              window.SageContainers.resize(b);
              if (extra.length) b.columns[b.columns.length - 1].push(...extra);
            }
            window.SageContainers.resize(b);
            sync();
            draw();
          };
          rows.appendChild(rowInput);
          panel.appendChild(rows);
          let cellHead = make('h4', {}, 'Grade — Células');
          panel.appendChild(cellHead);
          let pad = make('label', {}, 'Espaçamento interno de cada célula (0–40 px)'),
            padInput = make('input', { type: 'number', min: '0', max: '40', step: '1' });
          padInput.value = String(b.gridCellPadding ?? 0);
          padInput.addEventListener('input', () => {
            b.gridCellPadding = Math.max(0, Math.min(40, Number(padInput.value) || 0));
            sync();
            refreshBlock();
          });
          pad.appendChild(padInput);
          panel.appendChild(pad);
          let alg = make('label', {}, 'Alinhamento vertical do conteúdo'),
            algInput = make('select');
          [
            ['start', 'Topo'],
            ['center', 'Centro'],
            ['end', 'Base'],
          ].forEach(([v, t]) => algInput.appendChild(make('option', { value: v }, t)));
          algInput.value = b.gridCellAlign || 'start';
          algInput.onchange = () => {
            b.gridCellAlign = algInput.value;
            sync();
            refreshBlock();
          };
          alg.appendChild(algInput);
          panel.appendChild(alg);
        }
        if (b.type === 'columns') {
          panel.appendChild(make('h4', {}, 'Layout do contêiner — Grade ou Flexbox'));
          selectField(panel, b, 'containerLayout', 'Distribuição das colunas', [
            ['grid', 'Grade (padrão)'],
            ['flex', 'Flexbox (horizontal)'],
          ]);
          if (b.containerLayout === 'flex') {
            selectField(panel, b, 'containerJustify', 'Distribuição horizontal', [
              ['flex-start', 'Início'],
              ['center', 'Centro'],
              ['flex-end', 'Fim'],
              ['space-between', 'Espaço entre'],
              ['space-around', 'Espaço ao redor'],
              ['space-evenly', 'Espaço uniforme'],
            ]);
            selectField(panel, b, 'containerAlign', 'Alinhamento vertical', [
              ['stretch', 'Esticar'],
              ['flex-start', 'Topo'],
              ['center', 'Centro'],
              ['flex-end', 'Base'],
            ]);
            panel.appendChild(
              make(
                'p',
                { className: 'description' },
                'Cada coluna torna-se um item Flexbox. Use o espaçamento entre colunas abaixo. No celular, as colunas são empilhadas se a opção correspondente estiver ativada.',
              ),
            );
          }
          panel.appendChild(make('h4', {}, 'Flexbox — Conteúdo das colunas'));
          const enableLabel = make('label', {}, 'Ativar Flexbox dentro das colunas'),
            enable = make('input', { type: 'checkbox' });
          enable.checked = !!b.contentFlex;
          enable.style.width = 'auto';
          enable.onchange = () => {
            remember();
            b.contentFlex = enable.checked;
            if (b.contentFlex) {
              b.contentDirection = b.contentDirection || 'column';
              b.contentJustify = b.contentJustify || 'flex-start';
              b.contentAlign = b.contentAlign || 'stretch';
            }
            sync();
            draw();
          };
          enableLabel.appendChild(enable);
          panel.appendChild(enableLabel);
          if (b.contentFlex) {
            selectField(panel, b, 'contentDirection', 'Direção dos elementos', [
              ['column', 'Vertical'],
              ['row', 'Horizontal'],
            ]);
            selectField(panel, b, 'contentJustify', 'Distribuição no sentido da direção', [
              ['flex-start', 'Início'],
              ['center', 'Centro'],
              ['flex-end', 'Fim'],
              ['space-between', 'Espaço entre'],
              ['space-around', 'Espaço ao redor'],
              ['space-evenly', 'Espaço uniforme'],
            ]);
            selectField(panel, b, 'contentAlign', 'Alinhamento transversal', [
              ['stretch', 'Esticar'],
              ['flex-start', 'Início'],
              ['center', 'Centro'],
              ['flex-end', 'Fim'],
            ]);
            const gap = textField(
              panel,
              b,
              'contentGap',
              'Espaço entre elementos (0–60 px)',
              'number',
            );
            gap.min = '0';
            gap.max = '60';
            gap.value = b.contentGap ?? 12;
            panel.appendChild(
              make(
                'p',
                { className: 'description' },
                'Na horizontal, os elementos podem quebrar para a próxima linha. No celular, ficam na vertical. Para distribuir espaço vertical, defina uma altura mínima. O alinhamento de botões na base tem prioridade quando ativado.',
              ),
            );
          }
        }
        panel.appendChild(make('h4', {}, 'Contêiner — Aparência'));
        let cp = textField(panel, b, 'containerPadding', 'Espaçamento interno (0–80 px)', 'number');
        cp.min = '0';
        cp.max = '80';
        cp.value = b.containerPadding ?? 0;
        let cr = textField(panel, b, 'containerRadius', 'Cantos arredondados (0–48 px)', 'number');
        cr.min = '0';
        cr.max = '48';
        cr.value = b.containerRadius ?? 0;
        let bglabel = make('label', {}, 'Cor de fundo do contêiner (opcional)');
        let bg = make('input', { type: 'text', placeholder: '#f0f5ff' });
        bg.value = b.containerBg || '';
        bg.addEventListener('input', () => {
          let v = bg.value.trim();
          if (v === '' || /^#[0-9a-f]{6}$/i.test(v)) {
            b.containerBg = v;
            sync();
            refreshBlock();
          }
        });
        bglabel.appendChild(bg);
        panel.appendChild(bglabel);
        panel.appendChild(make('h4', {}, 'Layout das colunas'));
        let gapInput = textField(
          panel,
          b,
          'columnGap',
          'Distância entre colunas (0–60 px)',
          'number',
        );
        gapInput.min = '0';
        gapInput.max = '60';
        gapInput.value = b.columnGap ?? 20;
        if (b.type === 'columns' && (b.columns || []).length >= 2) {
          panel.appendChild(make('h4', {}, 'Largura individual das colunas (%)'));
          panel.appendChild(
            make(
              'p',
              { className: 'description' },
              'Ajuste cada coluna. As outras se redistribuem automaticamente para totalizar 100%.',
            ),
          );
          sageColumnWidths(b).forEach((width, i) => {
            const row = make('label', {}, 'Coluna ' + (i + 1) + ' — ' + width + '%');
            const input = make('input', {
              type: 'number',
              min: '10',
              max: String(100 - 10 * (b.columns.length - 1)),
              step: '1',
            });
            input.value = String(width);
            input.onchange = () => {
              remember();
              sageSetColumnWidth(b, i, input.value);
              sync();
              draw();
            };
            row.appendChild(input);
            panel.appendChild(row);
          });
        }
        if (
          b.type === 'columns' &&
          (b.columns || []).length === 2 &&
          !Array.isArray(b.columnWidths)
        ) {
          let proportion = make('label', {}, 'Largura da primeira coluna (%)');
          let slider = make('input', { type: 'range', min: '20', max: '80', step: '1' });
          slider.value = String(b.firstColumnWidth || 50);
          let readout = make('span', {}, slider.value + '% / ' + (100 - slider.value) + '%');
          slider.addEventListener('change', () => {
            remember();
            b.firstColumnWidth = Number(slider.value);
            draw();
          });
          slider.addEventListener('input', () => {
            readout.textContent = slider.value + '% / ' + (100 - slider.value) + '%';
          });
          proportion.append(slider, readout);
          panel.appendChild(proportion);
          let hint = make(
            'p',
            { className: 'description' },
            'Você também pode arrastar a divisória entre as colunas na prévia de computador.',
          );
          panel.appendChild(hint);
        }
        let mobileLabel = make('label', {}, 'Empilhar colunas no celular');
        let mobileCheck = make('input', { type: 'checkbox' });
        mobileCheck.checked = b.mobileStack !== false;
        mobileCheck.style.width = 'auto';
        mobileCheck.onchange = () => {
          b.mobileStack = mobileCheck.checked;
          sync();
          refreshBlock();
        };
        mobileLabel.appendChild(mobileCheck);
        panel.appendChild(mobileLabel);
        panel.appendChild(make('h4', {}, 'Elementos nas colunas'));
        (b.columns || []).forEach((col, ci) => {
          let section = make('div', { className: 'sage-column-controls' });
          section.appendChild(
            make('strong', {}, (b.type === 'grid' ? 'Célula ' : 'Coluna ') + (ci + 1)),
          );
          if (b.type === 'columns') {
            const pads = b.columnPaddings || [];
            const existing = pads[ci];
            const normal = () => {
              const entry = (b.columnPaddings || [])[ci];
              const val = (v) => Math.max(0, Math.min(80, Number(v) || 0));
              return entry && typeof entry === 'object' && !Array.isArray(entry)
                ? {
                    top: val(entry.top),
                    right: val(entry.right),
                    bottom: val(entry.bottom),
                    left: val(entry.left),
                  }
                : { top: val(entry), right: val(entry), bottom: val(entry), left: val(entry) };
            };
            const header = make('strong', {}, 'Espaçamento interno por lado (0–80 px)');
            section.appendChild(header);
            const sideNames = [
              ['top', 'Superior'],
              ['right', 'Direito'],
              ['bottom', 'Inferior'],
              ['left', 'Esquerdo'],
            ];
            sideNames.forEach(([side, name]) => {
              const label = make('label', {}, name + ' (px)');
              const field = make('input', { type: 'number', min: '0', max: '80', step: '1' });
              field.value = String(normal()[side]);
              let started = false;
              const apply = (finish) => {
                if (field.value.trim() === '' && !finish) return;
                if (!started) {
                  remember();
                  started = true;
                }
                const next = Array.from({ length: b.columns.length }, (_, i) => {
                  const old = (b.columnPaddings || [])[i];
                  const clamp = (v) => Math.max(0, Math.min(80, Number(v) || 0));
                  return old && typeof old === 'object' && !Array.isArray(old)
                    ? {
                        top: clamp(old.top),
                        right: clamp(old.right),
                        bottom: clamp(old.bottom),
                        left: clamp(old.left),
                      }
                    : { top: clamp(old), right: clamp(old), bottom: clamp(old), left: clamp(old) };
                });
                next[ci][side] = Math.max(0, Math.min(80, Number(field.value) || 0));
                b.columnPaddings = next;
                if (finish) {
                  field.value = String(next[ci][side]);
                  started = false;
                }
                sync();
                refreshBlock();
              };
              field.addEventListener('input', () => apply(false));
              field.addEventListener('change', () => apply(true));
              label.appendChild(field);
              section.appendChild(label);
            });
          }

          if (b.type === 'columns') {
            const colorLabel = make('label', {}, 'Cor de fundo da coluna (opcional)');
            const colorField = make('input', { type: 'color' });
            const initialColor = (b.columnBackgrounds || [])[ci] || '';
            colorField.value = /^#[0-9a-f]{6}$/i.test(initialColor) ? initialColor : '#ffffff';
            let started = false;
            const apply = () => {
              if (!started) {
                remember();
                started = true;
              }
              const colors = Array.from(
                { length: b.columns.length },
                (_, i) => (b.columnBackgrounds || [])[i] || '',
              );
              colors[ci] = colorField.value;
              b.columnBackgrounds = colors;
              sync();
              refreshBlock();
            };
            colorField.addEventListener('input', apply);
            colorField.addEventListener('change', () => {
              apply();
              started = false;
            });
            colorLabel.appendChild(colorField);
            section.appendChild(colorLabel);
            const clear = make(
              'button',
              { type: 'button', className: 'button' },
              'Sem cor (transparente)',
            );
            clear.onclick = () => {
              remember();
              const colors = Array.from(
                { length: b.columns.length },
                (_, i) => (b.columnBackgrounds || [])[i] || '',
              );
              colors[ci] = '';
              b.columnBackgrounds = colors;
              sync();
              draw();
            };
            section.appendChild(clear);
          }

          if (b.type === 'columns') {
            const makeColumnColor = (key, title, defaultColor) => {
              const lbl = make('label', {}, title);
              const input = make('input', { type: 'color' });
              const current = (b[key] || [])[ci] || '';
              input.value = /^#[0-9a-f]{6}$/i.test(current) ? current : defaultColor;
              let started = false;
              const apply = () => {
                if (!started) {
                  remember();
                  started = true;
                }
                const colors = Array.from(
                  { length: b.columns.length },
                  (_, i) => (b[key] || [])[i] || '',
                );
                colors[ci] = input.value;
                b[key] = colors;
                sync();
                refreshBlock();
              };
              input.addEventListener('input', apply);
              input.addEventListener('change', () => {
                apply();
                started = false;
              });
              lbl.appendChild(input);
              section.appendChild(lbl);
              const clear = make(
                'button',
                { type: 'button', className: 'button sage-column-color-reset' },
                key === 'columnTextColors' ? 'Restaurar cor do texto' : 'Restaurar cor dos links',
              );
              clear.onclick = () => {
                remember();
                const colors = Array.from(
                  { length: b.columns.length },
                  (_, i) => (b[key] || [])[i] || '',
                );
                colors[ci] = '';
                b[key] = colors;
                sync();
                refreshBlock();
              };
              section.appendChild(clear);
            };
            makeColumnColor('columnTextColors', 'Cor do texto da coluna (opcional)', '#ffffff');
            makeColumnColor('columnLinkColors', 'Cor dos links da coluna (opcional)', '#ffffff');
          }

          if (b.type === 'columns') {
            const borderControl = (key, title, limit, initial) => {
              const label = make('label', {}, title),
                input = make('input', { type: 'number', min: '0', max: String(limit), step: '1' });
              input.value = String(
                Math.max(0, Math.min(limit, Number((b[key] || [])[ci]) || initial)),
              );
              const apply = () => {
                const value = Math.max(0, Math.min(limit, Number(input.value) || 0));
                const values = Array.from(
                  { length: b.columns.length },
                  (_, i) => (b[key] || [])[i] ?? 0,
                );
                values[ci] = value;
                b[key] = values;
                sync();
                refreshBlock();
              };
              input.addEventListener('change', () => {
                remember();
                apply();
              });
              label.appendChild(input);
              section.appendChild(label);
            };
            const colorLabel = make('label', {}, 'Cor da borda da coluna');
            const color = make('input', { type: 'color' });
            color.value = /^#[0-9a-f]{6}$/i.test((b.columnBorderColors || [])[ci] || '')
              ? b.columnBorderColors[ci]
              : '#d1d5db';
            let touched = false;
            const updateColor = () => {
              if (!touched) {
                remember();
                touched = true;
              }
              const values = Array.from(
                { length: b.columns.length },
                (_, i) => (b.columnBorderColors || [])[i] || '',
              );
              values[ci] = color.value;
              b.columnBorderColors = values;
              sync();
              refreshBlock();
            };
            color.addEventListener('input', updateColor);
            color.addEventListener('change', () => {
              updateColor();
              touched = false;
            });
            section.appendChild(make('h4', {}, 'Borda da coluna'));
            borderControl('columnBorderWidths', 'Espessura da borda (0–12 px)', 12, 0);
            colorLabel.appendChild(color);
            section.appendChild(colorLabel);
            borderControl('columnBorderRadii', 'Cantos arredondados (0–60 px)', 60, 0);
            const shadowLabel = make('label', {}, 'Sombra da coluna');
            const shadowSelect = make('select');
            [
              ['none', 'Sem sombra'],
              ['soft', 'Suave'],
              ['medium', 'Média'],
              ['strong', 'Forte'],
            ].forEach(([val, label]) => {
              const option = make('option', { value: val }, label);
              shadowSelect.appendChild(option);
            });
            shadowSelect.value = (b.columnShadows || [])[ci] || 'none';
            shadowSelect.onchange = () => {
              remember();
              const values = Array.from(
                { length: b.columns.length },
                (_, i) => (b.columnShadows || [])[i] || 'none',
              );
              values[ci] = shadowSelect.value;
              b.columnShadows = values;
              sync();
              refreshBlock();
            };
            shadowLabel.appendChild(shadowSelect);
            section.appendChild(shadowLabel);
            const hoverLabel = make('label', {}, 'Efeito ao passar o mouse');
            const hoverSelect = make('select');
            [
              ['none', 'Sem efeito'],
              ['lift', 'Elevar suavemente'],
              ['shadow', 'Destacar sombra'],
              ['scale', 'Ampliar levemente'],
            ].forEach(([val, label]) =>
              hoverSelect.appendChild(make('option', { value: val }, label)),
            );
            hoverSelect.value = (b.columnHoverEffects || [])[ci] || 'none';
            hoverSelect.onchange = () => {
              remember();
              const values = Array.from(
                { length: b.columns.length },
                (_, i) => (b.columnHoverEffects || [])[i] || 'none',
              );
              values[ci] = hoverSelect.value;
              b.columnHoverEffects = values;
              sync();
              refreshBlock();
            };
            hoverLabel.appendChild(hoverSelect);
            section.appendChild(hoverLabel);
            const entranceLabel = make('label', {}, 'Animação de entrada ao rolar');
            const entranceSelect = make('select');
            [
              ['none', 'Sem animação'],
              ['fade', 'Fade In — aparecer'],
              ['slide', 'Slide Up — subir'],
              ['slide-down', 'Slide Down — descer'],
              ['slide-left', 'Slide Left — entrar da direita'],
              ['slide-right', 'Slide Right — entrar da esquerda'],
              ['rotate', 'Rotate In — girar suavemente'],
              ['flip', 'Flip In — virar em 3D'],
              ['bounce', 'Bounce In — entrada elástica'],
              ['pulse', 'Pulse — pulsar suavemente'],
              ['shake', 'Shake — vibrar suavemente'],
              ['swing', 'Swing — balanço de pêndulo'],
              ['wobble', 'Wobble — oscilação lateral'],
              ['tada', 'Tada — destaque comemorativo'],
              ['jello', 'Jello — gelatina elástica'],
              ['rubber-band', 'Rubber Band — efeito elástico'],
              ['heartbeat', 'Heartbeat — batimento duplo'],
              ['flash', 'Flash — piscar suavemente'],
              ['zoom', 'Zoom In — ampliar'],
            ].forEach(([val, label]) =>
              entranceSelect.appendChild(make('option', { value: val }, label)),
            );
            entranceSelect.value = (b.columnEntranceEffects || [])[ci] || 'none';
            entranceSelect.onchange = () => {
              remember();
              const values = Array.from(
                { length: b.columns.length },
                (_, i) => (b.columnEntranceEffects || [])[i] || 'none',
              );
              values[ci] = entranceSelect.value;
              b.columnEntranceEffects = values;
              sync();
              refreshBlock();
            };
            entranceLabel.appendChild(entranceSelect);
            section.appendChild(entranceLabel);
            const entranceNumber = (key, title, minimum, maximum, defaultValue) => {
              const label = make('label', {}, title);
              const field = make('input', {
                type: 'number',
                min: String(minimum),
                max: String(maximum),
                step: '1',
              });
              const current = (b[key] || [])[ci];
              field.value = String(
                Number.isFinite(Number(current)) && current !== undefined ? current : defaultValue,
              );
              let editing = false;
              const update = () => {
                if (field.value.trim() === '') return;
                const numeric = Number(field.value);
                if (!Number.isFinite(numeric)) return;
                if (!editing) {
                  remember();
                  editing = true;
                }
                const values = Array.from(
                  { length: b.columns.length },
                  (_, i) => b[key]?.[i] ?? defaultValue,
                );
                values[ci] = Math.max(minimum, Math.min(maximum, Math.round(numeric)));
                b[key] = values;
                sync();
                refreshBlock();
              };
              field.addEventListener('input', update);
              field.addEventListener('change', () => {
                update();
                editing = false;
              });
              field.addEventListener('blur', () => {
                editing = false;
              });
              label.appendChild(field);
              section.appendChild(label);
            };
            entranceNumber('columnEntranceDurations', 'Duração da animação (ms)', 200, 2500, 780);
            entranceNumber('columnEntranceDelays', 'Atraso da animação (ms)', 0, 2000, 0);
            const repeatLabel = make('label', {}, 'Repetição da animação');
            const repeatSelect = make('select');
            [
              ['once', 'Uma vez (padrão)'],
              ['repeat', 'Repetir ao entrar na tela'],
            ].forEach(([v, t]) => repeatSelect.appendChild(make('option', { value: v }, t)));
            repeatSelect.value = (b.columnEntranceRepeats || [])[ci] ? 'repeat' : 'once';
            repeatSelect.onchange = () => {
              remember();
              const values = Array.from(
                { length: b.columns.length },
                (_, i) => !!(b.columnEntranceRepeats || [])[i],
              );
              values[ci] = repeatSelect.value === 'repeat';
              b.columnEntranceRepeats = values;
              sync();
              refreshBlock();
            };
            repeatLabel.appendChild(repeatSelect);
            section.appendChild(repeatLabel);
          }

          if (b.type === 'columns') {
            const marginNormal = () => {
              const entry = (b.columnMargins || [])[ci];
              const clamp = (v) => Math.max(0, Math.min(60, Number(v) || 0));
              return entry && typeof entry === 'object' && !Array.isArray(entry)
                ? {
                    top: clamp(entry.top),
                    right: clamp(entry.right),
                    bottom: clamp(entry.bottom),
                    left: clamp(entry.left),
                  }
                : {
                    top: clamp(entry),
                    right: clamp(entry),
                    bottom: clamp(entry),
                    left: clamp(entry),
                  };
            };
            section.appendChild(make('strong', {}, 'Margem externa por lado (0–60 px)'));
            [
              ['top', 'Superior'],
              ['right', 'Direito'],
              ['bottom', 'Inferior'],
              ['left', 'Esquerdo'],
            ].forEach(([side, name]) => {
              const label = make('label', {}, name + ' (px)');
              const field = make('input', { type: 'number', min: '0', max: '60', step: '1' });
              field.value = String(marginNormal()[side]);
              let started = false;
              const apply = (finish) => {
                if (field.value.trim() === '' && !finish) return;
                if (!started) {
                  remember();
                  started = true;
                }
                const clamp = (v) => Math.max(0, Math.min(60, Number(v) || 0));
                const next = Array.from({ length: b.columns.length }, (_, i) => {
                  const old = (b.columnMargins || [])[i];
                  return old && typeof old === 'object' && !Array.isArray(old)
                    ? {
                        top: clamp(old.top),
                        right: clamp(old.right),
                        bottom: clamp(old.bottom),
                        left: clamp(old.left),
                      }
                    : { top: clamp(old), right: clamp(old), bottom: clamp(old), left: clamp(old) };
                });
                next[ci][side] = clamp(field.value);
                b.columnMargins = next;
                if (finish) {
                  field.value = String(next[ci][side]);
                  started = false;
                }
                sync();
                refreshBlock();
              };
              field.addEventListener('input', () => apply(false));
              field.addEventListener('change', () => apply(true));
              label.appendChild(field);
              section.appendChild(label);
            });
          }

          if (b.type === 'columns') {
            const copyColumn = make(
              'button',
              {
                type: 'button',
                className: 'button button-small',
                'aria-label': 'Duplicar coluna ' + (ci + 1),
              },
              '⧉ Duplicar coluna',
            );
            copyColumn.disabled = b.columns.length >= 6 || b.columns.some(containsPro);
            copyColumn.title =
              b.columns.length >= 6
                ? 'Limite de seis colunas atingido'
                : 'Criar uma cópia completa desta coluna logo à direita';
            copyColumn.onclick = () => {
              if (b.columns.some(containsPro)) return;
              if (b.columns.length >= 6) {
                alert(ui("O contêiner aceita no máximo seis colunas."));
                return;
              }
              remember();
              if (Array.isArray(b.columnPaddings)) {
                b.columnPaddings.splice(ci + 1, 0, clone(b.columnPaddings[ci] ?? 0));
              }
              if (Array.isArray(b.columnMargins))
                b.columnMargins.splice(ci + 1, 0, clone(b.columnMargins[ci] ?? 0));
              if (Array.isArray(b.columnBackgrounds))
                b.columnBackgrounds.splice(ci + 1, 0, b.columnBackgrounds[ci] || '');
              if (Array.isArray(b.columnTextColors))
                b.columnTextColors.splice(ci + 1, 0, b.columnTextColors[ci] || '');
              if (Array.isArray(b.columnLinkColors))
                b.columnLinkColors.splice(ci + 1, 0, b.columnLinkColors[ci] || '');
              for (const key of [
                'columnBorderWidths',
                'columnBorderColors',
                'columnBorderRadii',
                'columnShadows',
                'columnHoverEffects',
                'columnEntranceEffects',
                'columnEntranceDurations',
                'columnEntranceDelays',
                'columnEntranceRepeats',
              ])
                if (Array.isArray(b[key]))
                  b[key].splice(
                    ci + 1,
                    0,
                    b[key][ci] ??
                      (key === 'columnEntranceRepeats'
                        ? false
                        : key === 'columnBorderColors'
                          ? ''
                          : key === 'columnShadows' ||
                              key === 'columnHoverEffects' ||
                              key === 'columnEntranceEffects'
                            ? 'none'
                            : 0),
                  );
              if (b.sageCells) b.sageCells.splice(ci+1,0,clone(b.sageCells[ci]||{}));
              b.columns.splice(ci + 1, 0, clone(b.columns[ci]));
              delete b.columnWidths;
              sync();
              draw();
              showDragNotice();
            };
            section.appendChild(copyColumn);
            const removeColumn = make(
              'button',
              {
                type: 'button',
                className: 'button button-small',
                'aria-label': 'Excluir coluna ' + (ci + 1),
              },
              '✕ Excluir coluna',
            );
            removeColumn.disabled = b.columns.length <= 1 || b.columns.some(containsPro);
            removeColumn.title =
              b.columns.length <= 1
                ? ui("O contêiner precisa ter pelo menos uma coluna")
                : 'Excluir esta coluna e seus elementos, com confirmação e opção de Desfazer';
            removeColumn.onclick = () => {
              if (b.columns.some(containsPro)) return;
              if (b.columns.length <= 1) {
                alert(ui("O contêiner precisa manter pelo menos uma coluna."));
                return;
              }
              const n = b.columns[ci].length;
              const message =
                'Excluir a coluna ' +
                (ci + 1) +
                '' +
                (n ? ' e seus ' + n + ' elemento' + (n === 1 ? '' : 's') : ' (vazia)') +
                '?\n\nEsta ação pode ser desfeita usando Desfazer no editor.';
              if (!window.confirm(message)) return;
              remember();
              if (Array.isArray(b.columnPaddings)) b.columnPaddings.splice(ci, 1);
              if (Array.isArray(b.columnMargins)) b.columnMargins.splice(ci, 1);
              if (Array.isArray(b.columnBackgrounds)) b.columnBackgrounds.splice(ci, 1);
              if (Array.isArray(b.columnTextColors)) b.columnTextColors.splice(ci, 1);
              if (Array.isArray(b.columnLinkColors)) b.columnLinkColors.splice(ci, 1);
              for (const key of [
                'columnBorderWidths',
                'columnBorderColors',
                'columnBorderRadii',
                'columnShadows',
                'columnHoverEffects',
                'columnEntranceEffects',
                'columnEntranceDurations',
                'columnEntranceDelays',
                'columnEntranceRepeats',
              ])
                if (Array.isArray(b[key])) b[key].splice(ci, 1);
              if (b.sageCells) b.sageCells.splice(ci,1);
              b.columns.splice(ci, 1);
              delete b.columnWidths;
              if (b.columns.length !== 2) delete b.firstColumnWidth;
              selected = Math.max(0, selected);
              sync();
              draw();
              showDragNotice();
            };
            section.appendChild(removeColumn);
          }
          [
            ['heading', 'Título'],
            ['text', 'Texto'],
            ['button', 'Botão'],
            ['image', 'Imagem'],
            ['video', 'Vídeo'],
            ['audio', 'Áudio'],
          ].forEach(([kind, label]) => {
            let add = make(
              'button',
              { type: 'button', className: 'button button-small' },
              '+ ' + label,
            );
            add.onclick = () => {
              remember();
              col.push({
                type: kind,
                value:
                  kind === 'heading'
                    ? 'Novo título'
                    : kind === 'text'
                      ? 'Novo texto'
                      : kind === 'button'
                        ? 'Saiba mais'
                        : '',
                ...(kind === 'button' ? { url: '#' } : {}),
              });
              draw();
            };
            section.appendChild(add);
          });
          col.forEach((child, k) => {
            let row = make('div', { className: 'sage-inner-control' });
            row.appendChild(make('span', {}, labels[child.type] + ': '));
            let inp =
              child.type === 'text'
                ? make('textarea', { rows: '5', 'aria-label': 'Conteúdo do texto' })
                : make('input', { type: 'text' });
            if (child.type === 'text') row.appendChild(sageTextToolbar(inp, child));
            inp.value = child.value || '';
            inp.oninput = () => {
              child.value = inp.value;
              sync();
              refreshBlock();
            };
            if (SAGE_FREE_WIDGET_TYPES.has(child.type) && !sageExtension(child)) row.appendChild(window.SageResponsive.controls(child, { device, flexChild: true, change(next) { remember(); if (Object.keys(next).length) child.sageResponsive = next; else delete child.sageResponsive; sync(); draw(); } }));
            row.appendChild(inp);
            if (child.type === 'button') {
              let link = make('input', { type: 'url', placeholder: 'https://...' });
              link.value = child.url || '';
              link.oninput = () => {
                child.url = link.value;
                sync();
              };
              row.appendChild(link);
            }
            if (child.type === 'button') {
              let title = make('strong', {}, ' Estilo do botão');
              row.appendChild(title);
              // Individual column buttons use the same saved align property as standalone buttons.
              const alignmentLabel = make('label', {}, 'Alinhamento do botão');
              const alignmentSelect = make('select', { 'aria-label': 'Alinhamento do botão' });
              [['left', 'Esquerda'], ['center', 'Centro'], ['right', 'Direita']].forEach(([value, label]) =>
                alignmentSelect.appendChild(make('option', { value }, label)),
              );
              alignmentSelect.value = ['left', 'center', 'right'].includes(child.align) ? child.align : 'left';
              alignmentSelect.addEventListener('change', () => {
                remember();
                child.align = alignmentSelect.value;
                sync();
                refreshBlock();
              });
              alignmentLabel.appendChild(alignmentSelect);
              row.appendChild(alignmentLabel);
              for (const [key, label, typ, min, max] of [
                ['background', 'Cor do fundo', 'color', 0, 0],
                ['color', 'Cor do texto', 'color', 0, 0],
                ['size', 'Fonte (px)', 'number', 10, 96],
                ['radius', 'Cantos arredondados (px)', 'number', 0, 50],
                ['buttonPadX', 'Espaço lateral (px)', 'number', 0, 80],
                ['buttonPadY', 'Espaço vertical (px)', 'number', 0, 60],
                ['buttonMinHeight', 'Altura mínima (px)', 'number', 0, 120],
              ]) {
                let l = make('label', {}, label),
                  input = make('input', { type: typ });
                if (typ === 'color')
                  input.value = child[key] || (key === 'background' ? '#1469a8' : '#ffffff');
                else {
                  input.min = String(min);
                  input.max = String(max);
                  input.placeholder = 'Padrão';
                  input.value = child[key] ?? '';
                }
                input.addEventListener('input', () => {
                  if (typ === 'number' && input.value === '') delete child[key];
                  else
                    child[key] =
                      typ === 'number'
                        ? Math.max(min, Math.min(max, Number(input.value) || 0))
                        : input.value;
                  sync();
                  refreshBlock();
                });
                l.appendChild(input);
                row.appendChild(l);
              }
            }
            if (['heading', 'text'].includes(child.type)) {
              let group = make('div', { className: 'sage-column-typography' }),
                head = make('strong', {}, ' Tipografia');
              group.appendChild(head);
              for (const [key, title, type, min, max, step] of [
                ['size', 'Tamanho (px)', 'number', 10, 96, 1],
                ['lineHeight', 'Entre linhas', 'number', 1, 3, 0.1],
                ['letterSpacing', 'Entre letras (px)', 'number', -2, 10, 0.5],
              ]) {
                let lab = make('label', {}, title),
                  inp = make('input', {
                    type,
                    min: String(min),
                    max: String(max),
                    step: String(step),
                    placeholder: 'Padrão',
                  });
                inp.value = child[key] ?? '';
                inp.addEventListener('input', () => {
                  if (inp.value === '') delete child[key];
                  else child[key] = Math.max(min, Math.min(max, Number(inp.value) || 0));
                  sync();
                  refreshBlock();
                });
                lab.appendChild(inp);
                group.appendChild(lab);
              }
              for (const [key, title, options] of [
                ['fontFamily', 'Fonte', sageFonts],
                [
                  'align',
                  'Alinhamento',
                  [
                    ['', 'Padrão'],
                    ['left', 'Esquerda'],
                    ['center', 'Centro'],
                    ['right', 'Direita'],
                  ],
                ],
                [
                  'weight',
                  'Peso',
                  [
                    ['', 'Normal'],
                    ['bold', 'Negrito'],
                  ],
                ],
              ]) {
                let lab = make('label', {}, title),
                  sel = make('select');
                options.forEach(([v, t]) => sel.appendChild(make('option', { value: v }, t)));
                sel.value = child[key] || '';
                sel.addEventListener('change', () => {
                  child[key] = sel.value;
                  sync();
                  refreshBlock();
                });
                lab.appendChild(sel);
                group.appendChild(lab);
              }
              let il = make('label', {}, 'Itálico'),
                ic = make('input', { type: 'checkbox' });
              ic.checked = !!child.italic;
              ic.style.width = 'auto';
              ic.addEventListener('change', () => {
                child.italic = ic.checked;
                sync();
                refreshBlock();
              });
              il.appendChild(ic);
              group.appendChild(il);
              row.appendChild(group);
            }
            if (['video', 'audio'].includes(child.type)) {
              let mediaLabel = make('label', {}, 'URL da mídia (YouTube/Vimeo/MP4 ou MP3)'),
                mediaInput = make('input', { type: 'url' });
              mediaInput.value = child.value || '';
              mediaInput.onchange = () => {
                child.value = mediaInput.value;
                sync();
                refreshBlock();
              };
              mediaLabel.appendChild(mediaInput);
              row.appendChild(mediaLabel);
              if (child.type === 'video') {
                sageVideoControls(row, child);
                let aspectLabel = make('label', {}, 'Proporção do vídeo'),
                  aspectSelect = make('select');
                [
                  ['16:9', '16:9 — horizontal (recomendado)'],
                  ['4:3', '4:3 — clássico'],
                  ['auto', 'Original — sem corte'],
                ].forEach(([value, label]) =>
                  aspectSelect.appendChild(make('option', { value }, label)),
                );
                aspectSelect.value = child.videoAspect || '16:9';
                aspectSelect.onchange = () => {
                  remember();
                  child.videoAspect = aspectSelect.value;
                  sync();
                  refreshBlock();
                };
                aspectLabel.appendChild(aspectSelect);
                row.appendChild(aspectLabel);
              }
              let titleLabel = make('label', {}, 'Título acessível'),
                titleInput = make('input', { type: 'text' });
              titleInput.value = child.mediaTitle || '';
              titleInput.onchange = () => {
                child.mediaTitle = titleInput.value;
                sync();
              };
              titleLabel.appendChild(titleInput);
              row.appendChild(titleLabel);
              let widthLabel = make('label', {}, 'Largura do player (%)'),
                widthInput = make('input', { type: 'number', min: '20', max: '100' });
              widthInput.value = child.mediaWidth ?? 100;
              widthInput.onchange = () => {
                child.mediaWidth = Math.max(20, Math.min(100, Number(widthInput.value) || 100));
                sync();
                refreshBlock();
              };
              widthLabel.appendChild(widthInput);
              row.appendChild(widthLabel);
              let picker = make(
                'button',
                { type: 'button', className: 'button' },
                'Biblioteca de mídia',
              );
              picker.onclick = () => {
                if (!window.wp || !wp.media) return alert('Biblioteca indisponível');
                let f = wp.media({
                  title: 'Selecionar mídia',
                  multiple: false,
                  library: { type: child.type },
                });
                f.on('select', () => {
                  child.value = f.state().get('selection').first().toJSON().url || '';
                  sync();
                  draw();
                });
                f.open();
              };
              row.appendChild(picker);
            }
            if (child.type === 'image') {
              let pick = make('button', { type: 'button', className: 'button' }, 'Biblioteca');
              pick.onclick = () => {
                if (!window.wp || !wp.media) return alert('Biblioteca indisponível');
                let frame = wp.media({
                  title: 'Selecionar imagem',
                  multiple: false,
                  library: { type: 'image' },
                });
                frame.on('select', () => {
                  let a = frame.state().get('selection').first().toJSON();
                  child.value = a.url || '';
                  child.alt = a.alt || '';
                  draw();
                });
                frame.open();
              };
              row.appendChild(pick);
              const addImageControl = (key, title, type, min, max, defaultValue) => {
                let label = make('label', {}, title),
                  input = make('input', { type });
                if (type === 'number') {
                  input.min = String(min);
                  input.max = String(max);
                  input.value = child[key] ?? defaultValue;
                } else input.value = child[key] ?? defaultValue;
                input.addEventListener('change', () => {
                  remember();
                  child[key] =
                    type === 'number'
                      ? Math.max(min, Math.min(max, Number(input.value) || 0))
                      : input.value;
                  sync();
                  refreshBlock();
                });
                label.appendChild(input);
                row.appendChild(label);
              };
              addImageControl(
                'imageLink',
                'Link da imagem (URL de destino)',
                'url',
                null,
                null,
                '',
              );
              addImageControl('imageWidth', 'Largura da imagem (%)', 'number', 10, 100, 100);
              let al = make('label', {}, 'Alinhamento da imagem'),
                sel = make('select');
              [
                ['left', 'Esquerda'],
                ['center', 'Centro'],
                ['right', 'Direita'],
              ].forEach(([v, t]) => {
                let op = make('option', { value: v }, t);
                sel.appendChild(op);
              });
              sel.value = child.align || 'left';
              sel.addEventListener('change', () => {
                remember();
                child.align = sel.value;
                sync();
                refreshBlock();
              });
              al.appendChild(sel);
              row.appendChild(al);
              addImageControl('radius', 'Cantos arredondados (px)', 'number', 0, 50, 0);
              for (const [key, title] of [
                ['marginTop', 'Margem superior (px)'],
                ['marginRight', 'Margem direita (px)'],
                ['marginBottom', 'Margem inferior (px)'],
                ['marginLeft', 'Margem esquerda (px)'],
              ])
                addImageControl(key, title, 'number', 0, 120, 0);
            }
            let remove = make(
              'button',
              { type: 'button', className: 'button-link-delete' },
              'Remover',
            );
            remove.disabled = !SAGE_FREE_WIDGET_TYPES.has(child.type);
            remove.title = remove.disabled
              ? ui("Widget legado Pro protegido contra exclusão no Free")
              : '';
            remove.onclick = () => {
              if (!SAGE_FREE_WIDGET_TYPES.has(child.type)) return;
              remember();
              col.splice(k, 1);
              draw();
            };
            row.appendChild(remove);
            section.appendChild(row);
          });
          panel.appendChild(section);
        });
        let addcol = make('button', { type: 'button', className: 'button' }, '+ Adicionar coluna');
        addcol.disabled = b.type === 'grid' || b.columns.length >= 6;
        addcol.onclick = () => {
          remember();
          b.columns.push([]);
          if (Array.isArray(b.columnPaddings)) b.columnPaddings.push(0);
          if (Array.isArray(b.columnMargins)) b.columnMargins.push(0);
          if (Array.isArray(b.columnBackgrounds)) b.columnBackgrounds.push('');
          if (Array.isArray(b.columnTextColors)) b.columnTextColors.push('');
          if (Array.isArray(b.columnLinkColors)) b.columnLinkColors.push('');
          for (const key of ['columnBorderWidths', 'columnBorderRadii'])
            if (Array.isArray(b[key])) b[key].push(0);
          if (Array.isArray(b.columnBorderColors)) b.columnBorderColors.push('');
          if (Array.isArray(b.columnShadows)) b.columnShadows.push('none');
          if (Array.isArray(b.columnHoverEffects)) b.columnHoverEffects.push('none');
          if (Array.isArray(b.columnEntranceEffects)) b.columnEntranceEffects.push('none');
          if (Array.isArray(b.columnEntranceDurations)) b.columnEntranceDurations.push(780);
          if (Array.isArray(b.columnEntranceDelays)) b.columnEntranceDelays.push(0);
          if (Array.isArray(b.columnEntranceRepeats)) b.columnEntranceRepeats.push(false);
          delete b.columnWidths;
          draw();
        };
        panel.appendChild(addcol);
      }
      if (b.type === 'spacer') {
        let inp = textField(panel, b, 'height', 'Altura do espaço (px)', 'number');
        if (!b.height) inp.value = 32;
      }
      if (b.type === 'sidebar_drawer') sageDrawerStyleControls(panel, b);
      if (b.type !== 'spacer' && b.type !== 'sidebar_drawer') {
        panel.appendChild(make('h4', {}, 'Estilo'));
        if (b.type !== 'image') {
          let cc = textField(panel, b, 'color', 'Cor do texto (ex.: #222222)', 'color');
          cc.value = b.color || '#222222';
          cc.oninput = () => {
            b.color = cc.value;
            sync();
            refreshBlock();
          };
        }
        let bg = textField(panel, b, 'background', 'Cor de fundo', 'color');
        bg.value = b.background || '#ffffff';
        bg.oninput = () => {
          b.background = bg.value;
          sync();
          refreshBlock();
        };

        if (b.type === 'heading' || b.type === 'text' || b.type === 'button') {
          let size = textField(panel, b, 'size', 'Tamanho da fonte (px)', 'number');
          size.min = '10';
          size.max = '96';
          size.value = b.size || (b.type === 'heading' ? 28 : 16);
          const sageAlignSelect = selectField(panel, b, 'align', 'Alinhamento', [
            ['', 'Padrão'],
            ['left', 'Esquerda'],
            ['center', 'Centro'],
            ['right', 'Direita'],
          ]);
          selectField(panel, b, 'weight', 'Peso da fonte', [
            ['', 'Normal'],
            ['bold', 'Negrito'],
          ]);
          let widthLabel = make('label', {}, 'Largura do elemento (%)');
          let widthSlider = make('input', { type: 'range', min: '20', max: '100', step: '5' });
          widthSlider.value = String(b.blockWidth || 100);
          let widthOut = make('span', {}, widthSlider.value + '%');
          widthSlider.addEventListener('input', () => {
            widthOut.textContent = widthSlider.value + '%';
          });
          widthSlider.addEventListener('change', () => {
            remember();
            b.blockWidth = Number(widthSlider.value);
            draw();
          });
          widthLabel.append(widthSlider, widthOut);
          panel.appendChild(widthLabel);
          let alignActions = make('div', { className: 'sage-alignment-actions' });
          const sageAlignButtons = [];
          function sageRefreshAlignButtons() {
            const current = b.align || 'left';
            sageAlignButtons.forEach(([value, button]) => {
              button.classList.toggle('button-primary', value === current);
              button.setAttribute('aria-pressed', String(value === current));
            });
          }
          [
            ['left', '⬅ Esquerda'],
            ['center', '↔ Centro'],
            ['right', 'Direita ➡'],
          ].forEach(([val, label]) => {
            let bt = make('button', { type: 'button', className: 'button' }, label);
            bt.onclick = () => {
              remember();
              b.align = val;
              draw();
            };
            sageAlignButtons.push([val, bt]);
            alignActions.append(bt);
          });
          panel.appendChild(alignActions);
          sageRefreshAlignButtons();
          if (sageAlignSelect) sageAlignSelect.addEventListener('change', sageRefreshAlignButtons);
        }
        if (['heading', 'text'].includes(b.type)) typographyControls(panel, b);
        if (['heading', 'text', 'button'].includes(b.type)) {
          let tablet = textField(
            panel,
            b,
            'tabletSize',
            'Tamanho da fonte no tablet (px; vazio = automático)',
            'number',
          );
          tablet.min = '10';
          tablet.max = '96';
          tablet.value = b.tabletSize || '';
          let mobile = textField(
            panel,
            b,
            'mobileSize',
            'Tamanho da fonte no celular (px; vazio = automático)',
            'number',
          );
          mobile.min = '10';
          mobile.max = '96';
          mobile.value = b.mobileSize || '';
        }
        if (b.type === 'button') textField(panel, b, 'radius', 'Arredondamento (px)', 'number');
        let gTitle = make('h4', {}, 'Gradiente de fundo (opcional)');
        panel.appendChild(gTitle);
        let gs = textField(panel, b, 'gradientStart', 'Cor inicial do gradiente', 'color');
        gs.value = b.gradientStart || '#ffffff';
        gs.oninput = () => {
          b.gradientStart = gs.value;
          sync();
          refreshBlock();
        };
        let ge = textField(panel, b, 'gradientEnd', 'Cor final do gradiente', 'color');
        ge.value = b.gradientEnd || '#eeeeee';
        ge.oninput = () => {
          b.gradientEnd = ge.value;
          sync();
          refreshBlock();
        };
        selectField(panel, b, 'gradientDirection', 'Direção do gradiente', [
          ['to right', 'Esquerda → direita'],
          ['to bottom', 'Cima → baixo'],
          ['135deg', 'Diagonal'],
        ]);
        let clearG = make('button', { type: 'button', className: 'button' }, 'Remover gradiente');
        clearG.onclick = () => {
          delete b.gradientStart;
          delete b.gradientEnd;
          delete b.gradientDirection;
          draw();
        };
        panel.appendChild(clearG);
        let border = textField(panel, b, 'borderColor', 'Cor da borda', 'color');
        border.value = b.borderColor || '#dddddd';
        border.oninput = () => {
          b.borderColor = border.value;
          sync();
          refreshBlock();
        };
        let borderW = textField(panel, b, 'borderWidth', 'Largura da borda (0–12 px)', 'number');
        borderW.min = '0';
        borderW.max = '12';
        borderW.value = b.borderWidth || 0;
        let radius = textField(panel, b, 'radius', 'Cantos arredondados (px)', 'number');
        radius.min = '0';
        radius.max = '50';
        radius.value = b.radius || 0;
        selectField(panel, b, 'shadow', 'Sombra', [
          ['', 'Sem sombra'],
          ['soft', 'Sombra suave'],
        ]);
        if (b.type === 'columns' || b.type === 'grid') {
          textField(panel, b, 'backgroundImage', 'URL da imagem de fundo', 'url');
          let bgPick = make(
            'button',
            { type: 'button', className: 'button' },
            'Imagem de fundo da biblioteca',
          );
          bgPick.onclick = () => {
            if (!window.wp || !wp.media) return alert('Biblioteca indisponível');
            let frame = wp.media({
              title: 'Imagem de fundo',
              multiple: false,
              library: { type: 'image' },
            });
            frame.on('select', () => {
              let a = frame.state().get('selection').first().toJSON();
              b.backgroundImage = a.url || '';
              draw();
            });
            frame.open();
          };
          panel.appendChild(bgPick);
        }
      }
      if (b.type !== 'spacer') {
        panel.appendChild(make('h4', {}, 'Espaçamento'));
        for (const key of ['padding', 'margin']) {
          let inp = textField(
            panel,
            b,
            key,
            key === 'padding' ? 'Espaçamento interno geral (px)' : 'Margem externa geral (px)',
            'number',
          );
          inp.min = '0';
          inp.max = '120';
          inp.value = b[key] ?? 0;
        }
        panel.appendChild(
          make(
            'p',
            { className: 'description' },
            'Opcional: personalize cada lado. Deixe em branco para usar a medida geral.',
          ),
        );
        for (const [prefix, title] of [
          ['padding', 'Espaçamento interno por lado'],
          ['margin', 'Margem externa por lado'],
        ]) {
          panel.appendChild(make('h4', {}, title));
          const grid = make('div', { className: 'sage-spacing-grid' });
          for (const [side, label] of [
            ['Top', 'Cima'],
            ['Right', 'Direita'],
            ['Bottom', 'Baixo'],
            ['Left', 'Esquerda'],
          ]) {
            const key = prefix + side,
              lab = make('label', {}, label),
              inp = make('input', {
                type: 'number',
                min: '0',
                max: '120',
                step: '1',
                placeholder: 'Geral',
              });
            inp.value = b[key] ?? '';
            inp.addEventListener('input', () => {
              if (inp.value === '') delete b[key];
              else b[key] = Math.max(0, Math.min(120, Number(inp.value) || 0));
              sync();
              refreshBlock();
            });
            lab.appendChild(inp);
            grid.appendChild(lab);
          }
          panel.appendChild(grid);
        }
      }
      panel.appendChild(
        make(
          'p',
          { className: 'description' },
          'Arraste os elementos entre colunas ou seções; ajuste as larguras pela divisória na prévia de computador. Salve para guardar. Prévia de celular é aproximada.',
        ),
      );
    }

    } // Original Free property controls.

    // Sage 1.6.9 — organize existing controls in clean inspector tabs.
    // Move DOM nodes, retaining existing event listeners and WordPress media controls.
    if (selected >= 0 && items[selected] && !selectedExtension) {
      const fixed = Array.from(panel.children).slice(0, 3); // back button, heading, selected block name
      const controls = Array.from(panel.children).slice(3);
      const tabs = make('div', {
        className: 'sage-inspector-tabs',
        role: 'tablist',
        'aria-label': ui("Configurações do elemento"),
      });
      const panes = {};
      const names = [
        ['content', 'Conteúdo'],
        ['style', 'Estilo'],
        ['advanced', 'Avançado'],
      ];
      let active = 'content';
      names.forEach(([key, name]) => {
        const btn = make(
          'button',
          {
            type: 'button',
            className: 'sage-inspector-tab',
            role: 'tab',
            'aria-selected': key === 'content' ? 'true' : 'false',
          },
          name,
        );
        btn.dataset.tab = key;
        tabs.appendChild(btn);
        panes[key] = make('div', { className: 'sage-inspector-pane', role: 'tabpanel' });
        panes[key].hidden = key !== 'content';
        btn.onclick = () => {
          active = key;
          names.forEach(([k]) => {
            panes[k].hidden = k !== active;
            tabs
              .querySelector('[data-tab="' + k + '"]')
              .setAttribute('aria-selected', k === active ? 'true' : 'false');
          });
        };
      });
      let bucket = 'content';
      controls.forEach((node) => {
        if (node.tagName === 'H4') {
          const heading = (node.textContent || '').trim().toLowerCase();
          if (heading === 'estilo') {
            bucket = 'style';
            node.remove();
            return;
          }
          if (heading === 'espaçamento') {
            bucket = 'advanced';
            node.remove();
            return;
          }
        }
        panes[bucket].appendChild(node);
      });
      panel.appendChild(tabs);
      names.forEach(([key]) => panel.appendChild(panes[key]));
    }
    const responsiveTarget = selectedExtension || (selected >= 0 && items[selected]) ? (extensionSelection || items[selected]) : null;
    if (responsiveTarget) {
      const enabled = responsiveTarget.type==='shared_component'&&!window.SageComponentStudioConfig?.canManage?false:(selectedExtension ? mixedSaveEnabled() : SAGE_FREE_WIDGET_TYPES.has(responsiveTarget.type));
      if (enabled) panel.appendChild(window.SageResponsive.controls(responsiveTarget, {
        device,
        change(next) { remember(); if (Object.keys(next).length) responsiveTarget.sageResponsive = next; else delete responsiveTarget.sageResponsive; sync(); draw(); }
      }));
    }
    let leftSidebar = make('aside', {
      className:
        'sage-sidebar' + (selected >= 0 && items[selected] ? ' is-editing' : ' is-browsing'),
      'aria-label': ui("Elementos e configurações"),
    });
    if(window.SageDynamicStudio)leftSidebar.appendChild(window.SageDynamicStudio.manager({insert(code){if(items.length>=150)return;remember();items.push({type:'free_shortcode',value:code});selected=items.length-1;selectedExtensionPath=null;sync();draw();}}));
    if (window.SageGlobalStyles) leftSidebar.appendChild(window.SageGlobalStyles.manager());
    if(window.SageComponentStudio)leftSidebar.appendChild(window.SageComponentStudio.manager({
      snapshot(){const value=selectedExtensionPath?take(selectedExtensionPath):items[selected];return JSON.parse(JSON.stringify(value?[value]:items));},
      insert(id){if(items.length>=150)return;remember();items.push({type:'shared_component',value:String(id)});selected=items.length-1;selectedExtensionPath=null;sync();draw();}
    }));
    if (window.SageDesignBridge) leftSidebar.appendChild(window.SageDesignBridge.manager({
      insert(code) {if(items.length>=150)return;remember();items.push({type:'free_shortcode',value:code});selected=items.length-1;selectedExtensionPath=null;sync();draw();},
      async detach(resolve) {
        const path=selectedExtensionPath?.slice()||[selected],before=take(path);
        if(before?.type!=='free_shortcode')throw new Error('Selecione o shortcode de um componente.');
        const layout=await resolve(before.value);
        if(take(path)!==before)throw new Error('A seleção mudou. Tente novamente.');
        const list=path.length===1?items:take(path.slice(0,-2))?.columns[path[path.length-2]];
        if(!list||!Array.isArray(layout)||list.length-1+layout.length>(path.length===1?150:25)||layoutEntries(items).length+layoutEntries(layout).length>4650)throw new Error('A estrutura excede os limites do editor.');
        remember();list.splice(path[path.length-1],1,...layout);selectedExtensionPath=null;sync();draw();
      }
    }));

    leftSidebar.append(palette);
    if (mixedSaveEnabled()) {
      const navigator = make('details', {});
      navigator.open = true;
      navigator.appendChild(make('summary', {}, 'Estrutura de containers'));
      const tree = make('div', { className: 'sage-structure-tree' });
      tree.setAttribute('role', 'group');
      tree.setAttribute('aria-label', 'Estrutura da página');
      tree.addEventListener('keydown', event => {
        if (event.target.tagName !== 'SUMMARY') return;
        const row = event.target, node = row.parentElement;
        const rows = [...tree.querySelectorAll('summary')].filter(summary => {
          for (let parent = summary.parentElement.parentElement; parent && parent !== tree; parent = parent.parentElement) {
            if (parent.tagName === 'DETAILS' && !parent.open) return false;
          }
          return true;
        });
        let focus;
        if (event.key === 'ArrowRight') { node.open = true; sageNavigatorExpansion.set(node.sageItem, true); }
        else if (event.key === 'ArrowLeft') {
          if (node.open) { node.open = false; sageNavigatorExpansion.set(node.sageItem, false); }
          else focus = node.parentElement.closest('details')?.querySelector(':scope > summary');
        } else if (event.key === 'ArrowDown') focus = rows[rows.indexOf(row) + 1];
        else if (event.key === 'ArrowUp') focus = rows[rows.indexOf(row) - 1];
        else if (event.key === 'Home') focus = rows[0];
        else if (event.key === 'End') focus = rows[rows.length - 1];
        else return;
        event.preventDefault(); if (focus) focus.focus();
      });
      const branch = (list, prefix = []) => {
        list.forEach((item, index) => {
          const path = [...prefix, index];
          const node = make('details', {});
          node.sageItem = item;
          node.open = sageNavigatorExpansion.get(item) !== false;
          node.addEventListener('toggle', () => sageNavigatorExpansion.set(item, node.open));
          node.style.marginLeft = prefix.length ? '12px' : '0';
          const row = make('summary', {}, item.type + ' · ' + (index + 1));
          row.draggable = canMoveItem(item);
          row.addEventListener('dragstart', e => { e.stopPropagation(); dragging = path; e.dataTransfer.setData('text/plain', JSON.stringify(path)); });
          row.addEventListener('dragend', () => { dragging = null; clearDropMarks(); });
          bindDrop(row, path);
          node.appendChild(row);
          if ((SAGE_FREE_WIDGET_TYPES.has(item.type) && !sageExtension(item)) || (sageExtension(item) && canMoveItem(item))) {
            const edit = make('button', { type: 'button' }, 'Editar elemento');
            edit.addEventListener('click', () => {
              selected = path[0]; selectedExtensionPath = path; extensionSession = null; draw();
            });
            node.appendChild(edit);
          }
          if (canMoveItem(item)) {
            for (const [label, offset] of [['Mover acima', -1], ['Mover abaixo', 2]]) {
              const action = make('button', { type: 'button' }, label);
              action.disabled = offset < 0 ? index === 0 : index === list.length - 1;
              action.addEventListener('click', () => move(path, [...prefix, index + offset]));
              node.appendChild(action);
            }
            if (prefix.length) {
              const lift = make('button', { type: 'button' }, 'Mover para nível principal');
              lift.addEventListener('click', () => move(path, [items.length])); node.appendChild(lift);
            }
            const duplicate = make('button', { type: 'button' }, 'Duplicar estrutura');
            duplicate.addEventListener('click', () => {
              if (list.length >= (prefix.length ? 25 : 150) || layoutEntries(items).length + layoutEntries([item]).length > 4650) return;
              remember(); list.splice(index + 1, 0, clone(item)); draw(); sync();
            });
            node.appendChild(duplicate);
          }
          if (['columns', 'grid'].includes(item.type)) (item.columns || []).forEach((children, cell) => {
            const slot = make('div', {}, 'Célula ' + (cell + 1) + ' · soltar ao final');
            slot.tabIndex = 0;
            bindDrop(slot, [...path, cell, children.length]);
            node.appendChild(slot);
            if (path.length < 15) {
              const add = make('button', { type: 'button' }, 'Adicionar container na célula ' + (cell + 1));
              add.addEventListener('click', () => {
                if (children.length >= 25 || layoutEntries(items).length >= 4650) return;
                remember(); children.push({type: 'columns', value: '', columns: [[], []], mobileStack: true}); draw(); sync();
              });
              node.appendChild(add);
            }
            const group = make('div', { role: 'group', 'aria-label': 'Célula ' + (cell + 1) });
            // Build descendants into their own group without changing item identity.
            const nested = buildBranch(children, [...path, cell]);
            group.appendChild(nested); node.appendChild(group);
          });
          tree.appendChild(node);
        });
      };
      const buildBranch = (list, prefix) => {
        // A temporary insertion target keeps the recursive tree in document order.
        const start = tree.childNodes.length;
        branch(list, prefix);
        const fragment = document.createDocumentFragment();
        while (tree.childNodes.length > start) fragment.appendChild(tree.childNodes[start]);
        return fragment;
      };
      branch(items);
      const end = make('div', {}, 'Soltar no nível principal');
      bindDrop(end, [items.length]); tree.appendChild(end);
      navigator.appendChild(tree); leftSidebar.appendChild(navigator);
    }
    leftSidebar.append(panel);
    // Fit the fixed 768px/390px design preview into the available editor column.
    // CSS zoom scales the *visual preview* only; block measurements and stored JSON stay unchanged.
    function sageFitDevicePreview() {
      const stage = root.querySelector('.sage-preview-stage');
      if (!stage) return;
      const viewport = stage.querySelector('.sage-preview-viewport');
      const currentCanvas = viewport && (viewport.querySelector('.sage-public-live-frame') || viewport.querySelector('.sage-canvas'));
      if (!currentCanvas || !viewport) return;
      const mode = stage.getAttribute('data-sage-device');
      const logicalWidth = sagePreviewWidths[mode];
      currentCanvas.style.zoom = '';
      if (!logicalWidth) return;
      const usableWidth = Math.max(0, viewport.clientWidth - 8);
      if (usableWidth) currentCanvas.style.zoom = String(Math.min(1, usableWidth / logicalWidth));
    }
    let sageFitObserver = null;
    window.addEventListener('resize', () => window.requestAnimationFrame(sageFitDevicePreview));
    // Device preview lives inside a scrollable stage. It never changes saved block data.
    let previewStage = make('div', { className: 'sage-preview-stage', 'data-sage-device': device });
    let viewport = make('div', { className: 'sage-preview-viewport' });
    let deviceMeta = make('div', { className: 'sage-viewport-caption' });
    const widths = Object.fromEntries(Object.entries(sagePreviewWidths).map(([key,value])=>[key,value+'px']));
    deviceMeta.appendChild(
      make('strong', {}, { desktop: 'Desktop', tablet: 'Tablet', mobile: 'Mobile' }[device]),
    );
    deviceMeta.appendChild(
      make('span', {}, ' · ' + widths[device] + ' · Prévia aproximada / Approximate preview'),
    );
    viewport.appendChild(canvas);
    if (sagePublicLive) {
      canvas.hidden=true;
      const liveStatus=make('p',{className:'sage-public-live-status',role:'status'},'Atualizando prévia pública…');
      const liveFrame=make('iframe',{className:'sage-public-live-frame',title:'Prévia pública responsiva',sandbox:'allow-scripts',referrerpolicy:'no-referrer'});
      liveFrame.style.cssText='display:block;border:0;max-width:none;width:'+sagePreviewWidths[device]+'px;height:850px;background:white';
      viewport.append(liveStatus,liveFrame);
    }
    previewStage.append(deviceMeta, viewport);
    body.append(leftSidebar, previewStage);
    root.appendChild(body);
    leftSidebar.scrollTop = sidebarScroll;
    previewStage.scrollTop = stageScroll;
    if (sageFitObserver) {
      sageFitObserver.disconnect();
      sageFitObserver = null;
    }
    window.requestAnimationFrame(sageFitDevicePreview);
    if(sagePublicLive)sageScheduleLive();
    if (typeof ResizeObserver !== 'undefined') {
      sageFitObserver = new ResizeObserver(() =>
        window.requestAnimationFrame(sageFitDevicePreview),
      );
      sageFitObserver.observe(viewport);
    }
  }
  draw();
})();
