# Frontend Dependency Audit — Deferred Transitive Risks

Audit snapshot: 2026-08-02 (`npm audit` in `frontend/`).

`npm audit` reports 10 vulnerabilities (6 moderate, 4 high). All remaining
high-severity findings are transitive dependencies whose only fix is a
**breaking upgrade** of a direct dependency. They are deferred deliberately:
upgrading any of them (Next.js major, `@mdxeditor/editor` 4.x, `sharp`
0.35.x) is out of scope for the current phase and requires its own
regression plan. `npm audit fix` (non-breaking) has already been applied —
it resolved `brace-expansion`.

## High severity (deferred)

| Package | Path (direct dep) | Advisory | Fix |
| --- | --- | --- | --- |
| `js-yaml` (transitive) | `@mdxeditor/editor` | YAML merge-key chains force quadratic CPU consumption (GHSA-52cp-r559-cp3m) | Breaking upgrade of `@mdxeditor/editor` to 4.1.1 |
| `postcss` (transitive, bundled) | `next` | Arbitrary file read via attacker-controlled `sourceMappingURL` (GHSA-6g55-p6wh-862q); path traversal in source-map auto-loading (GHSA-r28c-9q8g-f849) | Next.js major upgrade (bundled dependency) |
| `sharp` (transitive) | `next` | libvips inherited CVEs: CVE-2026-33327, CVE-2026-33328, CVE-2026-35590, CVE-2026-35591 (GHSA-f88m-g3jw-g9cj) | Next.js major upgrade or `sharp@0.35.3` override (breaking) |

## Moderate (deferred, no action)

- `prismjs` (via `refractor`/`react-syntax-highlighter`) — DOM clobbering
  (GHSA-x7hr-w5r2-h6wg); fix requires a breaking upgrade of
  `react-syntax-highlighter`.

## Why deferred

- None of the affected packages are reachable in a way that would let an
  attacker control CSS source maps or YAML merge keys: `postcss`/`sharp`
  are build-time/bundled dependencies of Next.js, and `js-yaml` is used
  by the markdown editor at render time with sanitized content.
- All four high findings require `--force` (semver-major) installs that
  change the Next.js/editor major versions — a separate migration track.
- Re-check with `npm audit` after each dependency bump; revisit in the
  next dependency maintenance window.
