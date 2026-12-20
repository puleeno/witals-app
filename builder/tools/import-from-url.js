'use strict';

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const http = require('http');
const https = require('https');

function uid(prefix = 'el') {
  return `${prefix}_${crypto.randomBytes(4).toString('hex')}`;
}

function fetchUrl(url) {
  return new Promise((resolve, reject) => {
    const lib = url.startsWith('https') ? https : http;
    lib.get(url, { rejectUnauthorized: false }, (res) => {
      let data = '';
      res.setEncoding('utf8');
      res.on('data', (c) => (data += c));
      res.on('end', () => resolve({ status: res.statusCode, body: data, headers: res.headers }));
    }).on('error', reject);
  });
}

async function main() {
  const args = process.argv.slice(2);
  const url = args[0];
  const pageId = args[1] || 'stempler-import';
  const title = args[2] || 'Stempler Import';

  if (!url) {
    console.error('Usage: node import-from-url.js <url> [page-id] [title]');
    process.exit(1);
  }

  const res = await fetchUrl(url);
  if (res.status !== 200) {
    console.error(`Fetch failed: HTTP ${res.status}`);
    process.exit(1);
  }
  const html = res.body;

  const section = {
    id: uid('sec'),
    elType: 'section',
    structure: 10,
    settings: {
      background_color: '#ffffff',
      background_gradient: '',
      padding_top: 0,
      padding_bottom: 0,
      padding_left: 0,
      padding_right: 0,
      content_width: 'full'
    },
    elements: [
      {
        id: uid('col'),
        elType: 'column',
        width: 100,
        settings: { padding: 0 },
        elements: [
          {
            id: uid('w'),
            elType: 'widget',
            widgetType: 'html',
            settings: { html }
          }
        ]
      }
    ]
  };

  const page = {
    id: pageId,
    title,
    status: 'publish',
    settings: { page_background: '#ffffff', canvas_mode: true, hide_title: true },
    elements: [section],
    updatedAt: new Date().toISOString(),
    createdAt: new Date().toISOString()
  };

  const outDir = path.join(__dirname, '..', 'data');
  fs.mkdirSync(outDir, { recursive: true });
  const outFile = path.join(outDir, `${pageId}.page.json`);
  fs.writeFileSync(outFile, JSON.stringify(page, null, 2), 'utf8');
  console.log(`Wrote ${outFile} (${html.length} bytes of HTML from ${url})`);
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
