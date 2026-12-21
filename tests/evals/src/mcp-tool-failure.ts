import type { CallToolResult } from '@modelcontextprotocol/sdk/types.js';
import { isFailureEnvelope, parseToolResultPayload } from './tool-result-payload.js';

export interface ToolFailureClassification {
  /** The ability logically failed (MCP isError or legacy status envelope). */
  abilityFailed: boolean;
  /** MCP tools/call set isError: true per spec. */
  mcpReportsError: boolean;
}

/** Classify MCP tool failure signaling for eval scoring. */
export function classifyToolFailure(result: CallToolResult): ToolFailureClassification {
  const mcpReportsError = result.isError === true;
  const abilityFailed = mcpReportsError || isFailureEnvelope(parseToolResultPayload(result));
  return { abilityFailed, mcpReportsError };
}

/**
 * Whether the eval should flag executionFailed for the expected tool call.
 * Negative cases must reject the input and report the failure with MCP isError: true.
 */
export function shouldFlagExecutionFailed(
  result: CallToolResult,
  expectToolError: boolean | undefined
): boolean {
  if (expectToolError) return result.isError !== true;
  return classifyToolFailure(result).abilityFailed;
}