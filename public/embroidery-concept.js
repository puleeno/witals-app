'use strict';

/**
 * Embroidery Concept API (JS side).
 *
 * This object is the contract between the JS runtime and the PHP renderer.
 * PHP classes inject constants/variables/data through the inline payload
 * `window.__EMBROIDERY_PAYLOAD__`; this module ingests it and exposes a
 * stable API that the rest of the JS (and widgets) can rely on.
 */
(function (global) {
  const store = {
    constants: {},
    variables: {},
    data: {},
    widgets: {},
    ready: false,
    listeners: []
  };

  const api = {
    /** Register a constant (string/number/bool). */
    defineConstant(name, value) {
      store.constants[name] = value;
      return api;
    },
    /** Register a variable (mutable). */
    setVariable(name, value) {
      store.variables[name] = value;
      return api;
    },
    getVariable(name, fallback) {
      return Object.prototype.hasOwnProperty.call(store.variables, name)
        ? store.variables[name]
        : fallback;
    },
    /** Register arbitrary data under a key. */
    setData(key, value) {
      store.data[key] = value;
      return api;
    },
    getData(key, fallback) {
      return Object.prototype.hasOwnProperty.call(store.data, key)
        ? store.data[key]
        : fallback;
    },
    /** Register per-widget runtime data. */
    setWidgetData(widgetId, value) {
      store.widgets[widgetId] = value;
      return api;
    },
    getWidgetData(widgetId) {
      return store.widgets[widgetId];
    },
    /** Ingest a payload produced by the PHP renderer. */
    ingest(payload) {
      if (!payload || typeof payload !== 'object') return api;
      if (payload.constants && typeof payload.constants === 'object') {
        Object.assign(store.constants, payload.constants);
      }
      if (payload.variables && typeof payload.variables === 'object') {
        Object.assign(store.variables, payload.variables);
      }
      if (payload.data && typeof payload.data === 'object') {
        Object.assign(store.data, payload.data);
      }
      if (payload.widgets && typeof payload.widgets === 'object') {
        Object.assign(store.widgets, payload.widgets);
      }
      store.ready = true;
      api.flush();
      return api;
    },
    /** Subscribe to "ready" (after ingest). */
    onReady(cb) {
      if (typeof cb !== 'function') return api;
      if (store.ready) {
        try { cb(store); } catch (e) { console.error(e); }
      } else {
        store.listeners.push(cb);
      }
      return api;
    },
    flush() {
      const pending = store.listeners.splice(0);
      pending.forEach((cb) => {
        try { cb(store); } catch (e) { console.error(e); }
      });
    },
    /** Read-only snapshot. */
    snapshot() {
      return {
        constants: { ...store.constants },
        variables: { ...store.variables },
        data: { ...store.data },
        widgets: { ...store.widgets },
        ready: store.ready
      };
    }
  };

  global.Embroidery = api;

  // Auto-ingest if PHP injected a payload.
  if (global.__EMBROIDERY_PAYLOAD__) {
    api.ingest(global.__EMBROIDERY_PAYLOAD__);
  }
})(typeof window !== 'undefined' ? window : globalThis);
