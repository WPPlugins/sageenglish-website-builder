(function (global) {
  'use strict';
  if (Object.prototype.hasOwnProperty.call(global, 'SageBuilderExtensions')) return;
  const entries = new Map();
  let sealed = false;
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
  const definitions = new Map([pricing, accordion, tabs, cta, testimonial, notice, progress, counter, menu, gallery].map(definition => [definition.id, definition]));
  const labels = new Map([[gallery.id, 'Galeria de Imagens Pro'], [menu.id, 'Menu de Navegação'], [counter.id, 'Contador'], [pricing.id, 'Tabela de Preços'], [accordion.id, 'Sanfona'], [testimonial.id, 'Depoimento'], [notice.id, 'Aviso'], [progress.id, 'Barra de Progresso'], [tabs.id, 'Abas'], [cta.id, 'Chamada para Ação (CTA)']]);
  function fail(code) { return Object.freeze({ ok: false, code }); }
  function plain(value) {
    if (!value || typeof value !== 'object' || Array.isArray(value)) return false;
    const proto = Object.getPrototypeOf(value);
    if (proto !== Object.prototype && proto !== null) return false;
    return Reflect.ownKeys(value).every(key => typeof key === 'string' && Object.prototype.hasOwnProperty.call(Object.getOwnPropertyDescriptor(value, key), 'value'));
  }
  function register(definition) {
    if (sealed) return fail('registry_closed');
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
    if (sealed) return fail('registry_closed');
    if (!entries.has(id)) return fail('unknown_extension');
    if (editors.has(id)) return fail('duplicate_editor');
    const isStructured = id !== pricing.id;
    const methods = ['read', 'preview', 'renderControls'];
    if (isStructured) methods.push('valid');
    if (!plain(adapter) || JSON.stringify(Object.keys(adapter).sort()) !== JSON.stringify(['label', ...methods].sort())) return fail('invalid_editor');
    if (adapter.label !== labels.get(id) || methods.some(key => typeof adapter[key] !== 'function')) return fail('invalid_editor');
    editors.set(id, Object.freeze(isStructured ? { ...adapter } : { ...adapter, legacyFields, limits }));
    return Object.freeze({ ok: true });
  }
  const api = Object.freeze({
    api_version: 1,
    register,
    registerEditor,
    getEditor: id => sealed && typeof id === 'string' ? (editors.get(id) || null) : null,
    get: id => typeof id === 'string' ? (entries.get(id) || null) : null,
    list: () => Object.freeze(Array.from(entries.values())),
    seal: () => { sealed = true; },
    isSealed: () => sealed
  });
  Object.defineProperty(global, 'SageBuilderExtensions', { value: api, writable: false, configurable: false, enumerable: true });
})(window);
