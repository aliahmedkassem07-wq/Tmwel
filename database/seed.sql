-- ============================================================================
-- بيانات تجريبية واقعية لنظام تحليل تمويل المشروعات الصغيرة وريادة الأعمال
-- ملاحظة: بعد استيراد هذا الملف، قم بتشغيل setup.php لتوليد كلمات المرور المشفرة
-- عبر دالة password_hash() الرسمية في PHP (كلمة المرور التجريبية: Tamweel@2026).
-- ============================================================================

USE `tamweel_analytics`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `request_comments`;
TRUNCATE TABLE `loan_repayments`;
TRUNCATE TABLE `project_legal_docs`;
TRUNCATE TABLE `customer_kyc`;
TRUNCATE TABLE `password_resets`;
TRUNCATE TABLE `contact_messages`;
TRUNCATE TABLE `revenues`;
TRUNCATE TABLE `request_attachments`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `activity_logs`;
TRUNCATE TABLE `financing_decisions`;
TRUNCATE TABLE `financial_analyses`;
TRUNCATE TABLE `expenses`;
TRUNCATE TABLE `funding_requests`;
TRUNCATE TABLE `projects`;
TRUNCATE TABLE `users`;
TRUNCATE TABLE `financing_entities`;

-- 1. جهات التمويل
INSERT INTO `financing_entities`
(`id`, `name`, `entity_type`, `contact_person`, `email`, `phone`, `address`, `financing_types`, `min_amount`, `max_amount`, `annual_rate_percent`, `max_term_months`, `conditions`, `status`)
VALUES
(1, 'بنك تنمية المشروعات الصغيرة', 'بنك تمويل متخصص', 'أ. طارق المنصور', 'sme@devbank.example', '01001112233', 'القاهرة - وسط البلد، شارع قصر النيل', 'تمويل رأسمال عامل، تمويل آلات ومعدات، توسع تشغيلي', 25000.00, 1500000.00, 11.50, 60, 'سجل تجاري ساري، دراسة جدوى أو قوائم مالية لآخر 6 أشهر، ألا تتجاوز نسبة الالتزامات 45%.', 'active'),
(2, 'صندوق رواد المستقبل للتمويل', 'صندوق تمويل تنموي', 'م. سارة العتيبي', 'funding@ruwadfund.example', '01122334455', 'الجيزة - المهندسين، محور 26 يوليو', 'قروض ميسرة، تمويل تأسيسي، تمويل تقني', 10000.00, 500000.00, 8.00, 48, 'خطة عمل واضحة، هامش ربح تشغيلي موجب أو خطة تعادل خلال 12 شهرًا.', 'active'),
(3, 'شركة نماء للتمويل متناهي الصغر', 'شركة تمويل مرخصة', 'أ. خالد الشريف', 'credit@namaafin.example', '01233445566', 'الإسكندرية - سموحة، برج الأعمال', 'تمويل قصير الأجل، تمويل مخزون، تمويل تشغيلي سريع', 5000.00, 250000.00, 14.00, 36, 'نشاط قائم منذ 3 أشهر على الأقل، فواتير مصروفات وإيرادات موثقة.', 'active');

-- 2. المستخدمون (يتم تحديث password_hash تلقائيًا بواسطة setup.php)
INSERT INTO `users`
(`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `financing_entity_id`, `job_title`, `national_id`, `city`, `status`)
VALUES
(1, 'د. أحمد عبد الرحمن', 'admin@tamweel.local', '01010000001', 'NEEDS_SETUP_PHP_HASH', 'admin', NULL, 'مدير النظام والمشرف العام', '28901011234561', 'القاهرة', 'active'),
(2, 'محمد حسن السعيد', 'owner1@tamweel.local', '01010000002', 'NEEDS_SETUP_PHP_HASH', 'project_owner', NULL, 'مؤسس مصنع تعبئة وتغليف', '29205121234562', 'العاشر من رمضان', 'active'),
(3, 'سلمى إبراهيم فؤاد', 'owner2@tamweel.local', '01010000003', 'NEEDS_SETUP_PHP_HASH', 'project_owner', NULL, 'مؤسسة علامة تجارية غذائية', '29508191234563', 'الإسكندرية', 'active'),
(4, 'أ. كريم محمود نصار', 'analyst@tamweel.local', '01010000004', 'NEEDS_SETUP_PHP_HASH', 'analyst', NULL, 'محلل مخاطر وتمويل أول', '29003151234564', 'القاهرة', 'active'),
(5, 'أ. ليلى عبد العزيز', 'analyst2@tamweel.local', '01010000005', 'NEEDS_SETUP_PHP_HASH', 'analyst', NULL, 'محللة مالية للمشروعات الناشئة', '29311201234565', 'الجيزة', 'active'),
(6, 'أ. طارق المنصور', 'entity1@tamweel.local', '01010000006', 'NEEDS_SETUP_PHP_HASH', 'entity_rep', 1, 'مدير ائتمان المشروعات الصغيرة', '28507081234566', 'القاهرة', 'active'),
(7, 'م. سارة العتيبي', 'entity2@tamweel.local', '01010000007', 'NEEDS_SETUP_PHP_HASH', 'entity_rep', 2, 'ممثلة لجنة التمويل - صندوق رواد', '29109021234567', 'الجيزة', 'active');

-- 3. المشروعات الصغيرة
INSERT INTO `projects`
(`id`, `user_id`, `name`, `description`, `sector`, `location`, `established_date`, `capital`, `revenues`, `costs`, `net_profit`, `employees_count`, `status`)
VALUES
(1, 2, 'مصنع النخبة للتعبئة والتغليف الصديق للبيئة', 'إنتاج عبوات كرتونية وورقية قابلة للتحلل لتوريدها للمطاعم والمتاجر الإلكترونية.', 'الصناعة والتصنيع', 'العاشر من رمضان - المنطقة الصناعية الثالثة', '2023-03-15', 350000.00, 145000.00, 92000.00, 53000.00, 14, 'under_study'),
(2, 2, 'منصة توصيل ذكية لقطع الغيار', 'تطبيق لوجستي يربط ورش الصيانة بموردي قطع الغيار مع خدمة التوصيل خلال ساعتين.', 'التكنولوجيا واللوجستيات', 'القاهرة - مدينة نصر', '2024-06-01', 180000.00, 78000.00, 54000.00, 24000.00, 8, 'active'),
(3, 3, 'مخبز ومعمل نكهة للمخبوزات الصحية', 'تصنيع وتوزيع مخبوزات خالية من الجلوتين ومنخفضة السكر للسوبرماركت والكافيهات.', 'الأغذية والمشروبات', 'الإسكندرية - رشدي', '2022-11-10', 220000.00, 112000.00, 74000.00, 38000.00, 11, 'funded'),
(4, 3, 'متجر حِرفي للتجارة الإلكترونية', 'سوق إلكتروني لتسويق المنتجات الحرفية اليدوية وتصديرها للخارج.', 'التجارة الإلكترونية', 'الإسكندرية - سموحة', '2025-01-12', 95000.00, 42000.00, 39500.00, 2500.00, 4, 'active');

-- 4. المصروفات المسجلة للمشروعات
INSERT INTO `expenses`
(`id`, `project_id`, `recorded_by`, `expense_type`, `amount`, `expense_date`, `description`)
VALUES
(1, 1, 2, 'مواد خام ومستلزمات', 42000.00, '2026-11-05', 'شراء لفائف ورق كرافت وأحبار طباعة مائية'),
(2, 1, 2, 'رواتب وأجور', 31000.00, '2026-11-28', 'رواتب 14 عاملًا وفني تشغيل'),
(3, 1, 2, 'إيجار ومرافق', 14500.00, '2026-11-01', 'إيجار الهنجر الصناعي وكهرباء 3 فاز'),
(4, 2, 2, 'رواتب وأجور', 26000.00, '2026-11-28', 'فريق التطوير وخدمة العملاء'),
(5, 2, 2, 'تسويق وإعلانات', 12000.00, '2026-11-14', 'حملات استقطاب الورش عبر المنصات الرقمية'),
(6, 3, 3, 'مواد خام ومستلزمات', 38000.00, '2026-11-08', 'دقيق لوز وشوفان ومكونات صحية مستوردة'),
(7, 3, 3, 'صيانة وتشغيل', 8500.00, '2026-11-19', 'صيانة أفران التخمير والتبريد'),
(8, 4, 3, 'شحن ولوجستيات', 11500.00, '2026-11-22', 'شحن وتغليف طلبات العملاء');

-- 5. طلبات التمويل
INSERT INTO `funding_requests`
(`id`, `request_code`, `project_id`, `user_id`, `financing_entity_id`, `assigned_analyst_id`, `requested_amount`, `repayment_months`, `purpose`, `request_date`, `status`, `notes`)
VALUES
(1, 'FR-2026-0001', 1, 2, 1, 4, 400000.00, 36, 'شراء خط قص وطباعة آلي لرفع الطاقة الإنتاجية بنسبة 65% وتلبية عقود توريد جديدة.', '2026-11-10', 'analyzed', 'تم إرفاق عقود التوريد المبدئية.'),
(2, 'FR-2026-0002', 3, 3, 2, 4, 180000.00, 24, 'افتتاح نقطة توزيع ثانية وشراء سيارة تبريد مجهزة.', '2026-10-20', 'approved', 'المشروع يحقق نموًا مستمرًا منذ 3 سنوات.'),
(3, 'FR-2026-0003', 2, 2, 2, 5, 150000.00, 24, 'توسيع التغطية اللوجستية في محافظات الدلتا وتطوير نظام التتبع.', '2026-11-25', 'under_study', 'قيد المراجعة المالية التفصيلية.'),
(4, 'FR-2026-0004', 4, 3, 3, NULL, 120000.00, 18, 'تمويل مخزون موسمي وحملة تسويقية للتوسع الإقليمي.', '2026-12-02', 'pending', 'بانتظار إسناد محلل التمويل.');

-- 6. التحليل المالي (مرتبط بطلبات التمويل)
INSERT INTO `financial_analyses`
(`id`, `funding_request_id`, `analyst_id`, `total_revenues`, `total_expenses`, `net_profit`, `profit_margin`, `existing_obligations`, `debt_to_income_ratio`, `repayment_capacity_score`, `repayment_capacity_level`, `risk_level`, `expected_monthly_installment`, `assumed_annual_rate`, `recommendation`, `analyst_notes`, `visible_to_owner`, `analysis_date`)
VALUES
(1, 1, 4, 145000.00, 92000.00, 53000.00, 36.55, 6500.00, 13.58, 84, 'high', 'low', 13190.40, 11.50, 'strongly_recommend', 'التدفقات النقدية قوية وهامش الربح مرتفع (36.55%)، القسط المتوقع يمثل أقل من 25% من صافي الربح الشهري مما يمنح أمانًا ممتازًا للسداد.', 1, '2026-11-18'),
(2, 2, 4, 112000.00, 74000.00, 38000.00, 33.93, 4000.00, 10.84, 88, 'high', 'low', 8140.91, 8.00, 'strongly_recommend', 'سجل تشغيلي مستقر منذ 2022 ونسبة التزامات منخفضة جدًا مقارنة بالإيرادات الشهرية.', 1, '2026-10-28'),
(3, 3, 5, 78000.00, 54000.00, 24000.00, 30.77, 5000.00, 15.11, 71, 'medium', 'medium', 6784.09, 8.00, 'recommend_with_conditions', 'الأداء المالي جيد ولكن حداثة التأسيس تتطلب تقديم ضمانات أو تقارير ربع سنوية منتظمة.', 1, '2026-12-01');

-- 7. قرارات التمويل
INSERT INTO `financing_decisions`
(`id`, `funding_request_id`, `entity_rep_id`, `financing_entity_id`, `decision`, `approved_amount`, `approved_months`, `annual_rate_percent`, `decision_date`, `decision_notes`, `conditions_text`)
VALUES
(1, 2, 7, 2, 'approved', 180000.00, 24, 8.00, '2026-11-02', 'تمت الموافقة النهائية على كامل مبلغ التمويل بناءً على توصية المحلل المالي وقوة المركز المالي للمشروع.', 'صرف الدفعة الأولى بعد تقديم عرض سعر سيارة التبريد.');

-- 8. سجل النشاطات
INSERT INTO `activity_logs`
(`user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`)
VALUES
(1, 'تحديث_صلاحيات', 'system', NULL, 'تهيئة حسابات النظام والأدوار الأساسية', '127.0.0.1'),
(2, 'تقديم_طلب_تمويل', 'funding_requests', 1, 'تقديم طلب تمويل رقم FR-2026-0001 بمبلغ 400,000', '127.0.0.1'),
(4, 'اعتماد_تحليل_مالي', 'financial_analyses', 1, 'إعداد وحفظ التحليل المالي للطلب FR-2026-0001 بتوصية يوصى بشدة', '127.0.0.1'),
(7, 'إصدار_قرار_تمويل', 'financing_decisions', 1, 'الموافقة الرسمية على طلب التمويل FR-2026-0002 بمبلغ 180,000', '127.0.0.1');

-- 9. إشعارات مبدئية
INSERT INTO `notifications` (`user_id`, `title`, `message`, `link`, `is_read`)
VALUES
(2, 'تم إعداد التحليل المالي للطلب FR-2026-0001', 'أنهى محلل التمويل دراسة طلبك ويمكنك مراجعة الملخص المصرح به.', 'requests.php', 0),
(4, 'طلب تمويل جديد بانتظار الإسناد', 'تم تقديم طلب التمويل FR-2026-0004 لمتجر حِرفي للتجارة الإلكترونية.', 'requests.php', 0),
(3, 'قرار تمويل رسمي للطلب FR-2026-0002', 'تمت الموافقة النهائية على طلب التمويل الخاص بمخبز ومعمل نكهة.', 'decisions.php', 0);

-- 10. إيرادات تفصيلية تجريبية للمشروعات
INSERT INTO `revenues` (`project_id`, `recorded_by`, `revenue_source`, `amount`, `revenue_date`, `description`)
VALUES
(1, 2, 'مبيعات الجملة والتعاقدات', 98000.00, '2026-11-15', 'توريد عبوات كرتونية لسلسلة مطاعم'),
(1, 2, 'مبيعات التجزئة والمتاجر', 47000.00, '2026-11-29', 'توريدات متاجر التجزئة'),
(2, 2, 'عمولات التوصيل والمنصة', 78000.00, '2026-11-30', 'إجمالي إيرادات اشتراكات وتوصيل الورش'),
(3, 3, 'مبيعات الفروع والكافيهات', 112000.00, '2026-11-28', 'إيرادات شهر نوفمبر للمخبوزات الصحية');

-- 11. رسالة تواصل تجريبية
INSERT INTO `contact_messages` (`name`, `email`, `phone`, `subject`, `message`, `is_read`)
VALUES
('م. ياسر كمال', 'yasser@startup.example', '01099887766', 'استفسار عن الانضمام كجهة تمويل', 'نرغب في معرفة آلية إدراج صندوقنا ضمن جهات التمويل المتاحة على المنصة.', 0);

-- 12. بيانات التحقق والبنك للعملاء (KYC)
INSERT INTO `customer_kyc`
(`user_id`, `national_id_expiry`, `full_address`, `bank_name`, `bank_account_holder`, `iban`, `account_number`, `legal_consent`, `consent_at`, `consent_ip`, `verification_status`, `reviewer_notes`, `reviewed_by`, `reviewed_at`)
VALUES
(2, '2030-05-12', 'العاشر من رمضان - المجاورة 12، فيلا 44', 'بنك مصر', 'محمد حسن السعيد', 'EG380002000156789012345678901', '15600012345678', 1, '2026-11-08 10:15:00', '127.0.0.1', 'verified', 'تمت مطابقة بيانات الهوية والحساب البنكي بنجاح.', 1, '2026-11-09 14:00:00'),
(3, '2031-08-19', 'الإسكندرية - رشدي، 18 شارع سوريا', 'البنك الأهلي المصري', 'سلمى إبراهيم فؤاد', 'EG890003000211223344556677889', '21100088997766', 1, '2026-10-18 11:30:00', '127.0.0.1', 'verified', 'ملف العميل مكتمل ومعتمد.', 1, '2026-10-19 09:30:00');

-- 13. المستندات والبيانات القانونية للمشروعات (KYB ومستندات ضمان السداد)
INSERT INTO `project_legal_docs`
(`project_id`, `legal_form`, `commercial_register_no`, `commercial_register_expiry`, `tax_card_no`, `license_no`, `premise_type`, `guarantee_type`, `guarantee_details`, `cr_document_file`, `tax_document_file`, `tax_return_file`, `monthly_income_proof_file`, `capital_proof_file`, `verification_status`, `reviewer_notes`, `reviewed_by`)
VALUES
(1, 'شركة ذات مسؤولية محدودة', 'CR-104582-SHR', '2029-03-14', '452-881-903', 'IND-2023-8841', 'leased', 'كشف حساب بنكي وتدفقات نقدية', 'كشف حساب بنكي لآخر 6 أشهر + رهن آلي لخط الإنتاج الجديد', 'demo_cr_1.pdf', 'demo_tax_1.pdf', 'demo_tax_return_1.pdf', 'demo_income_1.pdf', 'demo_capital_1.pdf', 'verified', 'السجل التجاري والبطاقة الضريبية وإثبات الدخل الشهري ورأس المال معتمدة.', 4),
(3, 'منشأة فردية', 'CR-88210-ALX', '2028-11-09', '319-440-712', 'FNB-2022-3310', 'leased', 'رهن أصول أو معدات المشروع', 'تأمين على سيارة التبريد ومعدات المخبز + كشف حساب بنكي', 'demo_cr_3.pdf', 'demo_tax_3.pdf', 'demo_tax_return_3.pdf', 'demo_income_3.pdf', 'demo_capital_3.pdf', 'verified', 'تراخيص النشاط ومستندات الدخل ورأس المال مكتملة.', 4);

-- 14. أقساط السداد الفعلية التجريبية للطلب المعتمد FR-2026-0002
INSERT INTO `loan_repayments`
(`funding_request_id`, `installment_number`, `due_date`, `due_amount`, `paid_amount`, `paid_date`, `payment_method`, `reference_no`, `status`, `notes`, `recorded_by`)
VALUES
(2, 1, '2026-12-02', 8140.91, 8140.91, '2026-12-01', 'تحويل بنكي', 'TRF-20261201-881', 'paid', 'سداد القسط الأول في الموعد المحدد.', 7),
(2, 2, '2027-01-02', 8140.91, 0.00, NULL, NULL, NULL, 'pending', 'القسط الثاني المستحق.', 7),
(2, 3, '2027-02-02', 8140.91, 0.00, NULL, NULL, NULL, 'pending', 'القسط الثالث المستحق.', 7);

-- 15. مراسلات تجريبية داخل طلب التمويل FR-2026-0001
INSERT INTO `request_comments` (`funding_request_id`, `user_id`, `message`, `is_internal`)
VALUES
(1, 4, 'تمت مراجعة كشف الحساب البنكي والسجل الضريبي، البيانات متطابقة مع التدفقات النقدية المسجلة.', 0),
(1, 2, 'شكرًا جزيلاً، نأمل استكمال إجراءات المراجعة من جهة التمويل في أقرب وقت.', 0),
(1, 4, 'ملاحظة داخلية: يوصى بطلب رهن آلي على خط الإنتاج الجديد ضمن شروط التعاقد.', 1);

SET FOREIGN_KEY_CHECKS = 1;
