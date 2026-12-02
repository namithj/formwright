import { contact, type ContactEnv } from './contact';

export { ContactDailyLimit } from './contact';

export interface Env extends ContactEnv {
	ASSETS: Fetcher;
}

const json = (body: unknown, status: number): Response =>
	new Response(JSON.stringify(body), {
		status,
	headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store', 'x-content-type-options': 'nosniff' },
	});

export default {
	async fetch(request: Request, env: Env): Promise<Response> {
		const { pathname } = new URL(request.url);

		if (pathname === '/api/contact') return contact(request, env);
		if (pathname.startsWith('/api/')) return json({ ok: false, error: 'not_found' }, 404);

		return env.ASSETS.fetch(request);
	},
} satisfies ExportedHandler<Env>;
