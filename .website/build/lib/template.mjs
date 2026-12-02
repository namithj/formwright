import { readFileSync, existsSync } from 'node:fs';
import path from 'node:path';

export const escapeHtml = (s) =>
	String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

// Renders {{> partial}}, {{icon:name}}, {{{raw}}} (unescaped) and {{var}} (escaped).
export function createRenderer({ partialsDir, iconsDir }) {
	const cache = new Map();
	const read = (dir, name, ext) => {
		const file = path.join(dir, `${name}.${ext}`);
		if (!existsSync(file)) throw new Error(`Missing ${file}`);
		if (!cache.has(file)) cache.set(file, readFileSync(file, 'utf8'));
		return cache.get(file);
	};

	function render(template, vars, depth = 0) {
		if (depth > 8) throw new Error('Partial nesting too deep');
		// One pass, so inserted content is never re-scanned for tags.
		return template.replace(
			/\{\{\{\s*([\w-]+)\s*\}\}\}|\{\{>\s*([\w-]+)\s*\}\}|\{\{icon:([\w-]+)\}\}|\{\{\s*([\w-]+)\s*\}\}/g,
			(all, raw, partial, icon, v) => {
				if (raw) return raw in vars ? String(vars[raw]) : '';
				if (partial) return render(read(partialsDir, partial, 'html'), vars, depth + 1);
				if (icon)
					return read(iconsDir, icon, 'svg')
						.trim()
						.replace('<svg ', '<svg class="icon" aria-hidden="true" focusable="false" ');
				if (!(v in vars)) throw new Error(`Unknown template variable ${all}`);
				return escapeHtml(vars[v]);
			}
		);
	}
	return { render };
}
