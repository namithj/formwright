import { cloudflareTest } from '@cloudflare/vitest-plugin';
import { defineConfig } from 'vitest/config';

export default defineConfig({
	plugins: [cloudflareTest({
		wrangler: { configPath: './wrangler.jsonc' },
		miniflare: {
			bindings: {
				CONTACT_TO: 'inbox@example.com',
				TURNSTILE_SECRET_KEY: 'mock-turnstile-secret',
				RESEND_API_KEY: 'mock-resend-key',
			},
		},
	})],
	test: { include: ['worker/test/**/*.test.ts'] },
});
