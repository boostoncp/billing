# BoostonCP Central License Reseller Provisioning Module for WHMCS

**Version:** 2.0.0 (Enterprise Production)  
**Author:** BoostonCP Core Engineering Team  
**Compatibility:** WHMCS v8.x, v9.x | PHP 7.4 - PHP 8.3

---

## 🚀 Overview

The **BoostonCP License Reseller Provisioning Module** allows web hosting providers, cloud operators, and enterprise agencies to seamlessly resell and automate BoostonCP Master Server Licenses directly from their existing WHMCS billing system.

With zero human intervention required:
1. **Client places order & pays invoice** in WHMCS.
2. WHMCS calls the BoostonCP Central License API (`/api/order_api.php`).
3. An authentic **BST-API-XXXXXXXX** license key is provisioned instantly.
4. Partner discounted wholesale pricing is automatically applied to your reseller account balance.
5. The client is immediately presented with their License Key, IP/Domain binding, and 1-Line Server Installation command in their WHMCS Client Area!

---

## 📦 Directory Structure

Upload the `boostoncp_license` folder to your WHMCS server:
```
whmcs_root/
└── modules/
    └── servers/
        └── boostoncp_license/
            ├── boostoncp_license.php    (Core Provisioning Engine)
            ├── license_view.tpl        (Ultra-Modern Client Area Template)
            └── README.md               (Documentation)
```

---

## ⚙️ Installation & Configuration Steps

### Step 1: Upload the Module
Upload the `boostoncp_license` directory to `WHMCS_ROOT/modules/servers/boostoncp_license/`.

### Step 2: Create / Configure Your Product in WHMCS
1. In your WHMCS Admin Portal, navigate to **Configuration > System Settings > Products/Services**.
2. Click **Create a New Product**.
   - **Product Type:** `Other` (or `Dedicated/VPS Server`)
   - **Product Group:** e.g., *BoostonCP Licenses* or *Addons*
   - **Product Name:** e.g., *BoostonCP Master Server License*
3. Switch to the **Module Settings** tab:
   - **Module Name:** Select **BoostonCP License Reseller**
   - **Central API Endpoint:** `https://boostoncp.com/api/order_api.php`
   - **Partner API Key:** Enter your BoostonCP Partner API Key (retrieved from *BoostonCP Client Portal > Partner Program > API Keys*).
   - **License Tier / Plan:** Select your desired license tier from the dropdown (the module auto-fetches your live tiers and current reseller balance!).
   - **Billing Cycle Mapping:** Set to `Auto-Detect from WHMCS Order Cycle`.
   - **Allow Client IP Reissue:** Checked (`Yes`).
4. Set **Automatically setup the product as soon as the first payment is received**.
5. Click **Save Changes**.

### Step 3: Configure Custom Fields (Optional but Recommended)
On the **Custom Fields** tab of your product:
- **Field Name:** `Server IP`
- **Field Type:** `Text Box`
- **Description:** `Enter the public IPv4 address of your target VPS or Dedicated server.`
- **Validation:** `/^([0-9]{1,3}\.){3}[0-9]{1,3}$/`
- **Show on Order Form:** Checked
- **Required Field:** Checked

*(Optional)* You can also add a field named `License Key` if you wish to display it as a separate product custom field (the module will automatically populate it upon provisioning).

---

## 🛠️ Supported Lifecycle Actions

| WHMCS Trigger | Module Action | Central API Call |
| :--- | :--- | :--- |
| **Payment Received / Admin Create** | `CreateAccount` | Generates a new `BST-API-XXXXXXXX` key, binds server IP/domain, deducts partner wholesale balance, activates license. |
| **Invoice Unpaid / Admin Suspend** | `SuspendAccount` | Suspends license key across BoostonCP global verification nodes. |
| **Invoice Paid / Admin Unsuspend** | `UnsuspendAccount`| Reactivates license key instantly. |
| **Cancellation / Admin Terminate** | `TerminateAccount`| Revokes and deletes license key permanently. |
| **Recurring Payment** | `Renew` | Extends validity by 30/90/180/365 days. |
| **Change IP / Reissue** | `ClientArea` / `AdminReissue` | Updates server IPv4 address binding in real-time. |

---

## 🔒 Security
- All communications are strictly encrypted using TLS 1.3 over HTTPS with peer and host verification.
- Client Area reissue forms are fully guarded against CSRF vulnerabilities.
