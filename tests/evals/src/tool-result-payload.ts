import type { CallToolResult } from '@modelcontextprotocol/sdk/types.js';

export interface BluEnvelopeFields {
  statusCode?: number;
  status?: string;
}

function parseJsonValue(value: string): unknown {
  try {
    return JSON.parse(value) as unknown;
  } catch {
    return undefined;
  }
}

function coerceStatusCode(value: unknown): number | undefined {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return value;
  }
  if (typeof value === 'string' && value.trim() !== '' && Number.isFinite(Number(value))) {
    return Number(value);
  }
  return undefined;
}

export function isFailureEnvelope({ status, statusCode }: BluEnvelopeFields): boolean {
  return status === 'error' || (statusCode !== undefined && statusCode >= 400 && statusCode <= 599);
}

function* toolPayloads(result: CallToolResult): Generator<unknown> {
  const structured = result.structuredContent;
  if (structured != null) {
    yield typeof structured === 'string' ? parseJsonValue(structured) : structured;
  }
  for (const part of result.content ?? []) {
    if (part.type === 'text') yield parseJsonValue(part.text);
  }
}

/** Prefer the first failure across all gateway envelopes, otherwise keep the first reported status. */
export function parseToolResultPayload(result: CallToolResult): BluEnvelopeFields {
  let first: BluEnvelopeFields | undefined;
  for (let payload of toolPayloads(result)) {
    // Only follow gateway `result` links, not arbitrary application data such as `message`.
    while (payload && typeof payload === 'object' && !Array.isArray(payload)) {
      const record = payload as Record<string, unknown>;
      const statusCode = coerceStatusCode(record.statusCode);
      const status = typeof record.status === 'string' ? record.status : undefined;
      if (statusCode !== undefined || status !== undefined) {
        const envelope = { statusCode, status };
        if (isFailureEnvelope(envelope)) return envelope;
        first ??= envelope;
      }
      payload = record.result;
    }
  }
  return first ?? {};
}