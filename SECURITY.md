# Security Policy

SecureCRM Lab is a **deliberately vulnerable** training application. Please read this policy before reporting anything, because most "vulnerabilities" you find in vulnerable mode are intentional.

## Intentional training vulnerabilities: please do not report these

When `LAB_MODE=vulnerable`, the application exposes controlled weaknesses (SQL injection, XSS, IDOR, CSRF, insecure uploads, weak authentication and so on) **on purpose**. They are catalogued in the [Vulnerability Register](docs/VULNERABILITY_REGISTER.md).

- These are **not** security bugs and should **not** be reported as advisories.
- Bugs *in* a lab case (it doesn't work as documented, or it breaks the app) are welcome as regular [GitHub issues](https://github.com/azadhussain16/securecrm-lab/issues). Please avoid publishing full exploit walkthroughs in issues, to keep the lab useful for learners.

## Real security issues: please report these privately

Report a real issue if it affects the **project's own safety controls, the secure baseline, or the repository and infrastructure**. Examples:

- **Safe-mode bypass:** any lab route, lab behaviour or insecure configuration that is reachable or active when `LAB_MODE=safe` (the default).
- **Escaping isolation:** vulnerable mode ignoring the private-network restriction, starting with `APP_ENV=production`, or Docker publishing ports on non-loopback interfaces by default.
- **Weaknesses beyond the documented scope:** remote code execution, arbitrary file write or read, command execution, unrestricted outbound SSRF, or uploaded files becoming executable.
- **Unregistered weaknesses:** a vulnerability in the **secure baseline** (normal CRM controllers, API v1, policies, tenant isolation) that is not listed in the register.
- **Committed secrets:** real credentials, keys or personal data in the repository or its history.
- **Supply-chain problems:** a dependency with a known critical issue, other than the documented controlled case `jquery-legacy` (SCL-DEP-01).

### How to report

Use **GitHub private vulnerability reporting**:
<https://github.com/azadhussain16/securecrm-lab/security/advisories/new>

Please include:

- the affected version or commit, and your configuration (`LAB_MODE`, Docker or manual install)
- steps to reproduce against a **local** instance
- the impact and any suggested fix

Please do **not** open a public issue for these reports, and do not test against any instance you do not own.

### What to expect

| Stage | Target |
|---|---|
| Acknowledgement | within 7 days |
| Initial assessment | within 14 days |
| Fix or mitigation for confirmed issues | as soon as practical, typically within 30 days |

Reporters are credited in the [CHANGELOG](CHANGELOG.md) unless they prefer to remain anonymous.

## Supported versions

| Version | Supported |
|---|---|
| 0.1.x (latest `main`) | ✅ |
| older | ❌ |

## Safe use reminders

- Run the lab only on `localhost` or in a private, isolated network.
- Never load real data or real credentials into it.
- Never deploy it with `LAB_MODE=vulnerable` to any shared or internet-facing system.
