# Security Policy

## Supported Versions

Only the latest stable release of Kanboard receives security fixes.

## Reporting a Vulnerability

Report vulnerabilities privately through [GitHub private vulnerability reporting](https://github.com/kanboard/kanboard/security/advisories/new) ([documentation](https://docs.github.com/en/code-security/how-tos/report-and-fix-vulnerabilities/report-privately)).

Do not open a public issue, pull request, or discussion for a security vulnerability.

Kanboard is in **maintenance mode** and maintained by volunteers. Reports are reviewed on a best-effort basis. There is no guaranteed response time and no bug bounty.

## What a Report Must Include

Reports missing any of the following will be closed without further discussion:

- The Kanboard version tested. It must be the latest stable release or the `main` branch.
- Steps to reproduce the issue on a default installation.
- A working proof of concept: HTTP requests, a script, or exact payloads. A description of what *might* happen is not enough.
- The role the attacker needs: anonymous, application user, project member, project manager, etc.
- The real impact: what the attacker can do that their role does not already allow.

Send one vulnerability per report.

## AI-Assisted Reports

You may use AI tools to find or describe an issue. However, you must reproduce it yourself on a real Kanboard installation before reporting it, and you must say that AI was used.

Reports that are unverified, generated without testing, or that describe code paths without a working exploit will be closed without a reply. Accounts that repeatedly send such reports may be blocked.

## Out of Scope

The following are not considered vulnerabilities:

- Issues that require application administrator privileges. Administrators are fully trusted.
- Actions a user is already allowed to perform with their role.
- Project members and viewers seeing the public links of a project that has public access enabled. These links are shown to every project role.
- Third-party plugins. Report those to the plugin author.
- Issues that only occur with a non-default or insecure configuration, such as `DEBUG` enabled, `PLUGIN_INSTALLER` enabled, TLS certificate verification disabled, reverse-proxy authentication enabled without a reverse proxy, or a misconfigured web server.
- Self-XSS, or attacks that require victims to paste code into their own browser.
- Missing security headers, cookie flags, or other best practices without a demonstrated exploit.
- Denial of service, resource exhaustion, brute force, or lack of rate limiting.
- Username or email enumeration.
- CSV or spreadsheet formula injection.
- Outdated dependencies without a working exploit through Kanboard.
- Output from automated scanners or static analysis tools without manual verification.
- Attacks that require physical access, a compromised server, or a compromised browser.
- Social engineering and phishing.

## Disclosure

Confirmed vulnerabilities are fixed in a new release and published as a GitHub Security Advisory. Reporters are credited unless they ask not to be. Do not disclose the issue publicly before the fix is released.
