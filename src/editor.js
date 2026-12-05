import { Crepe } from '@milkdown/crepe';
import '@milkdown/crepe/theme/common/style.css';
import '@milkdown/crepe/theme/classic.css';
import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import TurndownService from 'turndown';

import { schemaCtx } from '@milkdown/core';
import {
    toggleStrongCommand,
    toggleEmphasisCommand,
    toggleInlineCodeCommand,
    setBlockTypeCommand,
    wrapInBlockTypeCommand,
    updateLinkCommand,
    clearTextInCurrentBlockCommand,
} from '@milkdown/preset-commonmark';
import { toggleStrikethroughCommand } from '@milkdown/preset-gfm';
import { undoCommand, redoCommand } from '@milkdown/plugin-history';

function looksHtml(s) {
    return /<[a-z][\s\S]*>/i.test(s);
}

function toMarkdown(s) {
    if (!s) return '';
    if (!looksHtml(s)) return s;
    try {
        const td = new TurndownService({ headingStyle: 'atx', codeBlockStyle: 'fenced', bulletListMarker: '-' });
        td.addRule('strikethrough', {
            filter: ['del', 's', 'strike'],
            replacement: (content) => '~~' + content + '~~',
        });
        return td.turndown(s);
    } catch (e) {
        return s;
    }
}

function runCommand(crepe, cmd, val) {
    const commands = crepe.editor.commands;
    const schema = crepe.editor.ctx.get(schemaCtx);
    try { crepe.editor.view.focus(); } catch (e) {}
    switch (cmd) {
        case 'bold':
            commands.call(toggleStrongCommand);
            break;
        case 'italic':
            commands.call(toggleEmphasisCommand);
            break;
        case 'strikeThrough':
            commands.call(toggleStrikethroughCommand);
            break;
        case 'code':
            commands.call(toggleInlineCodeCommand);
            break;
        case 'formatBlock':
            if (val === 'h2') {
                commands.call(setBlockTypeCommand, { nodeType: schema.nodes.heading, attrs: { level: 2 } });
            } else if (val === 'blockquote') {
                commands.call(wrapInBlockTypeCommand, { nodeType: schema.nodes.blockquote });
            } else {
                commands.call(setBlockTypeCommand, { nodeType: schema.nodes.paragraph });
            }
            break;
        case 'insertUnorderedList':
            commands.call(wrapInBlockTypeCommand, { nodeType: schema.nodes.bulletList });
            break;
        case 'insertOrderedList':
            commands.call(wrapInBlockTypeCommand, { nodeType: schema.nodes.orderedList });
            break;
        case 'createLink': {
            const url = window.prompt('Nhập URL liên kết:');
            if (url) commands.call(updateLinkCommand, { href: url });
            break;
        }
        case 'removeFormat':
            commands.call(clearTextInCurrentBlockCommand);
            break;
        case 'undo':
            commands.call(undoCommand);
            break;
        case 'redo':
            commands.call(redoCommand);
            break;
        default:
            break;
    }
}

function init() {
    document.querySelectorAll('[data-md-editor]').forEach((ed) => {
        const ta = ed.querySelector('.md-sync');
        const root = ed.querySelector('.md-milkdown');
        const form = ed.closest('form');
        if (!ta || !root) return;

        const initial = toMarkdown(ta.value);
        ta.value = initial;

        const sync = () => {
            try {
                if (crepe && crepe.getMarkdown) {
                    const md = crepe.getMarkdown();
                    if (md && md.trim()) ta.value = md;
                }
            } catch (e) {
                /* keep existing textarea value */
            }
        };

        try {
            const crepe = new Crepe({ root, defaultValue: initial });
            crepe
                .create()
                .then(() => {
                    ed.classList.add('md-enhanced');
                    crepe.on('change', sync);
                    if (form) form.addEventListener('submit', sync);
                    sync();

                    ed.querySelectorAll('.md-toolbar button').forEach((btn) => {
                        btn.addEventListener('mousedown', (e) => e.preventDefault());
                        btn.addEventListener('click', (e) => {
                            e.preventDefault();
                            runCommand(crepe, btn.getAttribute('data-cmd'), btn.getAttribute('data-val'));
                            sync();
                        });
                    });
                })
                .catch(() => {
                    /* keep textarea fallback */
                });
        } catch (e) {
            /* keep textarea fallback */
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}