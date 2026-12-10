import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:rattil/app/theme/app_theme.dart';
import 'package:rattil/app/theme/stage.dart';
import 'package:rattil/core/l10n/l10n.dart';
import 'package:rattil/features/homework/domain/recitation.dart';
import 'package:rattil/features/teaching/presentation/widgets/recitation_check_view.dart';

/// A check as the teacher's homework answers give it (made-up words, never the Quran).
Map<String, Object?> checkJson() => {
  'status': 'ready',
  'status_label': 'اتراجع',
  'failure': null,
  'summary': {'words': 4, 'ok': 2, 'missing': 1, 'wrong': 1, 'extra': 1},
  'summary_label': 'صح 2 من 4 · ناقصة 1 · غلط 1 · زيادة 1',
  'verses': [
    {
      'surah': 1,
      'verse': 2,
      'words': [
        {'text': 'كَلِمَةٌ', 'state': 'ok', 'heard': null},
        {'text': 'أُولَى', 'state': 'missing', 'heard': null},
      ],
    },
    {
      'surah': 1,
      'verse': 3,
      'words': [
        {'text': 'جُمْلَةٌ', 'state': 'ok', 'heard': null},
        {'text': 'قَصِيرَةٌ', 'state': 'wrong', 'heard': 'طويله'},
      ],
    },
  ],
  'extra': [
    {'after': 1, 'text': 'كلمه'},
  ],
  'heard': 'كلمه كلمه جمله طويله',
  'note': 'مساعدة للتصحيح مش حكم: الكلام بيتعرف آليًا وممكن يغلط، فاسمع التسجيل بنفسك.',
};

Map<String, Object?> surahsJson() => {
  'data': [
    {'number': 1, 'name_ar': 'السورة الأولى', 'name_en': 'First', 'verses': 3},
    {'number': 2, 'name_ar': 'السورة التانية', 'name_en': 'Second', 'verses': 5},
  ],
  'attribution': 'Tanzil Quran Text',
};

void main() {
  test('reads a check in order: extra words after the one they followed, verse numbers at their end', () {
    final check = RecitationCheck.fromJson(checkJson())!;
    expect(check.ready, isTrue);
    expect(
      [
        for (final t in check.tokens)
          switch (t) {
            RecitedWord(:final text, :final state, :final heard) => '$text:${state.name}${heard == null ? '' : ':$heard'}',
            ExtraWord(:final text) => '+$text',
            VerseEnd(:final number) => '($number)',
          },
      ],
      ['كَلِمَةٌ:ok', '+كلمه', 'أُولَى:missing', '(2)', 'جُمْلَةٌ:ok', 'قَصِيرَةٌ:wrong:طويله', '(3)'],
    );
    expect(RecitationCheck.fromJson(null), isNull);
  });

  test('sends what to recite only when the form asks it', () {
    expect(expectedPayload(offered: false, on: true, accepts: 'audio', surah: 1, from: 2, to: 3).send, isFalse);
    expect(expectedPayload(offered: true, on: true, accepts: 'any', surah: 1, from: 2, to: 3).value, {'surah': 1, 'from': 2, 'to': 3});
    final off = expectedPayload(offered: true, on: false, accepts: 'audio', surah: 1, from: 2, to: 3);
    expect((off.send, off.value), (true, null));
    expect(expectedPayload(offered: true, on: true, accepts: 'text', surah: 1, from: 2, to: 3).value, isNull);
    expect(expectedPayload(offered: true, on: true, accepts: 'audio', surah: 1, from: 2).value, isNull);
  });

  testWidgets('a check shows each word in colour, with what was heard', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: buildTheme(Stage.classic, 'ar'),
        locale: const Locale('ar'),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: const [
          AppLocalizations.delegate,
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        home: Scaffold(body: RecitationCheckView(check: RecitationCheck.fromJson(checkJson())!)),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('تصحيح التسميع'), findsOneWidget);
    expect(find.text('صح 2 من 4 · ناقصة 1 · غلط 1 · زيادة 1'), findsOneWidget);
    final words = tester.widget<Text>(find.byKey(const Key('recited-words'))).textSpan!.toPlainText(includeSemanticsLabels: false);
    expect(words, contains('قَصِيرَةٌ (طويله)'));
    expect(words, contains('كَلِمَةٌ كلمه أُولَى (2)'));
    expect(find.textContaining('مساعدة للتصحيح مش حكم'), findsOneWidget);

    await tester.tap(find.text('ما سُمع'));
    await tester.pumpAndSettle();
    expect(find.text('كلمه كلمه جمله طويله'), findsOneWidget);
  });
}
