# Demo Accounts

All accounts are created automatically by the seeders. **Every account uses the password `Demo@12345`** (configurable with `DEMO_PASSWORD`). All names, companies and email addresses are fictional; the `.test` top-level domain is reserved and never routes to real mailboxes.

The login page shows the key accounts (click one to fill in the form), and `/demo-accounts` lists all role accounts for Acme, Globex and Initech. Set `SHOW_DEMO_ACCOUNTS=false` to hide them.

## System

| Email | Role | Name |
|---|---|---|
| `superadmin@securecrm.test` | Super Administrator | Jordan Ellis |

## Acme Corporation: Technology, Enterprise plan

| Email | Role | Name | Job title |
|---|---|---|---|
| `admin@acme.test` | Organization Administrator | Olivia Bennett | Head of Operations |
| `manager@acme.test` | Manager | Liam Carter | Sales Manager |
| `sales@acme.test` | Sales Executive | Chloe Nguyen | Senior Account Executive |
| `sales2@acme.test` | Sales Executive | Noah Patel | Account Executive |
| `support@acme.test` | Support Executive | Ethan Walsh | Customer Support Specialist |
| `auditor@acme.test` | Read-Only Auditor | Grace Mitchell | Compliance Auditor |
| `tester@acme.test` | Penetration Tester | Taylor Reid | Security Consultant |

## Globex Industries: Manufacturing, Professional plan

| Email | Role | Name |
|---|---|---|
| `admin@globex.test` | Organization Administrator | Ava Thompson |
| `manager@globex.test` | Manager | Jack Robinson |
| `sales@globex.test` | Sales Executive | Mia Kelly |
| `support@globex.test` | Support Executive | Lucas Harris |
| `auditor@globex.test` | Read-Only Auditor | Isla Morgan |
| `tester@globex.test` | Penetration Tester | Riley Brooks |

## Initech Solutions: Professional Services, Professional plan

| Email | Role | Name |
|---|---|---|
| `admin@initech.test` | Organization Administrator | Hannah Cooper |
| `manager@initech.test` | Manager | Oscar Lee |
| `sales@initech.test` | Sales Executive | Zoe Clarke |
| `support@initech.test` | Support Executive | Henry Watson |
| `auditor@initech.test` | Read-Only Auditor | Ruby Evans |
| `tester@initech.test` | Penetration Tester | Morgan Price |

## Northwind Traders: Wholesale & Distribution, Starter plan (trial)

| Email | Role | Name |
|---|---|---|
| `admin@northwind.test` | Organization Administrator | Charlotte Hughes |
| `manager@northwind.test` | Manager | William Scott |
| `sales@northwind.test` | Sales Executive | Amelia King |
| `support@northwind.test` | Support Executive | James Wright |

## Contoso Health: Healthcare, Professional plan

| Email | Role | Name |
|---|---|---|
| `admin@contoso.test` | Organization Administrator | Emily Davies |
| `sales@contoso.test` | Sales Executive | Thomas Green |
| `support@contoso.test` | Support Executive | Lily Adams |
| `auditor@contoso.test` | Read-Only Auditor | Samuel Baker |

## Useful relationships for testing

| Fact | Why it matters |
|---|---|
| Each organization's manager leads teams that contain its sales, tester and support users | Manager visibility covers team members' records |
| `sales@acme.test` and `tester@acme.test` own several clients, leads and opportunities; `sales2@acme.test` owns others | Horizontal access control between peers in the same tenant |
| `sales@globex.test` owns Globex clients, leads, opportunities and a private document | Tenant isolation between Acme and Globex |
| Six opportunities have a 20% discount and are awaiting approval | Approval workflow testing |
| Client codes restart at `CL-00001` in every organization; database IDs are sequential across tenants | Object reference testing |

## API tokens

Request a token for API v1 with any account:

```bash
curl -s -X POST http://127.0.0.1:8080/api/v1/auth/login \
  -H 'Accept: application/json' \
  -d email=sales@acme.test -d password='Demo@12345' -d device_name=cli
```

Then send `Authorization: Bearer <token>`, or use **Authorize** in Swagger UI at `/api/documentation`. Use port 8000 for a manual install.
