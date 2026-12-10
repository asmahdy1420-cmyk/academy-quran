// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get retry => 'حاول مرة أخرى';

  @override
  String get offline => 'لا يوجد اتصال بالإنترنت. تحقّق من الاتصال وحاول مرة أخرى.';

  @override
  String get problem => 'حدثت مشكلة. حاول مرة أخرى.';

  @override
  String get close => 'إغلاق';

  @override
  String get send => 'أرسل';

  @override
  String get cancelled => 'أُلغيت الحصة.';

  @override
  String grade(int g) {
    return 'الدرجة: $g من 5';
  }

  @override
  String get doneToday => 'انتهت اليوم';

  @override
  String get paused => 'متوقف مؤقتًا';

  @override
  String get awesome => 'رائع!';

  @override
  String get reciteTitle => 'تصحيح التسميع';

  @override
  String get reciteToggle => 'تصحيح التسميع آليًا';

  @override
  String get reciteHint => 'عندما يسلّم الطالب تسجيلًا، نعلّم لك الكلمات الناقصة أو الخاطئة. هذا لك وحدك، والأسرة لا تراه.';

  @override
  String reciteSuggestion(String title) {
    return 'من نص الدرس: $title';
  }

  @override
  String reciteFromMistakes(String title) {
    return 'من أخطاء الحصة: $title';
  }

  @override
  String get reciteSurah => 'السورة';

  @override
  String get reciteChooseSurah => 'اختر السورة';

  @override
  String get reciteSearch => 'ابحث عن سورة';

  @override
  String get reciteFrom => 'من آية';

  @override
  String get reciteTo => 'إلى آية';

  @override
  String reciteWhat(String title) {
    return 'التسميع: $title';
  }

  @override
  String get reciteMissing => 'ناقصة';

  @override
  String get reciteWrong => 'خطأ';

  @override
  String get reciteExtra => 'زيادة';

  @override
  String reciteSaid(String word) {
    return 'قيل: $word';
  }

  @override
  String get reciteHeard => 'ما سُمع';

  @override
  String get remove => 'أزل';

  @override
  String get gradeLabel => 'الدرجة';

  @override
  String get hifzTitle => 'خريطة الحفظ';

  @override
  String get hifzTitleKids => 'خريطة حفظي';

  @override
  String hifzTitleOf(String name) {
    return 'خريطة حفظ $name';
  }

  @override
  String get hifzNoText => 'نص القرآن غير موجود بعد، وستظهر الخريطة فور وصوله.';

  @override
  String hifzMemorized(int n, int total) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n صفحة محفوظة من $total',
      few: '$n صفحات محفوظة من $total',
      two: 'صفحتان محفوظتان من $total',
      one: 'صفحة واحدة محفوظة من $total',
      zero: 'لا توجد صفحات محفوظة بعد من $total',
    );
    return '$_temp0';
  }

  @override
  String hifzMemorizedKids(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'حفظت $n صفحة! ⭐',
      few: 'حفظت $n صفحات! ⭐',
      two: 'حفظت صفحتين! ⭐',
      one: 'حفظت صفحة واحدة! ⭐',
      zero: 'لم تحفظ صفحات بعد. هيا نبدأ!',
    );
    return '$_temp0';
  }

  @override
  String hifzJuz(int n) {
    return 'الجزء $n';
  }

  @override
  String hifzJuzSummary(int n, String summary) {
    return 'الجزء $n: $summary';
  }

  @override
  String hifzPageNumber(int page) {
    return 'صفحة $page';
  }

  @override
  String hifzPageOf(int page, int juz) {
    return 'صفحة $page · الجزء $juz';
  }

  @override
  String get hifzToday => 'ورد اليوم';

  @override
  String hifzTodayProgress(int done, int daily) {
    String _temp0 = intl.Intl.pluralLogic(
      daily,
      locale: localeName,
      other: '$daily صفحة',
      few: '$daily صفحات',
      two: 'صفحتين',
      one: 'صفحة واحدة',
    );
    return 'أُنجز $done من $_temp0';
  }

  @override
  String get hifzTodayDone => 'انتهى ورد اليوم. أحسنت!';

  @override
  String get hifzTodayNone => 'لا توجد صفحات عليها مراجعة اليوم.';

  @override
  String get hifzWirdDone => 'انتهى ورد اليوم!';

  @override
  String get hifzWirdDoneKids => 'أنهيت وردك! 🎉';

  @override
  String hifzOverdue(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'متأخرة $n يومًا',
      few: 'متأخرة $n أيام',
      two: 'متأخرة يومين',
      one: 'متأخرة يومًا',
    );
    return '$_temp0';
  }

  @override
  String get hifzReveal => 'اكشف الصفحة';

  @override
  String get hifzRevealHint => 'سمّع الصفحة من حفظك أولًا، ثم اكشفها وتأكّد.';

  @override
  String get hifzHowWent => 'كيف كان الحفظ؟';

  @override
  String get hifzGrade1 => 'نسيتها';

  @override
  String get hifzGrade2 => 'بصعوبة';

  @override
  String get hifzGrade3 => 'جيد';

  @override
  String get hifzGrade4 => 'سهلة';

  @override
  String hifzNextReview(String day) {
    return 'سُجّلت. ستعود إليك هذه الصفحة $day.';
  }

  @override
  String get hifzRecite => 'سمّع الصفحة';

  @override
  String get hifzReciteKids => 'سمّع صفحة';

  @override
  String get hifzReciteHint => 'سجّل الصفحة من حفظك، وسنصحّحها كلمة كلمة.';

  @override
  String get hifzSendRecitation => 'أرسل التسميع';

  @override
  String get hifzListening => 'نستمع إلى التسميع…';

  @override
  String get hifzListeningHint => 'ستظهر النتيجة هنا تلقائيًا.';

  @override
  String get hifzSelfGrade => 'قيّم الصفحة بنفسك';

  @override
  String get hifzLatest => 'آخر تسميع';

  @override
  String get hifzWird => 'ورد الحفظ';

  @override
  String hifzCardLeft(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'بقيت $n صفحة اليوم',
      few: 'بقيت $n صفحات اليوم',
      two: 'بقيت صفحتان اليوم',
      one: 'بقيت صفحة واحدة اليوم',
    );
    return '$_temp0';
  }

  @override
  String get hifzCardDone => 'انتهى اليوم';

  @override
  String get hifzCardNone => 'لا توجد صفحات اليوم';

  @override
  String hifzCardKids(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'بقيت لك $n صفحة تسمّعها',
      few: 'بقيت لك $n صفحات تسمّعها',
      two: 'بقيت لك صفحتان تسمّعهما',
      one: 'بقيت لك صفحة واحدة تسمّعها',
      zero: 'أنهيت وردك اليوم! ⭐',
    );
    return '$_temp0';
  }

  @override
  String get hifzTell => 'سجّل ما يحفظه';

  @override
  String get hifzClear => 'أزل صفحات';

  @override
  String get hifzClearHint => 'الصفحات التي تزيلها تعود جديدة على الخريطة، وتبقى مراجعاتها السابقة.';

  @override
  String get hifzClearConfirm => 'أتزيل هذه الصفحات من الخريطة؟';

  @override
  String get hifzParts => 'الأجزاء';

  @override
  String get hifzSurahs => 'السور';

  @override
  String get hifzSurahHint => 'اكتب اسم السورة أو رقمها';

  @override
  String get hifzHowWell => 'ما درجة حفظها؟';

  @override
  String hifzChosen(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n صفحة',
      few: '$n صفحات',
      two: 'صفحتان',
      one: 'صفحة واحدة',
      zero: 'لم تختر صفحات بعد',
    );
    return '$_temp0';
  }

  @override
  String get hifzSave => 'سجّل';

  @override
  String hifzMarked(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'سُجّلت $n صفحة',
      few: 'سُجّلت $n صفحات',
      two: 'سُجّلت صفحتان',
      one: 'سُجّلت صفحة واحدة',
      zero: 'لم تُسجَّل صفحات',
    );
    return '$_temp0';
  }

  @override
  String hifzCleared(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'أُزيلت $n صفحة',
      few: 'أُزيلت $n صفحات',
      two: 'أُزيلت صفحتان',
      one: 'أُزيلت صفحة واحدة',
      zero: 'لم تُزَل صفحات',
    );
    return '$_temp0';
  }

  @override
  String get hifzRecent => 'آخر المراجعات';

  @override
  String get hifzRecentNone => 'لا توجد مراجعات في آخر أسبوعين.';

  @override
  String get mushafTitle => 'المصحف';

  @override
  String get mushafOpen => 'افتح المصحف';

  @override
  String get mushafNone => 'لا يوجد مصحف في هذه الحصة.';

  @override
  String get mushafPrevious => 'الصفحة السابقة';

  @override
  String get mushafNext => 'الصفحة التالية';

  @override
  String get mushafPageField => 'صفحة';

  @override
  String mushafPageOfTotal(int total) {
    return 'من $total';
  }

  @override
  String get mushafFollowing => 'تتقلّب الصفحة مع المعلّم.';

  @override
  String get mushafBackToTeacher => 'ارجع إلى صفحة المعلّم';

  @override
  String mushafTeacherOn(int page) {
    return 'المعلّم على صفحة $page';
  }

  @override
  String get mushafHintTeacher => 'انقر على أي كلمة لتعلّمها، ويرى الطالب الصفحة التي تفتحها.';

  @override
  String get mushafMarkingClosed => 'يُفتح تعليم الكلمات مع غرفة الحصة، ويُغلق عندما تسلّم التقرير.';

  @override
  String get mushafMarkWord => 'علّم الكلمة';

  @override
  String get mushafClearMark => 'امسح العلامة';

  @override
  String get mushafEarlier => 'عُلّمت في حصة سابقة';

  @override
  String mushafWordMarked(String word, String kind) {
    return '$word: $kind';
  }

  @override
  String mushafWordEarlier(String word, String kind, String times) {
    return '$word: $kind، عُلّمت في حصص سابقة $times';
  }

  @override
  String mushafVerseEnd(int n) {
    return 'آخر الآية $n';
  }

  @override
  String mushafSurah(String name) {
    return 'سورة $name';
  }

  @override
  String get mushafShow => 'المصحف';

  @override
  String get mushafShowVideo => 'الفيديو';

  @override
  String get mushafBackToVideo => 'ارجع إلى الفيديو';

  @override
  String get mushafFailed => 'تعذّر الحفظ. حاول مرة أخرى.';

  @override
  String get mistakesTitle => 'دفتر الأخطاء';

  @override
  String get mistakesTitleKids => 'كلمات نراجعها';

  @override
  String get mistakesLead => 'الكلمات التي عُلّمت في الحصص خلال الأشهر الستة الأخيرة، لتراجعها.';

  @override
  String get mistakesLeadTeacher => 'الكلمات التي عُلّمت في حصص الطالب خلال الأشهر الستة الأخيرة.';

  @override
  String get mistakesLeadKids => 'هذه كلمات سنقولها معًا مرة أخرى حتى تصير سهلة.';

  @override
  String get mistakesEmpty => 'لا توجد كلمات معلَّمة في الأشهر الستة الأخيرة.';

  @override
  String get mistakesEmptyKids => 'لا توجد كلمات نراجعها الآن. أحسنت! ⭐';

  @override
  String mistakesWords(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n كلمة',
      few: '$n كلمات',
      two: 'كلمتان',
      one: 'كلمة واحدة',
      zero: 'لا توجد كلمات',
    );
    return '$_temp0';
  }

  @override
  String mistakesTimes(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n مرة', few: '$n مرات', two: 'مرتين', one: 'مرة');
    return '$_temp0';
  }

  @override
  String mistakesWord(String word, String kinds, String times, String when) {
    return '$word: $kinds، $times، آخر مرة $when';
  }

  @override
  String mistakesWordKids(String word) {
    return '$word: كلمة نراجعها';
  }

  @override
  String get quranTitle => 'القرآن';

  @override
  String get quranTitleKids => 'قرآني';

  @override
  String quranTitleOf(String name) {
    return 'القرآن مع $name';
  }

  @override
  String get quranCardLead => 'الخطة والورد والاختبارات والشهادات';

  @override
  String get quranCardKids => 'رحلتي مع القرآن ⭐';

  @override
  String get quranNone => 'لا توجد خطة قرآن بعد.';

  @override
  String get quranParts => 'الأجزاء الثلاثون';

  @override
  String get quranPartsKids => 'كل جزء تحفظه يضيء هنا ⭐';

  @override
  String quranJuzState(int n, String state) {
    return 'الجزء $n: $state';
  }

  @override
  String get quranJuzDone => 'محفوظ';

  @override
  String get quranJuzSome => 'بدأ حفظه';

  @override
  String get quranJuzNone => 'لم يبدأ';

  @override
  String get quranOpenHifz => 'خريطة الحفظ ودفتر الأخطاء';

  @override
  String get quranOpenHifzKids => 'خريطة حفظي وكلماتي';

  @override
  String get quranWirdKids => 'وردك ينتظرك اليوم 📖';

  @override
  String get quranPlanHeader => 'الخطة';

  @override
  String get quranPlanHeaderKids => 'طريقي';

  @override
  String quranAt(String title) {
    return 'الموضع الآن: $title';
  }

  @override
  String quranAtKids(String title) {
    return 'وصلت إلى $title ⭐';
  }

  @override
  String quranProgress(int percent) {
    return 'أُنجز $percent% من الخطة';
  }

  @override
  String get quranFinished => 'اكتملت الخطة';

  @override
  String get quranFinishedKids => 'أكملت الخطة! 🎉';

  @override
  String get quranWeek => 'ورد هذا الأسبوع';

  @override
  String get quranWeekKids => 'ما سأقرؤه هذا الأسبوع';

  @override
  String quranPages(String pages) {
    return 'الصفحات $pages';
  }

  @override
  String quranStops(String stops) {
    return 'يصل به إلى اختبار: $stops';
  }

  @override
  String get quranRecent => 'آخر الحصص';

  @override
  String get quranRecentNone => 'لم تُسجَّل نتائج بعد.';

  @override
  String get quranAdvanced => 'انتقل إلى الورد التالي';

  @override
  String get quranStays => 'يعيد الورد';

  @override
  String get quranExams => 'الاختبارات';

  @override
  String get quranExamsKids => 'اختباراتي';

  @override
  String get quranExamsNone => 'لا توجد اختبارات بعد.';

  @override
  String quranExamWith(String name) {
    return 'مع $name';
  }

  @override
  String quranExamRetakeOn(String day) {
    return 'الإعادة يوم $day';
  }

  @override
  String quranExamNotBefore(String day) {
    return 'لا يُحجز قبل $day';
  }

  @override
  String get quranCertificates => 'الشهادات';

  @override
  String get quranCertificatesKids => 'شهاداتي';

  @override
  String quranCertificateCode(String code) {
    return 'رمز التحقق: $code';
  }

  @override
  String get quranCertificateRevoked => 'أُلغيت';

  @override
  String get quranCertificateOpen => 'افتح الشهادة';

  @override
  String get quranLessonTitle => 'حصة القرآن';

  @override
  String get quranLessonOpen => 'ورد الحصة';

  @override
  String get quranLessonNoPlan => 'لا توجد خطة قرآن لهذه الحصة.';

  @override
  String get quranPartRecited => 'سمّعه الطالب';

  @override
  String get quranMistakes => 'الأخطاء';

  @override
  String get quranMistakesHint => 'إن لم تعدّ الأخطاء هنا، فتُحسب الكلمات المعلَّمة في المصحف.';

  @override
  String quranMistakeLess(String kind) {
    return 'أنقص $kind';
  }

  @override
  String quranMistakeMore(String kind) {
    return 'زد $kind';
  }

  @override
  String get quranGrade => 'التقدير';

  @override
  String get quranGradeAuto => 'من الأخطاء';

  @override
  String get quranNote => 'ملاحظة';

  @override
  String get quranNoteHint => 'لماذا اخترت تقديرًا غير تقدير الأخطاء؟';

  @override
  String get quranNoteNeeded => 'اكتب ملاحظة تشرح التقدير الذي اخترته.';

  @override
  String get quranChooseParts => 'اختر ما سمّعه الطالب.';

  @override
  String get quranSubmit => 'سجّل النتيجة';

  @override
  String get quranRecordedAdvanced => 'سُجّلت النتيجة، وينتقل الطالب إلى الورد التالي.';

  @override
  String get quranRecordedStays => 'سُجّلت النتيجة، ويعيد الطالب الورد نفسه.';

  @override
  String get quranAlreadyRecorded => 'سُجّلت نتيجة هذا الطالب في هذه الحصة.';

  @override
  String get quranStudent => 'الطالب';

  @override
  String get quranPace => 'الوتيرة';

  @override
  String quranPaceLine(String amount, String unit, String near, String far) {
    return 'الجديد $amount $unit · المراجعة القريبة $near · البعيدة $far';
  }

  @override
  String quranPaceNew(String unit) {
    return 'الجديد في كل حصة ($unit)';
  }

  @override
  String get quranPaceNear => 'المراجعة القريبة (عدد الأوراد)';

  @override
  String get quranPaceFar => 'المراجعة البعيدة (عدد الصفحات)';

  @override
  String get quranPaceSave => 'احفظ الوتيرة';

  @override
  String get quranPaceSaved => 'حُفظت الوتيرة.';

  @override
  String get quranPaceProgram => 'عُد إلى وتيرة البرنامج';

  @override
  String get quranExaminerTitle => 'اختبارات القرآن';

  @override
  String get quranExaminerBooked => 'المحجوزة';

  @override
  String get quranExaminerNone => 'لا توجد اختبارات محجوزة معك.';

  @override
  String get quranExaminerRecent => 'آخر النتائج';

  @override
  String get quranExamRecord => 'سجّل نتيجة الاختبار';

  @override
  String get quranExamFailHint => 'إن لم ينجح الطالب، فاكتب ما يراجعه واختر يوم الإعادة.';

  @override
  String get quranExamNote => 'كلمة للطالب';

  @override
  String get quranExamRetake => 'يوم الإعادة';

  @override
  String get quranExamRetakePick => 'اختر اليوم';

  @override
  String quranExamSaved(String status) {
    return 'سُجّلت النتيجة: $status';
  }

  @override
  String get signInLead => 'ادخل بحسابك في الأكاديمية.';

  @override
  String get signInAcademy => 'الأكاديمية';

  @override
  String get signInAcademyHint => 'رمز الأكاديمية كما أرسلته إليك، مثل demo';

  @override
  String get signInEmail => 'البريد الإلكتروني';

  @override
  String get signInPassword => 'كلمة المرور';

  @override
  String get signInShowPassword => 'أظهر كلمة المرور';

  @override
  String get signInHidePassword => 'أخفِ كلمة المرور';

  @override
  String get signInRequired => 'هذا الحقل مطلوب.';

  @override
  String get signInStaffOnly => 'هذا الحساب يعمل على موقع الأكاديمية فقط، لا في التطبيق.';

  @override
  String get signInTwoFactorTitle => 'التحقق بخطوتين';

  @override
  String get signInTwoFactorLead => 'اكتب الرمز الذي يظهر الآن في تطبيق المصادقة، أو أحد رموز الاسترداد.';

  @override
  String get signInTwoFactorCode => 'الرمز';

  @override
  String get signInStartAgain => 'ابدأ من جديد';

  @override
  String get navHifz => 'الحفظ';

  @override
  String get navMushaf => 'المصحف';

  @override
  String get navQuran => 'القرآن';

  @override
  String get mushafLessons => 'الحصص القادمة';

  @override
  String get mushafLessonsNone => 'لا توجد حصص قادمة.';

  @override
  String get teacherLessonsNone => 'لا توجد حصص هذا الأسبوع.';

  @override
  String get teacherStudentsNone => 'لا يوجد طلاب بعد.';

  @override
  String get settings => 'الإعدادات';

  @override
  String get otherAccounts => 'حسابات أخرى على هذا الجهاز';

  @override
  String get errorForbiddenBody => 'إن رأيت أن هذا خطأ، فتواصل مع الأكاديمية.';

  @override
  String get errorForbiddenTitle => 'لا يُسمح لك بعرض هذا';

  @override
  String get errorOfflineTitle => 'لا يوجد اتصال بالإنترنت';

  @override
  String get errorServerBody => 'نعمل على إصلاحها. حاول مرة أخرى بعد قليل.';

  @override
  String get errorServerTitle => 'حدثت مشكلة لدينا';

  @override
  String get moduleOffByAcademy => 'أوقفت الأكاديمية هذا القسم، وما فيه محفوظ ويعود متى أعادت تشغيله.';

  @override
  String get moduleOffByPlan => 'هذا القسم ليس ضمن باقة الأكاديمية الحالية. إن احتجت إليه فتواصل مع الأكاديمية.';

  @override
  String get moduleOffTitle => 'هذا القسم غير متاح الآن';

  @override
  String get reloadFailed => 'تعذّر التحديث، وقد يكون ما تراه قديمًا.';

  @override
  String get noticeExpired => 'انتهى الدخول إلى هذا الحساب. ادخل مرة أخرى.';

  @override
  String get noticeSignedOut => 'خرجت من الحساب.';

  @override
  String get today => 'اليوم';

  @override
  String get tomorrow => 'غدًا';

  @override
  String inMinutes(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n دقيقة', few: '$n دقائق', two: 'دقيقتين', one: 'دقيقة');
    return '$_temp0';
  }

  @override
  String inHours(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n ساعة', few: '$n ساعات', two: 'ساعتين', one: 'ساعة');
    return '$_temp0';
  }

  @override
  String hours(String h) {
    return '$h ساعة';
  }

  @override
  String get notNow => 'ليس الآن';

  @override
  String get linkNotOpened => 'لا يوجد تطبيق على هذا الهاتف يفتح هذا الرابط.';

  @override
  String get language => 'اللغة';

  @override
  String get timezone => 'التوقيت';

  @override
  String get navLessons => 'الحصص';

  @override
  String get navMore => 'المزيد';

  @override
  String get navStudents => 'الطلاب';

  @override
  String get signIn => 'ادخل';

  @override
  String get signOut => 'اخرج من هذا الحساب';

  @override
  String aboutLearner(String name) {
    return 'عن $name';
  }

  @override
  String get pickLearner => 'عن مَن؟';

  @override
  String get pickedNow => 'الآن';

  @override
  String get micDenied => 'نحتاج إلى إذن الميكروفون لتسجّل. فعّله من إعدادات الهاتف.';

  @override
  String get cannotPlay => 'لا نستطيع تشغيل هذا التسجيل هنا.';

  @override
  String get pause => 'أوقف';

  @override
  String get playRecording => 'شغّل التسجيل';

  @override
  String get recordAgain => 'سجّل مرة أخرى';

  @override
  String get recordKids => 'سجّل تسميعك';

  @override
  String get recordVoice => 'سجّل صوتك';

  @override
  String recordingLimit(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n دقيقة', few: '$n دقائق', two: 'دقيقتين', one: 'دقيقة');
    return 'توقف التسجيل عند $_temp0.';
  }

  @override
  String recordingNow(String time) {
    return 'يسجّل… $time';
  }

  @override
  String get stopRecording => 'أوقف التسجيل';
}
