# Demo Data

## Purpose

Reusable bootstrap for a small ISC access model seeded from the **emea-tes-team** tenant catalog: delimited-file sources, creative entitlements, source applications, birthright title and department roles, one dimensional **Workplace User** role with city dimensions, and five requestable **SoD Demo** roles that each contain a policy violation.

## Overview

| Domain | Source / application | Roles |
| --- | --- | --- |
| Departments | **Department Services** | `<department> Department` (37) |
| Job titles | **Workforce Access** | `<title>` (157) |
| Offices | **Workplace Access** | Dimensional **Workplace User** + one city dimension each |
| Customer relationship management | **Customer 360** | 10 requestable access profiles |
| SoD demo | **Workforce Access** entitlements | 5 requestable **SoD Demo** roles (each violates one policy) |

Entitlement names describe related capabilities and are never identical to the role or attribute value (except the shared **Workplace User** entitlement). Each department role, title role, and city dimension carries **one or two** entitlements.

```mermaid
flowchart TD
  identity[Active Employee or Contractor]
  deptRole[Department roles]
  titleRole[Title roles]
  workplaceRole[Workplace User role]
  baseEnt[Workplace User entitlement]
  dimCity[City dimensions]
  identity -->|"cloudLifecycleState active"| deptRole
  identity -->|"cloudLifecycleState active"| titleRole
  identity -->|"active and Employee or Contractor"| workplaceRole
  workplaceRole --> baseEnt
  workplaceRole --> dimCity
  dimCity -->|"city equals Austin London Tokyo etc"| cityEnts[City office entitlements]
```

## Artifacts

| File | Purpose |
| --- | --- |
| [`config/demo-access-model.json`](config/demo-access-model.json) | Declarative catalog: sources, entitlements, roles, dimensions |
| [`config/demo-sod-policies.json`](config/demo-sod-policies.json) | Conflicting-access SoD policies, mitigating controls, and policy↔control assignments |
| [`csv/department-services.csv`](csv/department-services.csv) | Department capability entitlements |
| [`csv/workforce-access.csv`](csv/workforce-access.csv) | Job-title capability entitlements |
| [`csv/workplace-access.csv`](csv/workplace-access.csv) | Workplace User + city entitlements |
| [`csv/customer-360.csv`](csv/customer-360.csv) | Requestable Customer 360 entitlements |
| [`Demo Data.ps1`](Demo%20Data.ps1) | Bootstrap entry script (PSSailpoint) |
| [`modules/ISC.DemoData.psm1`](modules/ISC.DemoData.psm1) | Model load, payloads, reconcile helpers |
| [`tests/Test-DemoData.ps1`](tests/Test-DemoData.ps1) | Offline invariant and payload tests |

## Tenant catalog snapshot

Seeded from identity search on `emea-tes-team` (250 identities):

- **Departments:** Accounting, Engineering, Human Resources, Information Technology, Finance, Inventory, Asset Management, Sales, Call Center, Nursing, Regional Operations, Doctors, Executive Management, plus 24 live SuccessFactors departments (for example Finance AU, Engineering AU, Talent Acquisition AU)
- **Titles:** 81 OrangeHRM values from `titleHistory` (for example Call Center Representative, Accounts Payable Analyst, Information Security Analyst), plus 76 live titles used by active SuccessFactors identities and NERM-only people (for example HR systems specialist, Software Engineer)
- **Cities:** Austin, San Jose, Brussels, London, Sao Paulo, Singapore, Tokyo, Taipei, Munich, New York. These match the active NERM location profiles. Active SuccessFactors identities have no city, so no new workplace dimensions were added.
- **userType:** Employee, Contractor, Internal (Workplace User uses Employee or Contractor)
- **Lifecycle:** `cloudLifecycleState == active`

### Title attribute

Birthright title roles use **`titleHistory`** (multi-value / bracketed tokens such as `[Accounts Payable Analyst]`), which is where current titles live on this tenant. Membership is `CONTAINS` on `attribute.titleHistory`.

## Assignment criteria

| Role | Criteria |
| --- | --- |
| `<department> Department` | `cloudLifecycleState == active` AND `department == <value>` |
| `<title>` | `cloudLifecycleState == active` AND `titleHistory CONTAINS [<value>]` |
| **Workplace User** | `cloudLifecycleState == active` AND (`userType == Employee` OR `userType == Contractor`) |
| City dimension | `city == <city>` (applies only to Workplace User members) |
| **SoD Demo** roles | No automatic membership (requestable only) |

Enable **city** as a dimension attribute for Dynamic Access Roles before creating dimensions.

## PowerShell 7+

`Demo Data.ps1` is for **PowerShell 7+** (`pwsh`). On Windows, use the PowerShell 7 app, which sits beside the built-in Windows PowerShell 5.1 (`powershell.exe`). Install PowerShell 7 or later, then run the bootstrap from a `pwsh` session.

Confirm the version:

```powershell
pwsh -NoLogo -Command '$PSVersionTable.PSVersion'
```

Major version 7 or higher is the expected result.

### macOS

With [Homebrew](https://brew.sh/):

```bash
brew install --cask powershell
```

Microsoft's supported installer is the signed package on the [PowerShell releases](https://github.com/PowerShell/PowerShell/releases) page (`powershell-*-osx-arm64.pkg` on Apple silicon, `powershell-*-osx-x64.pkg` on Intel). Details: [Install PowerShell on macOS](https://learn.microsoft.com/powershell/scripting/install/installing-powershell-on-macos).

### Windows

PowerShell 7 installs beside Windows PowerShell 5.1. On Windows 11 or Windows Server 2025:

```powershell
winget install --id Microsoft.PowerShell --source winget
```

Start **PowerShell 7** from the Start menu, or run `pwsh`. The **Windows PowerShell** shortcut is version 5.1. On Windows Server without `winget`, install the MSI from the [releases](https://github.com/PowerShell/PowerShell/releases) page. Details: [Install PowerShell on Windows](https://learn.microsoft.com/powershell/scripting/install/installing-powershell-on-windows).

### Linux

**Ubuntu** 22.04, 24.04, or 26.04. This registers the Microsoft package repository, then installs PowerShell:

```bash
sudo apt-get update
sudo apt-get install -y wget apt-transport-https software-properties-common
source /etc/os-release
wget -q "https://packages.microsoft.com/config/ubuntu/$VERSION_ID/packages-microsoft-prod.deb"
sudo dpkg -i packages-microsoft-prod.deb
rm packages-microsoft-prod.deb
sudo apt-get update
sudo apt-get install -y powershell
```

**Red Hat Enterprise Linux** 8, 9, or 10:

```bash
source /etc/os-release
majorver=${VERSION_ID%.*}
curl -sSL -O "https://packages.microsoft.com/config/rhel/$majorver/packages-microsoft-prod.rpm"
sudo rpm -i packages-microsoft-prod.rpm
rm packages-microsoft-prod.rpm
sudo dnf install powershell -y
```

Debian and other distributions: [Install PowerShell on Linux](https://learn.microsoft.com/powershell/scripting/install/installing-powershell-on-linux). Then run `pwsh`.

## Prerequisites

- PowerShell 7+ (`pwsh`). See [PowerShell 7+](#powershell-7).
- [PSSailpoint](https://www.powershellgallery.com/packages/PSSailpoint) module
- Named environment in `~/.sailpoint/config.yaml` plus `SAIL_*` env vars or a local `config.json`
- Operator PAT with rights to manage sources, entitlements, source apps, and roles

## Usage

Dry run (no tenant writes):

```powershell
cd "ISC/Demo Data"
./Demo` Data.ps1 -Environment emea-tes-team -WhatIf
```

Apply (skip existing objects):

```powershell
./Demo` Data.ps1 -Environment emea-tes-team
```

Reconcile existing objects:

```powershell
./Demo` Data.ps1 -Environment emea-tes-team -ExistingItemAction Update
```

Optional owner override:

```powershell
./Demo` Data.ps1 -Environment emea-tes-team -OwnerId <identity-id>
```

### Offline tests

```powershell
pwsh -File "./tests/Test-DemoData.ps1"
```

## Bootstrap order

1. Create or reuse Delimited File sources and upload/import entitlement CSVs
2. Attach a **Create Account** provisioning policy (maps `uid`/`displayName` and profile fields)
3. Aggregate entitlements (required before roles can resolve entitlement ids)
4. Create 10 requestable **Customer 360** access profiles
5. Create source applications
6. Create standard title and department roles with entitlements attached directly
7. Create five requestable **SoD Demo** roles (each bundles both sides of one SoD policy)
8. Create dimensional **Workplace User** role, then city dimensions
9. Create / update **SoD mitigating controls**, then conflicting-access **SoD policies**, from `config/demo-sod-policies.json`

If entitlements are not yet searchable after import, the script reports `missing` / `manual` rows. Re-aggregate, then re-run with `-ExistingItemAction Update`.

## SoD policies

Twenty-one preventive **CONFLICTING_ACCESS_BASED** policies cover Finance, HR/Payroll, Security/IT, Engineering, and Supply chain. Each policy is an entitlement-vs-entitlement conflict owned by **slpt.services**, with manager violation assignment. Allowed mitigating controls are assigned as `allowedControls` with type `COMPENSATING_CONTROL`.

| ID | Left entitlement(s) | Right entitlement(s) | Associated roles | Allowed controls |
| --- | --- | --- | --- | --- |
| SOD-FIN-01 | Invoice Settlement Queue | Vendor Payment Release | Accounts Payable Analyst *(same-role bundle)* | Manager dual review, Treasury dual control, Remediate |
| SOD-FIN-02 | Vendor Master Desk | Vendor Payment Release | Accounting Department ↔ Accounts Payable Analyst | Manager dual review, Treasury dual control, Remediate |
| SOD-FIN-03 | Vendor Payment Release | Bank Portal Access | Accounts Payable Analyst ↔ Treasury Analyst; **SoD Demo — Payment Release and Bank Portal** | Treasury dual control, Manager dual review, Remediate |
| SOD-FIN-04 | Credit Memo Desk | Cash App Desk | Accounts Receivable Analyst ↔ AR Accounting Manager | Manager dual review, Remediate |
| SOD-FIN-05 | Ledger Close Desk | Audit Workpaper Desk | Accounting Department ↔ Internal Auditor | Audit independence attestation, Remediate |
| SOD-FIN-06 | ERP Config Desk | Control Test Desk | Financial Systems Analyst ↔ Internal Auditor | Audit independence attestation, Remediate |
| SOD-FIN-07 | Invoice Settlement Queue, Vendor Payment Release | Collections Queue, Credit Memo Desk | Accounts Payable Analyst ↔ Accounts Receivable Analyst | Manager dual review, Remediate |
| SOD-HR-01 | Payroll Run Desk | Comp Band Desk | Payroll Analyst I ↔ Compensation; **SoD Demo — Payroll Run and Compensation Bands** | Compensation committee exception, Manager dual review, Remediate |
| SOD-HR-02 | Payroll Run / Exception / Calendar desks | Equity Plan Desk | Payroll Analyst I, Senior Payroll Analyst, Payroll Manager ↔ Compensation & Benefits Manager | Compensation committee exception, Remediate |
| SOD-HR-03 | Offer Desk | Payroll Calendar Desk | Employment Manager ↔ Payroll Manager | Compensation committee exception, Manager dual review, Remediate |
| SOD-HR-04 | ER Case Desk | Payroll Exception Desk | Employee Relations Manager ↔ Senior Payroll Analyst | Manager dual review, Remediate |
| SOD-SEC-01 | Domain Ops Console | Audit Workpaper Desk | Windows Administrator ↔ Internal Auditor; **SoD Demo — Domain Admin and Audit Workpapers** | Audit independence attestation, Remediate |
| SOD-SEC-02 | Mainframe Access Desk | Audit Plan Desk | RACF Security Administrator ↔ Internal Audit Manager | Audit independence attestation, Remediate |
| SOD-SEC-03 | Firewall Change Desk | Control Blueprint Desk | Network Systems Administrator ↔ Security Architect | Privileged change with CAB approval, Remediate |
| SOD-SEC-04 | Schema Change Desk | Backup Restore Desk | Oracle Administrator ↔ SQL Server Administrator | Privileged change with CAB approval, Remediate |
| SOD-ENG-01 | Hotfix Desk | Release Signoff Desk | Production Developer II ↔ QA Analyst; **SoD Demo — Production Hotfix and QA Signoff** | Privileged change with CAB approval, Manager dual review, Remediate |
| SOD-ENG-02 | Build Pipeline Gate | Release Signoff Desk | Engineering Department ↔ QA Analyst | Privileged change with CAB approval, Remediate |
| SOD-ENG-03 | Staging Code Bench | Staging Release Board | Staging Developer I ↔ Staging Manager | Privileged change with CAB approval, Manager dual review, Remediate |
| SOD-SCM-01 | Purchase Requisition Desk | Contract Desk | Procurement Buyer ↔ Procurement Manager; **SoD Demo — Requisition and Contract Desks** | Manager dual review, Remediate |
| SOD-SCM-02 | Inbound Dock Desk | Stock Movement Desk | Receiving Analyst ↔ Inventory Department | Blind count with second verifier, Manager dual review, Remediate |
| SOD-SCM-03 | Stock Movement Desk | Cycle Count Desk | Inventory Department *(same-role bundle)* | Blind count with second verifier, Manager dual review, Remediate |

**Same-role bundles:** `SOD-FIN-01` and `SOD-SCM-03` will violate for every assignee of those birthright roles until the entitlements are split onto separate roles. Five requestable **SoD Demo** roles also bundle both sides of `SOD-FIN-03`, `SOD-HR-01`, `SOD-SEC-01`, `SOD-ENG-01`, and `SOD-SCM-01`; each role description names the policy violation.

Workplace / city entitlements are intentionally excluded (not meaningful SoD boundaries).

## Mitigating controls

Seven Active SOD Controls (experimental `/controls/v1`) are available for violation owners:

| ID | Name | Type | Expiration | Typical use |
| --- | --- | --- | --- | --- |
| CTRL-MGR-DUAL | Manager dual review | Mitigation | 14d | General manager attestation |
| CTRL-TREASURY | Treasury dual control | Mitigation | 7d | Payment / bank portal conflicts |
| CTRL-AUDIT | Audit independence attestation | Mitigation | 30d | Audit vs operational / privileged access |
| CTRL-CAB | Privileged change with CAB approval | Mitigation | 7d | Change-controlled privileged conflicts |
| CTRL-COMP | Compensation committee exception | Mitigation | 30d | Payroll / compensation conflicts |
| CTRL-BLIND | Blind count with second verifier | Mitigation | 14d | Inventory receiving / movement conflicts |
| CTRL-REMEDIATE | Remediate conflicting access | Remediation | 30d | Remove one side of the conflict |

## Post-bootstrap checklist

- Entitlement aggregation completed on all three sources
- Each delimited source has a Create Account provisioning policy (`uid`/`displayName` + profile fields)
- Title and department roles list the expected capability entitlements (no intermediate access profiles)
- Title and department roles show STANDARD membership with `active` plus department `EQUALS` / titleHistory `CONTAINS [value]`
- Five requestable **SoD Demo** roles exist; each description names the policy it violates
- Workplace User is dimensional, carries the **Workplace User** entitlement, and has eleven city dimensions (NERM locations; SuccessFactors active identities have no city)
- Set dimension criteria to **city** on Workplace User in the UI (the roles API accepts `dimensionSchema` but does not persist it on this tenant)
- SoD policies from `demo-sod-policies.json` exist and are **ENFORCED**
- Mitigating controls exist and each policy lists the expected **allowed controls**
- Identity processing has run; sample active Employee/Contractor identities receive Workplace User and matching city access

## Notes

- Role membership evaluation is asynchronous after identity processing.
- SoD violation detection follows policy scheduling / identity refresh.
- Entitlement names are intentional capability labels (for example Accounts Payable Analyst → `Invoice Settlement Queue` / `Vendor Payment Release`).
- Source apps and SOD Controls use experimental APIs (`X-SailPoint-Experimental`).
- Objects are owned by **slpt.services** by default (override with `-OwnerId`).
- Cleanup is manual: delete SoD policies, controls, roles, dimensions, source apps, and sources in reverse dependency order if you need to remove the sample.
