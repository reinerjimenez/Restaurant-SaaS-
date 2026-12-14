import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

// Se ejecuta el JavaScript del encabezado con un fetch simulado, sin red ni BD.
const plantilla = readFileSync(new URL('../includes/header.php', import.meta.url), 'utf8');
const codigo = plantilla.match(/<script>\s*(window\.BASE_URL[\s\S]*?)<\/script>/)[1];
const valores = ['"/MESORA"', '"csrf-sintetico"', '{"id":17,"token":"contexto-sintetico"}'];
const llamadas = [];
const navegaciones = [];
let status = 200;
const window = {
    location: {
        origin: 'https://local.test',
        href: 'https://local.test/MESORA/roles/admin/dashboard.php',
        replace(url) { navegaciones.push(String(url)); },
    },
    fetch(...argumentos) {
        llamadas.push(argumentos);
        return Promise.resolve({ status });
    },
};
runInNewContext(codigo.replace(/<\?=[\s\S]*?\?>/g, () => valores.shift()), { window, Request, URL, Headers });

await window.fetch('/MESORA/api/get_menu.php');
assert.equal(llamadas[0][1].headers.get('X-Restaurante-Esperado'), '17');
assert.equal(llamadas[0][1].headers.get('X-Contexto-Restaurante'), 'contexto-sintetico');
assert.equal(llamadas[0][1].headers.get('X-CSRF-Token'), null);

await window.fetch(new Request('https://local.test/MESORA/api/cobrar_pedido.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
}));
assert.equal(llamadas[1][1].headers.get('X-CSRF-Token'), 'csrf-sintetico');
assert.equal(llamadas[1][1].headers.get('Content-Type'), 'application/json');
assert.equal(llamadas[1][1].redirect, 'error');

await window.fetch('https://tercero.test/MESORA/api/prueba.php', { method: 'POST' });
await window.fetch('https://local.test/otra-app/api/prueba.php', { method: 'POST' });
assert.equal(llamadas[2][1].headers, undefined);
assert.equal(llamadas[3][1].headers, undefined);
status = 401;
await window.fetch('https://tercero.test/MESORA/api/prueba.php');
assert.deepEqual(navegaciones, []);
const vencida = await window.fetch('/MESORA/api/get_menu.php');
assert.equal(vencida.status, 401);
assert.deepEqual(navegaciones, ['https://local.test/MESORA/index.php?sesion=vencida']);
console.log('OK: cabeceras de contexto y regreso al login en HTTP 401 de la API propia.');
