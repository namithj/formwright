import { env } from 'cloudflare:workers';
import { runDurableObjectAlarm } from 'cloudflare:test';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import worker, { type Env } from '../src/index';

const origin = 'https://formwrightplugin.com';
const endpoint = origin + '/api/contact';
const turnstile = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
const resend = 'https://api.resend.com/emails';
const valid = {
	name: 'Demo Visitor',
	email: 'visitor@example.com',
	topic: 'Partnership',
	message: 'Hello <team>.\r\nCould we talk?',
	website: '',
	'cf-turnstile-response': 'mock-token',
};
const fetchMock = vi.fn<typeof fetch>();
let nextIp = 1;
const run = (request: Request) => worker.fetch(request, env as Env);

function send(payload: Record<string, unknown>, options: { format?: 'form'; ip?: string; origin?: string } = {}) {
	const form = options.format === 'form';
	const body = form ? new URLSearchParams(payload as Record<string, string>) : JSON.stringify(payload);
	return run(new Request(endpoint, {
		method: 'POST',
		headers: {
			'Origin': options.origin ?? origin,
			'Content-Type': form ? 'application/x-www-form-urlencoded' : 'application/json',
			'Accept': form ? 'text/html' : 'application/json',
			'CF-Connecting-IP': options.ip ?? `192.0.2.${nextIp++}`,
		},
		body,
	}));
}

function mockProviders(result: unknown = { success: true, hostname: 'formwrightplugin.com' }, mailStatus = 200) {
	fetchMock.mockImplementation(async (url) => {
		if (url === turnstile) return Response.json(result);
		if (url === resend) return Response.json({}, { status: mailStatus });
		throw new Error(`Unexpected outbound request to ${url}`);
	});
}

beforeEach(() => {
	fetchMock.mockReset().mockRejectedValue(new Error('Unexpected outbound request'));
	vi.stubGlobal('fetch', fetchMock);
});
afterEach(() => vi.unstubAllGlobals());

describe('POST /api/contact', () => {
	it('verifies the visitor IP and sends plain text with a validated reply address', async () => {
		mockProviders();
		const response = await send(valid, { ip: '198.51.100.2' });
		expect(response.status).toBe(200);
		expect(response.headers.get('Cache-Control')).toBe('no-store');
		expect(await response.json()).toEqual({ ok: true });
		expect(fetchMock.mock.calls.map(([url]) => url)).toEqual([turnstile, resend]);
		const verification = fetchMock.mock.calls[0][1]?.body as URLSearchParams;
		expect(Object.fromEntries(verification)).toEqual({
			secret: 'mock-turnstile-secret', response: 'mock-token', remoteip: '198.51.100.2',
		});
		const mail = fetchMock.mock.calls[1][1];
		expect(new Headers(mail?.headers).get('Authorization')).toBe('Bearer mock-resend-key');
		expect(JSON.parse(mail?.body as string)).toEqual({
			from: 'Formwright <hello@formwrightplugin.com>',
			to: ['inbox@example.com'],
			reply_to: 'visitor@example.com',
			subject: 'Formwright contact – Partnership',
			text: 'Name\nDemo Visitor\n\nEmail\nvisitor@example.com\n\nTopic\nPartnership\n\nMessage\nHello <team>.\nCould we talk?',
		});
	});

	it.each([
		['name', ' '], ['name', 'x'.repeat(101)], ['name', 12], ['email', 'invalid'],
		['email', 'one@example.com\r\nBcc:other@example.com'], ['topic', 'Other\nBcc'],
		['message', ' '], ['message', 'x'.repeat(3001)], ['message', null],
	])('rejects invalid %s without calling providers', async (field, value) => {
		const result = await send({ ...valid, [field]: value });
		expect(result.status).toBe(400);
		expect(await result.json()).toMatchObject({ ok: false, error: 'details', field, message: expect.any(String) });
		expect(fetchMock).not.toHaveBeenCalled();
	});

	it('silently accepts a filled honeypot without consuming the visitor rate limit', async () => {
		const ip = '198.51.100.3';
		for (let attempt = 0; attempt < 6; attempt++) {
			const result = await send({ ...valid, website: 'spam.example' }, { ip });
			expect(await result.json()).toEqual({ ok: true });
		}
		expect(fetchMock).not.toHaveBeenCalled();
		mockProviders();
		expect((await send(valid, { ip })).status).toBe(200);
	});

	it('enforces the configured one-minute throttle before contacting providers', async () => {
		const ip = '198.51.100.4';
		mockProviders({ success: false });
		for (let attempt = 0; attempt < 5; attempt++) {
			expect((await send(valid, { ip })).status).toBe(400);
		}
		const result = await send(valid, { ip });
		expect(result.status).toBe(429);
		expect(await result.json()).toMatchObject({ error: 'rate_limit' });
		expect(fetchMock.mock.calls.map(([url]) => url)).toEqual(Array(5).fill(turnstile));
	});

	it('rejects a missing verification token before calling providers', async () => {
		const result = await send({ ...valid, 'cf-turnstile-response': '' });
		expect(result.status).toBe(400);
		expect(await result.json()).toMatchObject({ error: 'verification' });
		expect(fetchMock).not.toHaveBeenCalled();
	});

	it('enforces a shared daily limit with simultaneous requests', async () => {
		const { CONTACT_DAILY } = env as Env;
		const ip = '198.51.100.5';
		const day = 24 * 60 * 60 * 1000;
		const expiry = (Math.floor(Date.now() / day) + 1) * day;
		const counter = CONTACT_DAILY.getByName(`${expiry}:${ip}`);
		const attempts = await Promise.all(Array.from({ length: 24 }, () => counter.consume(expiry)));
		expect(attempts.filter(Boolean)).toHaveLength(20);
		expect((await send(valid, { ip })).status).toBe(429);
		expect(fetchMock).not.toHaveBeenCalled();
		expect(await runDurableObjectAlarm(counter)).toBe(true);
		expect(await counter.consume(expiry)).toBe(true);
	});

	it.each([
		{ success: false, hostname: 'formwrightplugin.com' },
		{ success: true, hostname: 'wrong.example' },
	])('rejects failed or cross-host verification without sending', async (verification) => {
		mockProviders(verification);
		const result = await send(valid);
		expect(result.status).toBe(400);
		expect(await result.json()).toMatchObject({ error: 'verification' });
		expect(fetchMock.mock.calls.map(([url]) => url)).toEqual([turnstile]);
	});

	it('returns a friendly 502 when Resend rejects the email', async () => {
		mockProviders(undefined, 500);
		const result = await send(valid);
		expect(result.status).toBe(502);
		expect(await result.json()).toMatchObject({ ok: false, error: 'service', message: /try again later/i });
		expect(fetchMock).toHaveBeenCalledTimes(2);
	});

	it('redirects native form submissions to success or a readable error', async () => {
		mockProviders();
		const success = await send(valid, { format: 'form' });
		expect(success.status).toBe(303);
		expect(success.headers.get('Location')).toBe('/contact/thanks/');
		const invalid = await send({ ...valid, email: 'invalid' }, { format: 'form' });
		expect(invalid.status).toBe(303);
		expect(invalid.headers.get('Location')).toBe('/contact/?error=details#contact-error-details');
	});

	it('rejects an oversized stream even without a Content-Length header', async () => {
		const stream = new ReadableStream<Uint8Array>({
			start(controller) {
				controller.enqueue(new Uint8Array(9000).fill(65));
				controller.enqueue(new Uint8Array(9000).fill(65));
				controller.close();
			},
		});
		const result = await run(new Request(endpoint, {
			method: 'POST', body: stream, headers: { Origin: origin, 'Content-Type': 'application/json' },
		}));
		expect(result.status).toBe(413);
		expect(await result.json()).toMatchObject({ error: 'too_large' });
		expect(fetchMock).not.toHaveBeenCalled();
	});

	it('rejects the wrong method and origin', async () => {
		const wrongMethod = await run(new Request(endpoint));
		expect(wrongMethod.status).toBe(405);
		expect(wrongMethod.headers.get('Allow')).toBe('POST');
		expect((await send(valid, { origin: 'https://wrong.example' })).status).toBe(403);
		expect(fetchMock).not.toHaveBeenCalled();
	});
});
