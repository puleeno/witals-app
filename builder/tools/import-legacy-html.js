'use strict';

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

function uid(prefix = 'el') {
  return `${prefix}_${crypto.randomBytes(4).toString('hex')}`;
}

function main() {
  const args = process.argv.slice(2);
  const htmlPath = args[0];
  const pageId = args[1] || 'legacy-import';
  const title = args[2] || 'Legacy Import';

  if (!htmlPath) {
    console.error('Usage: node import-legacy-html.js <html-file> [page-id] [title]');
    process.exit(1);
  }

  const html = fs.readFileSync(htmlPath, 'utf8');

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
  console.log(`Wrote ${outFile} (${html.length} bytes of HTML)`);
  console.log('Note: this wraps the legacy HTML in an Embroidery "html" widget inside an iframe (srcdoc).');
  console.log('It is editable in the builder panel, but it is NOT byte-identical to the live Stempler-rendered page.');
  console.log('For true parity, keep rendering via Stempler views and use this builder only as a content editor.');
}

main();