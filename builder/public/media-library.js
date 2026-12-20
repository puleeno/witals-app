/* Embroidery Pro Media Library & Custom Upload API Adapter
   Exposes window.EmbroideryMedia (alias window.EmbroideryMediaLibrary)
   Supports built-in /api/media AND custom REST APIs / JS provider hooks. */
(function (root) {
  'use strict';

  const STORAGE_KEY = 'embroidery_media_api_config_v1';

  const DEFAULT_CONFIG = {
    mode: 'builtin', // 'builtin' | 'custom'
    listUrl: '/api/media',
    uploadUrl: '/api/media',
    deleteUrl: '/api/media/:id', // ':id' replaced with item.id
    uploadMethod: 'POST',
    uploadFormat: 'multipart', // 'multipart' | 'json' (base64 dataUrl)
    fileField: 'file',
    listItemsPath: 'items', // dot-path to array in JSON response (or '' for root array)
    uploadUrlPath: 'url', // dot-path to uploaded image URL (checks data.url, url, secure_url automatically too)
    uploadNamePath: 'name',
    uploadIdPath: 'id',
    headersJson: '{}',
    extraFieldsJson: '{}',
    credentials: 'same-origin'
  };

  let config = loadSavedConfig();
  let customProvider = null; // optional { list?, upload?, remove? }

  function loadSavedConfig() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed === 'object') {
          return { ...DEFAULT_CONFIG, ...parsed };
        }
      }
    } catch (_) { /* ignore */ }
    return { ...DEFAULT_CONFIG };
  }

  function saveConfig(next) {
    config = { ...DEFAULT_CONFIG, ...config, ...(next || {}) };
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(config));
    } catch (_) { /* ignore */ }
    return getConfig();
  }

  function getConfig() {
    return { ...config };
  }

  function configure(next) {
    return saveConfig(next);
  }

  function resetConfig() {
    config = { ...DEFAULT_CONFIG };
    try { localStorage.removeItem(STORAGE_KEY); } catch (_) { /* ignore */ }
    return getConfig();
  }

  function setProvider(provider) {
    customProvider = provider && typeof provider === 'object' ? provider : null;
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function safeUrl(url) {
    const s = String(url ?? '').trim();
    if (!s) return '';
    if (s.startsWith('/') || s.startsWith('https://') || s.startsWith('http://') || s.startsWith('data:image/')) {
      return s;
    }
    return '';
  }

  function formatBytes(bytes) {
    const n = Number(bytes) || 0;
    if (!n) return '—';
    if (n < 1024) return `${n} B`;
    if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
    return `${(n / (1024 * 1024)).toFixed(2)} MB`;
  }

  function getByPath(obj, dotPath) {
    if (!dotPath) return obj;
    const parts = String(dotPath).split('.').filter(Boolean);
    let cur = obj;
    for (const p of parts) {
      if (cur == null || typeof cur !== 'object') return undefined;
      cur = cur[p];
    }
    return cur;
  }

  function parseJsonObject(str) {
    const s = String(str || '').trim();
    if (!s) return {};
    try {
      const parsed = JSON.parse(s);
      return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
    } catch (_) {
      return {};
    }
  }

  function normalizeItem(raw, fallbackName) {
    if (typeof raw === 'string') {
      const url = safeUrl(raw);
      return url ? { id: url, name: fallbackName || url.split('/').pop() || 'image', url, source: 'upload', size: 0, alt: '' } : null;
    }
    if (!raw || typeof raw !== 'object') return null;
    const url = safeUrl(
      getByPath(raw, config.uploadUrlPath) ||
      raw.url || raw.secure_url || raw.src || raw.link || raw.path ||
      raw.data?.url || raw.data?.link || raw.result?.url || ''
    );
    if (!url) return null;
    const name = String(getByPath(raw, config.uploadNamePath) || raw.name || raw.filename || raw.original_filename || raw.title || fallbackName || url.split('/').pop() || 'image');
    return {
      id: String(getByPath(raw, config.uploadIdPath) || raw.id || raw.public_id || url),
      name,
      url,
      mime: String(raw.mime || raw.type || raw.content_type || ''),
      size: Number(raw.size || raw.bytes || 0),
      width: Number(raw.width) || null,
      height: Number(raw.height) || null,
      alt: String(raw.alt || name.replace(/\.[^.]+$/, '')),
      source: raw.source === 'builtin' ? 'builtin' : 'upload',
      createdAt: String(raw.createdAt || raw.created_at || new Date().toISOString())
    };
  }

  function readFileAsDataUrl(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result || ''));
      reader.onerror = () => reject(new Error('Failed to read file'));
      reader.readAsDataURL(file);
    });
  }

  function readImageDimensions(file) {
    return new Promise((resolve) => {
      const objUrl = URL.createObjectURL(file);
      const img = new Image();
      img.onload = () => {
        URL.revokeObjectURL(objUrl);
        resolve({ width: img.naturalWidth || null, height: img.naturalHeight || null });
      };
      img.onerror = () => {
        URL.revokeObjectURL(objUrl);
        resolve({ width: null, height: null });
      };
      img.src = objUrl;
    });
  }

  async function fetchList({ source = 'all', q = '', sort = 'newest' } = {}) {
    if (customProvider?.list) {
      const res = await customProvider.list({ source, q, sort, config: getConfig() });
      const arr = Array.isArray(res) ? res : (Array.isArray(res?.items) ? res.items : []);
      return arr.map(it => normalizeItem(it)).filter(Boolean);
    }

    if (config.mode === 'custom' && config.listUrl) {
      const headers = parseJsonObject(config.headersJson);
      const urlObj = new URL(config.listUrl, window.location.origin);
      if (q) urlObj.searchParams.set('q', q);
      if (source && source !== 'all') urlObj.searchParams.set('source', source);
      const resp = await fetch(urlObj.toString(), {
        method: 'GET',
        headers,
        credentials: config.credentials || 'same-origin'
      });
      if (!resp.ok) {
        const txt = await resp.text().catch(() => '');
        throw new Error(`Fetch failed (${resp.status})${txt ? ': ' + txt.slice(0, 120) : ''}`);
      }
      const data = await resp.json();
      const rawArr = Array.isArray(data)
        ? data
        : (getByPath(data, config.listItemsPath) || data.items || data.data || data.results || data.files || []);
      const normalized = (Array.isArray(rawArr) ? rawArr : [])
        .map(it => normalizeItem(it))
        .filter(Boolean);
      return normalized.filter(it => {
        if (q && !it.name.toLowerCase().includes(q.toLowerCase()) && !it.alt.toLowerCase().includes(q.toLowerCase())) return false;
        return true;
      });
    }

    // Built-in local server endpoint
    const qs = new URLSearchParams({ source, q, sort });
    const resp = await fetch(`/api/media?${qs.toString()}`);
    if (!resp.ok) throw new Error(`Failed to fetch media (${resp.status})`);
    const data = await resp.json();
    return (Array.isArray(data?.items) ? data.items : []).map(it => normalizeItem(it)).filter(Boolean);
  }

  function xhrUpload({ url, method, headers, body, isJson, onProgress }) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open(method || 'POST', url, true);
      if (config.credentials === 'include') xhr.withCredentials = true;
      Object.entries(headers || {}).forEach(([k, v]) => {
        if (k && v != null && String(k).toLowerCase() !== 'content-type') {
          xhr.setRequestHeader(k, String(v));
        }
      });
      if (isJson) xhr.setRequestHeader('Content-Type', 'application/json');
      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable && typeof onProgress === 'function') {
          onProgress(Math.round((e.loaded / e.total) * 100));
        }
      };
      xhr.onload = () => {
        let json = null;
        try { json = JSON.parse(xhr.responseText || '{}'); } catch (_) { /* ignore */ }
        if (xhr.status >= 200 && xhr.status < 300) {
          resolve(json ?? { url: xhr.responseText.trim() });
        } else {
          reject(new Error(json?.error || json?.message || `Upload failed (${xhr.status})`));
        }
      };
      xhr.onerror = () => reject(new Error('Network error during upload'));
      xhr.send(body);
    });
  }

  async function uploadFile(file, onProgress) {
    if (!file) throw new Error('No file selected');
    const allowed = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
    if (!allowed.includes(file.type)) {
      throw new Error(`Unsupported format (${file.type || 'unknown'}). Use PNG, JPG, GIF, or WebP.`);
    }
    if (file.size > 8 * 1024 * 1024) {
      throw new Error('File exceeds 8 MB limit');
    }

    const dims = await readImageDimensions(file);

    if (customProvider?.upload) {
      const result = await customProvider.upload(file, { dims, onProgress, config: getConfig() });
      const normalized = normalizeItem(result, file.name);
      if (!normalized) throw new Error('Custom provider did not return a valid image URL');
      return normalized;
    }

    if (config.mode === 'custom' && config.uploadUrl) {
      const headers = parseJsonObject(config.headersJson);
      const extra = parseJsonObject(config.extraFieldsJson);
      if (config.uploadFormat === 'json') {
        const dataUrl = await readFileAsDataUrl(file);
        const payload = {
          ...extra,
          filename: file.name,
          mime: file.type,
          size: file.size,
          width: dims.width,
          height: dims.height,
          dataUrl
        };
        const res = await xhrUpload({
          url: config.uploadUrl,
          method: config.uploadMethod || 'POST',
          headers,
          body: JSON.stringify(payload),
          isJson: true,
          onProgress
        });
        const item = normalizeItem(res, file.name);
        if (!item) throw new Error('Custom API response missing image URL (check Response URL path in API Config)');
        return item;
      }
      // Multipart FormData upload (default for custom servers)
      const fd = new FormData();
      fd.append(config.fileField || 'file', file, file.name);
      Object.entries(extra).forEach(([k, v]) => fd.append(k, typeof v === 'object' ? JSON.stringify(v) : String(v)));
      const res = await xhrUpload({
        url: config.uploadUrl,
        method: config.uploadMethod || 'POST',
        headers,
        body: fd,
        isJson: false,
        onProgress
      });
      const item = normalizeItem(res, file.name);
      if (!item) throw new Error('Custom API response missing image URL (check Response URL path in API Config)');
      return item;
    }

    // Built-in /api/media upload
    const dataUrl = await readFileAsDataUrl(file);
    const res = await xhrUpload({
      url: '/api/media',
      method: 'POST',
      headers: {},
      body: JSON.stringify({
        filename: file.name,
        dataUrl,
        alt: file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' '),
        width: dims.width,
        height: dims.height
      }),
      isJson: true,
      onProgress
    });
    const item = normalizeItem(res, file.name);
    if (!item) throw new Error('Server did not return uploaded image URL');
    return item;
  }

  async function removeItem(item) {
    if (!item || item.source === 'builtin') {
      throw new Error('Built-in assets cannot be deleted');
    }
    if (customProvider?.remove) {
      return customProvider.remove(item, { config: getConfig() });
    }
    if (config.mode === 'custom' && config.deleteUrl) {
      const headers = parseJsonObject(config.headersJson);
      const url = config.deleteUrl.replace(':id', encodeURIComponent(item.id));
      const resp = await fetch(url, {
        method: 'DELETE',
        headers,
        credentials: config.credentials || 'same-origin'
      });
      if (!resp.ok) throw new Error(`Delete failed (${resp.status})`);
      return true;
    }
    const resp = await fetch(`/api/media/${encodeURIComponent(item.id)}`, { method: 'DELETE' });
    if (!resp.ok) throw new Error(`Delete failed (${resp.status})`);
    return true;
  }

  function open({ value = '', multiple = false, onSelect, title = 'Media Library' } = {}) {
    const existing = document.getElementById('emb-ml-backdrop');
    if (existing) existing.remove();

    const backdrop = document.createElement('div');
    backdrop.id = 'emb-ml-backdrop';
    backdrop.className = 'emb-ml-backdrop';
    document.body.appendChild(backdrop);

    let tab = 'library'; // 'library' | 'upload' | 'api'
    let source = 'all';
    let query = '';
    let sort = 'newest';
    let items = [];
    let loading = true;
    let loadError = '';
    let selectedIds = new Set();
    let uploadQueue = []; // { id, file, thumbUrl, progress, status, error, item }

    const close = () => {
      uploadQueue.forEach(q => { if (q.thumbUrl) URL.revokeObjectURL(q.thumbUrl); });
      backdrop.remove();
    };

    const selectedItems = () => items.filter(it => selectedIds.has(it.id));

    async function loadItems(autoSelectUrl) {
      loading = true;
      loadError = '';
      render();
      try {
        items = await fetchList({ source, q: query, sort });
        const target = autoSelectUrl || value;
        if (target && !selectedIds.size) {
          const match = items.find(it => it.url === target);
          if (match) selectedIds.add(match.id);
        }
      } catch (err) {
        loadError = err.message || 'Unable to load media';
        items = [];
      } finally {
        loading = false;
        render();
      }
    }

    async function handleFiles(fileList) {
      const files = Array.from(fileList || []).filter(Boolean);
      if (!files.length) return;
      tab = 'upload';
      const newEntries = files.map(file => ({
        id: `q_${Math.random().toString(36).slice(2, 9)}`,
        file,
        thumbUrl: file.type.startsWith('image/') ? URL.createObjectURL(file) : '',
        progress: 0,
        status: 'uploading',
        error: '',
        item: null
      }));
      uploadQueue = [...newEntries, ...uploadQueue];
      render();

      let lastUploaded = null;
      for (const entry of newEntries) {
        try {
          const uploaded = await uploadFile(entry.file, (pct) => {
            entry.progress = pct;
            renderUploadQueueOnly();
          });
          entry.progress = 100;
          entry.status = 'done';
          entry.item = uploaded;
          lastUploaded = uploaded;
        } catch (err) {
          entry.status = 'error';
          entry.error = err.message || 'Upload failed';
        }
        renderUploadQueueOnly();
      }

      if (lastUploaded) {
        selectedIds = new Set([lastUploaded.id]);
        await loadItems(lastUploaded.url);
        if (!newEntries.some(e => e.status === 'error')) {
          tab = 'library';
          render();
        }
      }
    }

    function renderUploadQueueOnly() {
      const host = backdrop.querySelector('#emb-ml-queue');
      if (!host) return;
      host.innerHTML = uploadQueue.map(entry => `
        <div class="emb-ml-queue-row">
          ${entry.thumbUrl ? `<img class="emb-ml-queue-thumb" src="${esc(entry.thumbUrl)}" alt="" />` : `<div class="emb-ml-queue-thumb"></div>`}
          <div style="min-width:0;">
            <div style="font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(entry.file.name)}</div>
            <div style="font-size:10px;color:${entry.status === 'error' ? '#d9534f' : '#818a91'};">
              ${formatBytes(entry.file.size)} &middot; ${entry.status === 'done' ? 'Uploaded' : entry.status === 'error' ? esc(entry.error) : `Uploading ${entry.progress}%`}
            </div>
            <div class="emb-ml-progress-track"><div class="emb-ml-progress-bar ${entry.status === 'error' ? 'err' : ''}" style="width:${entry.progress}%;"></div></div>
          </div>
          <div style="font-size:13px;">
            ${entry.status === 'done' ? '<i class="fa fa-check-circle" style="color:#39b54a;"></i>' : entry.status === 'error' ? '<i class="fa fa-exclamation-circle" style="color:#d9534f;"></i>' : '<i class="fa fa-spinner fa-spin" style="color:#B7084E;"></i>'}
          </div>
        </div>
      `).join('');
    }

    function renderBody() {
      if (tab === 'upload') {
        const activeEndpoint = customProvider?.upload
          ? 'Custom JS Provider'
          : (config.mode === 'custom' ? `${config.uploadMethod} ${config.uploadUrl}` : 'POST /api/media (Built-in Server)');
        return `
          <div class="emb-ml-upload-area">
            <div class="emb-ml-dropzone" id="emb-ml-dropzone">
              <i class="fa fa-cloud-upload" aria-hidden="true"></i>
              <h4>Drop images here or click to browse</h4>
              <p>PNG, JPG, GIF, WebP up to 8 MB &middot; Upload target: <strong>${esc(activeEndpoint)}</strong></p>
              <input type="file" id="emb-ml-file-input" accept="image/png,image/jpeg,image/gif,image/webp" multiple hidden />
            </div>
            <div id="emb-ml-queue" style="display:flex;flex-direction:column;gap:8px;"></div>
          </div>`;
      }

      if (tab === 'api') {
        return `
          <div class="emb-ml-upload-area">
            <div class="emb-ml-card">
              <h5>Upload &amp; Fetch Provider</h5>
              <div class="emb-ml-api-grid">
                <div class="emb-ml-field">
                  <label>API Mode</label>
                  <select id="ml-api-mode">
                    <option value="builtin" ${config.mode !== 'custom' ? 'selected' : ''}>Built-in Server (/api/media)</option>
                    <option value="custom" ${config.mode === 'custom' ? 'selected' : ''}>Custom REST API</option>
                  </select>
                </div>
                <div class="emb-ml-field">
                  <label>Upload Payload Format</label>
                  <select id="ml-api-format">
                    <option value="multipart" ${config.uploadFormat !== 'json' ? 'selected' : ''}>multipart/form-data (Standard)</option>
                    <option value="json" ${config.uploadFormat === 'json' ? 'selected' : ''}>JSON Base64 (dataUrl)</option>
                  </select>
                </div>
                <div class="emb-ml-field">
                  <label>Upload Endpoint URL</label>
                  <input type="text" id="ml-api-upload-url" value="${esc(config.uploadUrl)}" placeholder="https://api.example.com/upload" />
                </div>
                <div class="emb-ml-field">
                  <label>Fetch List Endpoint URL (GET)</label>
                  <input type="text" id="ml-api-list-url" value="${esc(config.listUrl)}" placeholder="https://api.example.com/media" />
                </div>
                <div class="emb-ml-field">
                  <label>Delete Endpoint URL (optional, use :id)</label>
                  <input type="text" id="ml-api-delete-url" value="${esc(config.deleteUrl)}" placeholder="https://api.example.com/media/:id" />
                </div>
                <div class="emb-ml-field">
                  <label>Multipart File Field Name</label>
                  <input type="text" id="ml-api-field" value="${esc(config.fileField)}" placeholder="file" />
                </div>
                <div class="emb-ml-field">
                  <label>List Array JSON Path</label>
                  <input type="text" id="ml-api-list-path" value="${esc(config.listItemsPath)}" placeholder="items or data.files" />
                </div>
                <div class="emb-ml-field">
                  <label>Upload Response URL Path</label>
                  <input type="text" id="ml-api-url-path" value="${esc(config.uploadUrlPath)}" placeholder="url or data.url" />
                </div>
                <div class="emb-ml-field">
                  <label>Custom Headers (JSON)</label>
                  <textarea id="ml-api-headers" rows="3" placeholder='{"Authorization":"Bearer YOUR_TOKEN"}'>${esc(config.headersJson)}</textarea>
                </div>
                <div class="emb-ml-field">
                  <label>Extra Form/JSON Fields (JSON)</label>
                  <textarea id="ml-api-extra" rows="3" placeholder='{"folder":"landing-pages"}'>${esc(config.extraFieldsJson)}</textarea>
                </div>
              </div>
              <div style="font-size:11px;color:#818a91;margin-top:8px;">
                Custom API settings and headers are stored locally in this browser only.
              </div>
              <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;">
                <button type="button" class="emb-btn-sm success" id="ml-api-save"><i class="fa fa-check"></i> Save &amp; Fetch Results</button>
                <button type="button" class="emb-btn-sm accent" id="ml-api-test"><i class="fa fa-plug"></i> Test Fetch</button>
                <button type="button" class="emb-btn-sm" id="ml-api-reset"><i class="fa fa-undo"></i> Reset Built-in</button>
                <span id="ml-api-status" style="font-size:12px;align-self:center;margin-left:4px;"></span>
              </div>
            </div>
            <div class="emb-ml-card">
              <h5>JavaScript API Hook</h5>
              <div style="font-size:11px;color:#6d7882;">Register custom server APIs or signed cloud uploads directly from JS:</div>
              <pre class="emb-ml-code">window.EmbroideryMedia.configure({
  mode: 'custom',
  uploadUrl: 'https://your-api.com/media/upload',
  listUrl: 'https://your-api.com/media',
  deleteUrl: 'https://your-api.com/media/:id',
  uploadFormat: 'multipart', // or 'json'
  fileField: 'image',
  listItemsPath: 'data.items',
  uploadUrlPath: 'data.url'
});

// Or provide full custom async handlers:
window.EmbroideryMedia.setProvider({
  list: async () => [{ id: '1', name: 'hero.jpg', url: 'https://cdn.example.com/hero.jpg' }],
  upload: async (file, { onProgress }) => ({ id: '2', name: file.name, url: 'https://...' }),
  remove: async (item) => true
});</pre>
            </div>
          </div>`;
      }

      const active = selectedItems()[selectedItems().length - 1] || null;
      return `
        <div class="emb-ml-main">
          <div class="emb-ml-toolbar">
            <div class="emb-ml-filter-group">
              <button type="button" class="emb-ml-filter-btn ${source === 'all' ? 'active' : ''}" data-ml-src="all">All</button>
              <button type="button" class="emb-ml-filter-btn ${source === 'upload' ? 'active' : ''}" data-ml-src="upload">Uploaded</button>
              <button type="button" class="emb-ml-filter-btn ${source === 'builtin' ? 'active' : ''}" data-ml-src="builtin">Built-in</button>
            </div>
            <input type="search" class="emb-ml-search" id="ml-search" placeholder="Search images..." value="${esc(query)}" />
            <select class="emb-ml-select" id="ml-sort">
              <option value="newest" ${sort === 'newest' ? 'selected' : ''}>Newest</option>
              <option value="name" ${sort === 'name' ? 'selected' : ''}>Name</option>
              <option value="size" ${sort === 'size' ? 'selected' : ''}>Size</option>
            </select>
            <button type="button" class="emb-btn-sm" id="ml-refresh" title="Refresh results"><i class="fa fa-refresh"></i></button>
            <button type="button" class="emb-btn-sm accent" id="ml-go-upload"><i class="fa fa-upload"></i> Upload</button>
          </div>
          <div class="emb-ml-grid-wrap">
            ${loading
              ? '<div class="emb-ml-empty"><i class="fa fa-spinner fa-spin"></i> Loading media...</div>'
              : loadError
                ? `<div class="emb-ml-empty" style="color:#d9534f;"><i class="fa fa-exclamation-triangle"></i> ${esc(loadError)}<br/><button type="button" class="emb-btn-sm" id="ml-retry-load" style="margin-top:10px;">Retry</button></div>`
                : !items.length
                  ? '<div class="emb-ml-empty">No images found. Click <strong>Upload</strong> to add your first image.</div>'
                  : `<div class="emb-ml-grid">
                      ${items.map(it => `<div class="emb-ml-tile ${selectedIds.has(it.id) ? 'selected' : ''}" data-ml-id="${esc(it.id)}" title="${esc(it.name)}">
                        <img src="${esc(it.url)}" alt="${esc(it.alt || it.name)}" loading="lazy" />
                        <span class="emb-ml-tile-source">${it.source === 'builtin' ? 'Asset' : 'Upload'}</span>
                        <span class="emb-ml-tile-check"><i class="fa fa-check"></i></span>
                        <div class="emb-ml-tile-label">${esc(it.name)}</div>
                      </div>`).join('')}
                    </div>`}
          </div>
        </div>
        <aside class="emb-ml-sidebar">
          ${active ? `
            <div class="emb-ml-preview-box"><img src="${esc(active.url)}" alt="${esc(active.alt || active.name)}" /></div>
            <div style="font-size:12px;font-weight:700;word-break:break-all;">${esc(active.name)}</div>
            <div class="emb-ml-meta-line"><span>Size</span><span>${formatBytes(active.size)}</span></div>
            ${active.width && active.height ? `<div class="emb-ml-meta-line"><span>Dimensions</span><span>${active.width} × ${active.height}px</span></div>` : ''}
            <div class="emb-ml-meta-line"><span>Source</span><span>${active.source === 'builtin' ? 'Built-in Asset' : 'Uploaded'}</span></div>
            <div class="emb-ml-field">
              <label>Image URL</label>
              <input type="text" id="ml-active-url" value="${esc(active.url)}" readonly />
            </div>
            <div class="emb-ml-field">
              <label>Alt Text</label>
              <input type="text" id="ml-active-alt" value="${esc(active.alt || '')}" />
            </div>
            <div style="display:flex;gap:6px;margin-top:auto;">
              <button type="button" class="emb-btn-sm" id="ml-copy-url" style="flex:1;justify-content:center;"><i class="fa fa-copy"></i> Copy URL</button>
              ${active.source !== 'builtin' ? `<button type="button" class="emb-btn-sm danger" id="ml-delete-item" title="Delete"><i class="fa fa-trash"></i></button>` : ''}
            </div>
          ` : `<div class="emb-ml-empty" style="padding:24px 8px;">Select an image to view details or paste a custom URL below.</div>
            <div class="emb-ml-field" style="margin-top:auto;">
              <label>External Image URL</label>
              <input type="text" id="ml-custom-url" placeholder="https://example.com/photo.jpg" value="${esc(value || '')}" />
            </div>`}
        </aside>`;
    }

    function render() {
      const selCount = selectedIds.size;
      const modeLabel = customProvider?.upload ? 'JS Provider' : (config.mode === 'custom' ? 'Custom API' : 'Built-in API');
      backdrop.innerHTML = `
        <div class="emb-ml-modal" role="dialog" aria-modal="true" aria-label="${esc(title)}">
          <div class="emb-ml-header">
            <div class="emb-ml-title">
              <i class="fa fa-picture-o" aria-hidden="true"></i>
              <span>${esc(title)}</span>
              <span class="emb-ml-mode-badge ${config.mode === 'custom' || customProvider ? 'custom' : ''}">${esc(modeLabel)}</span>
            </div>
            <div class="emb-ml-tabs">
              <button type="button" class="emb-ml-tab ${tab === 'library' ? 'active' : ''}" data-ml-tab="library"><i class="fa fa-th"></i> Library</button>
              <button type="button" class="emb-ml-tab ${tab === 'upload' ? 'active' : ''}" data-ml-tab="upload"><i class="fa fa-cloud-upload"></i> Upload</button>
              <button type="button" class="emb-ml-tab ${tab === 'api' ? 'active' : ''}" data-ml-tab="api"><i class="fa fa-plug"></i> API Config</button>
            </div>
            <button type="button" class="emb-ml-close" id="ml-close" aria-label="Close">&times;</button>
          </div>
          <div class="emb-ml-body">${renderBody()}</div>
          <div class="emb-ml-footer">
            <span style="font-size:12px;color:#6d7882;">${selCount ? `${selCount} selected` : `${items.length} images available`}</span>
            <div style="display:flex;gap:8px;">
              <button type="button" class="emb-btn-sm" id="ml-cancel">Cancel</button>
              <button type="button" class="emb-btn-sm success" id="ml-insert"><i class="fa fa-check"></i> ${multiple ? `Insert Selected (${selCount})` : 'Insert Image'}</button>
            </div>
          </div>
        </div>`;

      backdrop.querySelector('#ml-close')?.addEventListener('click', close);
      backdrop.querySelector('#ml-cancel')?.addEventListener('click', close);
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) close();
      }, { once: true });

      backdrop.querySelectorAll('[data-ml-tab]').forEach(btn => {
        btn.addEventListener('click', () => {
          tab = btn.dataset.mlTab;
          render();
          if (tab === 'upload') renderUploadQueueOnly();
        });
      });

      backdrop.querySelector('#ml-insert')?.addEventListener('click', () => {
        const chosen = selectedItems();
        if (chosen.length) {
          const altInput = backdrop.querySelector('#ml-active-alt');
          if (altInput && chosen.length === 1) chosen[0].alt = altInput.value.trim();
          if (typeof onSelect === 'function') {
            onSelect(multiple ? chosen : chosen[0]);
          }
          close();
          return;
        }
        const customUrl = safeUrl(backdrop.querySelector('#ml-custom-url')?.value || '');
        if (customUrl && typeof onSelect === 'function') {
          const obj = { id: customUrl, url: customUrl, name: customUrl.split('/').pop() || 'image', alt: '', source: 'external' };
          onSelect(multiple ? [obj] : obj);
          close();
        }
      });

      if (tab === 'library') {
        backdrop.querySelectorAll('[data-ml-src]').forEach(btn => {
          btn.addEventListener('click', () => {
            source = btn.dataset.mlSrc;
            loadItems();
          });
        });
        const searchEl = backdrop.querySelector('#ml-search');
        searchEl?.addEventListener('input', (e) => {
          query = e.target.value;
          loadItems();
        });
        backdrop.querySelector('#ml-sort')?.addEventListener('change', (e) => {
          sort = e.target.value;
          loadItems();
        });
        backdrop.querySelector('#ml-refresh')?.addEventListener('click', () => loadItems());
        backdrop.querySelector('#ml-retry-load')?.addEventListener('click', () => loadItems());
        backdrop.querySelector('#ml-go-upload')?.addEventListener('click', () => {
          tab = 'upload';
          render();
          renderUploadQueueOnly();
        });
        backdrop.querySelectorAll('[data-ml-id]').forEach(tile => {
          tile.addEventListener('click', () => {
            const id = tile.dataset.mlId;
            if (multiple) {
              if (selectedIds.has(id)) selectedIds.delete(id);
              else selectedIds.add(id);
            } else {
              selectedIds = new Set([id]);
            }
            render();
          });
          tile.addEventListener('dblclick', () => {
            const item = items.find(it => it.id === tile.dataset.mlId);
            if (item && typeof onSelect === 'function') {
              onSelect(multiple ? [item] : item);
              close();
            }
          });
        });
        backdrop.querySelector('#ml-copy-url')?.addEventListener('click', async () => {
          const urlVal = backdrop.querySelector('#ml-active-url')?.value || '';
          try { await navigator.clipboard.writeText(urlVal); } catch (_) { /* ignore */ }
        });
        backdrop.querySelector('#ml-delete-item')?.addEventListener('click', async () => {
          const active = selectedItems()[selectedItems().length - 1];
          if (!active) return;
          try {
            await removeItem(active);
            selectedIds.delete(active.id);
            await loadItems();
          } catch (err) {
            loadError = err.message;
            render();
          }
        });
      } else if (tab === 'upload') {
        const dz = backdrop.querySelector('#emb-ml-dropzone');
        const fi = backdrop.querySelector('#emb-ml-file-input');
        dz?.addEventListener('click', () => fi?.click());
        fi?.addEventListener('change', (e) => handleFiles(e.target.files));
        dz?.addEventListener('dragover', (e) => {
          e.preventDefault();
          dz.classList.add('dragover');
        });
        dz?.addEventListener('dragleave', () => dz.classList.remove('dragover'));
        dz?.addEventListener('drop', (e) => {
          e.preventDefault();
          dz.classList.remove('dragover');
          handleFiles(e.dataTransfer?.files);
        });
        renderUploadQueueOnly();
      } else if (tab === 'api') {
        const collectForm = () => ({
          mode: backdrop.querySelector('#ml-api-mode')?.value || 'builtin',
          uploadFormat: backdrop.querySelector('#ml-api-format')?.value || 'multipart',
          uploadUrl: backdrop.querySelector('#ml-api-upload-url')?.value.trim() || '/api/media',
          listUrl: backdrop.querySelector('#ml-api-list-url')?.value.trim() || '/api/media',
          deleteUrl: backdrop.querySelector('#ml-api-delete-url')?.value.trim() || '',
          fileField: backdrop.querySelector('#ml-api-field')?.value.trim() || 'file',
          listItemsPath: backdrop.querySelector('#ml-api-list-path')?.value.trim() || '',
          uploadUrlPath: backdrop.querySelector('#ml-api-url-path')?.value.trim() || 'url',
          headersJson: backdrop.querySelector('#ml-api-headers')?.value.trim() || '{}',
          extraFieldsJson: backdrop.querySelector('#ml-api-extra')?.value.trim() || '{}'
        });
        backdrop.querySelector('#ml-api-save')?.addEventListener('click', async () => {
          saveConfig(collectForm());
          tab = 'library';
          await loadItems();
        });
        backdrop.querySelector('#ml-api-test')?.addEventListener('click', async () => {
          const st = backdrop.querySelector('#ml-api-status');
          if (st) { st.style.color = '#6d7882'; st.textContent = 'Testing...'; }
          const prev = getConfig();
          config = { ...DEFAULT_CONFIG, ...collectForm() };
          try {
            const list = await fetchList({ source: 'all' });
            if (st) { st.style.color = '#39b54a'; st.textContent = `Connected! Found ${list.length} image(s).`; }
          } catch (err) {
            if (st) { st.style.color = '#d9534f'; st.textContent = err.message; }
          } finally {
            config = prev;
          }
        });
        backdrop.querySelector('#ml-api-reset')?.addEventListener('click', async () => {
          resetConfig();
          tab = 'library';
          await loadItems();
        });
      }
    }

    loadItems();
  }

  const api = {
    DEFAULT_CONFIG,
    getConfig,
    configure,
    resetConfig,
    setProvider,
    fetchList,
    uploadFile,
    removeItem,
    open
  };

  root.EmbroideryMedia = api;
  root.EmbroideryMediaLibrary = api;
})(typeof window !== 'undefined' ? window : this);
