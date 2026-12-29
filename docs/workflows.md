---
name: wp-module-mcp
title: GitHub workflows
description: CI, translations, Playwright, release prep, and Satis.
updated: 2026-05-22
---

# GitHub workflows

Files live under **`.github/workflows/`**.

| Workflow file | Purpose |
|---------------|---------|
| **lint.yml** | PHPCS on push/PR when PHP files change |
| **codecoverage-main.yml** | Reusable **codecoverage** (PHP 7.4–8.4, minimum coverage) |
| **brand-plugin-test-playwright.yml** | Runs **module-plugin-test-playwright** with **wp-plugin-bluehost** + this repo’s branch |
| **newfold-prep-release.yml** | **workflow_dispatch** patch/minor/major → reusable **module prep release** (bumps **`package.json`**; see [release.md](release.md)) |
| **auto-translate.yml** | **reusable-translations** with **`text_domain: wp-module-mcp`** |
| **satis-webhook.yml** | On **release created**, dispatches to **newfold-labs/satis** to refresh Composer packages |
| **dependabot-auto-merge.yml** | On completion of `Lint`, `Codecoverage-Main`, or `Build and Test … (Playwright tests)`, calls reusable **dependabot-auto-merge** — verifies every check run on the head SHA is green, then approves and merges Dependabot PRs. Gates on its own check-run aggregation, so it works without branch-protection required status checks |
| **ai-evals.yml** | PR / manual **MCP checks**: spins up **wp-env** with a 256 MB WordPress memory limit and **wp-plugin-bluehost** (PR branch mapped into vendor), installs/activates **WooCommerce**, and creates a WP **application password** via WP-CLI. The required deterministic smoke test checks the three gateway tools, prompt listing and retrieval, REST ability discovery, schemas, endpoint metadata, and GET dispatch. Multi-turn tool-selection evals run via **Cloudflare AI Gateway** + **MCP SDK** and update a sticky advisory PR comment (plus the GitHub Actions job summary) with a compact report—including per-test and total token usage and estimated USD cost—and an argument-free trace artifact. Model-selection mismatches are reported as counts and warnings without failing the eval step; runner or reporting failures still fail the step. Cases with the same **`series_id`** run in order with **shared chat history**. Menu cases verify WordPress state after the model acts. Coverage vs **`tests/evals/test-cases.json`** is also non-blocking. |

## Secrets

- **Satis / webhook:** `WEBHOOK_TOKEN` (for Satis dispatch)
- **Translations:** `TRANSLATOR_API_KEY` (for auto-translate)
- **AI evals (`ai-evals.yml`):** `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_AI_GATEWAY_TOKEN` (org secrets). No MCP URL or auth secrets — CI uses local wp-env + application password.

## Variables (repository / org)

- **AI evals:** `CLOUDFLARE_AI_GATEWAY_ID`. Optional `MCP_EVAL_NAMESPACE` (default `blu`) if set on the job env.

## AI eval model and tool calling

The workflow fails after reporting results if **zero cases pass and at least one case errors**, as can happen with a retired model. Tool-selection mismatches alone remain advisory, even if no cases pass. The check uses the pass count, not the rounded pass rate.

If a PR selects only one eval case, an HTTP 429 (rate limit) or reaching the 20-turn limit can fail the check. Re-run the workflow once and inspect the eval trace if the error persists.

CI and the local runner default to `openai/gpt-6-luna`. The runner uses Chat Completions, so choose a model that supports function calling on that endpoint when setting the `model` workflow input or local `MODEL` variable. [GPT-6.1 Terra](https://developers.openai.com/api/docs/models/gpt-6.1-terra) requires the Responses API for tools. Its pricing entry is for cost estimates only.

- **Tool selection:** The runner sends `tool_choice: auto` with function tools. When no tools are available, it omits `tools`, `tool_choice`, and `reasoning_effort`.
- **Reasoning effort:** Only [GPT-6 Luna](https://developers.openai.com/api/docs/models/gpt-6-luna) and [GPT-6 Sol](https://developers.openai.com/api/docs/models/gpt-6-sol) automatically receive `reasoning_effort: none`. Both require this value for Chat Completions function calls. Leave `EVAL_REASONING_EFFORT` unset for these models.
- **Local override for other models:** Set `EVAL_REASONING_EFFORT` to a supported value. `omit` and `off` both omit the parameter, leaving the model's default in effect; they do **not** disable reasoning. Luna defaults to `medium` when the parameter is omitted, which is incompatible with function calls here. The workflow does not expose this override.

These evals measure tool selection under the runner's settings. They do not establish how production BLU chat behaves with a different model, API, or reasoning effort. Testing Luna with reasoning and tools would require the Responses API.

