export function t(key) {
    const data = JSON.parse(document.getElementById('js-lang')?.textContent ?? '{}');

    return data[key] ?? key;
}