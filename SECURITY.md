# Security policy

## Supported versions
| Version | Supported |
|---|---|
| 2.x (CodeIgniter 4, `master`) | Yes |
| 1.x (CodeIgniter 3) | No. Please upgrade. |

## Reporting a vulnerability
Please **don't** open a public issue for a security problem.

- Preferred: use GitHub's private report form, **Security → Report a vulnerability** on this repository.
- Or email webmaster@pinoyitsolution.com with "InventorySystem security" in the subject.

Include the steps to reproduce, the affected page or file, and the impact you expect. You'll get a reply within a week. Please give a reasonable time to fix the problem before you share details publicly. Reporters are credited in the release notes unless they ask not to be.

## Before you run this on a server
This is a sample and learning project and comes with no warranty (see [LICENSE](LICENSE)). If you deploy it anyway:
- Change the default `admin@admin.com` / `password` login at once, and remove the demo users (`staff`, `viewer`) if you loaded demo data.
- Set `CI_ENVIRONMENT = production`, use HTTPS, and use a database user other than `root`, with a password.
- Serve only the `public/` folder.
- For the .NET API: use its own random `Jwt__Key`, HTTPS in front of it, and don't run it in the `Development` environment, which publishes the OpenAPI document and detailed errors.
