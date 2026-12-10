// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get retry => 'Try again';

  @override
  String get offline => 'You\'re offline. Check your connection and try again.';

  @override
  String get problem => 'Something went wrong. Try again.';

  @override
  String get close => 'Close';

  @override
  String get send => 'Send';

  @override
  String get cancelled => 'The lesson is cancelled.';

  @override
  String grade(int g) {
    return 'Grade: $g of 5';
  }

  @override
  String get doneToday => 'Done today';

  @override
  String get paused => 'Paused';

  @override
  String get awesome => 'Awesome!';

  @override
  String get reciteTitle => 'Recitation check';

  @override
  String get reciteToggle => 'Check the recitation automatically';

  @override
  String get reciteHint =>
      'When the student hands in a recording, the words missed or said wrong are marked for you. For you alone; the family never sees it.';

  @override
  String reciteSuggestion(String title) {
    return 'From the lesson\'s text: $title';
  }

  @override
  String reciteFromMistakes(String title) {
    return 'From the lesson\'s mistakes: $title';
  }

  @override
  String get reciteSurah => 'Surah';

  @override
  String get reciteChooseSurah => 'Choose the surah';

  @override
  String get reciteSearch => 'Search for a surah';

  @override
  String get reciteFrom => 'From verse';

  @override
  String get reciteTo => 'To verse';

  @override
  String reciteWhat(String title) {
    return 'To recite: $title';
  }

  @override
  String get reciteMissing => 'Missed';

  @override
  String get reciteWrong => 'Wrong';

  @override
  String get reciteExtra => 'Extra';

  @override
  String reciteSaid(String word) {
    return 'Said: $word';
  }

  @override
  String get reciteHeard => 'What was heard';

  @override
  String get remove => 'Remove';

  @override
  String get gradeLabel => 'Grade';

  @override
  String get hifzTitle => 'Hifz map';

  @override
  String get hifzTitleKids => 'My hifz map';

  @override
  String hifzTitleOf(String name) {
    return '$name\'s hifz map';
  }

  @override
  String get hifzNoText => 'The Quran\'s text is not here yet; the map shows once it is.';

  @override
  String hifzMemorized(int n, int total) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n pages memorized of $total',
      one: '1 page memorized of $total',
      zero: 'No pages memorized yet of $total',
    );
    return '$_temp0';
  }

  @override
  String hifzMemorizedKids(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'You know $n pages! ⭐',
      one: 'You know 1 page! ⭐',
      zero: 'No pages yet. Let\'s start!',
    );
    return '$_temp0';
  }

  @override
  String hifzJuz(int n) {
    return 'Part $n';
  }

  @override
  String hifzJuzSummary(int n, String summary) {
    return 'Part $n: $summary';
  }

  @override
  String hifzPageNumber(int page) {
    return 'Page $page';
  }

  @override
  String hifzPageOf(int page, int juz) {
    return 'Page $page · Part $juz';
  }

  @override
  String get hifzToday => 'Today\'s review';

  @override
  String hifzTodayProgress(int done, int daily) {
    String _temp0 = intl.Intl.pluralLogic(daily, locale: localeName, other: '$daily pages', one: '1 page');
    return '$done of $_temp0 done';
  }

  @override
  String get hifzTodayDone => 'Today\'s review is done. Well done!';

  @override
  String get hifzTodayNone => 'No pages to review today.';

  @override
  String get hifzWirdDone => 'Today\'s review is done!';

  @override
  String get hifzWirdDoneKids => 'You finished your review! 🎉';

  @override
  String hifzOverdue(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n days late', one: '1 day late');
    return '$_temp0';
  }

  @override
  String get hifzReveal => 'Show the page';

  @override
  String get hifzRevealHint => 'Recite the page from memory first, then show it and check.';

  @override
  String get hifzHowWent => 'How did it go?';

  @override
  String get hifzGrade1 => 'Forgot it';

  @override
  String get hifzGrade2 => 'Hard';

  @override
  String get hifzGrade3 => 'Good';

  @override
  String get hifzGrade4 => 'Easy';

  @override
  String hifzNextReview(String day) {
    return 'Saved. This page comes back on $day.';
  }

  @override
  String get hifzRecite => 'Recite the page';

  @override
  String get hifzReciteKids => 'Recite a page';

  @override
  String get hifzReciteHint => 'Record the page from memory, and it is checked word by word.';

  @override
  String get hifzSendRecitation => 'Send the recitation';

  @override
  String get hifzListening => 'Listening to the recitation…';

  @override
  String get hifzListeningHint => 'The result shows here by itself.';

  @override
  String get hifzSelfGrade => 'Grade the page yourself';

  @override
  String get hifzLatest => 'Last recitation';

  @override
  String get hifzWird => 'Hifz review';

  @override
  String hifzCardLeft(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n pages left today', one: '1 page left today');
    return '$_temp0';
  }

  @override
  String get hifzCardDone => 'Done today';

  @override
  String get hifzCardNone => 'No pages today';

  @override
  String hifzCardKids(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n pages left to recite',
      one: '1 page left to recite',
      zero: 'You finished today\'s review! ⭐',
    );
    return '$_temp0';
  }

  @override
  String get hifzTell => 'Say what they know';

  @override
  String get hifzClear => 'Take pages off';

  @override
  String get hifzClearHint => 'The pages you take off are new on the map again; their past reviews stay.';

  @override
  String get hifzClearConfirm => 'Take these pages off the map?';

  @override
  String get hifzParts => 'Parts';

  @override
  String get hifzSurahs => 'Surahs';

  @override
  String get hifzSurahHint => 'Type a surah\'s name or number';

  @override
  String get hifzHowWell => 'How well?';

  @override
  String hifzChosen(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n pages', one: '1 page', zero: 'No pages chosen yet');
    return '$_temp0';
  }

  @override
  String get hifzSave => 'Save';

  @override
  String hifzMarked(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n pages saved', one: '1 page saved', zero: 'No pages saved');
    return '$_temp0';
  }

  @override
  String hifzCleared(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n pages taken off',
      one: '1 page taken off',
      zero: 'No pages taken off',
    );
    return '$_temp0';
  }

  @override
  String get hifzRecent => 'Recent reviews';

  @override
  String get hifzRecentNone => 'No reviews in the last two weeks.';

  @override
  String get mushafTitle => 'Mushaf';

  @override
  String get mushafOpen => 'Open the mushaf';

  @override
  String get mushafNone => 'This lesson has no mushaf.';

  @override
  String get mushafPrevious => 'Previous page';

  @override
  String get mushafNext => 'Next page';

  @override
  String get mushafPageField => 'Page';

  @override
  String mushafPageOfTotal(int total) {
    return 'of $total';
  }

  @override
  String get mushafFollowing => 'The page turns with the teacher.';

  @override
  String get mushafBackToTeacher => 'Back to the teacher\'s page';

  @override
  String mushafTeacherOn(int page) {
    return 'The teacher is on page $page';
  }

  @override
  String get mushafHintTeacher => 'Tap a word to mark it; the student sees the page you have open.';

  @override
  String get mushafMarkingClosed => 'Marking words opens with the lesson\'s room and closes once you hand in the report.';

  @override
  String get mushafMarkWord => 'Mark the word';

  @override
  String get mushafClearMark => 'Clear the mark';

  @override
  String get mushafEarlier => 'Marked in an earlier lesson';

  @override
  String mushafWordMarked(String word, String kind) {
    return '$word: $kind';
  }

  @override
  String mushafWordEarlier(String word, String kind, String times) {
    return '$word: $kind, marked in earlier lessons $times';
  }

  @override
  String mushafVerseEnd(int n) {
    return 'End of verse $n';
  }

  @override
  String mushafSurah(String name) {
    return 'Surah $name';
  }

  @override
  String get mushafShow => 'Mushaf';

  @override
  String get mushafShowVideo => 'Video';

  @override
  String get mushafBackToVideo => 'Back to the video';

  @override
  String get mushafFailed => 'Couldn\'t save. Try again.';

  @override
  String get mistakesTitle => 'Mistakes notebook';

  @override
  String get mistakesTitleKids => 'Words to practise';

  @override
  String get mistakesLead => 'The words marked in lessons in the last six months, to go over again.';

  @override
  String get mistakesLeadTeacher => 'The words marked in the student\'s lessons in the last six months.';

  @override
  String get mistakesLeadKids => 'Words we\'ll say again together until they\'re easy.';

  @override
  String get mistakesEmpty => 'No words marked in the last six months.';

  @override
  String get mistakesEmptyKids => 'No words to practise right now. Well done! ⭐';

  @override
  String mistakesWords(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n words', one: '1 word', zero: 'No words');
    return '$_temp0';
  }

  @override
  String mistakesTimes(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n times', two: 'twice', one: 'once');
    return '$_temp0';
  }

  @override
  String mistakesWord(String word, String kinds, String times, String when) {
    return '$word: $kinds, $times, last $when';
  }

  @override
  String mistakesWordKids(String word) {
    return '$word: a word to practise';
  }

  @override
  String get quranTitle => 'Quran';

  @override
  String get quranTitleKids => 'My Quran';

  @override
  String quranTitleOf(String name) {
    return '$name\'s Quran';
  }

  @override
  String get quranCardLead => 'The plan, the review, exams and certificates';

  @override
  String get quranCardKids => 'My Quran journey ⭐';

  @override
  String get quranNone => 'No Quran plan yet.';

  @override
  String get quranParts => 'The thirty parts';

  @override
  String get quranPartsKids => 'Every part you learn lights up here ⭐';

  @override
  String quranJuzState(int n, String state) {
    return 'Part $n: $state';
  }

  @override
  String get quranJuzDone => 'memorized';

  @override
  String get quranJuzSome => 'started';

  @override
  String get quranJuzNone => 'not started';

  @override
  String get quranOpenHifz => 'Hifz map and mistakes notebook';

  @override
  String get quranOpenHifzKids => 'My hifz map and my words';

  @override
  String get quranWirdKids => 'Your review is waiting today 📖';

  @override
  String get quranPlanHeader => 'The plan';

  @override
  String get quranPlanHeaderKids => 'My way';

  @override
  String quranAt(String title) {
    return 'Now at: $title';
  }

  @override
  String quranAtKids(String title) {
    return 'You reached $title ⭐';
  }

  @override
  String quranProgress(int percent) {
    return '$percent% of the plan done';
  }

  @override
  String get quranFinished => 'The plan is complete';

  @override
  String get quranFinishedKids => 'You finished the plan! 🎉';

  @override
  String get quranWeek => 'This week\'s portion';

  @override
  String get quranWeekKids => 'What I\'ll read this week';

  @override
  String quranPages(String pages) {
    return 'Pages $pages';
  }

  @override
  String quranStops(String stops) {
    return 'It reaches an exam: $stops';
  }

  @override
  String get quranRecent => 'Recent lessons';

  @override
  String get quranRecentNone => 'No results yet.';

  @override
  String get quranAdvanced => 'Moved on';

  @override
  String get quranStays => 'Repeats the portion';

  @override
  String get quranExams => 'Exams';

  @override
  String get quranExamsKids => 'My exams';

  @override
  String get quranExamsNone => 'No exams yet.';

  @override
  String quranExamWith(String name) {
    return 'With $name';
  }

  @override
  String quranExamRetakeOn(String day) {
    return 'Retake on $day';
  }

  @override
  String quranExamNotBefore(String day) {
    return 'Not booked before $day';
  }

  @override
  String get quranCertificates => 'Certificates';

  @override
  String get quranCertificatesKids => 'My certificates';

  @override
  String quranCertificateCode(String code) {
    return 'Verification code: $code';
  }

  @override
  String get quranCertificateRevoked => 'Revoked';

  @override
  String get quranCertificateOpen => 'Open the certificate';

  @override
  String get quranLessonTitle => 'Quran lesson';

  @override
  String get quranLessonOpen => 'The lesson\'s portion';

  @override
  String get quranLessonNoPlan => 'This lesson has no Quran plan.';

  @override
  String get quranPartRecited => 'Recited';

  @override
  String get quranMistakes => 'Mistakes';

  @override
  String get quranMistakesHint => 'If you don\'t count mistakes here, the words marked in the mushaf are counted.';

  @override
  String quranMistakeLess(String kind) {
    return 'One less $kind';
  }

  @override
  String quranMistakeMore(String kind) {
    return 'One more $kind';
  }

  @override
  String get quranGrade => 'Grade';

  @override
  String get quranGradeAuto => 'From the mistakes';

  @override
  String get quranNote => 'Note';

  @override
  String get quranNoteHint => 'Why a grade other than the mistakes\' one?';

  @override
  String get quranNoteNeeded => 'Write a note on the grade you chose.';

  @override
  String get quranChooseParts => 'Choose what the student recited.';

  @override
  String get quranSubmit => 'Save the result';

  @override
  String get quranRecordedAdvanced => 'Saved; the student moves on to the next portion.';

  @override
  String get quranRecordedStays => 'Saved; the student repeats this portion.';

  @override
  String get quranAlreadyRecorded => 'This student\'s result for this lesson is saved.';

  @override
  String get quranStudent => 'Student';

  @override
  String get quranPace => 'Pace';

  @override
  String quranPaceLine(String amount, String unit, String near, String far) {
    return 'New $amount $unit · near review $near · far $far';
  }

  @override
  String quranPaceNew(String unit) {
    return 'New each lesson ($unit)';
  }

  @override
  String get quranPaceNear => 'Near review (portions)';

  @override
  String get quranPaceFar => 'Far review (pages)';

  @override
  String get quranPaceSave => 'Save the pace';

  @override
  String get quranPaceSaved => 'Pace saved.';

  @override
  String get quranPaceProgram => 'Back to the program\'s pace';

  @override
  String get quranExaminerTitle => 'Quran exams';

  @override
  String get quranExaminerBooked => 'Booked';

  @override
  String get quranExaminerNone => 'No exams booked with you.';

  @override
  String get quranExaminerRecent => 'Recent results';

  @override
  String get quranExamRecord => 'Record the exam\'s result';

  @override
  String get quranExamFailHint => 'If the student doesn\'t pass, write what to work on and choose the retake day.';

  @override
  String get quranExamNote => 'Words to the student';

  @override
  String get quranExamRetake => 'Retake day';

  @override
  String get quranExamRetakePick => 'Choose the day';

  @override
  String quranExamSaved(String status) {
    return 'Result saved: $status';
  }

  @override
  String get signInLead => 'Sign in with your academy account.';

  @override
  String get signInAcademy => 'Academy';

  @override
  String get signInAcademyHint => 'The academy code it sent you, like demo';

  @override
  String get signInEmail => 'Email';

  @override
  String get signInPassword => 'Password';

  @override
  String get signInShowPassword => 'Show the password';

  @override
  String get signInHidePassword => 'Hide the password';

  @override
  String get signInRequired => 'This is required.';

  @override
  String get signInStaffOnly => 'This account works on the academy\'s website, not in the app.';

  @override
  String get signInTwoFactorTitle => 'Two-step sign-in';

  @override
  String get signInTwoFactorLead => 'Enter the code your authenticator app shows now, or a recovery code.';

  @override
  String get signInTwoFactorCode => 'Code';

  @override
  String get signInStartAgain => 'Start again';

  @override
  String get navHifz => 'Hifz';

  @override
  String get navMushaf => 'Mushaf';

  @override
  String get navQuran => 'Quran';

  @override
  String get mushafLessons => 'Coming lessons';

  @override
  String get mushafLessonsNone => 'No lessons coming up.';

  @override
  String get teacherLessonsNone => 'No lessons this week.';

  @override
  String get teacherStudentsNone => 'No students yet.';

  @override
  String get settings => 'Settings';

  @override
  String get otherAccounts => 'Other accounts on this device';

  @override
  String get errorForbiddenBody => 'If that looks wrong, ask the academy.';

  @override
  String get errorForbiddenTitle => 'You can\'t see this';

  @override
  String get errorOfflineTitle => 'You\'re offline';

  @override
  String get errorServerBody => 'We\'re on it. Try again in a little while.';

  @override
  String get errorServerTitle => 'Something broke on our side';

  @override
  String get moduleOffByAcademy =>
      'The academy has turned this part off. Nothing in it is lost, and it comes back when they turn it on again.';

  @override
  String get moduleOffByPlan => 'This part isn\'t in the academy\'s current plan. If you need it, ask the academy.';

  @override
  String get moduleOffTitle => 'This part isn\'t available now';

  @override
  String get reloadFailed => 'Couldn\'t refresh; what you see may be out of date.';

  @override
  String get noticeExpired => 'That account\'s sign-in ended. Please sign in again.';

  @override
  String get noticeSignedOut => 'Signed out.';

  @override
  String get today => 'Today';

  @override
  String get tomorrow => 'Tomorrow';

  @override
  String inMinutes(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n minutes', one: '1 minute');
    return '$_temp0';
  }

  @override
  String inHours(int n) {
    String _temp0 = intl.Intl.pluralLogic(n, locale: localeName, other: '$n hours', one: '1 hour');
    return '$_temp0';
  }

  @override
  String hours(String h) {
    return '$h hours';
  }

  @override
  String get notNow => 'Not now';

  @override
  String get linkNotOpened => 'No app on this phone can open this link.';

  @override
  String get language => 'Language';

  @override
  String get timezone => 'Time zone';

  @override
  String get navLessons => 'Lessons';

  @override
  String get navMore => 'More';

  @override
  String get navStudents => 'Students';

  @override
  String get signIn => 'Sign in';

  @override
  String get signOut => 'Sign out of this account';

  @override
  String aboutLearner(String name) {
    return 'About $name';
  }

  @override
  String get pickLearner => 'About whom?';

  @override
  String get pickedNow => 'Now';

  @override
  String get micDenied => 'We need the microphone to record. Allow it in your phone settings.';

  @override
  String get cannotPlay => 'This recording can\'t play here.';

  @override
  String get pause => 'Pause';

  @override
  String get playRecording => 'Play the recording';

  @override
  String get recordAgain => 'Record again';

  @override
  String get recordKids => 'Record yourself';

  @override
  String get recordVoice => 'Record your voice';

  @override
  String recordingLimit(int n) {
    return 'Recording stopped at $n minutes.';
  }

  @override
  String recordingNow(String time) {
    return 'Recording… $time';
  }

  @override
  String get stopRecording => 'Stop';
}
