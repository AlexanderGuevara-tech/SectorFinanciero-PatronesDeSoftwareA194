# API token issuance screen

## Goal
Add a session-authenticated screen for users with `manage-accounts` to issue a Sanctum Bearer token through the existing `POST /api/tokens` endpoint. Show the plaintext token only once; keep transfer API calls Bearer-only and preserve all existing web/API protections.

## Tasks
1. Add the protected screen and one-time token issuance UX using existing auth/CSRF protections.
2. Add a permission-gated navigation link and feature tests for access, issuance, and one-time display.
3. Run focused tests, formatting, and review the changed scope.

## Progress
- [x] Added an authenticated, `manage-accounts`-protected token screen using the existing CSRF-protected `POST /api/tokens` endpoint.
- [x] Added an accessible one-time token display with copy-now guidance and permission-gated dashboard navigation.
- [x] Added focused feature coverage for screen access, token issuance, and navigation visibility.
- [x] Verified focused tests and Pint; no commit created as requested.
- Engram mirror unavailable in this session; this file is the durable task record available in the workspace.
