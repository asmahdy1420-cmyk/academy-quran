import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ar.dart';
import 'app_localizations_en.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'gen/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale) : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate = _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates = <LocalizationsDelegate<dynamic>>[
    delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[Locale('ar'), Locale('en')];

  /// No description provided for @retry.
  ///
  /// In ar, this message translates to:
  /// **'حاول مرة أخرى'**
  String get retry;

  /// No description provided for @offline.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اتصال بالإنترنت. تحقّق من الاتصال وحاول مرة أخرى.'**
  String get offline;

  /// No description provided for @problem.
  ///
  /// In ar, this message translates to:
  /// **'حدثت مشكلة. حاول مرة أخرى.'**
  String get problem;

  /// No description provided for @close.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق'**
  String get close;

  /// No description provided for @send.
  ///
  /// In ar, this message translates to:
  /// **'أرسل'**
  String get send;

  /// No description provided for @cancelled.
  ///
  /// In ar, this message translates to:
  /// **'أُلغيت الحصة.'**
  String get cancelled;

  /// No description provided for @grade.
  ///
  /// In ar, this message translates to:
  /// **'الدرجة: {g} من 5'**
  String grade(int g);

  /// No description provided for @doneToday.
  ///
  /// In ar, this message translates to:
  /// **'انتهت اليوم'**
  String get doneToday;

  /// No description provided for @paused.
  ///
  /// In ar, this message translates to:
  /// **'متوقف مؤقتًا'**
  String get paused;

  /// No description provided for @awesome.
  ///
  /// In ar, this message translates to:
  /// **'رائع!'**
  String get awesome;

  /// No description provided for @reciteTitle.
  ///
  /// In ar, this message translates to:
  /// **'تصحيح التسميع'**
  String get reciteTitle;

  /// No description provided for @reciteToggle.
  ///
  /// In ar, this message translates to:
  /// **'تصحيح التسميع آليًا'**
  String get reciteToggle;

  /// No description provided for @reciteHint.
  ///
  /// In ar, this message translates to:
  /// **'عندما يسلّم الطالب تسجيلًا، نعلّم لك الكلمات الناقصة أو الخاطئة. هذا لك وحدك، والأسرة لا تراه.'**
  String get reciteHint;

  /// No description provided for @reciteSuggestion.
  ///
  /// In ar, this message translates to:
  /// **'من نص الدرس: {title}'**
  String reciteSuggestion(String title);

  /// No description provided for @reciteFromMistakes.
  ///
  /// In ar, this message translates to:
  /// **'من أخطاء الحصة: {title}'**
  String reciteFromMistakes(String title);

  /// No description provided for @reciteSurah.
  ///
  /// In ar, this message translates to:
  /// **'السورة'**
  String get reciteSurah;

  /// No description provided for @reciteChooseSurah.
  ///
  /// In ar, this message translates to:
  /// **'اختر السورة'**
  String get reciteChooseSurah;

  /// No description provided for @reciteSearch.
  ///
  /// In ar, this message translates to:
  /// **'ابحث عن سورة'**
  String get reciteSearch;

  /// No description provided for @reciteFrom.
  ///
  /// In ar, this message translates to:
  /// **'من آية'**
  String get reciteFrom;

  /// No description provided for @reciteTo.
  ///
  /// In ar, this message translates to:
  /// **'إلى آية'**
  String get reciteTo;

  /// No description provided for @reciteWhat.
  ///
  /// In ar, this message translates to:
  /// **'التسميع: {title}'**
  String reciteWhat(String title);

  /// No description provided for @reciteMissing.
  ///
  /// In ar, this message translates to:
  /// **'ناقصة'**
  String get reciteMissing;

  /// No description provided for @reciteWrong.
  ///
  /// In ar, this message translates to:
  /// **'خطأ'**
  String get reciteWrong;

  /// No description provided for @reciteExtra.
  ///
  /// In ar, this message translates to:
  /// **'زيادة'**
  String get reciteExtra;

  /// No description provided for @reciteSaid.
  ///
  /// In ar, this message translates to:
  /// **'قيل: {word}'**
  String reciteSaid(String word);

  /// No description provided for @reciteHeard.
  ///
  /// In ar, this message translates to:
  /// **'ما سُمع'**
  String get reciteHeard;

  /// No description provided for @remove.
  ///
  /// In ar, this message translates to:
  /// **'أزل'**
  String get remove;

  /// No description provided for @gradeLabel.
  ///
  /// In ar, this message translates to:
  /// **'الدرجة'**
  String get gradeLabel;

  /// No description provided for @hifzTitle.
  ///
  /// In ar, this message translates to:
  /// **'خريطة الحفظ'**
  String get hifzTitle;

  /// No description provided for @hifzTitleKids.
  ///
  /// In ar, this message translates to:
  /// **'خريطة حفظي'**
  String get hifzTitleKids;

  /// No description provided for @hifzTitleOf.
  ///
  /// In ar, this message translates to:
  /// **'خريطة حفظ {name}'**
  String hifzTitleOf(String name);

  /// No description provided for @hifzNoText.
  ///
  /// In ar, this message translates to:
  /// **'نص القرآن غير موجود بعد، وستظهر الخريطة فور وصوله.'**
  String get hifzNoText;

  /// No description provided for @hifzMemorized.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لا توجد صفحات محفوظة بعد من {total}} =1{صفحة واحدة محفوظة من {total}} =2{صفحتان محفوظتان من {total}} few{{n} صفحات محفوظة من {total}} other{{n} صفحة محفوظة من {total}}}'**
  String hifzMemorized(int n, int total);

  /// No description provided for @hifzMemorizedKids.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لم تحفظ صفحات بعد. هيا نبدأ!} =1{حفظت صفحة واحدة! ⭐} =2{حفظت صفحتين! ⭐} few{حفظت {n} صفحات! ⭐} other{حفظت {n} صفحة! ⭐}}'**
  String hifzMemorizedKids(int n);

  /// No description provided for @hifzJuz.
  ///
  /// In ar, this message translates to:
  /// **'الجزء {n}'**
  String hifzJuz(int n);

  /// No description provided for @hifzJuzSummary.
  ///
  /// In ar, this message translates to:
  /// **'الجزء {n}: {summary}'**
  String hifzJuzSummary(int n, String summary);

  /// No description provided for @hifzPageNumber.
  ///
  /// In ar, this message translates to:
  /// **'صفحة {page}'**
  String hifzPageNumber(int page);

  /// No description provided for @hifzPageOf.
  ///
  /// In ar, this message translates to:
  /// **'صفحة {page} · الجزء {juz}'**
  String hifzPageOf(int page, int juz);

  /// No description provided for @hifzToday.
  ///
  /// In ar, this message translates to:
  /// **'ورد اليوم'**
  String get hifzToday;

  /// No description provided for @hifzTodayProgress.
  ///
  /// In ar, this message translates to:
  /// **'أُنجز {done} من {daily, plural, =1{صفحة واحدة} =2{صفحتين} few{{daily} صفحات} other{{daily} صفحة}}'**
  String hifzTodayProgress(int done, int daily);

  /// No description provided for @hifzTodayDone.
  ///
  /// In ar, this message translates to:
  /// **'انتهى ورد اليوم. أحسنت!'**
  String get hifzTodayDone;

  /// No description provided for @hifzTodayNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد صفحات عليها مراجعة اليوم.'**
  String get hifzTodayNone;

  /// No description provided for @hifzWirdDone.
  ///
  /// In ar, this message translates to:
  /// **'انتهى ورد اليوم!'**
  String get hifzWirdDone;

  /// No description provided for @hifzWirdDoneKids.
  ///
  /// In ar, this message translates to:
  /// **'أنهيت وردك! 🎉'**
  String get hifzWirdDoneKids;

  /// No description provided for @hifzOverdue.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{متأخرة يومًا} =2{متأخرة يومين} few{متأخرة {n} أيام} other{متأخرة {n} يومًا}}'**
  String hifzOverdue(int n);

  /// No description provided for @hifzReveal.
  ///
  /// In ar, this message translates to:
  /// **'اكشف الصفحة'**
  String get hifzReveal;

  /// No description provided for @hifzRevealHint.
  ///
  /// In ar, this message translates to:
  /// **'سمّع الصفحة من حفظك أولًا، ثم اكشفها وتأكّد.'**
  String get hifzRevealHint;

  /// No description provided for @hifzHowWent.
  ///
  /// In ar, this message translates to:
  /// **'كيف كان الحفظ؟'**
  String get hifzHowWent;

  /// No description provided for @hifzGrade1.
  ///
  /// In ar, this message translates to:
  /// **'نسيتها'**
  String get hifzGrade1;

  /// No description provided for @hifzGrade2.
  ///
  /// In ar, this message translates to:
  /// **'بصعوبة'**
  String get hifzGrade2;

  /// No description provided for @hifzGrade3.
  ///
  /// In ar, this message translates to:
  /// **'جيد'**
  String get hifzGrade3;

  /// No description provided for @hifzGrade4.
  ///
  /// In ar, this message translates to:
  /// **'سهلة'**
  String get hifzGrade4;

  /// No description provided for @hifzNextReview.
  ///
  /// In ar, this message translates to:
  /// **'سُجّلت. ستعود إليك هذه الصفحة {day}.'**
  String hifzNextReview(String day);

  /// No description provided for @hifzRecite.
  ///
  /// In ar, this message translates to:
  /// **'سمّع الصفحة'**
  String get hifzRecite;

  /// No description provided for @hifzReciteKids.
  ///
  /// In ar, this message translates to:
  /// **'سمّع صفحة'**
  String get hifzReciteKids;

  /// No description provided for @hifzReciteHint.
  ///
  /// In ar, this message translates to:
  /// **'سجّل الصفحة من حفظك، وسنصحّحها كلمة كلمة.'**
  String get hifzReciteHint;

  /// No description provided for @hifzSendRecitation.
  ///
  /// In ar, this message translates to:
  /// **'أرسل التسميع'**
  String get hifzSendRecitation;

  /// No description provided for @hifzListening.
  ///
  /// In ar, this message translates to:
  /// **'نستمع إلى التسميع…'**
  String get hifzListening;

  /// No description provided for @hifzListeningHint.
  ///
  /// In ar, this message translates to:
  /// **'ستظهر النتيجة هنا تلقائيًا.'**
  String get hifzListeningHint;

  /// No description provided for @hifzSelfGrade.
  ///
  /// In ar, this message translates to:
  /// **'قيّم الصفحة بنفسك'**
  String get hifzSelfGrade;

  /// No description provided for @hifzLatest.
  ///
  /// In ar, this message translates to:
  /// **'آخر تسميع'**
  String get hifzLatest;

  /// No description provided for @hifzWird.
  ///
  /// In ar, this message translates to:
  /// **'ورد الحفظ'**
  String get hifzWird;

  /// No description provided for @hifzCardLeft.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{بقيت صفحة واحدة اليوم} =2{بقيت صفحتان اليوم} few{بقيت {n} صفحات اليوم} other{بقيت {n} صفحة اليوم}}'**
  String hifzCardLeft(int n);

  /// No description provided for @hifzCardDone.
  ///
  /// In ar, this message translates to:
  /// **'انتهى اليوم'**
  String get hifzCardDone;

  /// No description provided for @hifzCardNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد صفحات اليوم'**
  String get hifzCardNone;

  /// No description provided for @hifzCardKids.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{أنهيت وردك اليوم! ⭐} =1{بقيت لك صفحة واحدة تسمّعها} =2{بقيت لك صفحتان تسمّعهما} few{بقيت لك {n} صفحات تسمّعها} other{بقيت لك {n} صفحة تسمّعها}}'**
  String hifzCardKids(int n);

  /// No description provided for @hifzTell.
  ///
  /// In ar, this message translates to:
  /// **'سجّل ما يحفظه'**
  String get hifzTell;

  /// No description provided for @hifzClear.
  ///
  /// In ar, this message translates to:
  /// **'أزل صفحات'**
  String get hifzClear;

  /// No description provided for @hifzClearHint.
  ///
  /// In ar, this message translates to:
  /// **'الصفحات التي تزيلها تعود جديدة على الخريطة، وتبقى مراجعاتها السابقة.'**
  String get hifzClearHint;

  /// No description provided for @hifzClearConfirm.
  ///
  /// In ar, this message translates to:
  /// **'أتزيل هذه الصفحات من الخريطة؟'**
  String get hifzClearConfirm;

  /// No description provided for @hifzParts.
  ///
  /// In ar, this message translates to:
  /// **'الأجزاء'**
  String get hifzParts;

  /// No description provided for @hifzSurahs.
  ///
  /// In ar, this message translates to:
  /// **'السور'**
  String get hifzSurahs;

  /// No description provided for @hifzSurahHint.
  ///
  /// In ar, this message translates to:
  /// **'اكتب اسم السورة أو رقمها'**
  String get hifzSurahHint;

  /// No description provided for @hifzHowWell.
  ///
  /// In ar, this message translates to:
  /// **'ما درجة حفظها؟'**
  String get hifzHowWell;

  /// No description provided for @hifzChosen.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لم تختر صفحات بعد} =1{صفحة واحدة} =2{صفحتان} few{{n} صفحات} other{{n} صفحة}}'**
  String hifzChosen(int n);

  /// No description provided for @hifzSave.
  ///
  /// In ar, this message translates to:
  /// **'سجّل'**
  String get hifzSave;

  /// No description provided for @hifzMarked.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لم تُسجَّل صفحات} =1{سُجّلت صفحة واحدة} =2{سُجّلت صفحتان} few{سُجّلت {n} صفحات} other{سُجّلت {n} صفحة}}'**
  String hifzMarked(int n);

  /// No description provided for @hifzCleared.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لم تُزَل صفحات} =1{أُزيلت صفحة واحدة} =2{أُزيلت صفحتان} few{أُزيلت {n} صفحات} other{أُزيلت {n} صفحة}}'**
  String hifzCleared(int n);

  /// No description provided for @hifzRecent.
  ///
  /// In ar, this message translates to:
  /// **'آخر المراجعات'**
  String get hifzRecent;

  /// No description provided for @hifzRecentNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد مراجعات في آخر أسبوعين.'**
  String get hifzRecentNone;

  /// No description provided for @mushafTitle.
  ///
  /// In ar, this message translates to:
  /// **'المصحف'**
  String get mushafTitle;

  /// No description provided for @mushafOpen.
  ///
  /// In ar, this message translates to:
  /// **'افتح المصحف'**
  String get mushafOpen;

  /// No description provided for @mushafNone.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد مصحف في هذه الحصة.'**
  String get mushafNone;

  /// No description provided for @mushafPrevious.
  ///
  /// In ar, this message translates to:
  /// **'الصفحة السابقة'**
  String get mushafPrevious;

  /// No description provided for @mushafNext.
  ///
  /// In ar, this message translates to:
  /// **'الصفحة التالية'**
  String get mushafNext;

  /// No description provided for @mushafPageField.
  ///
  /// In ar, this message translates to:
  /// **'صفحة'**
  String get mushafPageField;

  /// No description provided for @mushafPageOfTotal.
  ///
  /// In ar, this message translates to:
  /// **'من {total}'**
  String mushafPageOfTotal(int total);

  /// No description provided for @mushafFollowing.
  ///
  /// In ar, this message translates to:
  /// **'تتقلّب الصفحة مع المعلّم.'**
  String get mushafFollowing;

  /// No description provided for @mushafBackToTeacher.
  ///
  /// In ar, this message translates to:
  /// **'ارجع إلى صفحة المعلّم'**
  String get mushafBackToTeacher;

  /// No description provided for @mushafTeacherOn.
  ///
  /// In ar, this message translates to:
  /// **'المعلّم على صفحة {page}'**
  String mushafTeacherOn(int page);

  /// No description provided for @mushafHintTeacher.
  ///
  /// In ar, this message translates to:
  /// **'انقر على أي كلمة لتعلّمها، ويرى الطالب الصفحة التي تفتحها.'**
  String get mushafHintTeacher;

  /// No description provided for @mushafMarkingClosed.
  ///
  /// In ar, this message translates to:
  /// **'يُفتح تعليم الكلمات مع غرفة الحصة، ويُغلق عندما تسلّم التقرير.'**
  String get mushafMarkingClosed;

  /// No description provided for @mushafMarkWord.
  ///
  /// In ar, this message translates to:
  /// **'علّم الكلمة'**
  String get mushafMarkWord;

  /// No description provided for @mushafClearMark.
  ///
  /// In ar, this message translates to:
  /// **'امسح العلامة'**
  String get mushafClearMark;

  /// No description provided for @mushafEarlier.
  ///
  /// In ar, this message translates to:
  /// **'عُلّمت في حصة سابقة'**
  String get mushafEarlier;

  /// No description provided for @mushafWordMarked.
  ///
  /// In ar, this message translates to:
  /// **'{word}: {kind}'**
  String mushafWordMarked(String word, String kind);

  /// No description provided for @mushafWordEarlier.
  ///
  /// In ar, this message translates to:
  /// **'{word}: {kind}، عُلّمت في حصص سابقة {times}'**
  String mushafWordEarlier(String word, String kind, String times);

  /// No description provided for @mushafVerseEnd.
  ///
  /// In ar, this message translates to:
  /// **'آخر الآية {n}'**
  String mushafVerseEnd(int n);

  /// No description provided for @mushafSurah.
  ///
  /// In ar, this message translates to:
  /// **'سورة {name}'**
  String mushafSurah(String name);

  /// No description provided for @mushafShow.
  ///
  /// In ar, this message translates to:
  /// **'المصحف'**
  String get mushafShow;

  /// No description provided for @mushafShowVideo.
  ///
  /// In ar, this message translates to:
  /// **'الفيديو'**
  String get mushafShowVideo;

  /// No description provided for @mushafBackToVideo.
  ///
  /// In ar, this message translates to:
  /// **'ارجع إلى الفيديو'**
  String get mushafBackToVideo;

  /// No description provided for @mushafFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر الحفظ. حاول مرة أخرى.'**
  String get mushafFailed;

  /// No description provided for @mistakesTitle.
  ///
  /// In ar, this message translates to:
  /// **'دفتر الأخطاء'**
  String get mistakesTitle;

  /// No description provided for @mistakesTitleKids.
  ///
  /// In ar, this message translates to:
  /// **'كلمات نراجعها'**
  String get mistakesTitleKids;

  /// No description provided for @mistakesLead.
  ///
  /// In ar, this message translates to:
  /// **'الكلمات التي عُلّمت في الحصص خلال الأشهر الستة الأخيرة، لتراجعها.'**
  String get mistakesLead;

  /// No description provided for @mistakesLeadTeacher.
  ///
  /// In ar, this message translates to:
  /// **'الكلمات التي عُلّمت في حصص الطالب خلال الأشهر الستة الأخيرة.'**
  String get mistakesLeadTeacher;

  /// No description provided for @mistakesLeadKids.
  ///
  /// In ar, this message translates to:
  /// **'هذه كلمات سنقولها معًا مرة أخرى حتى تصير سهلة.'**
  String get mistakesLeadKids;

  /// No description provided for @mistakesEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد كلمات معلَّمة في الأشهر الستة الأخيرة.'**
  String get mistakesEmpty;

  /// No description provided for @mistakesEmptyKids.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد كلمات نراجعها الآن. أحسنت! ⭐'**
  String get mistakesEmptyKids;

  /// No description provided for @mistakesWords.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =0{لا توجد كلمات} =1{كلمة واحدة} =2{كلمتان} few{{n} كلمات} other{{n} كلمة}}'**
  String mistakesWords(int n);

  /// No description provided for @mistakesTimes.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{مرة} =2{مرتين} few{{n} مرات} other{{n} مرة}}'**
  String mistakesTimes(int n);

  /// No description provided for @mistakesWord.
  ///
  /// In ar, this message translates to:
  /// **'{word}: {kinds}، {times}، آخر مرة {when}'**
  String mistakesWord(String word, String kinds, String times, String when);

  /// No description provided for @mistakesWordKids.
  ///
  /// In ar, this message translates to:
  /// **'{word}: كلمة نراجعها'**
  String mistakesWordKids(String word);

  /// No description provided for @quranTitle.
  ///
  /// In ar, this message translates to:
  /// **'القرآن'**
  String get quranTitle;

  /// No description provided for @quranTitleKids.
  ///
  /// In ar, this message translates to:
  /// **'قرآني'**
  String get quranTitleKids;

  /// No description provided for @quranTitleOf.
  ///
  /// In ar, this message translates to:
  /// **'القرآن مع {name}'**
  String quranTitleOf(String name);

  /// No description provided for @quranCardLead.
  ///
  /// In ar, this message translates to:
  /// **'الخطة والورد والاختبارات والشهادات'**
  String get quranCardLead;

  /// No description provided for @quranCardKids.
  ///
  /// In ar, this message translates to:
  /// **'رحلتي مع القرآن ⭐'**
  String get quranCardKids;

  /// No description provided for @quranNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد خطة قرآن بعد.'**
  String get quranNone;

  /// No description provided for @quranParts.
  ///
  /// In ar, this message translates to:
  /// **'الأجزاء الثلاثون'**
  String get quranParts;

  /// No description provided for @quranPartsKids.
  ///
  /// In ar, this message translates to:
  /// **'كل جزء تحفظه يضيء هنا ⭐'**
  String get quranPartsKids;

  /// No description provided for @quranJuzState.
  ///
  /// In ar, this message translates to:
  /// **'الجزء {n}: {state}'**
  String quranJuzState(int n, String state);

  /// No description provided for @quranJuzDone.
  ///
  /// In ar, this message translates to:
  /// **'محفوظ'**
  String get quranJuzDone;

  /// No description provided for @quranJuzSome.
  ///
  /// In ar, this message translates to:
  /// **'بدأ حفظه'**
  String get quranJuzSome;

  /// No description provided for @quranJuzNone.
  ///
  /// In ar, this message translates to:
  /// **'لم يبدأ'**
  String get quranJuzNone;

  /// No description provided for @quranOpenHifz.
  ///
  /// In ar, this message translates to:
  /// **'خريطة الحفظ ودفتر الأخطاء'**
  String get quranOpenHifz;

  /// No description provided for @quranOpenHifzKids.
  ///
  /// In ar, this message translates to:
  /// **'خريطة حفظي وكلماتي'**
  String get quranOpenHifzKids;

  /// No description provided for @quranWirdKids.
  ///
  /// In ar, this message translates to:
  /// **'وردك ينتظرك اليوم 📖'**
  String get quranWirdKids;

  /// No description provided for @quranPlanHeader.
  ///
  /// In ar, this message translates to:
  /// **'الخطة'**
  String get quranPlanHeader;

  /// No description provided for @quranPlanHeaderKids.
  ///
  /// In ar, this message translates to:
  /// **'طريقي'**
  String get quranPlanHeaderKids;

  /// No description provided for @quranAt.
  ///
  /// In ar, this message translates to:
  /// **'الموضع الآن: {title}'**
  String quranAt(String title);

  /// No description provided for @quranAtKids.
  ///
  /// In ar, this message translates to:
  /// **'وصلت إلى {title} ⭐'**
  String quranAtKids(String title);

  /// No description provided for @quranProgress.
  ///
  /// In ar, this message translates to:
  /// **'أُنجز {percent}% من الخطة'**
  String quranProgress(int percent);

  /// No description provided for @quranFinished.
  ///
  /// In ar, this message translates to:
  /// **'اكتملت الخطة'**
  String get quranFinished;

  /// No description provided for @quranFinishedKids.
  ///
  /// In ar, this message translates to:
  /// **'أكملت الخطة! 🎉'**
  String get quranFinishedKids;

  /// No description provided for @quranWeek.
  ///
  /// In ar, this message translates to:
  /// **'ورد هذا الأسبوع'**
  String get quranWeek;

  /// No description provided for @quranWeekKids.
  ///
  /// In ar, this message translates to:
  /// **'ما سأقرؤه هذا الأسبوع'**
  String get quranWeekKids;

  /// No description provided for @quranPages.
  ///
  /// In ar, this message translates to:
  /// **'الصفحات {pages}'**
  String quranPages(String pages);

  /// No description provided for @quranStops.
  ///
  /// In ar, this message translates to:
  /// **'يصل به إلى اختبار: {stops}'**
  String quranStops(String stops);

  /// No description provided for @quranRecent.
  ///
  /// In ar, this message translates to:
  /// **'آخر الحصص'**
  String get quranRecent;

  /// No description provided for @quranRecentNone.
  ///
  /// In ar, this message translates to:
  /// **'لم تُسجَّل نتائج بعد.'**
  String get quranRecentNone;

  /// No description provided for @quranAdvanced.
  ///
  /// In ar, this message translates to:
  /// **'انتقل إلى الورد التالي'**
  String get quranAdvanced;

  /// No description provided for @quranStays.
  ///
  /// In ar, this message translates to:
  /// **'يعيد الورد'**
  String get quranStays;

  /// No description provided for @quranExams.
  ///
  /// In ar, this message translates to:
  /// **'الاختبارات'**
  String get quranExams;

  /// No description provided for @quranExamsKids.
  ///
  /// In ar, this message translates to:
  /// **'اختباراتي'**
  String get quranExamsKids;

  /// No description provided for @quranExamsNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد اختبارات بعد.'**
  String get quranExamsNone;

  /// No description provided for @quranExamWith.
  ///
  /// In ar, this message translates to:
  /// **'مع {name}'**
  String quranExamWith(String name);

  /// No description provided for @quranExamRetakeOn.
  ///
  /// In ar, this message translates to:
  /// **'الإعادة يوم {day}'**
  String quranExamRetakeOn(String day);

  /// No description provided for @quranExamNotBefore.
  ///
  /// In ar, this message translates to:
  /// **'لا يُحجز قبل {day}'**
  String quranExamNotBefore(String day);

  /// No description provided for @quranCertificates.
  ///
  /// In ar, this message translates to:
  /// **'الشهادات'**
  String get quranCertificates;

  /// No description provided for @quranCertificatesKids.
  ///
  /// In ar, this message translates to:
  /// **'شهاداتي'**
  String get quranCertificatesKids;

  /// No description provided for @quranCertificateCode.
  ///
  /// In ar, this message translates to:
  /// **'رمز التحقق: {code}'**
  String quranCertificateCode(String code);

  /// No description provided for @quranCertificateRevoked.
  ///
  /// In ar, this message translates to:
  /// **'أُلغيت'**
  String get quranCertificateRevoked;

  /// No description provided for @quranCertificateOpen.
  ///
  /// In ar, this message translates to:
  /// **'افتح الشهادة'**
  String get quranCertificateOpen;

  /// No description provided for @quranLessonTitle.
  ///
  /// In ar, this message translates to:
  /// **'حصة القرآن'**
  String get quranLessonTitle;

  /// No description provided for @quranLessonOpen.
  ///
  /// In ar, this message translates to:
  /// **'ورد الحصة'**
  String get quranLessonOpen;

  /// No description provided for @quranLessonNoPlan.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد خطة قرآن لهذه الحصة.'**
  String get quranLessonNoPlan;

  /// No description provided for @quranPartRecited.
  ///
  /// In ar, this message translates to:
  /// **'سمّعه الطالب'**
  String get quranPartRecited;

  /// No description provided for @quranMistakes.
  ///
  /// In ar, this message translates to:
  /// **'الأخطاء'**
  String get quranMistakes;

  /// No description provided for @quranMistakesHint.
  ///
  /// In ar, this message translates to:
  /// **'إن لم تعدّ الأخطاء هنا، فتُحسب الكلمات المعلَّمة في المصحف.'**
  String get quranMistakesHint;

  /// No description provided for @quranMistakeLess.
  ///
  /// In ar, this message translates to:
  /// **'أنقص {kind}'**
  String quranMistakeLess(String kind);

  /// No description provided for @quranMistakeMore.
  ///
  /// In ar, this message translates to:
  /// **'زد {kind}'**
  String quranMistakeMore(String kind);

  /// No description provided for @quranGrade.
  ///
  /// In ar, this message translates to:
  /// **'التقدير'**
  String get quranGrade;

  /// No description provided for @quranGradeAuto.
  ///
  /// In ar, this message translates to:
  /// **'من الأخطاء'**
  String get quranGradeAuto;

  /// No description provided for @quranNote.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظة'**
  String get quranNote;

  /// No description provided for @quranNoteHint.
  ///
  /// In ar, this message translates to:
  /// **'لماذا اخترت تقديرًا غير تقدير الأخطاء؟'**
  String get quranNoteHint;

  /// No description provided for @quranNoteNeeded.
  ///
  /// In ar, this message translates to:
  /// **'اكتب ملاحظة تشرح التقدير الذي اخترته.'**
  String get quranNoteNeeded;

  /// No description provided for @quranChooseParts.
  ///
  /// In ar, this message translates to:
  /// **'اختر ما سمّعه الطالب.'**
  String get quranChooseParts;

  /// No description provided for @quranSubmit.
  ///
  /// In ar, this message translates to:
  /// **'سجّل النتيجة'**
  String get quranSubmit;

  /// No description provided for @quranRecordedAdvanced.
  ///
  /// In ar, this message translates to:
  /// **'سُجّلت النتيجة، وينتقل الطالب إلى الورد التالي.'**
  String get quranRecordedAdvanced;

  /// No description provided for @quranRecordedStays.
  ///
  /// In ar, this message translates to:
  /// **'سُجّلت النتيجة، ويعيد الطالب الورد نفسه.'**
  String get quranRecordedStays;

  /// No description provided for @quranAlreadyRecorded.
  ///
  /// In ar, this message translates to:
  /// **'سُجّلت نتيجة هذا الطالب في هذه الحصة.'**
  String get quranAlreadyRecorded;

  /// No description provided for @quranStudent.
  ///
  /// In ar, this message translates to:
  /// **'الطالب'**
  String get quranStudent;

  /// No description provided for @quranPace.
  ///
  /// In ar, this message translates to:
  /// **'الوتيرة'**
  String get quranPace;

  /// No description provided for @quranPaceLine.
  ///
  /// In ar, this message translates to:
  /// **'الجديد {amount} {unit} · المراجعة القريبة {near} · البعيدة {far}'**
  String quranPaceLine(String amount, String unit, String near, String far);

  /// No description provided for @quranPaceNew.
  ///
  /// In ar, this message translates to:
  /// **'الجديد في كل حصة ({unit})'**
  String quranPaceNew(String unit);

  /// No description provided for @quranPaceNear.
  ///
  /// In ar, this message translates to:
  /// **'المراجعة القريبة (عدد الأوراد)'**
  String get quranPaceNear;

  /// No description provided for @quranPaceFar.
  ///
  /// In ar, this message translates to:
  /// **'المراجعة البعيدة (عدد الصفحات)'**
  String get quranPaceFar;

  /// No description provided for @quranPaceSave.
  ///
  /// In ar, this message translates to:
  /// **'احفظ الوتيرة'**
  String get quranPaceSave;

  /// No description provided for @quranPaceSaved.
  ///
  /// In ar, this message translates to:
  /// **'حُفظت الوتيرة.'**
  String get quranPaceSaved;

  /// No description provided for @quranPaceProgram.
  ///
  /// In ar, this message translates to:
  /// **'عُد إلى وتيرة البرنامج'**
  String get quranPaceProgram;

  /// No description provided for @quranExaminerTitle.
  ///
  /// In ar, this message translates to:
  /// **'اختبارات القرآن'**
  String get quranExaminerTitle;

  /// No description provided for @quranExaminerBooked.
  ///
  /// In ar, this message translates to:
  /// **'المحجوزة'**
  String get quranExaminerBooked;

  /// No description provided for @quranExaminerNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد اختبارات محجوزة معك.'**
  String get quranExaminerNone;

  /// No description provided for @quranExaminerRecent.
  ///
  /// In ar, this message translates to:
  /// **'آخر النتائج'**
  String get quranExaminerRecent;

  /// No description provided for @quranExamRecord.
  ///
  /// In ar, this message translates to:
  /// **'سجّل نتيجة الاختبار'**
  String get quranExamRecord;

  /// No description provided for @quranExamFailHint.
  ///
  /// In ar, this message translates to:
  /// **'إن لم ينجح الطالب، فاكتب ما يراجعه واختر يوم الإعادة.'**
  String get quranExamFailHint;

  /// No description provided for @quranExamNote.
  ///
  /// In ar, this message translates to:
  /// **'كلمة للطالب'**
  String get quranExamNote;

  /// No description provided for @quranExamRetake.
  ///
  /// In ar, this message translates to:
  /// **'يوم الإعادة'**
  String get quranExamRetake;

  /// No description provided for @quranExamRetakePick.
  ///
  /// In ar, this message translates to:
  /// **'اختر اليوم'**
  String get quranExamRetakePick;

  /// No description provided for @quranExamSaved.
  ///
  /// In ar, this message translates to:
  /// **'سُجّلت النتيجة: {status}'**
  String quranExamSaved(String status);

  /// No description provided for @signInLead.
  ///
  /// In ar, this message translates to:
  /// **'ادخل بحسابك في الأكاديمية.'**
  String get signInLead;

  /// No description provided for @signInAcademy.
  ///
  /// In ar, this message translates to:
  /// **'الأكاديمية'**
  String get signInAcademy;

  /// No description provided for @signInAcademyHint.
  ///
  /// In ar, this message translates to:
  /// **'رمز الأكاديمية كما أرسلته إليك، مثل demo'**
  String get signInAcademyHint;

  /// No description provided for @signInEmail.
  ///
  /// In ar, this message translates to:
  /// **'البريد الإلكتروني'**
  String get signInEmail;

  /// No description provided for @signInPassword.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور'**
  String get signInPassword;

  /// No description provided for @signInShowPassword.
  ///
  /// In ar, this message translates to:
  /// **'أظهر كلمة المرور'**
  String get signInShowPassword;

  /// No description provided for @signInHidePassword.
  ///
  /// In ar, this message translates to:
  /// **'أخفِ كلمة المرور'**
  String get signInHidePassword;

  /// No description provided for @signInRequired.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحقل مطلوب.'**
  String get signInRequired;

  /// No description provided for @signInStaffOnly.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحساب يعمل على موقع الأكاديمية فقط، لا في التطبيق.'**
  String get signInStaffOnly;

  /// No description provided for @signInTwoFactorTitle.
  ///
  /// In ar, this message translates to:
  /// **'التحقق بخطوتين'**
  String get signInTwoFactorTitle;

  /// No description provided for @signInTwoFactorLead.
  ///
  /// In ar, this message translates to:
  /// **'اكتب الرمز الذي يظهر الآن في تطبيق المصادقة، أو أحد رموز الاسترداد.'**
  String get signInTwoFactorLead;

  /// No description provided for @signInTwoFactorCode.
  ///
  /// In ar, this message translates to:
  /// **'الرمز'**
  String get signInTwoFactorCode;

  /// No description provided for @signInStartAgain.
  ///
  /// In ar, this message translates to:
  /// **'ابدأ من جديد'**
  String get signInStartAgain;

  /// No description provided for @navHifz.
  ///
  /// In ar, this message translates to:
  /// **'الحفظ'**
  String get navHifz;

  /// No description provided for @navMushaf.
  ///
  /// In ar, this message translates to:
  /// **'المصحف'**
  String get navMushaf;

  /// No description provided for @navQuran.
  ///
  /// In ar, this message translates to:
  /// **'القرآن'**
  String get navQuran;

  /// No description provided for @mushafLessons.
  ///
  /// In ar, this message translates to:
  /// **'الحصص القادمة'**
  String get mushafLessons;

  /// No description provided for @mushafLessonsNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد حصص قادمة.'**
  String get mushafLessonsNone;

  /// No description provided for @teacherLessonsNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد حصص هذا الأسبوع.'**
  String get teacherLessonsNone;

  /// No description provided for @teacherStudentsNone.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد طلاب بعد.'**
  String get teacherStudentsNone;

  /// No description provided for @settings.
  ///
  /// In ar, this message translates to:
  /// **'الإعدادات'**
  String get settings;

  /// No description provided for @otherAccounts.
  ///
  /// In ar, this message translates to:
  /// **'حسابات أخرى على هذا الجهاز'**
  String get otherAccounts;

  /// No description provided for @errorForbiddenBody.
  ///
  /// In ar, this message translates to:
  /// **'إن رأيت أن هذا خطأ، فتواصل مع الأكاديمية.'**
  String get errorForbiddenBody;

  /// No description provided for @errorForbiddenTitle.
  ///
  /// In ar, this message translates to:
  /// **'لا يُسمح لك بعرض هذا'**
  String get errorForbiddenTitle;

  /// No description provided for @errorOfflineTitle.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد اتصال بالإنترنت'**
  String get errorOfflineTitle;

  /// No description provided for @errorServerBody.
  ///
  /// In ar, this message translates to:
  /// **'نعمل على إصلاحها. حاول مرة أخرى بعد قليل.'**
  String get errorServerBody;

  /// No description provided for @errorServerTitle.
  ///
  /// In ar, this message translates to:
  /// **'حدثت مشكلة لدينا'**
  String get errorServerTitle;

  /// No description provided for @moduleOffByAcademy.
  ///
  /// In ar, this message translates to:
  /// **'أوقفت الأكاديمية هذا القسم، وما فيه محفوظ ويعود متى أعادت تشغيله.'**
  String get moduleOffByAcademy;

  /// No description provided for @moduleOffByPlan.
  ///
  /// In ar, this message translates to:
  /// **'هذا القسم ليس ضمن باقة الأكاديمية الحالية. إن احتجت إليه فتواصل مع الأكاديمية.'**
  String get moduleOffByPlan;

  /// No description provided for @moduleOffTitle.
  ///
  /// In ar, this message translates to:
  /// **'هذا القسم غير متاح الآن'**
  String get moduleOffTitle;

  /// No description provided for @reloadFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر التحديث، وقد يكون ما تراه قديمًا.'**
  String get reloadFailed;

  /// No description provided for @noticeExpired.
  ///
  /// In ar, this message translates to:
  /// **'انتهى الدخول إلى هذا الحساب. ادخل مرة أخرى.'**
  String get noticeExpired;

  /// No description provided for @noticeSignedOut.
  ///
  /// In ar, this message translates to:
  /// **'خرجت من الحساب.'**
  String get noticeSignedOut;

  /// No description provided for @today.
  ///
  /// In ar, this message translates to:
  /// **'اليوم'**
  String get today;

  /// No description provided for @tomorrow.
  ///
  /// In ar, this message translates to:
  /// **'غدًا'**
  String get tomorrow;

  /// No description provided for @inMinutes.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{دقيقة} =2{دقيقتين} few{{n} دقائق} other{{n} دقيقة}}'**
  String inMinutes(int n);

  /// No description provided for @inHours.
  ///
  /// In ar, this message translates to:
  /// **'{n, plural, =1{ساعة} =2{ساعتين} few{{n} ساعات} other{{n} ساعة}}'**
  String inHours(int n);

  /// No description provided for @hours.
  ///
  /// In ar, this message translates to:
  /// **'{h} ساعة'**
  String hours(String h);

  /// No description provided for @notNow.
  ///
  /// In ar, this message translates to:
  /// **'ليس الآن'**
  String get notNow;

  /// No description provided for @linkNotOpened.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد تطبيق على هذا الهاتف يفتح هذا الرابط.'**
  String get linkNotOpened;

  /// No description provided for @language.
  ///
  /// In ar, this message translates to:
  /// **'اللغة'**
  String get language;

  /// No description provided for @timezone.
  ///
  /// In ar, this message translates to:
  /// **'التوقيت'**
  String get timezone;

  /// No description provided for @navLessons.
  ///
  /// In ar, this message translates to:
  /// **'الحصص'**
  String get navLessons;

  /// No description provided for @navMore.
  ///
  /// In ar, this message translates to:
  /// **'المزيد'**
  String get navMore;

  /// No description provided for @navStudents.
  ///
  /// In ar, this message translates to:
  /// **'الطلاب'**
  String get navStudents;

  /// No description provided for @signIn.
  ///
  /// In ar, this message translates to:
  /// **'ادخل'**
  String get signIn;

  /// No description provided for @signOut.
  ///
  /// In ar, this message translates to:
  /// **'اخرج من هذا الحساب'**
  String get signOut;

  /// No description provided for @aboutLearner.
  ///
  /// In ar, this message translates to:
  /// **'عن {name}'**
  String aboutLearner(String name);

  /// No description provided for @pickLearner.
  ///
  /// In ar, this message translates to:
  /// **'عن مَن؟'**
  String get pickLearner;

  /// No description provided for @pickedNow.
  ///
  /// In ar, this message translates to:
  /// **'الآن'**
  String get pickedNow;

  /// No description provided for @micDenied.
  ///
  /// In ar, this message translates to:
  /// **'نحتاج إلى إذن الميكروفون لتسجّل. فعّله من إعدادات الهاتف.'**
  String get micDenied;

  /// No description provided for @cannotPlay.
  ///
  /// In ar, this message translates to:
  /// **'لا نستطيع تشغيل هذا التسجيل هنا.'**
  String get cannotPlay;

  /// No description provided for @pause.
  ///
  /// In ar, this message translates to:
  /// **'أوقف'**
  String get pause;

  /// No description provided for @playRecording.
  ///
  /// In ar, this message translates to:
  /// **'شغّل التسجيل'**
  String get playRecording;

  /// No description provided for @recordAgain.
  ///
  /// In ar, this message translates to:
  /// **'سجّل مرة أخرى'**
  String get recordAgain;

  /// No description provided for @recordKids.
  ///
  /// In ar, this message translates to:
  /// **'سجّل تسميعك'**
  String get recordKids;

  /// No description provided for @recordVoice.
  ///
  /// In ar, this message translates to:
  /// **'سجّل صوتك'**
  String get recordVoice;

  /// No description provided for @recordingLimit.
  ///
  /// In ar, this message translates to:
  /// **'توقف التسجيل عند {n, plural, =1{دقيقة} =2{دقيقتين} few{{n} دقائق} other{{n} دقيقة}}.'**
  String recordingLimit(int n);

  /// No description provided for @recordingNow.
  ///
  /// In ar, this message translates to:
  /// **'يسجّل… {time}'**
  String recordingNow(String time);

  /// No description provided for @stopRecording.
  ///
  /// In ar, this message translates to:
  /// **'أوقف التسجيل'**
  String get stopRecording;
}

class _AppLocalizationsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) => <String>['ar', 'en'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ar':
      return AppLocalizationsAr();
    case 'en':
      return AppLocalizationsEn();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
