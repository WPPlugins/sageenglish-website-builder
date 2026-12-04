(function (global) {
  'use strict';
  if (Object.prototype.hasOwnProperty.call(global, 'SageBuilderExtensions')) return;
  const entries = new Map();
  let sealed = false;
  const loading = new Set();
  const editors = new Map();
  const fields = Object.freeze({ name: 'string', price: 'string', currency: 'string', period: 'string', description: 'string', features: 'string', buttonText: 'string', url: 'string', highlight: 'boolean' });
  const pricing = Object.freeze({ id: 'sage-pro/pricing', widget_type: 'pricing', api_version: 1, schema_version: 1, provider: 'sage-page-builder-pro', editor_script: 'sage-pro-pricing-extension', fields });
  const accordion = Object.freeze({ id: 'sage-pro/accordion', widget_type: 'accordion', api_version: 1, schema_version: 1, provider: 'sage-page-builder-pro', editor_script: 'sage-pro-accordion-extension', fields: Object.freeze({ items: 'array' }) });
  const tabs = Object.freeze({ ...accordion, id: 'sage-pro/tabs', widget_type: 'tabs', editor_script: 'sage-pro-tabs-extension' });
  const cta = Object.freeze({
    ...accordion, id: 'sage-pro/cta', widget_type: 'cta', editor_script: 'sage-pro-cta-extension',
    fields: Object.freeze({ heading: 'string', description: 'string', buttonText: 'string', url: 'string', newTab: 'boolean' })
  });
  const testimonial = Object.freeze({
    ...accordion, id: 'sage-pro/testimonial', widget_type: 'testimonial', editor_script: 'sage-pro-testimonial-extension',
    fields: Object.freeze({ quote: 'string', author: 'string', role: 'string', rating: 'integer' })
  });
  const notice = Object.freeze({
    ...accordion, id: 'sage-pro/notice', widget_type: 'notice', editor_script: 'sage-pro-notice-extension',
    fields: Object.freeze({ title: 'string', message: 'string', tone: 'string' })
  });
  const progress = Object.freeze({
    ...accordion, id: 'sage-pro/progress', widget_type: 'progress', editor_script: 'sage-pro-progress-extension',
    fields: Object.freeze({ label: 'string', value: 'integer', showPercent: 'boolean' })
  });
  const counter = Object.freeze({ ...progress, schema_version: 2, id: 'sage-pro/counter', widget_type: 'counter', editor_script: 'sage-pro-counter-extension', fields: Object.freeze({ label: 'string', value: 'number', prefix: 'string', suffix: 'string', duration: 'integer', schemaVersion: 'integer', startValue: 'number', fontSize: 'integer', fontWeight: 'integer', fontFamily: 'string', numberColor: 'string', labelColor: 'string', align: 'string' }) });
  const menu = Object.freeze({ id:'sage-pro/menu',widget_type:'navmenu',api_version:1,schema_version:2,provider:'sage-page-builder-pro',editor_script:'sage-pro-menu-extension',fields:Object.freeze({schemaVersion:'integer',source:'object',items:'array',label:'string',orientation:'string',alignment:'string',typography:'object',spacing:'object',states:'object',submenu:'object',responsive:'object',focus:'object'}) });
  const gallery = Object.freeze({
    ...accordion, id: 'sage-pro/gallery', widget_type: 'pro-gallery', editor_script: 'sage-pro-gallery-extension',
    fields: Object.freeze({ schemaVersion: 'integer', heading: 'string', items: 'array', columns: 'object', style: 'object', lightbox: 'boolean' })
  });
  const countdown = Object.freeze({ ...accordion,id:'sage-pro/countdown',widget_type:'countdown',editor_script:'sage-pro-countdown-extension',fields:Object.freeze({title:'string',deadline:'string',completedText:'string',accent:'string'}) });
  const contact = Object.freeze({ ...accordion,id:'sage-pro/contact',widget_type:'contact',editor_script:'sage-pro-contact-extension',fields:Object.freeze({title:'string',description:'string',buttonText:'string',accent:'string',advanced:'object'}) });
  const hotspot = Object.freeze({ ...accordion,id:'sage-pro/hotspot',widget_type:'hotspot',editor_script:'sage-pro-hotspot-extension',fields:Object.freeze({imageUrl:'string',imageAlt:'string',points:'array',accent:'string'}) });
  const carousel = Object.freeze({ ...accordion, id:'sage-pro/carousel',widget_type:'carousel',editor_script:'sage-pro-carousel-extension',fields:Object.freeze({slides:'array',autoplay:'boolean',interval:'integer',accent:'string'}) });
  const flipbox = Object.freeze({ ...accordion, id:'sage-pro/flipbox', widget_type:'flipbox', editor_script:'sage-pro-flipbox-extension', fields:Object.freeze({frontTitle:'string',frontText:'string',backTitle:'string',backText:'string',accent:'string'}) });
  const tooltip = Object.freeze({ ...accordion,id:'sage-pro/tooltip',widget_type:'tooltip',editor_script:'sage-pro-tooltip-extension',fields:Object.freeze({label:'string',content:'string',position:'string',accent:'string'}) });
  const modal = Object.freeze({ ...accordion,id:'sage-pro/modal',widget_type:'modal',editor_script:'sage-pro-modal-extension',fields:Object.freeze({buttonText:'string',title:'string',content:'string',accent:'string'}) });
  const timeline = Object.freeze({ ...accordion,id:'sage-pro/timeline',widget_type:'timeline',editor_script:'sage-pro-timeline-extension',fields:Object.freeze({date:'string',title:'string',description:'string',accent:'string'}) });
  const compare = Object.freeze({ ...accordion,id:'sage-pro/compare',widget_type:'compare',editor_script:'sage-pro-compare-extension',fields:Object.freeze({title:'string',before:'string',after:'string',accent:'string'}) });
  const circle = Object.freeze({ ...accordion,id:'sage-pro/circle',widget_type:'circle',editor_script:'sage-pro-circle-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'}) });
  const signal = Object.freeze({ ...circle,id:'sage-pro/signal',widget_type:'signal',editor_script:'sage-pro-signal-extension'});
  const steps = Object.freeze({ ...signal,id:'sage-pro/steps',widget_type:'steps',editor_script:'sage-pro-steps-extension'});
  const rating = Object.freeze({ ...circle,id:'sage-pro/rating',widget_type:'rating',editor_script:'sage-pro-rating-extension'});
  const animated = Object.freeze({ ...rating,id:'sage-pro/animated',widget_type:'animated',editor_script:'sage-pro-animated-extension'});
  const badge = Object.freeze({ ...animated,id:'sage-pro/badge',widget_type:'badge',editor_script:'sage-pro-badge-extension'});
  const divider = Object.freeze({ ...badge,id:'sage-pro/divider',widget_type:'divider',editor_script:'sage-pro-divider-extension'});
  const highlightbox = Object.freeze({ ...badge,id:'sage-pro/highlightbox',widget_type:'highlightbox',editor_script:'sage-pro-highlightbox-extension'});
  const quotecard = Object.freeze({ ...highlightbox,id:'sage-pro/quotecard',widget_type:'quotecard',editor_script:'sage-pro-quotecard-extension'});
  const trustseal = Object.freeze({ ...highlightbox,id:'sage-pro/trustseal',widget_type:'trustseal',editor_script:'sage-pro-trustseal-extension'});
  const alertstrip = Object.freeze({ ...highlightbox,id:'sage-pro/alertstrip',widget_type:'alertstrip',editor_script:'sage-pro-alertstrip-extension'});
  const infocard = Object.freeze({ ...highlightbox,id:'sage-pro/infocard',widget_type:'infocard',editor_script:'sage-pro-infocard-extension'});
  const stepbadge = Object.freeze({ ...highlightbox,id:'sage-pro/stepbadge',widget_type:'stepbadge',editor_script:'sage-pro-stepbadge-extension'});
  const progressbar = Object.freeze({ ...highlightbox,id:'sage-pro/progressbar',widget_type:'progressbar',editor_script:'sage-pro-progressbar-extension'});
  const captiondivider = Object.freeze({ ...highlightbox,id:'sage-pro/captiondivider',widget_type:'captiondivider',editor_script:'sage-pro-captiondivider-extension'});
  const trendmetric = Object.freeze({ ...highlightbox,id:'sage-pro/trendmetric',widget_type:'trendmetric',editor_script:'sage-pro-trendmetric-extension'});
  const discountmeter = Object.freeze({ ...highlightbox,id:'sage-pro/discountmeter',widget_type:'discountmeter',editor_script:'sage-pro-discountmeter-extension'});
  const goaltracker = Object.freeze({ ...highlightbox,id:'sage-pro/goaltracker',widget_type:'goaltracker',editor_script:'sage-pro-goaltracker-extension'});
  const ringmeter = Object.freeze({ ...highlightbox,id:'sage-pro/ringmeter',widget_type:'ringmeter',editor_script:'sage-pro-ringmeter-extension'});
  const thermogauge = Object.freeze({ ...highlightbox,id:'sage-pro/thermogauge',widget_type:'thermogauge',editor_script:'sage-pro-thermogauge-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const trafficlight = Object.freeze({ ...highlightbox,id:'sage-pro/trafficlight',widget_type:'trafficlight',editor_script:'sage-pro-trafficlight-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const priorityflag = Object.freeze({ ...highlightbox,id:'sage-pro/priorityflag',widget_type:'priorityflag',editor_script:'sage-pro-priorityflag-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const deadlinebadge = Object.freeze({ ...highlightbox,id:'sage-pro/deadlinebadge',widget_type:'deadlinebadge',editor_script:'sage-pro-deadlinebadge-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const stockmeter = Object.freeze({ ...highlightbox,id:'sage-pro/stockmeter',widget_type:'stockmeter',editor_script:'sage-pro-stockmeter-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const satisfaction = Object.freeze({ ...highlightbox,id:'sage-pro/satisfaction',widget_type:'satisfaction',editor_script:'sage-pro-satisfaction-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const batterylevel = Object.freeze({ ...highlightbox,id:'sage-pro/batterylevel',widget_type:'batterylevel',editor_script:'sage-pro-batterylevel-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const wifisignal = Object.freeze({ ...highlightbox,id:'sage-pro/wifisignal',widget_type:'wifisignal',editor_script:'sage-pro-wifisignal-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const heartscore = Object.freeze({ ...highlightbox,id:'sage-pro/heartscore',widget_type:'heartscore',editor_script:'sage-pro-heartscore-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const qualityscale = Object.freeze({ ...highlightbox,id:'sage-pro/qualityscale',widget_type:'qualityscale',editor_script:'sage-pro-qualityscale-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const riskscale = Object.freeze({ ...highlightbox,id:'sage-pro/riskscale',widget_type:'riskscale',editor_script:'sage-pro-riskscale-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const occupancy = Object.freeze({ ...highlightbox,id:'sage-pro/occupancy',widget_type:'occupancy',editor_script:'sage-pro-occupancy-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const moodscale = Object.freeze({ ...highlightbox,id:'sage-pro/moodscale',widget_type:'moodscale',editor_script:'sage-pro-moodscale-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const speedometer = Object.freeze({ ...highlightbox,id:'sage-pro/speedometer',widget_type:'speedometer',editor_script:'sage-pro-speedometer-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const medalrank = Object.freeze({ ...highlightbox,id:'sage-pro/medalrank',widget_type:'medalrank',editor_script:'sage-pro-medalrank-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const servicestatus = Object.freeze({ ...highlightbox,id:'sage-pro/servicestatus',widget_type:'servicestatus',editor_script:'sage-pro-servicestatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const projectstatus = Object.freeze({ ...highlightbox,id:'sage-pro/projectstatus',widget_type:'projectstatus',editor_script:'sage-pro-projectstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const deliverystatus = Object.freeze({ ...highlightbox,id:'sage-pro/deliverystatus',widget_type:'deliverystatus',editor_script:'sage-pro-deliverystatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const paymentstatus = Object.freeze({ ...highlightbox,id:'sage-pro/paymentstatus',widget_type:'paymentstatus',editor_script:'sage-pro-paymentstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const approvalstatus = Object.freeze({ ...highlightbox,id:'sage-pro/approvalstatus',widget_type:'approvalstatus',editor_script:'sage-pro-approvalstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const verificationstatus = Object.freeze({ ...highlightbox,id:'sage-pro/verificationstatus',widget_type:'verificationstatus',editor_script:'sage-pro-verificationstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const slastatus = Object.freeze({ ...highlightbox,id:'sage-pro/slastatus',widget_type:'slastatus',editor_script:'sage-pro-slastatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const connectionstatus = Object.freeze({ ...highlightbox,id:'sage-pro/connectionstatus',widget_type:'connectionstatus',editor_script:'sage-pro-connectionstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const backupstatus = Object.freeze({ ...highlightbox,id:'sage-pro/backupstatus',widget_type:'backupstatus',editor_script:'sage-pro-backupstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const maintenancestatus = Object.freeze({ ...highlightbox,id:'sage-pro/maintenancestatus',widget_type:'maintenancestatus',editor_script:'sage-pro-maintenancestatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const publicationstatus = Object.freeze({ ...highlightbox,id:'sage-pro/publicationstatus',widget_type:'publicationstatus',editor_script:'sage-pro-publicationstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const syncstatus = Object.freeze({ ...highlightbox,id:'sage-pro/syncstatus',widget_type:'syncstatus',editor_script:'sage-pro-syncstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const auditstatus = Object.freeze({ ...highlightbox,id:'sage-pro/auditstatus',widget_type:'auditstatus',editor_script:'sage-pro-auditstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const deploymentstatus = Object.freeze({ ...highlightbox,id:'sage-pro/deploymentstatus',widget_type:'deploymentstatus',editor_script:'sage-pro-deploymentstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const homologationstatus = Object.freeze({ ...highlightbox,id:'sage-pro/homologationstatus',widget_type:'homologationstatus',editor_script:'sage-pro-homologationstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const reviewstatus = Object.freeze({ ...highlightbox,id:'sage-pro/reviewstatus',widget_type:'reviewstatus',editor_script:'sage-pro-reviewstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const enrollmentstatus = Object.freeze({ ...highlightbox,id:'sage-pro/enrollmentstatus',widget_type:'enrollmentstatus',editor_script:'sage-pro-enrollmentstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const supportstatus = Object.freeze({ ...highlightbox,id:'sage-pro/supportstatus',widget_type:'supportstatus',editor_script:'sage-pro-supportstatus-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const npsscore = Object.freeze({ ...highlightbox,id:'sage-pro/npsscore',widget_type:'npsscore',editor_script:'sage-pro-npsscore-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const safetyindex = Object.freeze({ ...highlightbox,id:'sage-pro/safetyindex',widget_type:'safetyindex',editor_script:'sage-pro-safetyindex-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const reliability = Object.freeze({ ...highlightbox,id:'sage-pro/reliability',widget_type:'reliability',editor_script:'sage-pro-reliability-extension',fields:Object.freeze({label:'string',value:'integer',accent:'string',size:'integer'})});
  const gradient = Object.freeze({ ...highlightbox,id:'sage-pro/gradient',widget_type:'gradient',editor_script:'sage-pro-gradient-extension'});
  const featurelist = Object.freeze({...accordion,id:'sage-pro/featurelist',widget_type:'featurelist',editor_script:'sage-pro-featurelist-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const profilecard = Object.freeze({...accordion,id:'sage-pro/profilecard',widget_type:'profilecard',editor_script:'sage-pro-profilecard-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const statcard = Object.freeze({...accordion,id:'sage-pro/statcard',widget_type:'statcard',editor_script:'sage-pro-statcard-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const datatable = Object.freeze({...accordion,id:'sage-pro/datatable',widget_type:'datatable',editor_script:'sage-pro-datatable-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const downloadbutton = Object.freeze({...accordion,id:'sage-pro/downloadbutton',widget_type:'downloadbutton',editor_script:'sage-pro-downloadbutton-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const whatsapp = Object.freeze({...accordion,id:'sage-pro/whatsapp',widget_type:'whatsapp',editor_script:'sage-pro-whatsapp-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const searchbar = Object.freeze({...accordion,id:'sage-pro/searchbar',widget_type:'searchbar',editor_script:'sage-pro-searchbar-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const copybutton = Object.freeze({...accordion,id:'sage-pro/copybutton',widget_type:'copybutton',editor_script:'sage-pro-copybutton-extension',fields:Object.freeze({label:'string',content:'string',accent:'string',size:'integer'})});
  const floating = Object.freeze({...accordion,id:'sage-pro/floating',widget_type:'floating',editor_script:'sage-pro-floating-extension',fields:Object.freeze({label:'string',url:'string',accent:'string',size:'integer'})});
  const ticker = Object.freeze({...gradient,id:'sage-pro/ticker',widget_type:'ticker',editor_script:'sage-pro-ticker-extension'});
  const definitions = new Map([downloadbutton, whatsapp, searchbar, datatable, statcard, profilecard, featurelist, copybutton, floating, ticker, gradient, deadlinebadge, stockmeter, satisfaction, batterylevel, wifisignal, heartscore, qualityscale, riskscale, occupancy, moodscale, speedometer, medalrank, servicestatus, projectstatus, deliverystatus, paymentstatus, approvalstatus, verificationstatus, slastatus, connectionstatus, backupstatus, maintenancestatus, publicationstatus, syncstatus, auditstatus, deploymentstatus, homologationstatus, reviewstatus, enrollmentstatus, supportstatus, npsscore, safetyindex, reliability, priorityflag, trafficlight, thermogauge, ringmeter, goaltracker, discountmeter, trendmetric, captiondivider, progressbar, stepbadge, infocard, alertstrip, trustseal, quotecard, highlightbox, divider, badge, animated, rating, steps, signal, circle, compare, timeline, countdown, tooltip, modal, pricing, accordion, tabs, cta, testimonial, notice, progress, counter, flipbox, carousel, hotspot, contact, menu, gallery].map(definition => [definition.id, definition]));
  const labels = new Map([[downloadbutton.id, 'Botão Download Pro'], [whatsapp.id, 'Botão WhatsApp Pro'], [searchbar.id, 'Barra de Pesquisa Pro'], [datatable.id, 'Tabela de Dados Pro'], [statcard.id, 'Cartão de Estatísticas Pro'], [profilecard.id, 'Cartão de Perfil Pro'], [featurelist.id, 'Lista de Benefícios Pro'], [copybutton.id, 'Botão Copiar Pro'], [floating.id, 'Botão Flutuante Pro'], [countdown.id, 'Contagem Regressiva'], [tooltip.id, 'Tooltip / Dica Interativa Pro'], [modal.id, 'Popup / Modal Pro'], [timeline.id, 'Linha do Tempo Pro'], [compare.id, 'Comparação Antes / Depois Pro'], [circle.id, 'Progresso Circular Pro'], [rating.id, 'Avaliação por Estrelas Pro'], [animated.id, 'Texto Animado Pro'], [badge.id, 'Etiqueta Pro'], [divider.id, 'Separador Decorativo Pro'], [highlightbox.id, 'Caixa de Destaque Pro'], [quotecard.id, 'Citação Pro'], [trustseal.id, 'Selo de Confiança Pro'], [alertstrip.id, 'Faixa de Alerta Pro'], [infocard.id, 'Cartão Informativo Pro'], [stepbadge.id, 'Etapa Numerada Pro'], [progressbar.id, 'Barra de Progresso Pro'], [captiondivider.id, 'Divisor com Legenda Pro'], [trendmetric.id, 'Variação Percentual Pro'], [discountmeter.id, 'Indicador de Desconto Pro'], [goaltracker.id, 'Meta Atingida Pro'], [ringmeter.id, 'Medidor Circular Pro'], [thermogauge.id, 'Termômetro Vertical Pro'], [trafficlight.id, 'Semáforo de Status Pro'], [priorityflag.id, 'Indicador de Prioridade Pro'], [deadlinebadge.id, 'Prazo Restante Pro'], [stockmeter.id, 'Indicador de Estoque Pro'], [satisfaction.id, 'Satisfação do Cliente Pro'], [batterylevel.id, 'Nível de Bateria Pro'], [wifisignal.id, 'Sinal Wi-Fi Pro'], [heartscore.id, 'Avaliação por Corações Pro'], [qualityscale.id, 'Escala de Qualidade Pro'], [riskscale.id, 'Escala de Risco Pro'], [occupancy.id, 'Indicador de Ocupação Pro'], [moodscale.id, 'Escala de Humor Pro'], [speedometer.id, 'Velocímetro Pro'], [medalrank.id, 'Classificação por Medalhas Pro'], [servicestatus.id, 'Disponibilidade de Serviço Pro'], [projectstatus.id, 'Status de Projeto Pro'], [deliverystatus.id, 'Status de Entrega Pro'], [paymentstatus.id, 'Status de Pagamento Pro'], [approvalstatus.id, 'Status de Aprovação Pro'], [verificationstatus.id, 'Status de Verificação Pro'], [slastatus.id, 'Indicador de SLA Pro'], [connectionstatus.id, 'Status de Conexão Pro'], [backupstatus.id, 'Status de Backup Pro'], [maintenancestatus.id, 'Status de Manutenção Pro'], [publicationstatus.id, 'Status de Publicação Pro'], [syncstatus.id, 'Status de Sincronização Pro'], [auditstatus.id, 'Status de Auditoria Pro'], [deploymentstatus.id, 'Status de Implantação Pro'], [homologationstatus.id, 'Status de Homologação Pro'], [reviewstatus.id, 'Status de Revisão Pro'], [enrollmentstatus.id, 'Status de Inscrição Pro'], [supportstatus.id, 'Status de Atendimento Pro'], [npsscore.id, 'Pontuação NPS Pro'], [safetyindex.id, 'Índice de Segurança Pro'], [reliability.id, 'Índice de Confiabilidade Pro'], [gradient.id, 'Título Gradiente Pro'], [ticker.id, 'Faixa de Notícias Pro'], [signal.id, 'Indicador de Nível Pro'], [steps.id, 'Etapas / Steps Pro'], [contact.id, 'Formulário de Contato Pro'], [hotspot.id, 'Hotspots Interativos'], [carousel.id, 'Carrossel Avançado'], [flipbox.id, 'Flip Box 3D'], [gallery.id, 'Galeria de Imagens Pro'], [menu.id, 'Menu de Navegação'], [counter.id, 'Contador'], [pricing.id, 'Tabela de Preços'], [accordion.id, 'Sanfona'], [testimonial.id, 'Depoimento'], [notice.id, 'Aviso'], [progress.id, 'Barra de Progresso'], [tabs.id, 'Abas'], [cta.id, 'Chamada para Ação (CTA)']]);
  function fail(code) { return Object.freeze({ ok: false, code }); }
  function plain(value) {
    if (!value || typeof value !== 'object' || Array.isArray(value)) return false;
    const proto = Object.getPrototypeOf(value);
    if (proto !== Object.prototype && proto !== null) return false;
    return Reflect.ownKeys(value).every(key => typeof key === 'string' && Object.prototype.hasOwnProperty.call(Object.getOwnPropertyDescriptor(value, key), 'value'));
  }
  function register(definition) {
    if (sealed && !loading.has(definition?.id)) return fail('registry_closed');
    if (!plain(definition)) return fail('invalid_definition');
    const expected = definitions.get(definition.id);
    if (!expected) return fail('unknown_extension');
    const fields = expected.fields;
    const keys = Object.keys(definition).sort();
    if (JSON.stringify(keys) !== JSON.stringify(Object.keys(expected).sort())) return fail('invalid_definition');
    if (definition.id !== expected.id || definition.widget_type !== expected.widget_type) return fail('unknown_extension');
    for (const key of ['api_version', 'schema_version', 'provider', 'editor_script']) {
      if (definition[key] !== expected[key]) return fail('incompatible_extension');
    }
    if(definition.id==='sage-pro/contact'&&plain(definition.fields)&&!Object.hasOwn(definition.fields,'advanced'))definition={...definition,fields:{...definition.fields,advanced:'object'}};
    if (!plain(definition.fields) || Object.keys(definition.fields).length !== Object.keys(fields).length) return fail('incompatible_extension');
    for (const key of Object.keys(fields)) {
      if (!Object.prototype.hasOwnProperty.call(definition.fields, key) || definition.fields[key] !== fields[key]) return fail('incompatible_extension');
    }
    if (entries.has(definition.id)) return fail('duplicate_extension');
    entries.set(expected.id, expected);
    return Object.freeze({ ok: true });
  }
  const legacyFields = Object.freeze({ name: 'pricingName', price: 'pricingPrice', period: 'pricingPeriod', features: 'pricingFeatures', buttonText: 'pricingButton', url: 'pricingUrl', highlight: 'pricingFeatured' });
  const limits = Object.freeze({ name: 120, price: 80, currency: 20, period: 80, description: 1600, features: 1600, buttonText: 100, url: 400 });
  function registerEditor(id, adapter) {
    if (sealed && !loading.has(id)) return fail('registry_closed');
    if (!entries.has(id)) return fail('unknown_extension');
    if (editors.has(id)) return fail('duplicate_editor');
    const isStructured = id !== pricing.id;
    const methods = ['read', 'preview', 'renderControls'];
    if (isStructured) methods.push('valid');
    if (!plain(adapter) || JSON.stringify(Object.keys(adapter).sort()) !== JSON.stringify(['label', ...methods].sort())) return fail('invalid_editor');
    if (adapter.label !== labels.get(id) || methods.some(key => typeof adapter[key] !== 'function')) return fail('invalid_editor');
    const wrapped = { ...adapter };
    for (const method of methods) {
      wrapped[method] = (item, ...args) => {
        if (method === 'valid' && item?.sageResponsive !== undefined && global.SageResponsive?.sanitize(item.sageResponsive) === false) return false;
        return adapter[method](global.SageResponsive ? global.SageResponsive.strip(item) : item, ...args);
      };
    }
    editors.set(id, Object.freeze(isStructured ? wrapped : { ...wrapped, legacyFields, limits }));
    return Object.freeze({ ok: true });
  }
  const api = Object.freeze({
    api_version: 1,
    register,
    registerEditor,
    beginLoad: id => { if (definitions.has(id)) loading.add(id); },
    endLoad: id => loading.delete(id),
    getEditor: id => sealed && typeof id === 'string' ? (editors.get(id) || null) : null,
    get: id => typeof id === 'string' ? (entries.get(id) || null) : null,
    list: () => Object.freeze(Array.from(entries.values())),
    seal: () => { sealed = true; },
    isSealed: () => sealed
  });
  Object.defineProperty(global, 'SageBuilderExtensions', { value: api, writable: false, configurable: false, enumerable: true });
})(window);
