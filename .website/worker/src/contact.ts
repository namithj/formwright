import { DurableObject } from 'cloudflare:workers';

const BODY_LIMIT = 16 * 1024;
const DAY = 24 * 60 * 60 * 1000;
const DAILY_LIMIT = 20;
const FORM = 'application/x-www-form-urlencoded';
const JSON_TYPE = 'application/json';
const TOPICS = ['Support', 'Partnership', 'Other'];
const EMAIL = /^[a-z0-9!#$%&'*+/=?^`{|}~_-]+(?:\.[a-z0-9!#$%&'*+/=?^`{|}~_-]+)*@(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i;

export interface ContactEnv {
	ALLOWED_ORIGIN: string;
	CONTACT_TO?: string;
	TURNSTILE_SECRET_KEY?: string;
	RESEND_API_KEY?: string;
	CONTACT_MINUTE: RateLimit;
	CONTACT_DAILY: DurableObjectNamespace<ContactDailyLimit>;
}

const errors = {
	method: 'This endpoint accepts contact submissions by POST.',
	origin: 'Open the contact page and submit the form from there.',
	details: 'Check the form details and try again.',
	too_large: 'Your submission is too large. Shorten your message and try again.',
	verification: 'Complete the Cloudflare verification and try again.',
	rate_limit: 'Too many messages were submitted from your network. Please try again later.',
	service: 'We couldn’t send your message right now. Please try again later.',
};
type ErrorCode = keyof typeof errors;
type Field = 'name' | 'email' | 'topic' | 'message';

const headers = { 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' };

function response(status: number, native: boolean, error?: ErrorCode, field?: Field, message?: string): Response {
	if (native) {
		const result = error === 'too_large' ? 'details' : error;
		const location = result ? `/contact/?error=${result}#contact-error-${result}` : '/contact/thanks/';
		return new Response(null, { status: 303, headers: { ...headers, Location: location } });
	}
	const body = error ? { ok: false, error, message: message ?? errors[error], ...(field ? { field } : {}) } : { ok: true };
	return Response.json(body, { status, headers: status === 405 ? { ...headers, Allow: 'POST' } : headers });
}

async function readBody(request: Request): Promise<string | null> {
	if (!request.body) return '';
	const reader = request.body.getReader();
	const decoder = new TextDecoder('utf-8', { fatal: true, ignoreBOM: false });
	let bytes = 0;
	let body = '';
	try {
		for (;;) {
			const chunk = await reader.read();
			if (chunk.done) return body + decoder.decode();
			bytes += chunk.value.byteLength;
			if (bytes > BODY_LIMIT) {
				void reader.cancel().catch(() => {});
				return null;
			}
			body += decoder.decode(chunk.value, { stream: true });
		}
	} finally {
		reader.releaseLock();
	}
}

function parseBody(body: string, type: string): Record<string, unknown> | null {
	if (type === FORM) {
		const fields = new URLSearchParams(body);
		if (new Set(fields.keys()).size !== fields.size) return null;
		return Object.fromEntries(fields);
	}
	const fields: unknown = JSON.parse(body);
	return fields && typeof fields === 'object' && !Array.isArray(fields) ? fields as Record<string, unknown> : null;
}

const isEmail = (value: string): boolean => value.length <= 254 && EMAIL.test(value);

export async function contact(request: Request, env: ContactEnv): Promise<Response> {
	if (request.method !== 'POST') return response(405, false, 'method');
	const type = request.headers.get('Content-Type')?.split(';', 1)[0].trim().toLowerCase();
	const native = type === FORM && !request.headers.get('Accept')?.includes(JSON_TYPE);
	if (Number(request.headers.get('Content-Length')) > BODY_LIMIT) return response(413, native, 'too_large');
	if (!env.ALLOWED_ORIGIN || request.headers.get('Origin') !== env.ALLOWED_ORIGIN) return response(403, false, 'origin');
	if (type !== FORM && type !== JSON_TYPE) return response(415, false, 'details');

	let fields: Record<string, unknown> | null;
	try {
		const raw = await readBody(request);
		if (raw === null) return response(413, native, 'too_large');
		fields = parseBody(raw, type);
	} catch {
		return response(400, native, 'details');
	}
	if (!fields) return response(400, native, 'details');
	const { name, email, topic, message, website = '' } = fields;
	if (typeof name !== 'string' || !name.trim() || name.length > 100 || /\p{Cc}/u.test(name)) {
		return response(400, native, 'details', 'name', 'Enter your name using up to 100 characters.');
	}
	if (typeof email !== 'string' || !isEmail(email.trim())) {
		return response(400, native, 'details', 'email', 'Enter a valid email address.');
	}
	if (typeof topic !== 'string' || !TOPICS.includes(topic)) {
		return response(400, native, 'details', 'topic', 'Choose a topic.');
	}
	if (typeof message !== 'string' || !message.trim() || message.length > 3000 ||
		/[\u0000-\u0008\u000b\u000c\u000e-\u001f\u007f-\u009f]/.test(message)) {
		return response(400, native, 'details', 'message', 'Enter a message using up to 3,000 characters.');
	}
	if (typeof website !== 'string') return response(400, native, 'details');
	if (website) return response(200, native);
	const token = fields['cf-turnstile-response'];
	if (typeof token !== 'string' || !token || token.length > 2048) return response(400, native, 'verification');
	if (!env.TURNSTILE_SECRET_KEY || !env.RESEND_API_KEY || !env.CONTACT_TO || !isEmail(env.CONTACT_TO)) {
		return response(503, native, 'service');
	}

	const ip = request.headers.get('CF-Connecting-IP');
	// ponytail: requests without a Cloudflare address share one bucket. Add a trusted identity if hosting changes.
	const key = ip || 'unknown';
	try {
		if (!(await env.CONTACT_MINUTE.limit({ key })).success) return response(429, native, 'rate_limit');
		const expiry = (Math.floor(Date.now() / DAY) + 1) * DAY;
		if (!await env.CONTACT_DAILY.getByName(`${expiry}:${key}`).consume(expiry)) {
			return response(429, native, 'rate_limit');
		}
	} catch {
		return response(503, native, 'service');
	}

	try {
		const verification = await fetch('https://challenges.cloudflare.com/turnstile/v0/siteverify', {
			method: 'POST',
			body: new URLSearchParams({
				secret: env.TURNSTILE_SECRET_KEY,
				response: token,
				...(ip ? { remoteip: ip } : {}),
			}),
			signal: AbortSignal.timeout(8000),
		});
		if (!verification.ok) return response(502, native, 'service');
		const result = await verification.json<{ success?: boolean; hostname?: string }>();
		if (result?.success !== true || result.hostname !== new URL(env.ALLOWED_ORIGIN).hostname) {
			return response(400, native, 'verification');
		}
	} catch {
		return response(502, native, 'service');
	}

	try {
		// Resend receives a JSON-escaped text body. Visitor data never enters HTML or mail headers other than Reply-To.
		const sent = await fetch('https://api.resend.com/emails', {
			method: 'POST',
			headers: { Authorization: `Bearer ${env.RESEND_API_KEY}`, 'Content-Type': JSON_TYPE },
			body: JSON.stringify({
				from: 'Formwright <hello@formwrightplugin.com>',
				to: [env.CONTACT_TO],
				reply_to: email.trim(),
				subject: `Formwright contact – ${topic}`,
				text: `Name\n${name.trim()}\n\nEmail\n${email.trim()}\n\nTopic\n${topic}\n\nMessage\n${message.replace(/\r\n?/g, '\n').trim()}`,
			}),
			signal: AbortSignal.timeout(8000),
		});
		if (sent.ok) return response(200, native);
	} catch {
		// Avoid retrying an email the provider may already have accepted.
	}
	return response(502, native, 'service');
}

export class ContactDailyLimit extends DurableObject {
	async consume(expiry: number): Promise<boolean> {
		return this.ctx.storage.transaction(async (transaction) => {
			const count = await transaction.get<number>('count') ?? 0;
			if (count >= DAILY_LIMIT) return false;
			if (count === 0) await transaction.setAlarm(expiry);
			await transaction.put('count', count + 1);
			return true;
		});
	}

	async alarm(): Promise<void> {
		await this.ctx.storage.deleteAll();
	}
}
