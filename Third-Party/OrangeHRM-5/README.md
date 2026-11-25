# SailPoint ISC Integration for OrangeHRM 5

## Overview

This directory contains the modernized integration between **OrangeHRM 5.x** (specifically verified against OrangeHRM OS 5.9) and **SailPoint Identity Security Cloud (ISC)** / **IdentityIQ (IIQ)**.

Unlike legacy OrangeHRM 4.x (which relied on monkey-patching Symfony 1.4 forms and actions), OrangeHRM 5.x is built on modern Symfony HttpKernel, Doctrine ORM, and PSR-4 architecture. This integration leverages OrangeHRM 5's native **Event Dispatcher** framework to trigger ISC account aggregations cleanly upon employee lifecycle changes, without altering core employee domain or form models.

---

## 1. Live Issue & Root Cause Analysis

### The Symptom
When saving employee changes from the OrangeHRM 5 web UI (or via `PUT /api/v2/pim/employees/{id}/personal-details`), the application returned:
```json
HTTP/1.0 500 Internal Server Error
{"error":{"status":"500","message":"Unexpected Error Occurred"}}
```
However, any changes that succeeded or triggered background operations successfully initiated the ISC source aggregation.

### The Root Cause
In `OrangeHRM\Pim\Api\EmployeePersonalDetailAPI`:
1. The Vue frontend client sends `null` for unselected or unpopulated optional fields (`maritalStatus`, `otherId`, `drivingLicenseNo`, `nickname`, `ssnNumber`, `sinNumber`).
2. The validation schema in `getValidationRules()` properly defines these parameters with `notRequiredParamRule(..., true)` which explicitly permits `null`.
3. However, the `update()` controller method called:
   ```php
   $employee->setMaritalStatus(
       $this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_MARTIAL_STATUS)
   );
   ```
   Calling `getString()` on a parameter whose value is `null` throws an exception, resulting in an unhandled 500 error.

### The Fix
In [`EmployeePersonalDetailAPI.php`](src/plugins/orangehrmPimPlugin/Api/EmployeePersonalDetailAPI.php), all optional string fields were updated to use `getStringOrNull()`:
- `self::PARAMETER_OTHER_ID`
- `self::PARAMETER_DRIVING_LICENSE_NO`
- `self::PARAMETER_MARTIAL_STATUS`
- `self::PARAMETER_NICKNAME`
- `self::PARAMETER_SSN_NUMBER`
- `self::PARAMETER_SIN_NUMBER`

---

## 2. Event-Driven Architecture (OrangeHRM 5 vs v4)

| Aspect | Legacy (OrangeHRM 4.x) | Modern (OrangeHRM 5.x) |
| :--- | :--- | :--- |
| **Framework** | Symfony 1.4 / PHP 5/7 | Symfony HttpKernel / PHP 8.x |
| **Hook Mechanism** | Injected `AddEmployeeForm::callIIQ()` across 9 form & action files | Dedicated Event Subscriber (`SailPointIscSubscriber`) |
| **Coupling** | High: tightly coupled to UI form submissions | Decoupled: listens to domain events (`pim.employee_*`) |
| **Maintenance** | Difficult across OrangeHRM version upgrades | Clean: single subscriber registration in plugin config |

### Subscribed Events
`OrangeHRM\Pim\Subscriber\SailPointIscSubscriber` listens to:
- `EmployeeEvents::EMPLOYEE_ADDED` (`pim.employee_added`): Triggered when a new employee is created.
- `EmployeeEvents::EMPLOYEE_SAVED` (`pim.employee_saved`): Triggered when employee personal, job, or contact details are updated.
- `EmployeeEvents::EMPLOYEES_DELETED` (`pim.employees_deleted`): Triggered when employees are removed.

---

## 3. Cloudflare Access SSO Support

On live deployments protected by Cloudflare Access / Zero Trust tunnels, [`AuthenticationSubscriber.php`](src/plugins/orangehrmAuthenticationPlugin/Subscriber/AuthenticationSubscriber.php) inspects the `Cf-Access-Authenticated-User-Email` header. If present, it maps the incoming identity to the administrative user session to provide seamless SSO access into OrangeHRM.

---

## 4. Configuration: `orangeIIQ.ini`

The subscriber resolves configuration by checking the following locations in order:
1. Environment variable `ORANGE_IIQ_INI`
2. `C:\Users\Administrator.SERI\Documents\orangeIIQ.ini` (standard DemoHub/SERI Windows path)
3. Application root (`orangeIIQ.ini`)
4. System temporary directory (`sys_get_temp_dir() . '/orangeIIQ.ini'`)

### Sample Configuration
```ini
; Master switch to enable or disable integration calls (true / false)
enabled=true

; Integration mode: IDN (Identity Security Cloud) or IIQ (IdentityIQ)
mode=IDN

; --- Identity Security Cloud (ISC / IDN) Configuration ---
domain=company24509-poc
; Optional: explicit API base URL
; base_url=https://company24509-poc.api.identitynow-demo.com

client_id=<your_pat_client_id>
client_secret=<your_pat_client_secret>
source_id=16174a3603db4750b0b126104524f6ae

; --- IdentityIQ Configuration (when mode=IIQ) ---
; url=http://seri.sailpointdemo.com:8080/identityiq
; username=spadmin
; password=admin
```

---

## 5. Deployment Mapping

To deploy these changes to an active OrangeHRM 5 installation (e.g. `C:\xampp\htdocs\orangehrm`):

| Repository Source | Target Location | Description |
| :--- | :--- | :--- |
| `src/plugins/orangehrmPimPlugin/Api/EmployeePersonalDetailAPI.php` | `src/plugins/orangehrmPimPlugin/Api/EmployeePersonalDetailAPI.php` | Fixes the 500 error when saving nullable fields. |
| `src/plugins/orangehrmPimPlugin/Subscriber/SailPointIscSubscriber.php` | `src/plugins/orangehrmPimPlugin/Subscriber/SailPointIscSubscriber.php` | Event subscriber triggering ISC aggregation. |
| `src/plugins/orangehrmPimPlugin/config/PimPluginConfiguration.php` | `src/plugins/orangehrmPimPlugin/config/PimPluginConfiguration.php` | Registers `SailPointIscSubscriber` in Symfony container. |
| `src/plugins/orangehrmAuthenticationPlugin/Subscriber/AuthenticationSubscriber.php` | `src/plugins/orangehrmAuthenticationPlugin/Subscriber/AuthenticationSubscriber.php` | Cloudflare Access authentication subscriber. |
| `orangeIIQ.ini` | `C:\Users\Administrator.SERI\Documents\orangeIIQ.ini` | Integration credentials and target source ID. |
