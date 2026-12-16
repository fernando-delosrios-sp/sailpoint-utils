# Changelog

All notable changes to **sailpoint-utils** — reusable SailPoint ISC/IIQ utilities, integration patterns, and supporting tools.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Dates use ISO 8601.

## 2026-12-16 · v1.19.0

### Fixed

- **Repository-wide script restoration (rollback of `ee53ada` deletions)**: Restored all 88 `.ps1` and `.sh` files accidentally deleted in commit `ee53ada`, including all 63 `ISC/SailPoint Connect/` launcher scripts, legacy implementation scripts, and test suite files, `ISC/Email Templates/Import-EmailTemplates.ps1`, `ISC/PowerShell Rule Template/` scripts, `ISC/Access Request Recommendations/Get-AccessRequestRecommendations.ps1`, Active Directory connector rules, Demo Data scripts, Entro Connect onboarding scripts, and Sentinel-Defender `deploy.sh`.
- **SailPoint Connect — StrictMode & `-WhatIf` resilience**: Wrapped `Get-SailPointConnectVersionInstallRoots` in `@(...)` inside `Remove-SailPointConnectSessionModules` (`modules/ISC.OperatorToolchain.psm1`) to prevent single-root `.Count` failures during session reload, and deferred `New-AzDiagnosticSettingLogSettingsObject` / `New-AzDiagnosticSettingMetricSettingsObject` inside `Set-EntroKeyVaultActivityLogs` (`modules/ISC.EntraSourceSetup.psm1`) until after `ShouldProcess` so `-WhatIf` succeeds without `Az.Monitor` loaded.

## 2026-11-20 · v1.18.0

### Fixed

- **SailPoint Connect — Deduplicate Entra application name in Azure setup wizard**: Unified the input name in `modules/Definitions/Azure.Entro.psm1` from `DisplayName` to `ApplicationName` (`Prompt = 'Application display name'`, `Purpose = 'App registration name'`). In combined Microsoft Entra ID connector + Entro Microsoft ecosystem wizard sessions, `Merge-IntegrationWizardDefinitions` now merges them into a single input prompt with discovery support, eliminating the redundant second prompt (`App display name [EntroSecurityApp]:`) after the application name had already been selected or specified. Backward compatibility is retained for callers or configurations passing either `ApplicationName` or `DisplayName`.

## 2026-11-18 · v1.16.0

### Fixed

- **SailPoint Connect — Entro skill root & onboarding script resolution in installed modules**: Enhanced `Get-EntroConnectSkillRoot` in `modules/IW.EntroCatalog.psm1` to discover the Entro skill root across multiple candidate paths (explicit `$env:ENTRO_CONNECT_SKILL_ROOT`, in-module bundled paths, repository ancestor walks from module and caller working directories, and well-known development directory fallbacks). Added path fallbacks to `Get-EntroAzureOnboardingScriptPath` and `Get-EntroAwsTemplatePath`, and ensured `-Global` is passed when importing `IW.EntroCatalog.psm1` so running `Invoke-SailPointConnect` or `sailpoint-connect` from an installed module path (`~/.local/share/powershell/Modules/SailPoint.Connect/...`) resolves `Entro-Azure-Onboarding.ps1` and AWS templates without missing-script exceptions.

## 2026-11-16 · v1.15.0

### Fixed

- **SailPoint Connect — Global `ISC.OperatorConsole` scope when launching IQService Control & M365 Access Profiles**: Added `-Global` to the `ISC.OperatorConsole.psm1` import in `IQService Control.ps1` and `Microsoft 365 Access Profiles.ps1` (and to shared core module imports in `modules/IW.CatalogMenu.psm1`) so invoking them from inside `SailPoint.Connect.psm1` no longer evicts `ISC.OperatorConsole` from global scope and breaks `Confirm-SailPointConnectUpdate` with `The term 'Test-OperatorNonInteractive' is not recognized`.

## 2026-11-16 · v1.14.0

### Fixed

- **SailPoint Connect — `Get-IntegrationProjectRoot` recovery and reload resilience**: Added `Initialize-SailPointConnectDependencies` in `SailPoint.Connect.psm1` and invoked it in `Invoke-SailPointConnect` (including after `Confirm-SailPointConnectUpdate`), `Get-SailPointConnectProject`, `Set-SailPointConnectProject`, `Get-SailPointConnectUpdate`, and `Update-SailPointConnect` so `IW.Project` and sibling submodules are automatically re-imported if unloaded (e.g. after a failed session reload). Added a fallback re-import of the active manifest in `Update-SailPointConnect` when `Import-SailPointConnectModuleFresh` fails, and guarded `.Reloaded` property checks under `Set-StrictMode -Version Latest`.

## 2026-11-16 · v1.13.0

### Fixed

- **SailPoint Connect — IQService Control and wrapper script `@args` forwarding**: Fixed parameter forwarding in all six kebab-case wrapper scripts (`IQService-Control.ps1`, `Microsoft-365-Access-Profiles.ps1`, `Entro-Outpost.ps1`, `Google-Cloud.ps1`, `On-Prem-Active-Directory.ps1`, `Remote-File-System.ps1`) so hashtable splatting (`@pass`) and `-Switch:$true` no longer leak `True` into the first positional parameter (which caused `IQService Control` from the interactive menu to fail with `Cannot validate argument on parameter 'Action'. The argument "True"...`). Updated `SailPoint.Connect.psm1` so `IQService` and `M365AccessProfiles` resolve their primary spaced scripts first, matching the other platforms.

## 2026-11-13 · v1.12.0

### Changed

- **SailPoint Connect — PowerShell 7+ install steps**: The folder README and [Prerequisites & Toolchain](ISC/SailPoint%20Connect/docs/guides/prerequisites-and-toolchain.md) now include install instructions for macOS (Homebrew and the signed package), Windows (winget and the MSI), and Linux (Ubuntu 22.04/24.04/26.04 and RHEL 8/9/10, with a pointer for Debian and other distributions). The prerequisites page no longer points at the retired `powershell/tap` Homebrew formula.

## 2026-11-13 · v1.11.0

### Added

- **SailPoint Connect — Wave 1 on-premise Entro integrations**: HashiCorp Vault, GitLab self-managed, GitHub Enterprise Server, on-prem Active Directory, and remote file systems (SMB, SFTP, WinRM). Each keeps BuildRequirements, Check, BuildScript, and Run. Definitions use `pwsh`, name the target host, and require an Entro Outpost. Generated scripts read secrets from the environment. New cmdlets: `Connect-SailPointOnPremActiveDirectory` and `Connect-SailPointRemoteFileSystem`. GitHub gains `-GhesEntro`. GitLab gains `-GitLabSelfManaged` (the ISC connector `-SelfManaged Yes/No` path is unchanged).

## 2026-11-13 · v1.10.0

### Added

- **SailPoint Connect — Entro Outpost on-premise runtime (`Connect-SailPointEntroOutpost`)**: Added `Entro Outpost.ps1`, `Entro-Outpost.ps1`, `modules/Definitions/EntroOutpost.psm1`, and `-Platform EntroOutpost` for deploying and verifying the Entro Outpost container runtime via **Docker Compose** (Linux AMD64 host) or **Kubernetes Helm** (`oci://ghcr.io/entro-security-registry/entro-connector-helm`). Supports `BuildRequirements` (text + JSON), `Check` (host/cluster capability & egress probes), `BuildScript` (standalone `.ps1` with target-host assertions and zero plaintext secrets), and `Run`.
- **Generic `pwsh` target-host runtime & `CheckProbe`**: Updated `IW.Core.psm1`, `IW.Render.psm1`, and `IW.Check.psm1` to support `CliName = 'pwsh'`, explicit `TargetHost` (`Role`, `Notes`, `Assert`, `AssertScript`) across help/requirements/scripts/reports, `CheckProbe` hooks on definitions without cloud CLI requirements, and automatic redaction/env-var redirection for `Secret = $true` inputs in generated `.ps1` scripts.
- **Project-scoped Outpost dependency resolver (`outpost-index.json`)**: Added `outpost-index.json` helpers in `IW.Project.psm1`, catalog metadata (`hosting`, `requiresOutpost`) in `IW.Catalog.psm1` and `catalog/wizard-catalog.json` (marking `hashicorp-vault` as self-hosted), and `Resolve-IntegrationCatalogOutpostDependency` in `IW.CatalogMenu.psm1` so self-hosted integrations prompt to link, deploy inline, or register an External Outpost without re-prompting or passing incompatible switches.

## 2026-11-12 · v1.9.0

### Added

- **SailPoint Connect — catalog-driven root menu**: `IW.CatalogMenu.psm1` runs Project → Action → Integration → Product → variant → credential kind, then launches the platform wizard with legacy switches (`SaaSConnector`, `Connector`, `Entro`, etc.). `Invoke-SailPointConnect` with no `-Platform` uses this flow; IQService, M365 Access Profiles, and Update remain on the integration list.

### Changed

- **Wizard stage order**: interactive platform wizards prompt for **project workspace before action** (`IW.Core.psm1`).
- **Catalog PROMPT_BACK**: root and launcher paths treat back/cancel via `Test-CancelledNavigation`; catalog menus resolve `Read-Choice` through the operator console module for consistent behavior and tests.

## 2026-11-12 · v1.8.0

### Added

- **SailPoint Connect — integration wizard catalog**: `catalog/wizard-catalog.json` defines integrations, Fabric/Entro/CIEM product bindings, credential kinds, and CLI launchers. New `IW.Catalog.psm1` loads and validates the catalog and resolves bindings (including Azure CIEM as a separate product with shared `entra.appClientSecret` kind). `Test-WizardCatalog.ps1` asserts catalog files, definition modules, and registered definition IDs.

## 2026-11-12 · v1.7.3

### 🐛 Bug Fixes & Improvements

- **SailPoint Connect — session reload after update**: `Update-SailPointConnect` removes in-session SailPoint.Connect/IW/ISC modules and force-imports the installed build. Interactive flows re-enter `Invoke-SailPointConnect` so the platform menu runs on the new version immediately.

## 2026-11-12 · v1.7.2

### 🐛 Bug Fixes & Improvements

- **SailPoint Connect — banner framing**: Box borders stay cyan on every row; tagline and workspace text no longer dim the vertical sides. When PowerShell Gallery reports a newer module, the banner shows a yellow “newer version available” line before the interactive update prompt.

## 2026-11-12 · v1.7.1

### 🐛 Bug Fixes & Improvements

- **SailPoint Connect — Entro data folder removed**: Dropped `modules/Entro/data` (checksum manifest and drift test). Entro onboarding continues to use the vendored `Entro/entro-connect` skill tree via `Get-EntroConnectSkillRoot` in `IW.EntroCatalog.psm1`.

## 2026-11-12 · v1.7.0

### ✨ New Features & Improvements

- **SailPoint Connect — Agentic Fabric high-priority platforms**: Added `Okta.ps1`, `GitLab.ps1`, and `Slack.ps1` with ISC connector and Entro definitions aligned to Agentic Fabric onboarding and Entro `catalog.json` handoff fields.
- **SailPoint Connect — Entro vault & data platforms**: Added Entro-only wizards `Snowflake.ps1`, `ServiceNow.ps1`, and `HashiCorp Vault.ps1` with definitions sourced from the vendored entro-connect integration catalogs.
- **SailPoint Connect — GitHub App auth alignment**: GitHub ISC connector now defaults to `GitHubApp` auth, collects App ID, Installation ID, and PEM private key (conditional inputs), and documents Agentic Fabric handoff fields; Entro GitHub path defaults to `GitHubApp` (Cloud — New).
- **SailPoint Connect — menu expansion**: `Invoke-SailPointConnect` and exported `Connect-SailPoint*` cmdlets cover the new platforms.
- **SailPoint Connect — input validation**: Renamed wizard input loop variables in `IW.Core.psm1` to avoid clobbering PowerShell’s automatic `$input` variable (fixes false missing-input results in tests and non-interactive runs).

## 2026-11-10 · v1.6.0

### ✨ New Features & Improvements

- **SailPoint Connect — Check Inputs Collection**: Added `CheckInputs` across integration definitions (`Azure.Entro`, `Azure.Connector`, `CrowdStrike.Entro`, `CrowdStrike.Connector`, `GitHub.Entro`, `Salesforce.Entro`, `Aws.Entro`, `Google.Entro`) to collect target credentials (such as Azure Tenant ID, Client ID, and Client Secret) when verifying an already-completed onboarding or existing integration, rather than prompting for local CLI creation parameters.
- **SailPoint Connect — Direct Live Credential Validation**: Implemented direct Microsoft Entra ID verification (`Test-EntraCredentialsDirect`) using OAuth2 client credentials grant against Microsoft Graph API (`/v1.0/servicePrincipals`) to validate granted app role permissions without requiring the `az` CLI.
- **SailPoint Connect — Wizard Sign-In Bypass for Check**: Bypassed the interactive CLI session selection prompt (`How do you want to connect?`) when running the `Check` action, as check directly verifies target credentials against live cloud endpoints.
- **SailPoint Connect — Navigation & Esc Back Handling**: Wrapped `Invoke-SailPointConnect` in a persistent interactive loop and updated `Start-IntegrationWizardFlow` cancellation handling so that pressing Esc or backing out of an integration wizard returns to `Select platform to configure` rather than abruptly terminating pwsh.

## 2026-11-10 · v1.5.0
 
### 🐛 Bug Fixes & Improvements
 
- **SailPoint Connect — Wizard Parameter Set Resolution**: Added `[Parameter(ParameterSetName = 'Wizard')]` to generic execution parameters (`-Action`, `-OutputDirectory`, `-NonInteractive`, and `-OutputFormat`) and marked `[switch]$Wizard` mandatory in the `Wizard` set across all 7 platform wizard scripts (`AWS.ps1`, `Azure.ps1`, `Google Cloud.ps1`, `Databricks.ps1`, `Salesforce.ps1`, `GitHub.ps1`, `CrowdStrike.ps1`). Resolves `Parameter set cannot be resolved using the specified named parameters` when launching wizards from `Invoke-SailPointConnect` or when supplying output/action flags in interactive mode.
- **SailPoint Connect — Pipeline Leak Suppression**: Wrapped `Confirm-SailPointConnectUpdate -Wizard` calls in condition checks (`if (Confirm-SailPointConnectUpdate -Wizard) { return }`) across `Invoke-SailPointConnect`, `IW.Core.psm1`, `Microsoft 365 Access Profiles.ps1`, and `IQService Control.ps1` to prevent `$false` from leaking into standard pipeline output.
- **SailPoint Connect — Multi-Instance Version Resolution**: Fixed `Get-SailPointConnectVersion` and `Get-SailPointConnectUpdate` to handle PowerShell returning multiple `PSModuleInfo` instances when `Import-Module -Force` is used in an active session, preventing version evaluation to `"System.Object[]"` and false fallback to `v0.0.0`.
- **SailPoint Connect — Test Suite Coverage**: Added assertion section #13 to `Test-SailPointConnectModule.ps1` validating that all platform scripts expose the generic parameters under the `Wizard` parameter set and enforce mandatory `$Wizard`.

## 2026-11-10 · v1.4.0

### ✨ New Features & Improvements

- **SailPoint Connect — Module Autoupdate**: Added module autoupdate capabilities for `SailPoint.Connect`:
  - `Update-SailPointConnect` cmdlet (and alias `update-sailpoint-connect`) to check for and install newer versions from PowerShell Gallery.
  - `Get-SailPointConnectUpdate` cmdlet to check for newer releases via fast PowerShell Gallery OData API with fallback to `Find-Module`.
  - `Invoke-SailPointConnect -Update` and `Invoke-SailPointConnect -CheckUpdate` command-line switches.
  - Interactive autoupdate prompt in `Invoke-SailPointConnect`, `Start-IntegrationWizardFlow` (AWS, Azure, Google Cloud, Databricks, Salesforce, GitHub, CrowdStrike), `IQService Control`, and `Microsoft 365 Access Profiles` wizards whenever a newer release is detected.
  - Platform picker option `Update` in `Invoke-SailPointConnect` for easy on-demand module updates.
  - Added `-SkipUpdateCheck` switch and `SAILPOINT_CONNECT_SKIP_UPDATE_CHECK` environment variable support for headless and offline operation.
- **SailPoint Connect — Test Suite Fixes**: Fixed `Test-SailPointConnectModule.ps1` version assertion and added 24-assertion comprehensive test suite `Test-AutoUpdate.ps1`.

## 2026-11-10 · v1.3.0

### ✨ New Features & Improvements

- **SailPoint Connect — Parameter Forwarding**: Implemented `Convert-RemainingArgumentsToHashtable` in `Invoke-SailPointConnect` to cleanly forward named arguments to underlying connector scripts without positional parameter binding errors.
- **SailPoint Connect — Check Validation**: Added `'Check'` to the `-Action` `ValidateSet` across all platform connector scripts (`AWS.ps1`, `Azure.ps1`, `Google Cloud.ps1`, `Salesforce.ps1`, `CrowdStrike.ps1`, `Databricks.ps1`).
- **SailPoint Connect — Headless Automation**: Allowed non-interactive execution with `-OutputDirectory` defaulting the project to an ephemeral workspace without requiring persistent `~/.sailpoint-connect/` state.
- **SailPoint Connect — Structured Pipeline Output & JSON**: Standardized `-OutputFormat Text|Json` across connector scripts and cmdlets, emitting clean `PSCustomObject` results on Stream 1 and writing structured `-requirements.json` / `-check.json` reports.
- **SailPoint Connect — Safe Script Execution**: Replaced `Invoke-Expression` with safe scriptblock execution in `IW.Render.psm1`, isolating `$global:LASTEXITCODE`.
- **SailPoint Connect — Kebab-Case Entrypoints**: Added forwarding shims `Google-Cloud.ps1`, `IQService-Control.ps1`, and `Microsoft-365-Access-Profiles.ps1`.
- **SailPoint Connect — Cmdlet Naming**: Standardized on approved verb `Invoke-SailPointIQServiceControl` with backwards compatibility alias `Start-SailPointIQServiceControl`.
- **SailPoint Connect — Typed Navigation**: Replaced string-based navigation tokens with a typed `[PromptBackException]` class in `IW.Core.psm1` and `ISC.OperatorConsole.psm1`.
- **SailPoint Connect — Safe Cancellation**: Replaced `exit 0` / `exit 1` with non-terminating `PipelineStoppedException` ErrorRecords and standard `throw`/`return` patterns to prevent killing the operator's host shell session.
- **Agent Guidelines**: Added `AGENTS.md`, `CLAUDE.md`, and `.cursorrules` establishing mandatory minor version bumps for all future `ISC/SailPoint Connect` changes.

## 2026-11-09

### ✨ New Features

- **SailPoint Connect — Check** — `-Action Check` checks existing connection details (IAM roles, Entra applications, GCP service accounts, and GitHub PATs) and reports whether they meet the required permissions. For GitHub Classic PATs, it inspects `X-OAuth-Scopes` via GitHub API (`/user`). For Fine-Grained PATs, it actively probes API endpoints (`/user/orgs`, `/user/repos`, `/orgs/{org}`, SAML SSO headers) to verify actual repository and organization access rather than assuming scopes are present, accurately reporting missing permissions and SAML SSO requirements with a `Fail` verdict.
- **SailPoint Connect — GitHub Organization is optional** — Made the GitHub Organization prompt optional for Entro GitHub integrations and token checks/requirements, matching the Entro UI where onboarding only requires the access token.
- **SailPoint Connect** — The wizard no longer presents discovery or `Run` as the path you have to take. Interactive mode defaults to `BuildRequirements`. An unsigned CLI defaults to typing values yourself. `Run` is labeled as the only action that changes the tenant, and it still asks you to confirm. See [What SailPoint Connect changes](ISC/SailPoint%20Connect/docs/guides/what-it-changes.md).

## 2026-11-04

### 💥 Breaking Changes

- **Integration Wizard** — Removed `Agent Source Setup.ps1` (the JSON Catalog/Plan/Apply facade), its `agent-schema/` request, plan, and result schemas and examples, and `Test-AgentSourceSetupScript.ps1`. The platform wizards' progressive disclosure and `-NonInteractive` switches are now the agent-facing surface. The shared source-setup modules remain.

## 2026-11-03

### ✨ New Features

- **Integration Wizard** — Replaced `ISC/Source Connection Setup` with root-level [Integration Wizard](Integration%20Wizard/): progressive-disclosure entry points (`AWS.ps1`, `Azure.ps1`, `Google Cloud.ps1`, `Databricks.ps1`), shared `IW.Core` / `IW.Render` modules, Entro catalog reader, and `-Action Run|BuildScript|BuildRequirements`. Entro AWS/Azure/GCP/Workspace paths align with vendored `Entro/entro-connect` skill artifacts.
- **Integration Wizard — combined ISC + Entro** — AWS/Azure/Google Cloud can merge connector and Entro definitions in one wizard or CLI run (`-SaaSConnector -Entro`, `-Connector -Entro`, Google SaaS + `-GcpEntro` or `-WorkspaceEntro`). Run/build/requirements execute both parts in order with shared context.

### 💥 Breaking Changes

- **Integration Wizard** — Running a platform script with no arguments prints help instead of starting the interactive wizard; use `-Wizard`. `-AggregationOnly` / `-PermissionMode` are replaced by `-Access ReadOnly|ReadWrite`. Output folder renamed from `sourceConfig/` to `wizard-output/`. `Entra ID.ps1` → `Azure.ps1`, `Google Workspace.ps1` → `Google Cloud.ps1`.
- **Integration Wizard — AWS external IDs** — `-ExternalId` on `AWS.ps1` is replaced by `-IscExternalId` (ISC connector) and `-EntroExternalId` (Entro). Combined runs require both when both targets are active.

## 2026-10-20

### 🔧 Improvements

- **Identity Match & Onboard** — Selecting an existing person now shows the current source account beside the details already collected. Confirming the comparison updates that account and preserves its sign-in name. A new account uses the generated name, or the first free `name1` … `name20` suffix when that name is already on the source. The manager approval form receives the name that will actually be created.

## 2026-10-19

### ✨ New Features

- **Access Model Change Management — installer `update` command** — `node installer/cli.mjs update --repo OWNER/REPO` pushes `.github/workflows`, `scripts`, `schemas`, and the package files from `template/` into an already-deployed repo, authenticated as the repo's own GitHub App installation token (minted locally via `installer/github-app.mjs`, no new dependency) so the push lands even with the `amcm-main-protection` ruleset active. It never touches `access/`, `changes/`, `README.md`, or `config.yaml` — the previous path (`pushDirectory`, a wholesale `rsync --delete` of a freshly materialized template) would have wiped a deployed repo's live access data and ledger. `update` re-derives the `{{PLACEHOLDER}}` values baked into the workflow files from the deployed repo's own `config.yaml`, so it needs only the GitHub App ID and private key, not a repeat of the full tenant/governance Q&A.

### 🐛 Fixes

End-to-end testing of a deployed Access Model Change Management repo (every change/drift/restore × approve/reject/expire combination) surfaced six defects, all fixed in `template/`:

- **fix(amcm): mint a GitHub App token to merge approved change PRs** — `approval-callback.yml`'s `change-decision` job merged with the default `GITHUB_TOKEN`, whose commits never fire `push`-triggered workflows (a GitHub platform restriction, not a bug in this repo's workflow logic) — so `apply.yml` never ran after a merge and the item never reached ISC. Mints the same App token `restore-decision`/`drift-decision` already use before merging.
- **fix(amcm): stop interpolating the rejection comment into the shell script** — the rejection comment was spliced into the `run:` script source via `${{ }}` before bash ever saw it; a comment containing spaces or shell metacharacters broke the step. Moved it into `env:` and referenced it as `"$COMMENT"`.
- **fix(amcm): create the `approval-expired` label before using it** — the expired-approval step called `gh pr edit --add-label approval-expired` against a label that was never created, failing the step before it could comment on the PR. Creates the label (idempotently) first.
- **fix(amcm): check out the PR's head commit, not `main`, when re-requesting approval** — `request-approval.yml`'s manual re-trigger checked out the default branch instead of the PR's own ref, so the diff/plan it built was always empty. Resolves the PR's head SHA before checkout, writing it to `/tmp/pr.json` so `actions/checkout`'s default `git clean -ffdx` doesn't delete it.
- **fix(amcm): bind the drift approval hash to content, not just the file list** — `driftHash` hashed the set of changed paths, not what changed. Approving a drifted item and then editing it again before the decision landed left the hash — and therefore the staleness guard — unchanged, so the second, unapproved edit would have been copied into git as if it were the first. `driftContentHash` now hashes each path's `semanticBody`, matching how change-plan hashing already works.
- **fix(amcm): render restore plan summaries as text, not `[object Object]`** — the restore approval request string-concatenated the `{ create, update, delete, skip }` summary object directly, so every restore approval showed the literal text `[object Object]` instead of counts. Renders `"N create, N update, N delete, N skip"`.
- **fix(amcm): retry a network-level fetch failure, not just an HTTP error status** — `IscClient`'s retry loop only retried responses that reached an HTTP status code; a thrown `fetch` rejection (seen live as `TypeError: fetch failed` mid-restore) skipped the retry loop and failed the step outright. Now retries thrown fetch errors the same way as 429/5xx responses, up to `maxAttempts`.

## 2026-10-14

### 🔧 Improvements

- **PowerShell 7+** — Email Templates, Source Connection Setup, Demo Data, PowerShell Rule Template, the Active Directory rules built from that template, and Entro Azure onboarding now state that their scripts are for PowerShell 7+ (`pwsh`), with install steps for macOS, Windows, and Linux.

## 2026-09-24

### ✨ New Features

- **Machine Identity Security** — Package under `ISC/Machine Identity Security` for Active Directory and Microsoft Entra ID NHI sources: account subtypes, classification, mapping transforms, create forms, provisioning policies, and setup README. Moves Entra gallery demo CSVs from Demo Data into this project. Complements AD mappings with subtype (`employeeType`) and environment (`department`) transforms.

- **Source Management** — Interactive ISC package under `ISC/Source Management`: pick a live source, then run account aggregation (optimised or full), entitlement aggregation, or source reset (accounts and/or entitlements). Form toggles enable per action; HTTP uses Parameter Storage OAuth. Includes importable form, workflow, combined SP-Config, and README.

## 2026-09-22

### ✨ New Features

- **nerm skill** — Model-invoked agent skill for live NERM tenant APIs (`skills/nerm/`, identical copy at `.agents/skills/nerm/`). Reuses Sail environment names and PAT credentials; stores secretless NERM URLs in `~/.sailpoint/nerm.yaml`; ships PowerShell Core helper `scripts/nerm_api.ps1` (+ `NermApi.psm1`) for association and authenticated REST. Install: `npx skills add fernando-delosrios-sp/sailpoint-utils --skill nerm`.

## 2026-09-21

### 🔧 Improvements

- **Risk Approval Extra Approver** — The bundled Access Request Dynamic Approval workflow now stores each approver as `IDENTITY|<id>` or `GOVERNANCE_GROUP|<id>`. Manager levels fall back to a single Default Approver, and each risk tier is one assignment step. Re-import the JSON; previous selector and custom-id configuration variables are gone.

## 2026-09-19

### ✨ New Features

- **Emergency Termination** — Hardened interactive package under `ISC/Emergency Termination`: acknowledgement and select-person forms, optional second-level manager approval, and `POST /v3/identities/{id}/set-lifecycle-state` with Parameter Storage OAuth. Target selection uses `SEARCH_V2` identity IDs (active direct reports only). Includes importable forms, workflow, combined SP-Config, and README.

### 🔧 Improvements

- **Emergency Termination** — Operator-facing copy and layout aligned with Active Directory Privileged Tasks and Identity Match & Onboard (slate intros, summary tables, Yes/No toggles, Status/Detail failures). Tenant credentials replaced with placeholders; workflow disabled by default.

---

## 2026-09-17

### ✨ New Features

- **Source Connection Setup (IQService Control)** — Added **Enable AD LDAPS** (`-Action EnableLdaps`): on a domain controller, select or create a Schannel certificate with the required Server Authentication / Key Usage / KeyExchange uses, open TCP 636, export the full chain as PEM for manual VA truststore install, and print SailPoint VA TLS steps. Does not copy files onto the VA.

### 🐛 Fixes

- **Active Directory Privileged Tasks** — `ConnectorBeforeModify - Create Shared Folder in Active Directory` no longer treats ordinary `memberOf` comments (for example sunset `fix`) as shared-folder JSON. Invalid or incomplete comments skip with exit 0 so IQService can still remove the dummy **Folder Request** group.

### 🔧 Improvements

- **Source Connection Setup (IQService Control)** — Enable AD LDAPS interactively lists LDAPS-usable certificates for selection (plus create self-signed), instead of requiring a typed thumbprint.
- **Source Connection Setup (IQService Control)** — Enable AD LDAPS now links the certificate into the **NTDS service** Personal store (`Cryptography\Services\NTDS\...`), triggers `renewServerCertificate`, and prefers the DC FQDN for the cert SAN. The previous LocalMachine `NTDS` store copy did not make AD DS listen on TCP 636.
- **Source Connection Setup (IQService Control)** — Enable AD LDAPS installs into `NTDS\My` via CertOpenStore with the private key (not registry-only), matches `GetComputerNameEx` DNS FQDN, validates Schannel readiness, and errors if TCP 636 still does not listen.
- **Source Connection Setup (IQService Control)** — Enable AD LDAPS requires the AD DS DNS FQDN in the certificate SAN/CN (short name alone is rejected), trusts self-signed certs into LocalMachine\Root, and treats Test-Certificate untrusted-root/revocation warnings as non-fatal for lab certs.
- **Source Connection Setup (IQService Control)** — Enable AD LDAPS removes competing NTDS\My certificates (e.g. RabbitMQ/FAM/short-name) and verifies a TLS handshake to the DC FQDN, not only TCP listen on 636.
- **Source Connection Setup (IQService Control)** — Fix self-signed LDAPS creation: stop using the legacy SChannel CSP (which often left HasPrivateKey false), re-open the cert from LocalMachine\My after create, import a public-only copy into Root, and treat EnhancedKeyUsageList friendly names as Server Authentication.
- **Source Connection Setup (IQService Control)** — Purge unusable SailPoint self-signed LDAPS certificates from LocalMachine\My/Root/NTDS before listing or recreating, and require a real private-key probe (not HasPrivateKey alone) so broken leftovers no longer appear in the picker.


- **Identity Match & Onboard** — After a new source account is created, wait for the identity cube, then run a single `POST /v2025/identities/process` for that identity so attributes and roles evaluate immediately.

- **MelonHRM HR source** — The feed is now a generic PostgreSQL table `public.melonhrm` loaded from one self-contained `melonhrm.sql` (schema plus 30 rows). Deploy with `psql` or the Supabase SQL editor; the script applies `service_role` read-only grants only when that role exists. SailPoint aggregation uses `/rest/v1/melonhrm`.
---

## 2026-09-16

### ✨ New Features

- **MelonHRM Supabase source** — Supabase overlay of the OrangeHRM JDBC source (`16174a3603db4750b0b126104524f6ae`) for Identity Fusion NG testing. One flattened `public."MelonHRM"` table emits the same 27 account attributes as the OrangeHRM aggregation result. The 30 identities are 8 exact and 7 fuzzy overlays of the real OrangeHRM subtree under Jerry Bennett, 4 lookalikes that share a name but report elsewhere, and 11 MelonHRM-only people. Overlay matching is manager-closed, so both sources agree on the manager of every expected duplicate. Includes deployment guidance, an account schema cloned from the live source, an expected-outcome fixture, RLS/grants, and pgTAP verification.

- **Active Directory Privileged Tasks** — Tenant export under `ISC/Active Directory Privileged Tasks`: interactive workflows to create an AD security group (Privileged Action Gateway) or a CIFS shared folder (access request plus `ConnectorBeforeModify - Create Shared Folder in Active Directory`), with forms and an entitlement-aggregation child workflow.

- **Demo Data** — Bootstrap package under `ISC/Demo Data` seeded from the emea-tes-team catalog: Department Services, Workforce Access, and Workplace Access delimited sources; related (non-identical) entitlements; birthright title and department roles; dimensional Workplace User with city dimensions; five requestable SoD Demo roles that each contain a named policy violation; 20 conflicting-access SoD policies; and 7 mitigating controls assigned to those policies (`config/demo-sod-policies.json`). Includes offline tests and a PSSailpoint apply script.

### 🔧 Improvements

- **Active Directory Privileged Tasks** — Clearer forms, validation, progress and recovery messages, truthful partial-success handling, dynamic group scope, and one fewer introduction screen. `ConnectorBeforeModify - Create Shared Folder in Active Directory` now uses the PowerShell Rule Template (`$ctx`, `<IQService>\scripts` logs, `Exit-Rule`, no `Utils.dll`) with safer metadata/path checks, SMB conflict detection, and inheritable NTFS ACLs. Group and shared-folder workflows now call a shared Microsoft Active Directory entitlement-aggregation workflow through its external trigger token. Tenant API calls use Parameter Storage OAuth (`1.4` / `3.1`), while group-creation PAG actions use an Active Directory credential parameter (`1.1`) instead of Credential Provider `secrets://` references.
- **Active Directory Home Folders** — Rule file and `$ConnectorRuleName` now follow the type-prefixed convention: `ConnectorAfterCreate - Create Active Directory Home Folder`.

### 📚 Documentation

- **Optimistic Provisioning Generic SDIM** — Configuration steps now follow the Generic SDIM integration UI: keep the default Sample Description Velocity template, map Failed/Queued/Committed to the same SDIM statuses, and check ticket status with `/get?status=Committed`.

---

## 2026-09-15

### ✨ New Features

- **Source Connection Setup — Microsoft 365 Access Profiles** — Interactive PSSailpoint wizard (`Microsoft 365 Access Profiles.ps1`) that selects an ISC environment from `~/.sailpoint/config.yaml` (or `SAIL_*` / `config.json`), finds Entra sources with `servicePlan` entitlements, Space-selects plans by Microsoft friendly name, and creates prefixed requestable access profiles with an optional source app.

### 🔧 Improvements

- **Microsoft 365 Access Profiles** — Access profiles and the source app are owned by the current PAT identity (optional `-OwnerId` override). After a run, save either the JSON or CSV manifest instead of copying ids and using Save to disk.
- **Microsoft 365 Access Profiles** — Previous JSON or CSV manifests can be replayed through the main wizard with `-PreviousManifestPath`, replacing the one-off rename utility. Existing profiles and applications can be skipped or fully reconciled, including owner, source, entitlement mapping, settings, and app membership. Passing a new `-AccessProfilePrefix` on replay finds the previous names and patches `/name` instead of creating duplicates.

### 🐛 Fixes

- **Microsoft 365 Access Profiles** — Newly created access profiles were never linked to the source app, and the manifest recorded empty `AccessProfileId` and `Application.Id` values. Create responses arrive as a hashtable (`ConvertFrom-Json -AsHashtable`) or with no body at all, and the id was read via `PSObject.Properties['id']`, which a hashtable never exposes — so every id read as null and both the link step and the source-app owner assignment were skipped silently. Access profile and source app ids now resolve from either response shape and fall back to a lookup by name when the response has no body; an unlinked profile or app is reported instead of skipped. The same hashtable blindness also broke source and account-source scoping when matching existing profiles and apps by name, which made reruns miss objects they should reuse.

---

## 2026-09-11

### ✨ New Features

- **sail skill** — Model-invoked agent skill for the SailPoint CLI against ISC tenants (`skills/sail/`, identical copy at `.agents/skills/sail/`). Infers or asks for `sail` environments, passes `--env`, confirms mutating goals once, and discloses per-command-family guides. Install: `npx skills add fernando-delosrios-sp/sailpoint-utils --skill sail`.
- **Source Connection Setup** — The completion copy/open menu on AWS, Entra ID, and Google Workspace includes **Save to disk (filename)**. It writes every result value (unmasked secrets and Open links) to that connection-settings file; IQService Control does not offer this.

### 🐛 Fixes

- **Source Connection Setup (AWS SaaS / CIEM)** — Applying CloudTrail write access on an existing log bucket no longer dies when `Get-S3BucketPolicy` returns XML or HTML (`Conversion from JSON failed … Unexpected character: <`). The script uses the bucket's region and unwraps the S3 XML envelope before merging the delivery policy.

## 2026-09-07

### 🔧 Improvements

- **Agent skills catalog** — Published installable skills at repo-root `skills/`. The `entro-connect` skill is installable via `npx skills add fernando-delosrios-sp/sailpoint-utils --skill entro-connect`. `Entro/entro-connect/skills` symlinks to the repo catalog so local dual-tree paths stay stable.

## 2026-09-05

### ✨ New Features

- **Source Connection Setup (IQService Control)** — Added **Stream logs** (`-Action StreamLogs`) to follow `iqtrace.log` with colored `ERROR` / `INFO` / `DEBUG` lines, including stack-trace continuations and log rotation.

### 🔧 Improvements

- **Source Connection Setup** — Connection Settings files default to `sourceConfig/<source>` (AWS, Entra ID, Google Workspace) instead of a folder in the working directory. That tree is gitignored.

- **Entro Connect** — Connect logs and other run files default to `integrationConfig/` instead of the repository root. That tree is gitignored.

- **Source Connection Setup** — Interactive prompts use **Esc** to go back to the previous question and **Ctrl+C** to exit. The completion copy/open menu still treats Esc as Done.

- **Google Workspace source setup** — Domain-wide delegation still has no Google API; the script now opens the Admin console page and copies Client ID then scopes in order. Workspace admin roles (User Management Admin, Groups Admin) can be assigned through the Admin SDK after a Super Admin OAuth sign-in.
- **Google Workspace NHI discovery** — Bind GCP's real predefined roles for Secret Manager Viewer (`roles/secretmanager.viewer`) and API Keys Viewer (`roles/serviceusage.apiKeysViewer`). The display-name slugs are not grantable on a project or organization.
- **Google Workspace domain-wide delegation walkthrough** — Print Client ID and the comma-delimited OAuth scopes (plus each scope) before the first paste prompt, then copy those fields in order. Esc on a wait returns to the previous field so a clipboard overwrite is recoverable.
- **Google Workspace OAuth client** — Creating one has no Google API, so the bare `OAuth client ID for Super Admin sign-in` prompt is now a walkthrough: it opens the Cloud Console create page, lists the fields to fill, copies the redirect URI, then collects the client ID and secret. Declining assigns the roles in the Admin console instead, and a failed sign-in (such as `redirect_uri_mismatch`) explains the cause and offers a retry. The Client Credentials grant type gets the same guidance.
- **Google Workspace OAuth audience** — A new External client starts in Testing, where Google blocks every account that is not a test user (`Access blocked … has not completed the Google verification process`) and never redirects back. The walkthrough now opens the Audience page and copies the account to add before the sign-in, notes that Internal is only offered for Workspace organization projects, and warns that leaving a Client Credentials app in Testing expires its refresh token after 7 days.

- **Google Workspace impersonate user** — Reject Gmail addresses that cannot exist (Gmail allows only letters, digits, and dots, so a hyphen means a typo), and warn that a consumer account cannot be the impersonate user or the Super Admin, since only a managed domain has an Admin console. A bad address used to reach Connection Settings and the OAuth test-user list before failing. When role assignment finds no such user, the script now says so plainly and lists the admin accounts that do exist, instead of surfacing a raw Admin SDK 404 and offering a pointless retry with another OAuth client.

### 🐛 Fixes

- **Google Workspace OAuth sign-in** — A consent screen that blocks the sign-in never reaches the loopback listener, which waited forever. The wait now stops after 5 minutes with the audience fix, and stays responsive to Ctrl+C.

---

## 2026-09-04

### ✨ New Features

- **Source Connection Setup (Entra ID)** — Interactive Microsoft Graph script that creates or updates the app registration used by the ISC Microsoft Entra connector (`Integration Wizard/`).
  - Grants every application permission from SailPoint's required-permissions table by default, with a `Directory` mode for the documented coarse alternative.
  - Optional feature packs for access packages, MFA management, CIEM PIM groups, NHI discovery, Teams and SharePoint scanning, Copilot discovery, and Defender hunting.
  - Assigns the User Administrator role required for Set Password and Delete User; Global Administrator is no longer assigned by default.
  - Idempotent updates: merge permissions, grant missing admin consent, optionally rotate the client secret.
  - Replaces the retired AzureAD / Azure AD Graph workflow.
- **Source Connection Setup (AWS SaaS)** — Interactive AWS Tools for PowerShell script that creates or updates the IAM role used by the ISC Amazon Web Services SaaS connector (`Integration Wizard/AWS.ps1`).
  - Trusts SailPoint `ciem_universal` for commercial **CIEM** (`874540850173`) and **ISC SaaS** (`706944607044`), or GovCloud (`229634586956`), with the External ID from the ISC source.
  - Attaches documented MGO (default) or non-MGO aggregation, organization, and provisioning policies; optional Activity Insights, CIEM, Bedrock / AgentCore discovery, and IAM Identity Center packs.
  - Idempotent updates of trust and customer-managed policies; optional organization-wide create using a member assume role.
- **Source Connection Setup (Google Workspace SaaS)** — Interactive gcloud script that configures either grant type for the ISC Google Workspace SaaS connector (`Integration Wizard/Google Workspace.ps1`).
  - **Service Account:** creates or updates the service account, enables documented Admin SDK / Groups Settings APIs, issues a JSON key, and converts it with OpenSSL to the encrypted RSA PEM the source expects; prints the client ID and scopes for Admin console domain-wide delegation.
  - **Client Credentials:** runs the OAuth 2.0 authorization-code flow against your OAuth client — loopback redirect caught by the script, or the documented OAuth Playground redirect — and returns the offline refresh token.
  - Optional feature packs for GCP inventory, CIEM, Gmail delegates, delta aggregation, Activity Insights, domain management, NHI discovery, and Vertex AI agents.
  - Idempotent updates of the service account and organization custom role `sailpointGoogleWorkspace`, bound to the service account or the authorizing user depending on grant type.
  - Connection Settings are printed one value per line, written to files, and offered through a repeatable copy-to-clipboard menu.
- **Source Connection Setup (IQService Control)** — Windows operator script for IQService hosts (`Integration Wizard/IQService Control.ps1`).
  - Downloads `IQService.zip` from a pasted ISC pre-signed URL or a local file, unblocks the archive before extraction.
  - Installs or updates IQService with backup, service stop/uninstall, binary unblock, registry-aware reinstall, and optional auto-start.
  - Service management (start/stop/restart/uninstall), trace log level configuration, status reporting, and `Utils.dll` unblock.
  - Interactive lists use the same arrow-key menus as the Entra ID script, with numbered prompts when the host cannot read single keystrokes.

---

## 2026-09-03

### 🔧 Improvements

- **PowerShell Rule Context** — Connector-rule custom code can now read normalized account requests and source settings through `$ctx.Request` and `$ctx.Application`, with helpers for common lookups and preserved arrays, nested maps, and Modify operations.
- **PowerShell Rule Template internals** — Runtime paths and resolved `Pwsh*` options now live under `$ctx.Runtime` and `$ctx.Options`; source-side option names and precedence remain unchanged.
- **Active Directory Home Folders** — Uses the shared `$ctx` interface and no longer requires `Utils.dll` solely to parse the account request.
- **Documentation and tests** — Added interface, value-shape, security, migration, replay, troubleshooting, and fixture-test coverage for the new context API.

---

## 2026-08-25

### ✨ New Features

- **PowerShell Rule Template** — Copy-ready IQService connector-rule bootstrap for AD and Azure AD (`ISC/PowerShell Rule Template/`).
  - Handles IQService directory lookup, per-run logging, payload redaction, explicit exit codes, and optional replay of a captured invocation.
  - Supports Before/After Create, Modify, and Delete connector rule types; custom logic stays in a dedicated process section.

### 🔧 Improvements

- **Active Directory Home Folders** — Rebuilt on the PowerShell Rule Template so bootstrap, artifact preservation, and logging stay aligned with other IQService rules.

---

## 2026-08-24

### ✨ New Features

- **Active Directory Home Folders** — ConnectorAfterCreate rule that provisions NTFS home folders after AD account creation (`ISC/Active Directory Home Folders/`).
  - Destination path driven by source `connectorAttributes`: `HomeFolderBasePath` plus a `HomeFolderTemplate` filled from account request attributes (`$attributeName` or `{attributeName}` placeholders).
  - Supports absolute UNC or drive-letter paths; falls back to `sAMAccountName` when the template is blank or unresolvable.
  - Creates the folder tree, breaks inheritance, and grants Full Control to the new user and `BUILTIN\Administrators`.
  - Installation and configuration documented for the [SailPoint Identity Security Cloud VS Code extension](https://marketplace.visualstudio.com/items?itemName=yannick-beot-sp.vscode-sailpoint-identitynow).

---

## 2026-08-12

### ✨ New Features

- **saas-custom-operations** — Foundation TypeScript connector template for ISC custom workflow operations (`SaaS Connectivity/saas-custom-operations/`).
  - Invoke commands from workflows, call back into ISC APIs via loopback, and persist typed results to an auto-provisioned DelimitedFile source for downstream **Get Accounts** steps.
  - Auto-provisions the result source by name, applies a shared base account schema, and reconciles per-operation output fields at persist time.
  - Build-time auto-registration of operations from command literals; schema codegen from operation signatures.
  - Local **test mode** and fixture runner for dry-run operation development (`npm run call:op`).
  - Example workflow export demonstrating invoke → persist → **Get Accounts**.
- **SOD remediation operation** (`custom:sod-remediation`) — Launch workflow forms for SOD violations with persisted form URL, email summary fields, revocable access-search filters, and launch-time `formInput` workflow keys.
- **Preventive SOD check** (`custom:preventive-sod-check`) — Evaluate existing or request-scoped SoD violations before approval, with persisted violation flags and policy summaries.
- **Governance group emails** (`custom:governance-group-emails`) — Resolve a workgroup by name and persist member emails for workflow notifications.
- **Repository catalog README** — Root README with purpose, layout tables, and links to all ISC, SaaS Connectivity, and Third-Party utilities.

### 🔧 Improvements

- **Result source schema management** — Base account schema applied on source create; schema attributes replaced on apply so re-provisioned sources stay aligned with registered operations.
- **Persist reliability** — Values truncated to ISC account storage limits; concurrent invokes deduplicated with keepAlive; default request logging for connector troubleshooting.
- **Local invoke tooling** — `call:op` script loads auto-registry and optional `ISC_TOKEN` for connected dry-runs.

### 🐛 Fixes

- **Custom operation error handling** — Operation failures propagate as `ConnectorError` to callers instead of silent success.
- **Persist upsert on existing accounts** — Uses `putAccountV1` when updating an identity's persisted result account.
- **SOD form definition owner** — Form definitions created with the access-token identity as owner (not the violation owner).
- **Result source provisioning** — Connector reference included on DelimitedFile source create; workflow token placeholders normalized in invoke payloads.

### 📚 Documentation

- **saas-custom-operations guides** — Co-located operation READMEs, workflow invoke payload reference, RequestContext API docs, and SOD/persist integration notes.
- **Utility README Purpose sections** — Added consistent Purpose sections across utility READMEs.
- **Custom workflow actions banner** — Promotional image in saas-custom-operations README.

---

## 2026-08-04

### ✨ New Features

- **JDBC SaaS Driver Downloader** — Download and package JDBC drivers for SailPoint SaaS upload from Maven Central (`ISC/JDBC SaaS Driver Downloader/`).
  - Interactive command (`npm run download`) to pick a database engine, select a version, and download a ready-to-upload JAR + ZIP.
  - Batch command (`npm run download:all`) to download and zip all supported JDBC drivers using defaults from `config/drivers.json`.
  - Supports DB2, Oracle, Sybase (jTDS), SQL Server, MySQL, and PostgreSQL from Maven Central.
  - Generates `drivers/manifest.json` with JDBC class names, versions, and source URLs for SailPoint upload.

---

## 2026-07-31

### ✨ New Features

- **Organizational Hierarchy Path** — Identity attribute rule now reads hierarchy settings from source attributes, making separator, entitlement fields, and parent-organization mapping configurable per source without rule edits.

---

## 2026-07-27

### ✨ New Features

- **OrangeHRM → ISC aggregation (Job custom fields)** — Saving valid custom fields on an employee Job page now triggers a SailPoint account aggregation, keeping ISC in sync after job metadata changes.

---

## 2026-07-24

### ✨ New Features

- **Dynamic forms and user data collection** — Example ISC form configuration with cascading dropdowns (buildings, locations, rooms) and CSV-backed reference data for structured user input during provisioning or access requests.

### 📚 Documentation

- **Dynamic forms README** — Expanded guide covering cascading dropdowns and how user selections persist.

### 🐛 Fixes

- **Dynamic forms guide screenshot** — Restored promotional screenshot accidentally removed from the guide.

---

## 2026-07-22

### ✨ New Features

- **OrangeHRM → ISC aggregation (initial integration)** — OrangeHRM now requests SailPoint account aggregation after key employee lifecycle events:
  - New employee creation
  - Job details saved (including contract dates)
  - Contact details updated
  - Supervisor / subordinate relationships added or changed
  - Employment termination or reactivation confirmed
- **Repository bootstrap** — Initial commit and merge of OrangeHRM integration work into the shared utilities repo.

### 🐛 Fixes

- **OrangeHRM new-employee aggregation** — Corrected aggregation trigger on employee creation.

---

## 2026-07-19

### ✨ New Features

- **LCS Operations** — BeforeProvisioning rule for LCS (Lifecycle Services) operations workflows.
- **Optimistic Provisioning Generic SDIM** — Configuration guide and assets for optimistic provisioning with Generic SDIM.

### 🔧 Improvements

- **Repository layout** — Reorganized under `ISC/`, `SaaS Connectivity/`, and `Third-Party/` for clearer navigation.
- **LCS and SDIM READMEs** — Added setup and usage documentation for LCS Operations and Optimistic Provisioning Generic SDIM.
- **Gitignore updates** — Excludes build and coverage output directories.

### 🗑️ Removed

- **Legacy Emergency Termination assets** — Configuration consolidated elsewhere.

### 📚 Documentation

- **Generic SDIM guide** — Added promotional image to the configuration guide.

---

## 2026-07-03

### 🔧 Improvements

- **Branch consolidation** — Merged prior work from the `fernando` branch into the main utilities tree (squash merge).

---

## 2026-03-23

### ✨ New Features

- **Generic Manager Correlation** — Reusable ISC pattern for correlating manager identities across heterogeneous sources using a normalized `attribute|value` transform and source-side correlation rule with multi-attribute fallback.
- **Postman Remote Source Evaluation** — Postman collection pre-request script that authenticates to ISC, resolves a source by name, merges connector configuration, and supports remote connector invoke mode for SaaS connectivity testing.

### 📚 Documentation

- **Generic Manager Correlation infographic** — Added visual guide for setup and flow.

---

## Project Areas

| Path                 | Description                                                     |
| -------------------- | --------------------------------------------------------------- |
| `ISC/`               | Identity Security Cloud rules, transforms, forms, and utilities |
| `SaaS Connectivity/` | Connector testing and SaaS integration helpers                  |
| `Third-Party/`       | Integrations with external systems (e.g., OrangeHRM)            |
| `IIQ/`               | IdentityIQ assets (reserved)                                    |

---

## Contributing

When adding a new utility or integration pattern:

1. Place it under the appropriate top-level folder.
2. Include a `README.md` with setup, artifacts, and usage.
3. Add an entry under the newest `## YYYY-MM-DD` release section (create one for today's date if needed).
