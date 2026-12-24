// Номер страницы в форме и адресе. Запуск: node dev/tests/page.mjs
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';

const file = new URL('../../assets/components/flatfilters/js/web/modules/mainhandler.js', import.meta.url);
const {default: MainHandler} = await import('data:text/javascript;base64,' + readFileSync(file).toString('base64'));

const location = {href: ''};
globalThis.window = {location, history: {replaceState: (state, title, url) => { location.href = url; }}};
globalThis.FormData = Map;
globalThis.document = {querySelectorAll: () => []};
globalThis.SendIt = {setComponentCookie() {}, Sending: {prepareSendParams() {}}};

async function send(preset, url) {
  location.href = url;
  const page = {name: 'filterspage', value: '5', matches: (selector) => selector === '[data-pn-current]'};
  const handler = Object.create(MainHandler.prototype);
  handler.config = {pageInputSelector: '[data-pn-current]'};
  handler.presets = {total: 'ff_total', filtering: 'flatfilters', disabling: 'ff_disabling'};
  handler.params = new URLSearchParams(url.split('?')[1]);
  handler.form = {elements: [page], [Symbol.iterator]: function* () {}};
  await handler.sendResponse(preset);
  return [page.value, location.href];
}

const url = '/catalog?filterspage=5&brand=A';
assert.deepEqual(await send('ff_total', url), ['5', url], 'первая загрузка сохраняет номер из адреса');
assert.deepEqual(await send('ff_disabling', url), ['5', url], 'доступность значений номер не меняет');
assert.deepEqual(await send('flatfilters', url), ['1', '/catalog?brand=A'], 'смена фильтра: страница 1, номера в адресе нет');
console.log('OK');
