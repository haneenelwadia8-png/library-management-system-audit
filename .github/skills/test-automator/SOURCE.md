# Source

Original skill downloaded from:

- Repository: https://github.com/sickn33/agentic-awesome-skills
- Branch: `main`
- Repository commit: `f3c5585d1ee3746ea71547d6f0e5cc8ab15a8c57`
- Source directory: `skills/test-automator`
- Original file: `SKILL.md`
- Source URL: https://raw.githubusercontent.com/sickn33/agentic-awesome-skills/main/skills/test-automator/SKILL.md
- GitHub blob SHA: `20815d367dec57169050a8bfaeeb457907f6ad1b`

Installation date: 2026-12-06

## Safety review

The source directory contained only `SKILL.md`. No accompanying scripts or executable files were present. The file is instructional Markdown only; it was copied unchanged.

The skill is marked `risk: critical`. Its broad directions to write/verify tests, implement automation, integrate CI/CD, and conduct load, fault-injection, and cloud-based testing could cause code changes, test execution, costs, or production/environment side effects if followed without scope and permission checks. These are operationally unsafe without separate authorization and safeguards.

The skill also gives explicit safeguards: self-healing must not silently change assertions, accept visual baselines, or mark failures successful; use synthetic/approved data; and separately authorize cloud uploads, paid runs, load/fault tests, and production writes. It does not instruct uploading project data. No skill instructions were executed during installation.
