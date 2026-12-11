# مخطط قاعدة البيانات (ERD) — نظام تحليل تمويل المشروعات الصغيرة وريادة الأعمال

## 1. نظرة عامة على التصميم
تتكون قاعدة البيانات من **17 جدولًا مترابطًا** (8 جداول أساسية لتمويل المشروعات + 9 جداول تشغيلية للتحقق القانوني والبنكي ومتابعة السداد والمراسلات والإشعارات والمرفقات والإيرادات والأمان) باستخدام المفاتيح الأساسية (`PRIMARY KEY`) والمفاتيح الأجنبية (`FOREIGN KEY`) بترميز `utf8mb4_unicode_ci`.

---

## 2. مخطط العلاقات (Entity Relationship Diagram)

```mermaid
erDiagram
    FINANCING_ENTITIES ||--o{ USERS : "employs (entity_rep)"
    USERS ||--o{ PROJECTS : "owns"
    USERS ||--o{ FUNDING_REQUESTS : "submits"
    USERS ||--o{ FUNDING_REQUESTS : "assigned_analyst"
    PROJECTS ||--o{ FUNDING_REQUESTS : "requests_funding"
    FINANCING_ENTITIES ||--o{ FUNDING_REQUESTS : "receives"
    FUNDING_REQUESTS ||--o| FINANCIAL_ANALYSES : "analyzed_by"
    USERS ||--o{ FINANCIAL_ANALYSES : "writes"
    PROJECTS ||--o{ EXPENSES : "incurs"
    USERS ||--o{ EXPENSES : "records"
    FUNDING_REQUESTS ||--o| FINANCING_DECISIONS : "results_in"
    USERS ||--o{ FINANCING_DECISIONS : "issues"
    FINANCING_ENTITIES ||--o{ FINANCING_DECISIONS : "owns_decision"
    USERS ||--o{ ACTIVITY_LOGS : "performs"

    USERS {
        int id PK
        varchar full_name
        varchar email UK
        varchar phone
        varchar password_hash
        enum role "admin, project_owner, analyst, entity_rep"
        int financing_entity_id FK "nullable"
        varchar job_title
        varchar national_id
        varchar city
        enum status "active, inactive"
        timestamp created_at
        timestamp updated_at
    }

    FINANCING_ENTITIES {
        int id PK
        varchar name
        varchar entity_type
        varchar contact_person
        varchar email
        varchar phone
        varchar address
        varchar financing_types
        decimal min_amount
        decimal max_amount
        decimal annual_rate_percent
        int max_term_months
        text conditions
        enum status "active, inactive"
        timestamp created_at
        timestamp updated_at
    }

    PROJECTS {
        int id PK
        int user_id FK
        varchar name
        text description
        varchar sector
        varchar location
        date established_date
        decimal capital
        decimal revenues
        decimal costs
        decimal net_profit
        int employees_count
        enum status "active, under_study, funded, archived"
        timestamp created_at
        timestamp updated_at
    }

    FUNDING_REQUESTS {
        int id PK
        varchar request_code UK
        int project_id FK
        int user_id FK
        int financing_entity_id FK
        int assigned_analyst_id FK "nullable"
        decimal requested_amount
        int repayment_months
        text purpose
        date request_date
        enum status "pending, under_study, analyzed, approved, conditional, rejected, cancelled"
        text notes
        timestamp created_at
        timestamp updated_at
    }

    FINANCIAL_ANALYSES {
        int id PK
        int funding_request_id FK "unique"
        int analyst_id FK
        decimal total_revenues
        decimal total_expenses
        decimal net_profit
        decimal profit_margin
        decimal existing_obligations
        decimal debt_to_income_ratio
        int repayment_capacity_score
        enum repayment_capacity_level "high, medium, low"
        enum risk_level "low, medium, high"
        decimal expected_monthly_installment
        decimal assumed_annual_rate
        enum recommendation "strongly_recommend, recommend_with_conditions, defer, reject"
        text analyst_notes
        tinyint visible_to_owner
        date analysis_date
        timestamp created_at
        timestamp updated_at
    }

    EXPENSES {
        int id PK
        int project_id FK
        int recorded_by FK
        varchar expense_type
        decimal amount
        date expense_date
        text description
        timestamp created_at
        timestamp updated_at
    }

    FINANCING_DECISIONS {
        int id PK
        int funding_request_id FK "unique"
        int entity_rep_id FK
        int financing_entity_id FK
        enum decision "approved, conditional, rejected"
        decimal approved_amount
        int approved_months
        decimal annual_rate_percent
        date decision_date
        text decision_notes
        text conditions_text
        timestamp created_at
        timestamp updated_at
    }

    ACTIVITY_LOGS {
        int id PK
        int user_id FK "nullable"
        varchar action
        varchar entity_type
        int entity_id
        text details
        varchar ip_address
        timestamp created_at
    }

    REVENUES {
        int id PK
        int project_id FK
        int recorded_by FK
        varchar revenue_source
        decimal amount
        date revenue_date
        text description
    }

    CUSTOMER_KYC {
        int id PK
        int user_id FK "unique"
        date national_id_expiry
        varchar full_address
        varchar bank_name
        varchar iban
        tinyint legal_consent
        enum verification_status "pending, verified, incomplete, rejected"
    }

    PROJECT_LEGAL_DOCS {
        int id PK
        int project_id FK "unique"
        varchar legal_form
        varchar commercial_register_no
        varchar tax_card_no
        varchar guarantee_type
        varchar cr_document_file
        varchar tax_document_file
        varchar tax_return_file
        varchar monthly_income_proof_file
        varchar capital_proof_file
        varchar guarantee_document_file
        enum premise_type "owned, leased"
        enum verification_status "pending, verified, incomplete, rejected"
    }

    REQUEST_ATTACHMENTS {
        int id PK
        int funding_request_id FK
        int uploaded_by FK
        varchar title
        varchar original_name
        varchar stored_name
    }

    NOTIFICATIONS {
        bigint id PK
        int user_id FK
        varchar title
        text message
        tinyint is_read
    }

    CONTACT_MESSAGES {
        int id PK
        varchar name
        varchar email
        varchar subject
        tinyint is_read
    }

    PASSWORD_RESETS {
        int id PK
        int user_id FK
        varchar token_hash UK
        datetime expires_at
    }
```

### الجداول التكميلية للأمان والتحقق القانوني (Tables 9–15)
| الجدول | الغرض | العلاقة الأساسية |
|---|---|---|
| `notifications` | إشعارات فورية داخل النظام للمستخدمين | `users (1 : N)` |
| `request_attachments` | مستندات ومرفقات طلبات التمويل | `funding_requests (1 : N)` |
| `revenues` | سجل الإيرادات التفصيلية بالتاريخ | `projects (1 : N)` |
| `contact_messages` | رسائل التواصل الواردة من الزوار | مستقل (يديره `admin`) |
| `password_resets` | رموز استعادة كلمة المرور المؤقتة | `users (1 : N)` |
| `customer_kyc` | بيانات الهوية والبطاقة والحساب البنكي والموافقة القانونية للعميل | `users (1 : 1)` |
| `project_legal_docs` | السجل التجاري والبطاقة الضريبية ومستندات الدخل ورأس المال والضمان | `projects (1 : 1)` |
| `loan_repayments` | متابعة سداد الأقساط الفعلية والتحصيل بعد الموافقة | `funding_requests (1 : N)` |
| `request_comments` | المراسلات والتعليقات داخل طلب التمويل (عامة وداخلية) | `funding_requests (1 : N)` |

---

## 3. تفاصيل العلاقات الأساسية (Relationships & Cardinality)

| العلاقة | النوع | المفتاح الأجنبي | سلوك التكامل المرجعي |
|---|---|---|---|
| `financing_entities` → `users` | `1 : N` | `users.financing_entity_id` | `ON DELETE SET NULL` (لربط ممثل جهة التمويل بجهته) |
| `users` → `projects` | `1 : N` | `projects.user_id` | `ON DELETE CASCADE` (المستخدم الواحد يمتلك عدة مشروعات) |
| `projects` → `funding_requests` | `1 : N` | `funding_requests.project_id` | `ON DELETE CASCADE` (المشروع الواحد له عدة طلبات تمويل) |
| `users` → `funding_requests` | `1 : N` | `funding_requests.user_id` و `assigned_analyst_id` | `RESTRICT` / `SET NULL` |
| `financing_entities` → `funding_requests` | `1 : N` | `funding_requests.financing_entity_id` | `ON DELETE RESTRICT` (جهة التمويل تستقبل عدة طلبات) |
| `funding_requests` → `financial_analyses` | `1 : 1` | `financial_analyses.funding_request_id` (`UNIQUE`) | `ON DELETE CASCADE` (كل طلب تمويل له تحليل مالي مرتبط به) |
| `projects` → `expenses` | `1 : N` | `expenses.project_id` | `ON DELETE CASCADE` (المشروع الواحد يحتوي على عدة مصروفات) |
| `funding_requests` → `financing_decisions` | `1 : 1` | `financing_decisions.funding_request_id` (`UNIQUE`) | `ON DELETE CASCADE` (طلب التمويل له قرار تمويل واحد نهائي) |
| `users` → `activity_logs` | `1 : N` | `activity_logs.user_id` | `ON DELETE SET NULL` (سجل تدقيق للعمليات والأمان) |

---

## 4. المعادلات والافتراضات المالية الموثقة
1. **فترة الأساس المالية**: تُسجل `revenues` و `costs` على مستوى المشروع كقيمة **شهرية تقديرية**، وتُدمج مع متوسط المصروفات المسجلة أو إجمالي مصروفات المشروع في التحليل المالي مع توضيح ذلك للمحلل.
2. **صافي الربح**: `صافي الربح = إجمالي الإيرادات - إجمالي المصروفات`
3. **هامش الربح (%)**: `(صافي الربح ÷ إجمالي الإيرادات) × 100` (ويكون `0` إذا كانت الإيرادات صفرًا).
4. **القسط الشهري المتوقع (صيغة الاستهلاك الثابت PMT)**:
   - إذا كان معدل العائد/الفائدة السنوي الافتراضي $r_{annual} > 0$:
     $$r = \frac{r_{annual}}{12 \times 100}, \quad PMT = P \times \frac{r (1 + r)^n}{(1 + r)^n - 1}$$
   - وإذا كان $r_{annual} = 0$ (تمويل بدون عائد): $PMT = \frac{P}{n}$
   - الافتراض الافتراضي لمعدل العائد مأخوذ من `financing_entities.annual_rate_percent` (أو **12% سنويًا** كافتراض استرشادي إذا لم يُحدد).
5. **نسبة الالتزامات (%)**:
   $$\text{نسبة الالتزامات} = \frac{\text{القسط الشهري المتوقع} + \text{الالتزامات الشهرية القائمة}}{\text{إجمالي الإيرادات الشهرية}} \times 100$$
6. **تنويه مهم**: جميع المؤشرات الحسابية والتقديرية في التحليل المالي هي **مؤشرات استرشادية لدعم القرار** وليست قرار تمويل رسميًا أو التزامًا تعاقديًا، والقرار الرسمي يصدر حصرًا عبر جدول `financing_decisions` من ممثل جهة التمويل أو مدير النظام.
