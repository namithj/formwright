// Minimal front matter: a leading "---" block of "key: value" lines.
// Values: plain or quoted strings, booleans, and inline JSON arrays.
export function parseFrontMatter(source) {
	const m = /^---\r?\n([\s\S]*?)\r?\n---\r?\n?/.exec(source);
	if (!m) return { data: {}, body: source };
	const data = {};
	for (const line of m[1].split(/\r?\n/)) {
		if (!line.trim() || line.trim().startsWith('#')) continue;
		const i = line.indexOf(':');
		if (i < 1) throw new Error(`Bad front matter line: "${line}"`);
		const key = line.slice(0, i).trim();
		let value = line.slice(i + 1).trim();
		if (/^(".*"|'.*')$/.test(value)) value = value.slice(1, -1);
		else if (value === 'true') value = true;
		else if (value === 'false') value = false;
		else if (value.startsWith('[')) value = JSON.parse(value);
		data[key] = value;
	}
	return { data, body: source.slice(m[0].length) };
}
