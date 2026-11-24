# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

The canonical agent instructions for this repo live in `AGENTS.md` (shared with other coding agents) and are imported below so there is a single source of truth. Edit `AGENTS.md`, not this file, when the guidance changes.

@AGENTS.md

## Claude Code specifics
- Read `PROJECT_NOTES.md` before starting work (it is ~2500 lines; search it with Grep for the module you are touching instead of reading it whole, but always read the last few numbered items for the latest session state). Append a new numbered item after every client change.
- The commands in `AGENTS.md` are written for PowerShell. In the Bash tool (Git Bash) use forward-slash paths, e.g. `/c/xampp/php/php.exe -l modules/sales/invoices.php` and `/c/xampp/mysql/bin/mysql.exe -u root mehboob_live -e "..."`; use `-o /dev/null` instead of `-o NUL` with curl.
- Put cookie jars and throwaway files in the session scratchpad directory rather than the project tree, and delete any temporary pages created for headless-browser checks.
- Never commit or push unless the client explicitly asks (the working tree usually has uncommitted client work in progress).
