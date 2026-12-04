import assert from 'node:assert/strict';
import test from 'node:test';
import type { CallToolResult } from '@modelcontextprotocol/sdk/types.js';
import { parseToolResultPayload } from './tool-result-payload.js';
import { classifyToolFailure } from './mcp-tool-failure.js';

test('parseToolResultPayload reads top-level and nested gateway envelopes', () => {
  const topLevel: CallToolResult = {
    structuredContent: { statusCode: 400, status: 'error' },
    content: [],
  };
  const wrapped: CallToolResult = {
    content: [{ type: 'text', text: JSON.stringify({ result: { statusCode: '403', status: 'error' } }) }],
  };
  assert.deepEqual(parseToolResultPayload(topLevel), { statusCode: 400, status: 'error' });
  assert.deepEqual(parseToolResultPayload(wrapped), { statusCode: 403, status: 'error' });
});

test('classifyToolFailure treats nested legacy envelopes as ability failures', () => {
  const wrapped: CallToolResult = {
    content: [{ type: 'text', text: JSON.stringify({ result: { statusCode: 400, status: 'error' } }) }],
  };
  assert.deepEqual(classifyToolFailure(wrapped), { abilityFailed: true, mcpReportsError: false });
});