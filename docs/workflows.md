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

## AI eval setup

Heavy `wp eval` and `wp eval-file` commands run through `tests/evals/bin/ci-wp-cli.sh` with a 512 MB PHP memory limit. Before checking for `/wc/v3/` routes, the workflow runs `rest_pre_dispatch` with a synthetic `GET /` request so WooCommerce 10.3+ registers its routes.

## Secrets

- **Satis / webhook:** `WEBHOOK_TOKEN` (for Satis dispatch)
- **Translations:** `TRANSLATOR_API_KEY` (for auto-translate)
- **AI evals (`ai-evals.yml`):** `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_AI_GATEWAY_TOKEN` (org secrets). No MCP URL or auth secrets — CI uses local wp-env + application password.

## Variables (repository / org)

- **AI evals:** `CLOUDFLARE_AI_GATEWAY_ID`. Optional `MCP_EVAL_NAMESPACE` (default `blu`) if set on the job env. Default eval model is `openai/gpt-6-luna` (similar cost tier to retired `gpt-5-mini`; override via workflow_dispatch `model` or `MODEL` env). For GPT-6 models with tools, the runner sets `reasoning_effort: none` by default. Set `EVAL_REASONING_EFFORT` to another value, or `omit`/`off` to leave the parameter out (for models such as `gpt-4o-mini` that reject it).

