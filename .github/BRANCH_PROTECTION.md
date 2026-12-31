# Main Branch Protection

This document describes the recommended GitHub settings for `main`.

## Required status checks

First, push the CI workflow and wait for at least one successful run.

Then open:

Repository → Settings → Rules → Rulesets

Create a branch ruleset with:

- Name: Protect main
- Enforcement status: Active
- Target branches: `main`

Enable:

- Require status checks to pass before merging.
- Block force pushes.
- Restrict branch deletion.

Add these required status checks:

- `PHP 8.1 checks`
- `PHP 8.5 checks`

GitHub may show the checks only after the workflow has run once.

## Preserve the current direct-push workflow

QMenuFy currently uses direct pushes to `main`.

Do not enable "Require a pull request before merging" unless the development
workflow is intentionally changed to feature branches and pull requests.

Required status checks protect pull-request merges. They do not by themselves
prevent direct pushes to the branch.

For stricter enforcement, switch to pull requests and enable the pull-request
requirement after confirming the new workflow.

## Verification

After configuring the ruleset:

1. Open the Actions tab.
2. Confirm both PHP jobs complete successfully.
3. Confirm the ruleset targets only `main`.
4. Confirm force pushes and branch deletion are blocked.
