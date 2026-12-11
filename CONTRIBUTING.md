# Contributing to ClientHarbor

ClientHarbor is under development. Contributions should support its purpose: a clear client experience through custom WordPress dashboards and administrative pages.

## Report a defect

Check existing issues first. A useful report includes the observed behavior, expected behavior, concise reproduction steps and relevant WordPress, PHP, browser and plugin version information. Screenshots or sanitized logs can help when they show the problem clearly.

Remove credentials, personal data, purchase details and private site information before posting. Report suspected vulnerabilities through [SECURITY.md](SECURITY.md).

## Propose a change

Explain the customer problem and the smallest useful outcome before starting a substantial change. Keep pull requests focused. Describe what changed, why it matters and how it was verified. Disclose material limitations instead of claiming untested compatibility.

For code contributions, follow WordPress coding conventions, use the clientharbor_ PHP prefix and the clientharbor text domain, and keep English source strings translatable. Validate inputs, enforce capabilities, protect state-changing requests and escape output for its context. Preserve existing data and keep administrative behavior scoped to the relevant pages.

Development targets PHP 8.3 and a standard single-site, left-to-right WordPress interface. Verify the behavior affected by your change in an isolated development site and include the result in the pull request.

## Rights and attribution

Submit only work you own or have permission to contribute. Identify third-party material, its source, license and required notices. Do not include credentials, customer data, purchased plugin packages or assets without the necessary redistribution rights.

By submitting a contribution, you confirm that you have the right to offer it under the applicable terms described in [LICENSE](LICENSE). Clearly identify any separately licensed component; an exception needs agreement before inclusion. Preserve existing copyright and license notices.

## Review and communication

Follow [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md). The maintainer reviews contributions for fit, behavior, security, maintainability and licensing. Submission does not guarantee acceptance or a response deadline.

For customer support or account-specific questions, contact [webdesigntrade on CodeCanyon](https://codecanyon.net/user/webdesigntrade).
