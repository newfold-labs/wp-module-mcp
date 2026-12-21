import assert from 'node:assert/strict';
import test from 'node:test';
import type { CallToolResult } from '@modelcontextprotocol/sdk/types.js';
import { parseToolResultPayload } from './tool-result-payload.js';
import { classifyToolFailure, shouldFlagExecutionFailed } from './mcp-tool-failure.js';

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

for (const failure of [{ statusCode: 400 }, { status: 'error' }]) {
  const field = Object.keys(failure)[0];

  test(`an outer success cannot hide a nested ${field} failure`, () => {
    const result: CallToolResult = {
      structuredContent: { statusCode: 200, status: 'success', result: failure },
      content: [],
    };
    assert.equal(shouldFlagExecutionFailed(result, false), true);
    assert.equal(shouldFlagExecutionFailed(result, true), true, 'a payload error is not MCP isError');
  });

  test(`a nested success cannot hide an outer ${field} failure`, () => {
    const result: CallToolResult = {
      structuredContent: { ...failure, result: { statusCode: 200, status: 'success' } },
      content: [],
    };
    assert.equal(shouldFlagExecutionFailed(result, false), true);
  });

  test(`a later JSON text block can report a ${field} failure`, () => {
    const result: CallToolResult = {
      content: [
        { type: 'text', text: 'Tool result:' },
        { type: 'text', text: JSON.stringify(failure) },
      ],
    };
    assert.deepEqual(classifyToolFailure(result), { abilityFailed: true, mcpReportsError: false });
  });
}

test('a later error takes precedence over earlier successful payloads', () => {
  const result: CallToolResult = {
    structuredContent: { statusCode: 200 },
    content: [
      { type: 'text', text: '{"status":"success"}' },
      { type: 'text', text: '{"result":{"result":{"statusCode":"503"}}}' },
    ],
  };
  assert.equal(shouldFlagExecutionFailed(result, false), true);
});

test('plain text and error-like application data outside the result chain do not fail an eval', () => {
  const result: CallToolResult = {
    structuredContent: { statusCode: 200, result: { status: 'success', message: { statusCode: 404 } } },
    content: [{ type: 'text', text: 'No error' }, { type: 'text', text: '[{"status":"error"}]' }],
  };
  assert.equal(shouldFlagExecutionFailed(result, false), false);
});