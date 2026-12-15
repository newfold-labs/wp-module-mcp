---
name: wp-module-mcp
title: Changelog
description: Notable version-to-version changes for wp-module-mcp.
updated: 2026-03-26
---

# Changelog

Notable changes are listed here; older history may be on **GitHub Releases**.

## [Unreleased]

- Changed: module ability and REST failures return `WP_Error` to PHP callers and MCP tool errors (`isError: true`) to clients. PHP callers must handle errors before reading result arrays. Successful responses are unchanged. MCP error messages for 5xx and unclassified errors are redacted. Legacy error envelopes invoked through `blu/call-ability` (`statusCode` / `status: error` arrays) are coerced to `WP_Error` so MCP reports `isError: true`; direct MCP tools that bypass the gateway may still return custom arrays without MCP tool errors.
- Added: `blu/update-user` and `blu/update-current-user` declare `name` (display name) and `description` (biography), which they already passed on to `/wp/v2/users`. `blu/get-user` and `blu/users-search` take an optional `context` (`view` or `edit`, default `edit`); `view` answers without e-mail addresses, roles or capabilities.

- Fixed: direct media-file reads now check permission on the attachment. Uploads reject files whose content does not match an allowed extension, before attachment registration.

- Changed: post, page, custom post type, and WooCommerce product searches default to `status=publish`; tool descriptions explain explicit `status=any` and `status=trash` lookups, and each result reports its actual status. Post and page searches return compact results with a plain title and request only the REST fields they need. Custom post type results are filtered for read permission before pagination, so totals count accessible items.
- Fixed: custom post type abilities now check the requested type's capabilities and the target item's permissions before direct reads, writes, or deletes. Creation and publishing check their specific capabilities, and explicit WordPress denials remain effective for administrators. (PRESS0-5133)

- Documentation: added **AGENTS.md**, **CLAUDE.md** (symlink), and **docs/** per Newfold module documentation standards (replaces superseded `add/docs` branch work).

---

When tagging, add a section such as `## [x.y.z] - YYYY-MM-DD` and summarize API, dependency, or tool changes.
