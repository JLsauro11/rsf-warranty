const assert = require('node:assert/strict');
const { test } = require('node:test');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

test('PDF export requests every filtered row and passes them to the brand layout', () => {
    let request;
    let output;
    let filename;
    const button = { disabled: false, prop(key, value) {
        if (value !== undefined) this[key] = value;
        return this[key];
    } };
    const $ = value => value === 'button' ? button : { val: () => value === '#fromDate' ? '2026-12-01' : '2026-12-19' };
    $.extend = (deep, target, source) => JSON.parse(JSON.stringify(source));
    $.ajax = options => {
        request = options;
        const chain = {
            done(callback) {
                callback({ data: [{ first_name: 'Ana', product: 'SRF', status: 'approved' }] });
                return chain;
            },
            fail() { return chain; },
            always(callback) { callback(); return chain; }
        };
        return chain;
    };
    const window = {
        document: { title: 'SRF' },
        pdfMake: { createPdf(doc) { output = doc; return { download(name) { filename = name; } }; } }
    };
    const context = { window, jQuery: $, $ };
    const source = fs.readFileSync(path.join(__dirname, '../public/assets/js/warranty-pdf-export.js'), 'utf8');
    vm.runInNewContext(source, context);
    const table = { ajax: { params: () => ({ start: 10, length: 5, search: { value: 'Ana' } }), url: () => '/admin/srf' } };
    let customized = false;
    window.exportWarrantyPdf(null, table, 'button', { customize(doc) { customized = true; doc.brand = 'SRF'; } });

    assert.equal(request.data.export, 1);
    assert.equal(request.data.start, 0);
    assert.equal(request.data.from_date, '2026-12-01');
    assert.equal(request.data.search.value, 'Ana');
    assert.equal(output.content[1].table.body.length, 2);
    assert.equal(output.content[1].table.body[1][0], 'Ana');
    assert.equal(output.brand, 'SRF');
    assert.equal(customized, true);
    assert.equal(filename, 'warranty-records.pdf');
    assert.equal(button.disabled, false);
});
