# 📦 Vendor Return Request Magento 2 Module

This Magento 2 extension allows customers to submit product return requests via their account. Admins can view, approve, reject, and track these requests with ease through the backend grid interface.

---

## ✅ Installation

### Manual Installation

```bash
Step I   : Create a new folder named `code` under `app` if it does not already exist.
Step II  : Extract `Vendor_ReturnRequest.zip` and place the contents into `app/code/Vendor/ReturnRequest`.
Step III : Run the following CLI commands:

php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
php bin/magento indexer:reindex
php bin/magento cache:flush
```

##✅ Key Features

- **📝 Customer Return Form**  
  Customers can submit return requests from their "My Account" section with ease.

- **🗂️ Admin Return Request Grid**  
  Manage requests with filters, bulk actions (approve/reject), and detailed request views.

- **🔄 Status Tracking**  
  Track request status changes with optional admin comments for transparency.

- **📧 Email Notifications**  
  Automatic emails to admins when new requests are submitted (configurable).

- **📎 Attachment Support**  
  Customers can upload images (e.g., damaged products) during submission.

- **🔐 ACL Permissions**  
  Role-based access control for admin actions (view, approve, reject).

- **📦 UI Components**  
  Magento-standard `ui_component` grid for seamless admin listing integration.

- **🧩 Configurable Settings**  
  Toggle email notifications, set recipients, and customize other options via Admin Panel.

- **🔧 Service-Oriented Design**  
  Modular services (Logger, Email, Request Handler) for maintainability and reusability.

---

##⚙️ Admin Configuration Path
```
Stores > Configuration > Sales > Return Request Configuration
```
Options:

✅ Enable Admin Email Notification

📧✅ Admin Notification Email Address


##🗂️ Module Directory Structure
```
Vendor/
└── ReturnRequest/
    ├── Api/
    │   └── RefundProcessorInterface.php
    │
    ├── Block/
    │   └── Customer/Request/
    │       ├── Form.php
    │       ├── Index.php
    │       └── View.php
    │
    ├── Controller/
    │   ├── Adminhtml/Request/
    │   │   ├── Index.php
    │   │   ├── InlineEdit.php
    │   │   ├── MassApprove.php
    │   │   └── MassReject.php
    │   └── Customer/
    │       ├── Index.php
    │       ├── NewAction.php
    │       ├── Save.php
    │       └── View.php
    │
    ├── etc/
    │   ├── adminhtml/
    │   │   ├── menu.xml
    │   │   ├── routes.xml
    │   │   └── system.xml
    │   ├── frontend/routes.xml
    │   ├── acl.xml
    │   ├── db_schema.xml
    │   ├── di.xml
    │   ├── email_templates.xml
    │   └── module.xml
    │
    ├── Model/
    │   ├── ResourceModel/
    │   └── Source/
    │       ├── RefundProcessor.php
    │       ├── Request.php
    │       └── StatusHistory.php
    │
    ├── Service/
    │   ├── EmailService.php
    │   ├── HistoryService.php
    │   ├── LoggerService.php
    │   └── RequestService.php
    │
    ├── Ui/
    │   ├── Component/Listing/Column/Request/
    │   │   ├── Actions.php
    │   │   ├── OrderId.php
    │   │   ├── Reason.php
    │   │   └── Status.php
    │   └── DataProvider/Request/DataProvider.php
    │
    ├── view/
    │   ├── adminhtml/
    │   │   ├── layout/returnrequest_request_index.xml
    │   │   └── ui_component/returnrequest_request_listing.xml
    │   ├── base/
    │   │   ├── web/js/grid/modal/
    │   │   └── template/grid/
    │   └── frontend/
    │       ├── email/new_request_admin_template.html
    │       ├── layout/
    │       │   ├── customer_account.xml
    │       │   ├── returnrequest_customer_index.xml
    │       │   ├── returnrequest_customer_new.xml
    │       │   └── returnrequest_customer_view.xml
    │       ├── templates/customer/
    │       │   ├── form.phtml
    │       │   ├── index.phtml
    │       │   └── view.phtml
    │       └── web/
    │           ├── css/
    │           │   ├── return.css
    │           │   └── return_view.css
    │           └── js/
    │               └── file-upload-validator.js
    │
    ├── composer.json
    ├── README.md
    └── registration.php
```


## 📄 Helpful Documentation

For a detailed guide with screenshots and complete workflow:

📘 **View Full Documentation:**  
👉 [Return Request Module Guide (Google Docs)](https://docs.google.com/document/d/1H8Lcoj1qWYPPuUDkxxYpvHPIA5vaVKaJA8vxRkPkaPc/edit?tab=t.0)

This includes:

- ✅ Setup instructions with screenshots  
- 🔄 Return request submission flow  
- 🛠️ Admin management interface  
- 📧 Notification email configuration  
- 📁 File upload guide  
- 🎨 UI screenshots and layout

...


