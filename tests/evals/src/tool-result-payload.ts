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

function envelopeFromRecord(record: Record<string, unknown>): BluEnvelopeFields {
  const statusCode = coerceStatusCode(record.statusCode);
  const status = typeof record.status === 'string' ? record.status : undefined;
  if (statusCode !== undefined || status !== undefined) {
    return { statusCode, status };
  }
  // Only unwrap when the current level is not already a BLU envelope (success payloads may nest other data under result).
  const nested = record.result;
  if (nested && typeof nested === 'object' && !Array.isArray(nested)) {
    return envelopeFromRecord(nested as Record<string, unknown>);
  }
  return {};
}

/** Read BLU status fields from an MCP tool result (mirrors agent-loop model formatting). */
export function parseToolResultPayload(result: CallToolResult): BluEnvelopeFields {
  let raw: unknown;
  if (result.structuredContent != null) {
    raw =
      typeof result.structuredContent === 'string'
        ? parseJsonValue(result.structuredContent)
        : result.structuredContent;
  } else {
    const textPart = result.content?.find((part) => part.type === 'text');
    if (textPart && 'text' in textPart && typeof textPart.text === 'string') {
      raw = parseJsonValue(textPart.text);
    }
  }
  if (!raw || typeof raw !== 'object' || Array.isArray(raw)) {
    return {};
  }
  return envelopeFromRecord(raw as Record<string, unknown>);
}