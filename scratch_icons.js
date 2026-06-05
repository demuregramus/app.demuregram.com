const fs = require('fs');
const content = fs.readFileSync('./resources/js/spa/assets/icons/styles/line.js', 'utf8');

// Simple regex to extract keys in the export default object
const keys = [];
const matches = content.matchAll(/'([^']+)':|([a-zA-Z0-9_-]+):/g);
for (const match of matches) {
    const key = match[1] || match[2];
    if (key && key !== 'export' && key !== 'default') {
        keys.push(key);
    }
}

console.log('--- ALL KEYS CONTAINING coin, face, money, star, user, shield, settings ---');
console.log(keys.filter(k => k.includes('coin') || k.includes('face') || k.includes('money') || k.includes('star') || k.includes('user') || k.includes('shield') || k.includes('setting') || k.includes('credit')));
