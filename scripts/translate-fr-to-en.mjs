import fs from 'fs';
import path from 'path';

const SKIP_KEYS = new Set([
  'hero_media_type', 'hero_video_url', 'hero_video_poster',
  'image', 'src', 'poster', 'btn_link', 'quote_phone', 'quote_address'
]);

const cache = new Map();

function isSkippableString(str) {
  const s = str.trim();
  return !s || /^(img|videos|content|https?:\/\/|\/|#)/i.test(s) || /^[\d\s()+-/m²éèêàç.,:;★☆—-]+$/.test(s);
}

async function translateFree(text) {
  if (typeof text !== 'string' || isSkippableString(text)) return text;
  if (cache.has(text)) return cache.get(text);

  // Protège les balises HTML (ex: <strong>...</strong>)
  const tags = [];
  const masked = text.replace(/<[^>]+>/g, (m) => {
    tags.push(m);
    return `__TAG_${tags.length - 1}__`;
  });

  const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=fr&tl=en&dt=t&q=${encodeURIComponent(masked)}`;
  const res = await fetch(url);
  if (!res.ok) return text;

  const data = await res.json();
  let translated = (data?.[0] || []).map(part => part?.[0] || '').join('') || text;

  translated = translated.replace(/__TAG_(\d+)__/g, (_, i) => tags[Number(i)] || '');
  cache.set(text, translated);
  return translated;
}

async function walk(node, keyName = '') {
  if (Array.isArray(node)) {
    return Promise.all(node.map(item => walk(item, keyName)));
  }
  if (node && typeof node === 'object') {
    const out = {};
    for (const [k, v] of Object.entries(node)) {
      out[k] = SKIP_KEYS.has(k) ? v : await walk(v, k);
    }
    return out;
  }
  if (typeof node === 'string') {
    return translateFree(node);
  }
  return node;
}

const frDir = 'content/fr';
const enDir = 'content/en';
fs.mkdirSync(enDir, { recursive: true });

for (const file of fs.readdirSync(frDir).filter(f => f.endsWith('.json'))) {
  const frData = JSON.parse(fs.readFileSync(path.join(frDir, file), 'utf8'));
  const enData = await walk(frData);
  fs.writeFileSync(path.join(enDir, file), JSON.stringify(enData, null, 2) + '\n', 'utf8');
}
