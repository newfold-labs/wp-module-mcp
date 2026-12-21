---
name: wp-module-mcp
title: Testing
description: WPUnit via Codeception, coverage, CI, Playwright via brand plugin.
updated: 2026-03-26
---

# Testing

## Unit / integration tests (WPUnit)

| Item | Location / notes |
|------|------------------|
| Suite | `tests/wpunit/` |
| Suite config | `tests/wpunit.suite.yml` |
| Global config | `codeception.dist.yml` (params from `.env.testing`) |
| Support | `tests/_support/` |

### Commands

```bash
composer run test
composer run test-coverage   # coverage + phpcov HTML under tests/_output/
```

### What exists today

Example test classes: **`ModuleLoadingWPUnitTest`**, **`McpServerWPUnitTest`**, **`McpValidationWPUnitTest`**, **`FunctionsWPUnitTest`**, **`CustomPostTypesWPUnitTest`**. Expand coverage when adding abilities or auth changes.

Ability tests register their fixtures (post types, REST routes) in `set_up` and unregister them in `tear_down` so state does not leak between tests. `CustomPostTypesWPUnitTest` is the reference for testing an ability end to end: register the `blu-mcp` category, fire `wp_abilities_api_init`, then call `blu_get_ability( 'blu/...' )->execute( $input )` and assert on the `statusCode` / `status` / `message` response shape.

## End-to-end (Playwright)

This repo does **not** define Playwright specs under `tests/playwright/`. **Build and Test Module Updates in Brand Plugins (Playwright tests)** runs the **Bluehost** plugin’s Playwright suite against a branch of this module (see [workflows.md](workflows.md)). Helpers and fixtures live primarily in the **brand plugin**.

## MCP gateway smoke test

`tests/evals/smoke.mjs` connects to a running Bluehost WordPress instance with `WP_EVAL_USER`, `WP_APP_PASSWORD`, and `MCP_EVAL_SERVER_URL`. Run `node tests/evals/smoke.mjs` after installing dependencies in `tests/evals/`. It checks the three top-level MCP tools, lists WooCommerce MCP prompts and retrieves a guided prompt, then uses the gateway to discover REST abilities, inspect the posts endpoint, and dispatch a read request. The `ai-evals.yml` workflow runs this deterministic test as a merge gate. MCP prompts are tested through the prompt interface rather than tool-selection evals. Model tool-selection evals still run and report their results, but their variable scores are advisory. The runner loads MCP `tools/list` once and reuses that gateway-tool snapshot for all model turns and cases. The menu cases create a page and navigation menu, then verify the saved menu item points to that page and is assigned to that menu. Each run saves a limited, argument-free AI trace as a workflow artifact; the PR table stays compact.

## CI

| Workflow | Role |
|----------|------|
| **Codecoverage-Main** | Reusable codecoverage across PHP 7.4–8.4; minimum coverage threshold |
| **Lint** | PHPCS on PHP file changes |
| **brand-plugin-test-playwright** | Bluehost + module branch E2E |
| **MCP AI Evals** | Required live MCP gateway smoke test; advisory model-selection report |

The AI selection report distinguishes exact ability selections (pass), successful REST dispatches explicitly listed as equivalent for that test (warning), other selections (fail), and eval errors. It also reports per-test and run-total token usage (prompt, cached prompt, completion, and total tokens) and estimated USD cost—discounting cached prompt tokens, treating Cloudflare AI Gateway cache hits (`cf-aig-cache-status: HIT`) as zero cost, and supporting optional `EVAL_INPUT_COST_PER_1M`, `EVAL_CACHED_INPUT_COST_PER_1M`, and `EVAL_OUTPUT_COST_PER_1M` overrides for unlisted models. The expected-tool pass rate includes warnings in its denominator. REST alternatives match on the endpoint path, ignoring an embedded query string or trailing slash. Image-replacement outcomes require at least one prior image (by attachment ID or source URL) to be removed and a new one added; a text-only edit does not count. Outcome checks and fixtures authenticate with the same credentials as the MCP client (`MCP_EVAL_AUTH_BASIC`, or `WP_EVAL_USER` with `WP_APP_PASSWORD`), and a fixture setup failure marks only that series as eval errors. Tool coverage compares `tools/list` with tool abilities; MCP prompts are outside that count. See [the 2026-10-21 recent-run analysis](../tests/evals/reports/2026-10-21-recent-runs.md) for per-case historical rates and the remaining fixture-dependent coverage gaps.

## Pull request expectations

- **Lint** and **codecoverage** should pass for PHP changes.
- Add or update **WPUnit** tests when behavior changes.
- Playwright failures may surface from the **Bluehost** workflow; coordinate fixes in the plugin or module as needed.

### AI eval rejection cases

Cases marked `expect_tool_error` pass only when the expected tool returns MCP `isError: true`. A `statusCode` of 400 in the response body alone produces a warning: a client relying on the MCP flag would treat that call as successful.

For cases expecting success, the runner checks structured content and each JSON text block, following nested `result` objects. A `status: "error"` or 4xx/5xx `statusCode` at any of those levels takes precedence over a success elsewhere. The runner does not search unrelated fields such as `message` for errors.

### AI eval selection-only cases

Cases marked `selection_only` exercise ability discovery and selection without executing the selected or any other non-discovery tool. These cases cover editor-client actions and abilities that depend on external image, logo, or document services; they do not verify execution or WordPress state. Stateful post cases check the seeded post or created draft through WordPress REST in addition to tracking the tool selected.

The diagnostic trace records MCP error flags, HTTP-style status codes, and safe error codes without including raw tool responses. A “No tool call” result means the model answered without calling a tool; inspect the redacted reply in the trace to determine whether it requested clarification or attempted an answer.
