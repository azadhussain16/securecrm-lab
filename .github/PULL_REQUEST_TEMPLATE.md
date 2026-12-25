## Summary

<!-- What does this PR change and why? Link related issues (e.g. Closes #12). -->

## Type of change

- [ ] `feat`: new CRM feature
- [ ] `fix`: bug fix
- [ ] `lab`: new or changed Security Lab case
- [ ] `security`: hardening of the secure baseline or safety controls
- [ ] `docs`: documentation only
- [ ] `chore` / `ci` / `test`

## How was this tested?

<!-- Commands run, roles used, screenshots of lab data only. -->

- [ ] `php artisan test`
- [ ] `./vendor/bin/pint --test`
- [ ] `npm run build`
- [ ] `php artisan migrate:fresh --seed`
- [ ] Manual check in **safe** mode
- [ ] Manual check in **vulnerable** mode (if lab-related)

## Checklist

- [ ] Insecure code lives only in `app/Lab/**` / `resources/views/lab/**` (if any)
- [ ] Lab routes return 404 with `LAB_MODE=safe`
- [ ] Registry entry added/updated and `docs/VULNERABILITY_REGISTER.md` regenerated (`php artisan lab:registry --output=docs/VULNERABILITY_REGISTER.md`)
- [ ] `docs/REMEDIATION_GUIDE.md` / `docs/OWASP_MAPPING.md` updated (lab cases)
- [ ] No route-level spoilers added to `README.md` or `docs/SECURITY_TESTING_GUIDE.md`
- [ ] Only synthetic data; no real credentials, secrets or personal data
- [ ] Blade output escaped with `{{ }}` outside lab views
- [ ] CHANGELOG updated
