# Guard the optional Hyvä configurable initializer

- Date: 2026-12-22
- Status: Accepted

## Context

The shared Hyvä product layout renders `hyva/configurable-additions.phtml` even on pages where Hyvä does not provide `initConfigurableOptions`. Reading the absent initializer throws a JavaScript error.

## Decision

Check that the initializer is callable before wrapping it. Guarding the actual dependency, as the gallery wrapper does, also covers theme overrides without changing layout handles or block ordering.

## Consequences

- Pages without a callable initializer no longer throw from this wrapper.
- The existing event, arguments, return value, and CSP rendering are unchanged when Hyvä provides the initializer.
- No migration is required. Themes overriding this template should apply the same guard.
