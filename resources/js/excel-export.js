const BRAND = {
    name: 'Fahim Product',
    tagline: 'All Kinds of Hosiery Goods Manufacturer & Whole Seller',
    address: '15/1 No. Nayamati, Narayanganj, Bangladesh',
    telephone: '02-7645341',
    mobile: '+880 1712-268900',
};

const ACTION_HEADER_PATTERN = /^(action|actions|কাজ|অ্যাকশন|বিস্তারিত|view|edit)$/i;

function normalizeSpaces(text) {
    return String(text ?? '')
        .replace(/\u00a0/g, ' ')
        .replace(/[ \t]+/g, ' ')
        .trim();
}

function isElementHidden(el) {
    if (!el || el.nodeType !== 1) return false;
    if (el.hasAttribute('hidden')) return true;
    const style = el.style;
    if (style && (style.display === 'none' || style.visibility === 'hidden')) return true;
    if (el.classList?.contains('sr-only')) return true;
    return false;
}

function extractCellLines(cell) {
    const clone = cell.cloneNode(true);

    clone.querySelectorAll('script, style, svg, button, .btn, .sr-only, [aria-hidden="true"], template').forEach((node) => node.remove());

    clone.querySelectorAll('*').forEach((node) => {
        if (isElementHidden(node)) {
            node.remove();
        }
    });

    const lines = [];
    const blockTags = new Set(['DIV', 'P', 'LI', 'TR', 'BR']);

    function walk(node, current) {
        if (node.nodeType === 3) {
            current.push(node.textContent);
            return;
        }
        if (node.nodeType !== 1) return;
        const tag = node.tagName;
        if (tag === 'BR') {
            const joined = normalizeSpaces(current.join(''));
            if (joined) lines.push(joined);
            current.length = 0;
            return;
        }
        if (blockTags.has(tag)) {
            const flushed = normalizeSpaces(current.join(''));
            if (flushed) lines.push(flushed);
            current.length = 0;
            const inner = [];
            node.childNodes.forEach((child) => walk(child, inner));
            const innerText = normalizeSpaces(inner.join(''));
            if (innerText) lines.push(innerText);
            return;
        }
        node.childNodes.forEach((child) => walk(child, current));
    }

    const buf = [];
    clone.childNodes.forEach((child) => walk(child, buf));
    const tail = normalizeSpaces(buf.join(''));
    if (tail) lines.push(tail);

    const deduped = [];
    for (const line of lines) {
        if (!deduped.length || deduped[deduped.length - 1] !== line) {
            deduped.push(line);
        }
    }

    return deduped.length ? deduped : ['—'];
}

function expandRowCells(tr) {
    const cells = [];
    Array.from(tr.children).forEach((cell) => {
        if (cell.tagName !== 'TH' && cell.tagName !== 'TD') return;
        const colspan = Math.max(1, parseInt(cell.getAttribute('colspan') || '1', 10) || 1);
        const lines = extractCellLines(cell);
        const align = cell.classList.contains('number') || cell.classList.contains('text-right')
            ? 'right'
            : (cell.classList.contains('text-center') ? 'center' : 'left');
        cells.push({ lines, align, colspan });
        for (let i = 1; i < colspan; i++) {
            cells.push({ lines: [''], align, colspan: 1, spanned: true });
        }
    });
    return cells;
}

function extractTableData(table) {
    const theadRows = table.tHead ? Array.from(table.tHead.rows) : [];
    let headerRow = theadRows.length ? theadRows[theadRows.length - 1] : null;
    const bodyRows = [];

    const tbodies = table.tBodies ? Array.from(table.tBodies) : [];
    tbodies.forEach((tbody) => {
        Array.from(tbody.rows).forEach((tr) => {
            if (!headerRow && tr.querySelector('th')) {
                headerRow = tr;
                return;
            }
            // Skip empty state placeholder rows (single cell spanning full width)
            if (tr.children.length === 1 && (parseInt(tr.children[0].getAttribute('colspan') || '1', 10) > 2)) {
                return;
            }
            if (tr.classList.contains('empty') || tr.querySelector('td.empty')) {
                return;
            }
            bodyRows.push(tr);
        });
    });

    const headers = headerRow
        ? Array.from(headerRow.children).map((th, idx) => {
            const text = extractCellLines(th).join(' · ');
            const isAction = ACTION_HEADER_PATTERN.test(text.split('·').pop()?.trim() || '') || ACTION_HEADER_PATTERN.test(text.split('·')[0]?.trim() || '');
            const align = th.classList.contains('number') || th.classList.contains('text-right')
                ? 'right'
                : (th.classList.contains('text-center') ? 'center' : 'left');
            return {
                index: idx,
                label: text || `Column ${idx + 1}`,
                align,
                enabled: !isAction,
            };
        })
        : [];

    const rows = bodyRows.map((tr) => expandRowCells(tr));

    const tfootRows = table.tFoot ? Array.from(table.tFoot.rows).map((tr) => expandRowCells(tr)) : [];

    return {
        headers,
        rows,
        footers: tfootRows,
    };
}

function detectTableTitle(table) {
    if (table.dataset.exportTitle) return table.dataset.exportTitle;

    const panel = table.closest('.panel, section, details');
    if (panel) {
        const heading = panel.querySelector('.panel-head h2, .panel-head h3, summary h2, h2, h3');
        if (heading) {
            const txt = normalizeSpaces(heading.textContent);
            if (txt) return txt;
        }
    }

    const pageH1 = document.querySelector('main h1, header h1');
    if (pageH1) {
        const txt = normalizeSpaces(pageH1.textContent);
        if (txt) return txt;
    }

    return normalizeSpaces(document.title) || 'Fahim Product Report';
}

function sanitizeFilename(title) {
    const clean = normalizeSpaces(title)
        .replace(/[\\/:*?"<>|]+/g, '-')
        .replace(/\s+/g, '_')
        .replace(/_+/g, '_')
        .slice(0, 60);
    const date = new Date().toISOString().slice(0, 10);
    return `${clean || 'Fahim_Product_Report'}_${date}`;
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function escapeCsvCell(text) {
    const s = String(text ?? '');
    if (/[",\n\r]/.test(s)) {
        return `"${s.replace(/"/g, '""')}"`;
    }
    return s;
}

function isPlainTextCode(text) {
    // Preserve lot numbers, phone numbers, dates with slashes/dashes, or leading zeros as text in Excel
    return /^0\d+$/.test(text) || /^\+?\d[\d\s\-/]+$/.test(text);
}

function buildExcelHtml(sections, title, includeBrandHeader) {
    const nowStr = new Date().toLocaleDateString('en-GB');
    let bodyHtml = '';

    if (includeBrandHeader) {
        bodyHtml += `
        <table style="border-collapse:collapse; width:100%; margin-bottom:10px;">
            <tr>
                <td colspan="8" style="font-size:16pt; font-weight:bold; color:#16181f; padding:4px 0;">${escapeHtml(BRAND.name)}</td>
            </tr>
            <tr>
                <td colspan="8" style="font-size:10pt; color:#50525d; padding:1px 0;">${escapeHtml(BRAND.tagline)}</td>
            </tr>
            <tr>
                <td colspan="8" style="font-size:9.5pt; color:#50525d; padding:1px 0;">${escapeHtml(BRAND.address)} | Tel: ${escapeHtml(BRAND.telephone)} | Mobile: ${escapeHtml(BRAND.mobile)}</td>
            </tr>
            <tr>
                <td colspan="8" style="font-size:12pt; font-weight:bold; color:#526500; padding:8px 0 4px 0; border-bottom:2px solid #526500;">${escapeHtml(title)} &mdash; তারিখ: ${escapeHtml(nowStr)}</td>
            </tr>
        </table><br/>`;
    } else {
        bodyHtml += `<h2 style="font-family:Arial, sans-serif; color:#16181f;">${escapeHtml(title)} (${escapeHtml(nowStr)})</h2>`;
    }

    sections.forEach((sec) => {
        if (sections.length > 1 && sec.title) {
            bodyHtml += `<h3 style="font-family:'Segoe UI', Arial, sans-serif; font-size:11pt; color:#16181f; margin:14px 0 6px 0;">${escapeHtml(sec.title)}</h3>`;
        }

        const activeCols = sec.headers.filter((h) => h.enabled);
        if (!activeCols.length) return;

        bodyHtml += `<table border="1" cellspacing="0" cellpadding="6" style="border-collapse:collapse; width:100%; font-family:'Segoe UI', Arial, sans-serif; font-size:10pt;">`;
        bodyHtml += `<thead><tr>`;
        activeCols.forEach((col) => {
            bodyHtml += `<th style="background-color:#eef3dc; color:#202124; font-weight:bold; border:1px solid #bfc6a8; text-align:${col.align}; padding:7px 8px;">${escapeHtml(col.label)}</th>`;
        });
        bodyHtml += `</tr></thead><tbody>`;

        sec.rows.forEach((row, rIdx) => {
            const bg = rIdx % 2 === 1 ? '#f8f9fb' : '#ffffff';
            bodyHtml += `<tr>`;
            activeCols.forEach((col) => {
                const cell = row[col.index] || { lines: ['—'], align: col.align };
                const content = cell.lines.map((l) => escapeHtml(l)).join('<br style="mso-data-placement:same-cell;"/>');
                const joined = cell.lines.join(' ');
                const textStyle = isPlainTextCode(joined) ? "mso-number-format:'\\@';" : '';
                bodyHtml += `<td style="background-color:${bg}; border:1px solid #d7dae2; text-align:${cell.align || col.align}; vertical-align:middle; padding:6px 8px; ${textStyle}">${content}</td>`;
            });
            bodyHtml += `</tr>`;
        });

        bodyHtml += `</tbody>`;

        if (sec.footers && sec.footers.length) {
            bodyHtml += `<tfoot>`;
            sec.footers.forEach((fRow) => {
                bodyHtml += `<tr>`;
                let c = 0;
                while (c < sec.headers.length) {
                    const col = sec.headers[c];
                    const cell = fRow[c];
                    if (!col?.enabled) {
                        c++;
                        continue;
                    }
                    const content = cell ? cell.lines.map((l) => escapeHtml(l)).join('<br style="mso-data-placement:same-cell;"/>') : '';
                    bodyHtml += `<td style="background-color:#eef3dc; font-weight:bold; border:1px solid #bfc6a8; text-align:${cell?.align || col.align}; padding:7px 8px;">${content}</td>`;
                    c++;
                }
                bodyHtml += `</tr>`;
            });
            bodyHtml += `</tfoot>`;
        }

        bodyHtml += `</table><br/>`;
    });

    return `\uFEFF<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Report</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->
</head>
<body>${bodyHtml}</body>
</html>`;
}

function triggerDownload(content, filename, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    setTimeout(() => {
        URL.revokeObjectURL(url);
        a.remove();
    }, 500);
}

function createExportButton(label = 'এক্সেল · Excel') {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'excel-export-btn';
    btn.title = 'প্রিভিউ দেখে এক্সেল ডাউনলোড করুন · Preview & Export to Excel';
    btn.innerHTML = `<svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13h2l2 3 2-3h2"/><path d="M8 17h8"/></svg><span>${label}</span>`;
    return btn;
}

export function registerExcelExport(Alpine) {
    Alpine.store('excel', {
        open: false,
        title: '',
        includeHeader: true,
        sections: [],

        openTable(table, customTitle = null) {
            const title = customTitle || detectTableTitle(table);
            const data = extractTableData(table);
            this.title = title;
            this.includeHeader = true;
            this.sections = [{
                title,
                headers: data.headers,
                rows: data.rows,
                footers: data.footers,
            }];
            this.open = true;
        },

        openMulti(tables, title) {
            const sections = [];
            tables.forEach((table) => {
                const data = extractTableData(table);
                if (!data.headers.length && !data.rows.length) return;
                sections.push({
                    title: detectTableTitle(table),
                    headers: data.headers,
                    rows: data.rows,
                    footers: data.footers,
                });
            });
            this.title = title || 'Fahim Product Report';
            this.includeHeader = true;
            this.sections = sections;
            this.open = true;
        },

        close() {
            this.open = false;
        },

        toggleColumn(sectionIndex, colIndex) {
            const sec = this.sections[sectionIndex];
            if (!sec || !sec.headers[colIndex]) return;
            sec.headers[colIndex].enabled = !sec.headers[colIndex].enabled;
        },

        totalRowsCount() {
            return this.sections.reduce((acc, s) => acc + s.rows.length, 0);
        },

        activeColumnsCount(sec) {
            return sec.headers.filter((h) => h.enabled).length;
        },

        downloadExcel() {
            const html = buildExcelHtml(this.sections, this.title, this.includeHeader);
            triggerDownload(html, `${sanitizeFilename(this.title)}.xls`, 'application/vnd.ms-excel;charset=utf-8;');
        },

        downloadCsv() {
            const lines = [];
            if (this.includeHeader) {
                lines.push(escapeCsvCell(`${BRAND.name} - ${BRAND.tagline}`));
                lines.push(escapeCsvCell(`${BRAND.address} | Tel: ${BRAND.telephone} | Mob: ${BRAND.mobile}`));
                lines.push(escapeCsvCell(`${this.title} (${new Date().toLocaleDateString('en-GB')})`));
                lines.push('');
            }

            this.sections.forEach((sec) => {
                if (this.sections.length > 1 && sec.title) {
                    lines.push(escapeCsvCell(sec.title));
                }
                const activeCols = sec.headers.filter((h) => h.enabled);
                if (!activeCols.length) return;

                lines.push(activeCols.map((c) => escapeCsvCell(c.label)).join(','));
                sec.rows.forEach((row) => {
                    lines.push(activeCols.map((c) => escapeCsvCell((row[c.index]?.lines || ['']).join(' / '))).join(','));
                });
                sec.footers.forEach((fRow) => {
                    lines.push(activeCols.map((c) => escapeCsvCell((fRow[c.index]?.lines || ['']).join(' / '))).join(','));
                });
                lines.push('');
            });

            triggerDownload('\uFEFF' + lines.join('\r\n'), `${sanitizeFilename(this.title)}.csv`, 'text/csv;charset=utf-8;');
        },

        printPreview() {
            const html = buildExcelHtml(this.sections, this.title, this.includeHeader);
            const win = window.open('', '_blank', 'width=1024,height=760');
            if (!win) return;
            win.document.open();
            win.document.write(html + '<script>window.onload=function(){window.print();}</script>');
            win.document.close();
        },
    });

    function attachButtons() {
        const main = document.querySelector('main');
        if (!main) return;

        // Bind any explicit full-page / multi-table export triggers
        main.querySelectorAll('[data-excel-multi]').forEach((trigger) => {
            if (trigger.dataset.excelBound) return;
            trigger.dataset.excelBound = '1';
            trigger.addEventListener('click', () => {
                const selector = trigger.dataset.excelSelector || 'table';
                const tables = Array.from(main.querySelectorAll(selector)).filter((t) => !t.hasAttribute('data-no-export') && !t.closest('td, th'));
                Alpine.store('excel').openMulti(tables, trigger.dataset.excelTitle || document.querySelector('main h1')?.textContent?.trim() || 'Report');
            });
        });

        // Auto-attach Excel preview button to every exportable table
        main.querySelectorAll('table').forEach((table) => {
            if (table.dataset.excelBound) return;
            if (table.hasAttribute('data-no-export')) return;
            if (table.closest('td, th')) return; // Skip nested compact tables

            // Skip interactive input entry tables inside forms (unless explicitly opted in)
            const inForm = Boolean(table.closest('form'));
            const hasFormControls = Boolean(table.querySelector('tbody input:not([type="hidden"]), tbody select, tbody textarea'));
            if (inForm && hasFormControls && !table.hasAttribute('data-excel-export')) {
                return;
            }

            // Must have at least headers or rows
            const hasHeaders = Boolean(table.querySelector('thead th, tbody tr th'));
            if (!hasHeaders) return;

            table.dataset.excelBound = '1';

            const btn = createExportButton();
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                Alpine.store('excel').openTable(table);
            });

            const panel = table.closest('.panel, section');
            const panelHead = panel?.querySelector(':scope > .panel-head');

            if (panelHead && !panelHead.closest('summary')) {
                // Place cleanly at the right end of panel-head
                const children = Array.from(panelHead.children);
                const last = children[children.length - 1];
                if (children.length > 1 && last && (last.classList.contains('flex') || last.tagName === 'DIV' || last.tagName === 'A' || last.tagName === 'SPAN')) {
                    if (last.classList.contains('flex')) {
                        last.appendChild(btn);
                    } else {
                        const wrap = document.createElement('div');
                        wrap.className = 'flex flex-wrap items-center gap-2';
                        last.parentNode.insertBefore(wrap, last);
                        wrap.appendChild(last);
                        wrap.appendChild(btn);
                    }
                } else {
                    panelHead.appendChild(btn);
                }
                return;
            }

            // For tables without .panel-head (e.g. tabbed ledgers), place a slim bar right above the table wrapper
            const wrap = table.closest('.table-wrap, .overflow-x-auto') || table;
            const bar = document.createElement('div');
            bar.className = 'flex flex-wrap items-center justify-between gap-2 border-b border-line bg-canvas/30 px-4 py-2';
            const titleHint = document.createElement('span');
            titleHint.className = 'text-[11px] font-medium text-muted';
            titleHint.textContent = 'প্রিভিউ দেখে এক্সেল বা CSV ডাউনলোড করুন · Export table to Excel';
            bar.appendChild(titleHint);
            bar.appendChild(btn);
            wrap.parentNode.insertBefore(bar, wrap);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachButtons);
    } else {
        attachButtons();
    }
    document.addEventListener('livewire:navigated', attachButtons);
}
