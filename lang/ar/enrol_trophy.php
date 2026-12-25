<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings for enrol_trophy (AR).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activity_reward_amount'] = 'النقاط / المكافأة لإكمال النشاط';
$string['activity_reward_amount_help'] = 'اتركه فارغاً لوراثة افتراضي المقرر أو الموقع. أدخل 0 لتعطيل المكافأة لهذا النشاط تحديداً، أو أدخل رقماً موجباً لتجاوزه.';
$string['activity_rewards_heading'] = 'مكافآت Trophy';
$string['amount'] = 'الكمية / القيمة';
$string['availablepoints_category'] = 'رصيدك المتاح من النقاط في {$a->category}: <strong>{$a->points} نقطة</strong>';
$string['badge_hold'] = 'شرط مسبق فقط (بدون خصم)';
$string['badge_hold_short'] = 'شرط مسبق';
$string['badge_spend'] = 'يخصم من الرصيد';
$string['cachedef_currency_meta'] = 'بيانات تعريف عملات الكؤوس وروابط الصور المخصصة';
$string['canntenrolearly'] = 'لا يمكنك التسجيل بعد؛ يبدأ التسجيل في {$a}.';
$string['canntenrollate'] = 'لم يعد بإمكانك التسجيل، حيث انتهت فترة التسجيل في {$a}.';
$string['cantenrol'] = 'التسجيل معطل أو غير نشط';
$string['categorybalances'] = 'أرصدة نقاط التصنيفات';
$string['confirmenrolment'] = 'تأكيد التسجيل';
$string['confirmenrolmenthold'] = 'هل تريد التسجيل باستخدام {$a} كشرط مسبق محفوظ؟ لن يتم خصم رصيدك.';
$string['confirmenrolmentspend'] = 'هل أنت متأكد من رغبتك في صرف {$a} للتسجيل في هذا المقرر الدراسي؟';
$string['consumptionmode'] = 'سلوك الاستهلاك عند التسجيل';
$string['consumptionmode_auto'] = 'تلقائي ذكي (خصم الاستهلاكيات / احتفاظ بالشهادات والجوائز)';
$string['consumptionmode_help'] = 'تلقائي ذكي: يخصم النقاط عند التسجيل ويحتفظ بالكؤوس كشرط مسبق دون خصمها. إنفاق: يخصم دائماً من الرصيد. احتفاظ (شرط مسبق): يتحقق من امتلاك الرصيد المطلوب دون أي خصم.';
$string['consumptionmode_hold'] = 'شرط مسبق (التحقق من الرصيد دون خصمه)';
$string['consumptionmode_spend'] = 'إنفاق (خصم من رصيد المحفظة)';
$string['consumptionnotice_hold'] = 'للتحقق من الشرط المسبق فقط: لن يتم خصم أي رصيد من محفظتك.';
$string['consumptionnotice_spend'] = 'سيؤدي التسجيل إلى خصم الرصيد المطلوب من محفظتك.';
$string['cost'] = 'التكلفة:';
$string['costmode'] = 'طريقة متطلبات التسجيل';
$string['costmode_help'] = 'اختر ما إذا كان المتعلمون يفتحون هذا المقرر باستخدام النقاط أو الكؤوس من المحفظة العالمية.';
$string['costmode_medal'] = '🏆 بالكأس / الميدالية فقط';
$string['costmode_points'] = '🪙 بالنقاط فقط';
$string['course_ranks'] = 'تصنيف المقرر';
$string['credit_rewards_hdr'] = 'مكافآت إكمال المقرر (نقاط وجوائز)';
$string['creditfieldname'] = 'اسم حقل الرصيد في الملف الشخصي';
$string['creditfieldname_desc'] = 'اسم حقل الملف الشخصي للمستخدم الذي يخزن قيمة الرصيد (مثال: my_trophy)';
$string['creditmanagement'] = 'إدارة النقاط والكؤوس';
$string['creditrequired'] = 'النقاط المطلوبة';
$string['creditrequired_help'] = 'عدد النقاط المطلوبة للتسجيل في هذا المقرر الدراسي.';
$string['creditsupdated'] = 'تم تحديث أرصدة المستخدمين بنجاح';
$string['creditsystem_settings'] = 'إعدادات نظام الكؤوس والنقاط';
$string['currencytype'] = 'العملة / الجائزة';
$string['default_consumptionmode'] = 'سلوك استهلاك الرصيد الافتراضي';
$string['default_consumptionmode_desc'] = 'اختر ما إذا كان التسجيل يخصم الرصيد من المحفظة، أم يتحقق منه كشرط مسبق دون خصم، أم يختار تلقائياً حسب نوع العملة.';
$string['defaultnotification'] = 'ليس لديك رصيد كافٍ للتسجيل في هذا المقرر. المطلوب: {$a->required}، المتاح: {$a->available}';
$string['defaultrole'] = 'تعيين الدور الافتراضي';
$string['defaultrole_desc'] = 'حدد الدور الذي سيتم منحه للمستخدمين أثناء التسجيل بالكؤوس';
$string['earnedon'] = 'تاريخ الحصول عليها';
$string['enable_how_to_earn'] = 'إظهار اقتراحات الكسب في المقررات المقفلة';
$string['enable_how_to_earn_desc'] = 'اقتراح مقررات مرئية وغير مكتملة تمنح الرصيد الناقص عند فتح بوابة تسجيل مقفلة.';
$string['enable_leaderboard'] = 'تفعيل لوحات الصدارة (اختياري)';
$string['enable_leaderboard_desc'] = 'عند التفعيل، يمكن للمتعلمين عرض تصنيفات المقرر والفئة والبرنامج. معطّل افتراضياً لحماية الخصوصية.';
$string['engagement_heading'] = 'المستويات ولوحات الصدارة واستكشاف المقررات';
$string['engagement_heading_desc'] = 'تهيئة مستويات الخبرة غير المتناقصة، ولوحات الصدارة الاختيارية، واقتراحات الكسب على المقررات المقفلة.';
$string['enrolenddate'] = 'تاريخ الانتهاء';
$string['enrolenddate_help'] = 'في حال التفعيل، يمكن للمستخدمين تسجيل أنفسهم حتى هذا التاريخ فقط.';
$string['enrolenddaterror'] = 'لا يمكن أن يكون تاريخ انتهاء التسجيل قبل تاريخ البدء';
$string['enrolledholdwithmedal'] = 'تم التسجيل بنجاح! تم التحقق من الشرط المسبق: {$a->medal} في {$a->category} (دون خصم الرصيد).';
$string['enrolledholdwithpoints'] = 'تم التسجيل بنجاح! تم التحقق من الشرط المسبق: {$a->points} نقطة في {$a->category} (دون خصم الرصيد).';
$string['enrolledwithmedal'] = 'تم التسجيل بنجاح باستخدام {$a->medal} في تصنيف {$a->category}.';
$string['enrolledwithpoints'] = 'تم التسجيل بنجاح باستخدام {$a->points} نقطة في تصنيف {$a->category}.';
$string['enrolperiod'] = 'مدة التسجيل';
$string['enrolperiod_desc'] = 'المدة الافتراضية لصلاحية التسجيل. إذا تم ضبطها على صفر، فستكون مدة التسجيل غير محدودة افتراضياً.';
$string['enrolperiod_help'] = 'المدة الزمنية لصلاحية التسجيل، بدءاً من لحظة قيام المستخدم بتسجيل نفسه. إذا تم التعطيل، فستكون مدة التسجيل غير محدودة.';
$string['enrolstartdate'] = 'تاريخ البدء';
$string['enrolstartdate_help'] = 'في حال التفعيل، يمكن للمستخدمين تسجيل أنفسهم بدءاً من هذا التاريخ فصاعداً فقط.';
$string['enrolwithmedal'] = 'تسجيل باستخدام {$a}';
$string['enrolwithpoints'] = 'تسجيل باستخدام {$a} نقطة';
$string['event_balance_adjusted'] = 'تم تعديل رصيد محفظة الكؤوس';
$string['event_course_unlocked'] = 'تم فتح المقرر عبر بوابة الكؤوس';
$string['event_reward_awarded'] = 'تم منح مكافأة إتمام الكؤوس';
$string['expiredaction'] = 'إجراء انتهاء صلاحية التسجيل';
$string['expiredaction_help'] = 'حدد الإجراء المطلوب تنفيذه عند انتهاء صلاحية تسجيل المستخدم. يرجى ملاحظة أنه قد يتم حذف بعض بيانات وإعدادات المستخدم من المقرر الدراسي عند إلغاء التسجيل.';
$string['expirynotify'] = 'إشعار المستخدم بانتهاء صلاحية التسجيل';
$string['expirynotify_help'] = 'يحدد هذا الإعداد ما إذا كان سيتم إرسال رسائل إشعار بانتهاء الصلاحية.';
$string['expirynotifyall'] = 'المسجِّل والمستخدم المسجَّل';
$string['expirynotifyenroller'] = 'المسجِّل فقط';
$string['givemedal'] = 'منح كأس / ميدالية عند إكمال المقرر';
$string['givemedal_help'] = 'في حال التفعيل، سيحصل الطلاب على كأس أو ميدالية أو وسام تقديري عند إكمال هذا المقرر.';
$string['givepoints'] = 'منح نقاط عند إكمال المقرر';
$string['givepoints_help'] = 'في حال التفعيل، سيحصل الطلاب تلقائياً على نقاط فور إكمال هذا المقرر.';
$string['globalcategory'] = 'عام / شامل لجميع التصنيفات';
$string['howtoearn_heading'] = 'أكمل أحد هذه المقررات لكسب المزيد:';
$string['in_category'] = 'في تصنيف {$a}';
$string['insufficientbalance'] = 'رصيد غير كافٍ';
$string['insufficientbalancedetail'] = 'أنت بحاجة إلى {$a->required} للتسجيل في هذا المقرر. رصيدك الحالي هو {$a->available}.';
$string['insufficientmedal'] = 'أنت بحاجة إلى {$a->name} في تصنيف {$a->category}. رصيدك المتاح هو {$a->available}.';
$string['insufficientpoints'] = 'أنت بحاجة إلى {$a->required} نقطة في تصنيف {$a->category}. رصيدك المتاح هو {$a->available} نقطة.';
$string['leaderboard_disabled_notice'] = 'لوحات الصدارة معطّلة حالياً من قِبل مدير الموقع.';
$string['ledger_action'] = 'العملية';
$string['ledger_action_activity_reward'] = 'مكافأة نشاط';
$string['ledger_action_admin_adjust'] = 'تعديل إداري';
$string['ledger_action_course_reward'] = 'مكافأة إتمام مقرر';
$string['ledger_action_enrol_hold_unlock'] = 'فتح مقرر (شرط مسبق)';
$string['ledger_action_enrol_spend'] = 'تسجيل مقرر (خصم)';
$string['ledger_action_retro_sync'] = 'مزامنة إكمالات سابقة';
$string['ledger_balanceafter'] = 'الرصيد بعد العملية';
$string['ledger_currency'] = 'العملة';
$string['ledger_date'] = 'التاريخ';
$string['ledger_delta'] = 'التغيير';
$string['ledger_empty'] = 'لم يتم العثور على عمليات مسجلة في السجل.';
$string['ledger_reason'] = 'ملاحظات التدقيق';
$string['ledger_reason_placeholder'] = 'مبرر تدقيق اختياري';
$string['ledger_tab'] = 'سجل العمليات المالي';
$string['level_badge'] = 'المستوى {$a}';
$string['level_label'] = 'المستوى';
$string['longtimenosee'] = 'إلغاء تسجيل غير النشطين بعد';
$string['longtimenosee_help'] = 'إذا لم يقم المستخدمون بالدخول إلى المقرر لفترة طويلة، فسيتم إلغاء تسجيلهم تلقائياً. يحدد هذا المعامل تلك المهلة الزمنية.';
$string['maxenrolled'] = 'الحد الأقصى للمستخدمين المسجلين';
$string['maxenrolled_help'] = 'يحدد الحد الأقصى لعدد المستخدمين الذين يمكنهم التسجيل بالكؤوس. 0 يعني بلا حد.';
$string['maxenrolledreached'] = 'تم الوصول إلى الحد الأقصى المسموح به للمستخدمين المسجلين.';
$string['medal_trophy'] = '🏆 كأس';
$string['medalrequired'] = 'الكؤوس / الميداليات المطلوبة';
$string['medalrequired_help'] = 'عدد الكؤوس أو الميداليات المطلوبة للتسجيل في هذا المقرر.';
$string['medalreward'] = 'الكمية الممنوحة';
$string['medalreward_help'] = 'عدد الكؤوس أو الميداليات الممنوحة (عادة من 1 إلى 10).';
$string['messageprovider:course_completion_reward'] = 'إشعارات مكافآت إكمال المقررات بالكؤوس والنقاط';
$string['more_needed'] = 'يتبقى {$a}';
$string['mywallet'] = 'محفظة جوائزي ونقاطي';
$string['newenrols'] = 'السماح بتسجيلات جديدة';
$string['newenrols_desc'] = 'السماح للمستخدمين بالتسجيل بالكؤوس في المقررات الجديدة افتراضياً.';
$string['newenrols_help'] = 'يحدد هذا الإعداد ما إذا كان يمكن للمستخدم التسجيل في هذا المقرر الدراسي.';
$string['no_almost_courses'] = 'لا توجد مقررات وصلت إلى 50% أو أكثر من متطلبات الفتح حالياً.';
$string['no_ranks_yet'] = 'لا توجد نقاط خبرة مؤهلة في هذا النطاق بعد.';
$string['no_ready_courses'] = 'لا توجد مقررات إضافية جاهزة للفتح برصيدك الحالي.';
$string['nocreditinstance'] = 'لم يتم العثور على طريقة تسجيل بالكؤوس مفعّلة في {$a}.';
$string['nopastcompletions'] = 'تمت مزامنة جميع إكمالات المقررات السابقة بالفعل.';
$string['norewardsyet'] = 'لم يتم الحصول على أي مكافآت بعد. أكمل المقررات الدراسية للحصول على النقاط والكؤوس!';
$string['notificationtext'] = 'نص الإشعار';
$string['notificationtext_desc'] = 'النص الذي يظهر للمستخدمين عندما لا يملكون رصيداً كافياً للتسجيل';
$string['nousersmatching'] = 'لم يتم العثور على مستخدمين يطابقون \'{$a}\'';
$string['operation'] = 'العملية:';
$string['password'] = 'مفتاح التسجيل';
$string['password_help'] = 'يتيح مفتاح التسجيل تقييد الوصول إلى المقرر الدراسي فقط لمن يعرف المفتاح.

إذا تُرِك الحقل فارغاً، فيمكن لأي مستخدم التسجيل في المقرر.

إذا تم تحديد مفتاح تسجيل، فسيحتاج أي مستخدم يحاول التسجيل إلى إدخال المفتاح. علماً بأن المستخدم يحتاج لإدخاله مرة واحدة فقط عند التسجيل.';
$string['passwordinvalid'] = 'مفتاح التسجيل غير صحيح، يرجى المحاولة مرة أخرى';
$string['passwordreq'] = 'طلب مفتاح التسجيل';
$string['passwordreq_help'] = 'في حال التفعيل، يجب على المستخدمين إدخال مفتاح التسجيل قبل التمكن من التسجيل في المقرر.';
$string['pastcompletionssynced'] = 'لقد تم رصد {$a->rewardscount} إكمالاً سابقاً لمقرراتك الدراسية وتم إضافة مكافآتك إلى محفظتك بنجاح!';
$string['pluginname'] = 'التسجيل بالكؤوس والنقاط';
$string['pluginname_desc'] = 'يتيح للمتعلمين كسب النقاط والكؤوس عبر المقررات والأنشطة في محفظة عالمية موحدة واستخدامها للتسجيل في المقررات المحمية.';
$string['pointreward'] = 'النقاط الممنوحة';
$string['pointreward_help'] = 'عدد النقاط الممنوحة للطالب فور إكمال هذا المقرر الدراسي.';
$string['points_label'] = 'نقاط';
$string['preview_and_enrol'] = 'معاينة وتسجيل';
$string['privacy:metadata:enrol_trophy_balances'] = 'يخزن أرصدة نقاط وكؤوس المستخدمين الموزعة حسب تصنيفات المقررات الدراسية.';
$string['privacy:metadata:enrol_trophy_balances:balance'] = 'الرصيد الحالي من النقاط أو الكؤوس.';
$string['privacy:metadata:enrol_trophy_balances:categoryid'] = 'معرّف تصنيف المقررات الدراسية (0 للرصيد العام الشامل).';
$string['privacy:metadata:enrol_trophy_balances:currencytype'] = 'نوع العملة أو الجائزة (نقاط أو نموذج ميدالية/كأس).';
$string['privacy:metadata:enrol_trophy_balances:timemodified'] = 'الطابع الزمني لآخر تعديل على الرصيد.';
$string['privacy:metadata:enrol_trophy_balances:userid'] = 'معرّف المستخدم صاحب الرصيد المخزن.';
$string['privacy:metadata:enrol_trophy_ledger'] = 'يخزن سجل قيد مزدوج غير قابل للتعديل لكل عملية إضافة أو خصم أو تحقق شرط مسبق أو استرداد أو تعديل إداري.';
$string['privacy:metadata:enrol_trophy_ledger:action'] = 'نوع الإجراء الذي أنشأ سجل العملية.';
$string['privacy:metadata:enrol_trophy_ledger:actorid'] = 'معرف المستخدم الذي نفذ الإجراء (أو 0 للنظام).';
$string['privacy:metadata:enrol_trophy_ledger:balanceafter'] = 'الرصيد الناتج في التصنيف مباشرة بعد هذه العملية.';
$string['privacy:metadata:enrol_trophy_ledger:categoryid'] = 'معرف التصنيف المتأثر بالعملية (0 للعام).';
$string['privacy:metadata:enrol_trophy_ledger:component'] = 'اسم المكون البرمجي الذي سجل العملية.';
$string['privacy:metadata:enrol_trophy_ledger:currencytype'] = 'مفتاح العملة المتأثرة بهذه العملية.';
$string['privacy:metadata:enrol_trophy_ledger:delta'] = 'قيمة التغيير الموقّعة المطبقة على رصيد المحفظة.';
$string['privacy:metadata:enrol_trophy_ledger:reason'] = 'ملاحظات أو مبررات تدقيق اختيارية مسجلة مع العملية.';
$string['privacy:metadata:enrol_trophy_ledger:referenceid'] = 'معرف المقرر أو طريقة التسجيل المرتبطة.';
$string['privacy:metadata:enrol_trophy_ledger:timecreated'] = 'الطابع الزمني لإنشاء سجل العملية.';
$string['privacy:metadata:enrol_trophy_ledger:userid'] = 'معرف المستخدم الذي سُجّلت العملية في محفظته.';
$string['privacy:metadata:enrol_trophy_rewards'] = 'يخزن سجلات مكافآت إكمال المقررات الدراسية لمنع تكرار المنح والاحتفاظ بسجل الإنجازات.';
$string['privacy:metadata:enrol_trophy_rewards:categoryid'] = 'معرّف تصنيف المقررات الذي تم إيداع المكافأة فيه.';
$string['privacy:metadata:enrol_trophy_rewards:courseid'] = 'معرّف المقرر الدراسي المكتمل.';
$string['privacy:metadata:enrol_trophy_rewards:credits'] = 'كمية النقاط أو الكؤوس الممنوحة.';
$string['privacy:metadata:enrol_trophy_rewards:cyclekey'] = 'مفتاح دورة التكرار الذي مُنحت المكافأة ضمنه.';
$string['privacy:metadata:enrol_trophy_rewards:medaltype'] = 'نوع الميدالية أو الكأس المحدد الممنوح.';
$string['privacy:metadata:enrol_trophy_rewards:rewardtype'] = 'نوع عملة المكافأة (نقاط أو كأس/ميدالية).';
$string['privacy:metadata:enrol_trophy_rewards:ruleid'] = 'معرّف قاعدة المكافأة التفصيلية التي منحت المكافأة (0 لمكافأة المقرر الأساسية).';
$string['privacy:metadata:enrol_trophy_rewards:timecreated'] = 'الطابع الزمني لإصدار المكافأة.';
$string['privacy:metadata:enrol_trophy_rewards:userid'] = 'معرّف المستخدم الذي حصل على مكافأة الإكمال.';
$string['privacy:metadata:profilefield'] = 'يقوم ملحق التسجيل بالكؤوس بتخزين وتعديل نقاط المستخدمين وجوائزهم داخل حقول الملف الشخصي المخصصة وجداول محافظ التصنيفات.';
$string['pro_and_more'] = 'والمزيد — مع ترقية فورية بنقرة واحدة تحافظ على جميع نقاطك وكؤوسك وقواعدك تلقائياً.';
$string['pro_cmp_activity_points_feat'] = 'نقاط الأنشطة المباشرة (modedit.php)';
$string['pro_cmp_admin_ledger_feat'] = 'سجل معاملات المشرف الشامل للموقع';
$string['pro_cmp_backup_privacy_feat'] = 'النسخ الاحتياطي والاستعادة وخصوصية GDPR';
$string['pro_cmp_bridges_feat'] = 'تكامل الشارات Open Badges 3.0 والكفاءات';
$string['pro_cmp_col_feature'] = 'الميزة';
$string['pro_cmp_col_free'] = 'المجانية';
$string['pro_cmp_col_pro'] = '⭐ الاحترافية Pro';
$string['pro_cmp_commerce_feat'] = 'باقات النقاط والدفع الجزئي (core_payment)';
$string['pro_cmp_course_rewards_feat'] = 'مكافآت إكمال المقرر';
$string['pro_cmp_credithours_feat'] = 'الساعات المعتمدة الأكاديمية';
$string['pro_cmp_credithours_pro'] = '✓ تتبع عشري (مثل 1.5 و 3.0)';
$string['pro_cmp_currencies_feat'] = 'العملات';
$string['pro_cmp_currencies_free'] = '2 (النقاط والكؤوس)';
$string['pro_cmp_currencies_pro'] = 'غير محدود + 7 أنماط جاهزة وأيقونات مخصصة';
$string['pro_cmp_gates_feat'] = 'بوابات التسجيل';
$string['pro_cmp_gates_free'] = 'النقاط أو الكؤوس';
$string['pro_cmp_gates_pro'] = 'النقاط، الكؤوس، الساعات المعتمدة، إما أو كلاهما';
$string['pro_cmp_leaderboards_feat'] = 'لوحات الشرف';
$string['pro_cmp_leaderboards_free'] = 'على مستوى المقرر فقط';
$string['pro_cmp_leaderboards_pro'] = 'المقرر، التصنيف، البرنامج والمجموعة + إعادة الضبط';
$string['pro_cmp_levels_feat'] = 'المستويات وشريط الخبرة XP';
$string['pro_cmp_levels_free'] = 'ثابت (7 مستويات)';
$string['pro_cmp_levels_pro'] = 'حدود وعناوين مخصصة';
$string['pro_cmp_mobile_feat'] = 'دعم تطبيق مودل للهاتف';
$string['pro_cmp_mobile_pro'] = '✓ مفعّل (كامل المزايا الاحترافية)';
$string['pro_cmp_modes_feat'] = 'أوضاع الاستهلاك (إنفاق / احتفاظ / تلقائي)';
$string['pro_cmp_no'] = '—';
$string['pro_cmp_pathways_feat'] = 'شجرة المسارات البصرية';
$string['pro_cmp_refunds_feat'] = 'الاسترداد التلقائي عند الانسحاب المبكر';
$string['pro_cmp_refunds_pro'] = '✓ نسبة قابلة للتخصيص ومهلة زمنية';
$string['pro_cmp_retrosync_feat'] = 'مزامنة الإكمالات السابقة';
$string['pro_cmp_retrosync_free'] = 'يدوي (مقرر / طالب)';
$string['pro_cmp_retrosync_pro'] = 'يدوي + مزامنة ليلية تلقائية';
$string['pro_cmp_rule_builder_feat'] = 'منشئ القواعد بخمسة محفزات وفترات التهدئة';
$string['pro_cmp_rule_builder_pro'] = '✓ قواعد غير محدودة';
$string['pro_cmp_site_defaults_feat'] = 'الإعدادات الافتراضية للموقع ومصفوفة الأنشطة';
$string['pro_cmp_student_wallet_feat'] = 'محفظة الطالب، الاكتشاف وسجل المعاملات';
$string['pro_cmp_transcript_feat'] = 'كشوف درجات PDF رسمية برمز QR';
$string['pro_cmp_unlimited'] = '✓ غير محدود';
$string['pro_cmp_verify_feat'] = 'بوابة التحقق HMAC والربط مع LinkedIn';
$string['pro_cmp_wallet_scope_feat'] = 'نطاق المحفظة';
$string['pro_cmp_wallet_scope_free'] = 'محفظة عالمية فقط';
$string['pro_cmp_wallet_scope_pro'] = 'عالمية + حسب التصنيف + وراثة الأرصدة';
$string['pro_cmp_yes'] = '✓ مفعّل';
$string['pro_creator_credit'] = 'تطوير SmartLearn Education';
$string['pro_cta_button'] = 'استكشف Trophy Pro';
$string['pro_hero_subtitle'] = 'احصل على محافظ متعددة التصنيفات، وشهادات أكاديمية موثقة، ومحرك قواعد متقدم، وبوابات دفع مدمجة.';
$string['pro_hero_title'] = 'أطلق الإمكانات الكاملة مع Trophy Enrolment Pro';
$string['pro_menu_item'] = '⭐ Trophy Pro';
$string['pro_page_title'] = 'Trophy Enrolment Pro';
$string['pro_sec_automation_eyebrow'] = 'الأتمتة والتفاعل';
$string['pro_sec_automation_title'] = 'وسّع نطاق التحفيز على مستوى المنصة بالكامل';
$string['pro_sec_credentials_eyebrow'] = 'الشهادات والتجارة';
$string['pro_sec_credentials_title'] = 'اعتمادات موثقة ومدفوعات هجينة';
$string['pro_sec_economy_eyebrow'] = 'الاقتصاد والنطاقات';
$string['pro_sec_economy_title'] = 'اقتصادات تعلم مرنة متعددة العملات';
$string['requirepassword'] = 'إلزامية مفتاح التسجيل';
$string['requirepassword_desc'] = 'إلزامية مفتاح التسجيل في المقررات الجديدة ومنع إزالته من المقررات الحالية.';
$string['reward'] = 'المكافأة المكتسبة';
$string['rewarddigestnotification_body'] = 'تهانينا {$a->user}!

لقد أكملت مقرر \'{$a->course}\' بنجاح وحصلت على المكافآت التالية:

{$a->breakdown}';
$string['rewarddigestnotification_small'] = 'مكافآت مكتسبة في {$a->course}: {$a->summary}';
$string['rewarddigestnotification_subject'] = 'مكافآت مكتسبة لإكمال {$a->course}: {$a->summary}';
$string['rewardhistory'] = 'سجل المكافآت والجوائز المكتسبة';
$string['rewardmedalnotification_body'] = 'تهانينا {$a->user}!

لقد أكملت بنجاح المقرر الدراسي \'{$a->course}\' وحصلت على {$a->medal} في تصنيف {$a->category}.

رصيدك الجديد في {$a->category} هو: {$a->balance}.';
$string['rewardmedalnotification_small'] = 'لقد حصلت على {$a->medal} في تصنيف {$a->category} لإكمالك مقرر {$a->course}!';
$string['rewardmedalnotification_subject'] = 'لقد حصلت على {$a->medal} في تصنيف {$a->category} لإكمالك مقرر {$a->course}!';
$string['rewardnotification_body'] = 'تهانينا {$a->user}!

لقد أكملت بنجاح المقرر الدراسي \'{$a->course}\' وحصلت على {$a->credits} نقطة في تصنيف {$a->category}.

رصيد نقاطك الجديد في {$a->category} هو: {$a->balance} نقطة.';
$string['rewardnotification_small'] = 'لقد حصلت على {$a->credits} نقطة في تصنيف {$a->category} لإكمالك مقرر {$a->course}!';
$string['rewardnotification_subject'] = 'لقد حصلت على {$a->credits} نقطة في تصنيف {$a->category} لإكمالك مقرر {$a->course}!';
$string['rule_requirepass'] = 'اشتراط درجة النجاح (عند الدعم)';
$string['searchbyname'] = 'البحث بالاسم، اسم المستخدم، البريد الإلكتروني...';
$string['searchusers'] = 'البحث عن مستخدمين';
$string['sendcoursewelcomemessage'] = 'إرسال رسالة ترحيب بالمقرر';
$string['sendcoursewelcomemessage_help'] = 'عند قيام المستخدم بالتسجيل الذاتي في المقرر، قد يتم إرسال رسالة بريد إلكتروني ترحيبية له.';
$string['set'] = 'تعيين القيمة';
$string['settings_general'] = 'الإعدادات العامة';
$string['status'] = 'تمكين طريقة التسجيل بالكؤوس';
$string['status_desc'] = 'السماح للمستخدمين بالتسجيل بالكؤوس في المقررات الدراسية افتراضياً.';
$string['status_help'] = 'يحدد هذا الإعداد ما إذا كان بإمكان المستخدمين تسجيل أنفسهم في المقررات عبر دفع الكؤوس والنقاط.';
$string['subtract'] = 'طرح / خصم';
$string['synccompletions_btn'] = 'مزامنة الإكمالات السابقة الآن';
$string['synccompletions_desc'] = 'فحص إكمالات الطلاب السابقة في هذا المقرر ومنح النقاط والكؤوس المستحقة تلقائياً لمن أكملوه قبل تفعيل المكافآت.';
$string['synccompletions_hdr'] = 'مزامنة مكافآت إكمال المقررات السابقة بأثر رجعي';
$string['synccompletions_result_free'] = 'اكتملت المزامنة: تم مكافأة {$a->userscount} طالب/طالبة ({$a->rewardscount} منحة، {$a->totalpoints} نقطة و {$a->totalmedals} كأس).';
$string['syncnow_btn'] = 'مزامنة الإكمالات السابقة';
$string['tab_almost_there'] = 'اقتربت من الفتح';
$string['tab_ready_unlock'] = 'جاهز للفتح';
$string['task_sync_enrolments'] = 'معالجة انتهاء صلاحية تسجيلات الكؤوس وتنظيف عدم النشاط';
$string['totalpoints'] = 'إجمالي النقاط';
$string['totaltrophies'] = 'الكؤوس والجوائز';
$string['trophy:config'] = 'تهيئة نسخ التسجيل بالكؤوس';
$string['trophy:enrolself'] = 'تسجيل النفس في المقرر باستخدام الكؤوس';
$string['trophy:manage'] = 'إدارة المستخدمين المسجلين';
$string['trophy:unenrol'] = 'إلغاء تسجيل المستخدمين من المقرر';
$string['trophy:unenrolself'] = 'إلغاء تسجيل النفس من المقرر';
$string['trophy_plural'] = 'كؤوس';
$string['trophy_singular'] = 'كأس';
$string['unknowncategory'] = 'تصنيف غير معروف';
$string['viewwallet'] = 'عرض محفظتي وجوائزي';
$string['walletsummary'] = 'ملخص المحفظة والجوائز';
$string['xp_to_next_level'] = '{$a} XP للمستوى التالي';
$string['yourbalance'] = 'رصيدك المتاح:';
