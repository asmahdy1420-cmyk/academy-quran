"""The app's wording in one table: run `python3 tool/strings.py` to write
lib/core/l10n/arb/app_{ar,en}.arb (Arabic is the template), then
`flutter gen-l10n` (`flutter pub get` runs it too). The Quran's rows are
tool/strings.quran.py's (the LMS app's Quran strings, as they were copied);
the app's own shell is below them. Arabic is Modern Standard Arabic, simple
words in the kids' look, as on the web and in the API."""
import json, os, re

S = []  # (key, ar, en, {placeholder: type})

# Modern Standard Arabic (docs/style/arabic.md): no colloquial word anywhere,
# the kids' strings (a key with "Kids" in its name) in simple words, emoji
# included, and nothing else has any. One word for one thing, everywhere:
# - المزيد is the last tab; المدفوعات is money (never "الفلوس").
# - المساعدة is help and support alike (never "الدعم").
# - معلّم (never "مدرّس" or "مدرس"); مدرسة alone is a school.
# - الرمز is the sign-in code (never "الكود").
# - حصة is a live lesson, درس a lesson of the curriculum, محطة that lesson on the journey.
# - كائناتي is the creatures' album, الملصقات the stickers' (never "الستيكرز").
# Counts are Arabic plurals, =1, =2, few (3 to 10) and other (11 and up):
# "حصة واحدة، حصتان، 3 حصص، 11 حصة". A number before a counted noun goes in
# a plural, never "{n} حصص". The API and the portal check the same list.
COLLOQUIAL = [
    'ده', 'دي', 'دول', 'مش', 'مفيش', 'عشان', 'علشان', 'إزاي', 'ازاي', 'إيه', 'ايه', 'فين', 'ليه', 'دلوقتي', 'كده',
    'بتاع', 'بتاعة', 'بتاعك', 'اللي', 'عايز', 'عاوز', 'يلا', 'لسه', 'بقى', 'أوي', 'تاني', 'كمان', 'بس', 'خلّي', 'خلي',
    'قايمة', 'القايمة', 'دقايق', 'إمتى', 'امتى',
]
GLOSSARY = [
    (r'(?:ال)?مدرّس(?:ين|ون)?', 'معلّم'),
    (r'(?:ال)?مدرس(?:ين|ون)?', 'معلّم'),
    (r'الفلوس', 'المدفوعات'),
    (r'الكود', 'الرمز'),
    (r'الدعم', 'المساعدة'),
    (r'الستيكرز', 'الملصقات'),
]
LETTER = '\u0621-\u064A\u0671'
RULES = [(re.compile(f'(?<![{LETTER}]){re.escape(w)}(?![{LETTER}])'), 'a colloquial word') for w in COLLOQUIAL] + \
    [(re.compile(f'(?<![{LETTER}]){w}(?![{LETTER}])'), f'say {right}') for w, right in GLOSSARY]
COUNTED = r'حصة|حصص|حصتين|حصتان|دقيقة|دقايق|دقائق|دقيقتين|دقيقتان|يوم|أيام|يومين|سنة|سنين|نجمة|نجوم|درس|دروس|مهمة|مهمات|حرف|حروف|واجب|واجبات|مرة|مرات'
EMOJI = re.compile('[\U0001F000-\U0001FAFF\u2600-\u27BF\u2B50\u2B55\u23F0-\u23FF]')


def s(key, ar, en, **ph):
    S.append((key, ar, en, ph))


# The Quran's rows: the LMS app's, as tool/strings.quran.py keeps them.
_quran = {}
exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'strings.quran.py'), encoding='utf-8').read(), _quran)
S.extend(_quran['S'])

# The app's shell: signing in, the tabs, the account. The product's name is not here: it is kProductName
# (lib/core/config.dart), set at build time.
s('signInLead', 'ادخل بحسابك في الأكاديمية.', 'Sign in with your academy account.')
s('signInAcademy', 'الأكاديمية', 'Academy')
s('signInAcademyHint', 'رمز الأكاديمية كما أرسلته إليك، مثل demo', 'The academy code it sent you, like demo')
s('signInEmail', 'البريد الإلكتروني', 'Email')
s('signInPassword', 'كلمة المرور', 'Password')
s('signInShowPassword', 'أظهر كلمة المرور', 'Show the password')
s('signInHidePassword', 'أخفِ كلمة المرور', 'Hide the password')
s('signInRequired', 'هذا الحقل مطلوب.', 'This is required.')
s('signInStaffOnly', 'هذا الحساب يعمل على موقع الأكاديمية فقط، لا في التطبيق.', "This account works on the academy's website, not in the app.")
s('signInTwoFactorTitle', 'التحقق بخطوتين', 'Two-step sign-in')
s('signInTwoFactorLead', 'اكتب الرمز الذي يظهر الآن في تطبيق المصادقة، أو أحد رموز الاسترداد.', 'Enter the code your authenticator app shows now, or a recovery code.')
s('signInTwoFactorCode', 'الرمز', 'Code')
s('signInStartAgain', 'ابدأ من جديد', 'Start again')
s('navHifz', 'الحفظ', 'Hifz')
s('navMushaf', 'المصحف', 'Mushaf')
s('navQuran', 'القرآن', 'Quran')
s('mushafLessons', 'الحصص القادمة', 'Coming lessons')
s('mushafLessonsNone', 'لا توجد حصص قادمة.', 'No lessons coming up.')
s('teacherLessonsNone', 'لا توجد حصص هذا الأسبوع.', 'No lessons this week.')
s('teacherStudentsNone', 'لا يوجد طلاب بعد.', 'No students yet.')
s('settings', 'الإعدادات', 'Settings')
s('otherAccounts', 'حسابات أخرى على هذا الجهاز', 'Other accounts on this device')

# From the LMS app's table: the shell's shared words, errors, times and recording.
s('errorForbiddenBody', 'إن رأيت أن هذا خطأ، فتواصل مع الأكاديمية.', 'If that looks wrong, ask the academy.')
s('errorForbiddenTitle', 'لا يُسمح لك بعرض هذا', "You can't see this")
s('errorOfflineTitle', 'لا يوجد اتصال بالإنترنت', "You're offline")
s('errorServerBody', 'نعمل على إصلاحها. حاول مرة أخرى بعد قليل.', "We're on it. Try again in a little while.")
s('errorServerTitle', 'حدثت مشكلة لدينا', 'Something broke on our side')
s('moduleOffByAcademy', 'أوقفت الأكاديمية هذا القسم، وما فيه محفوظ ويعود متى أعادت تشغيله.', 'The academy has turned this part off. Nothing in it is lost, and it comes back when they turn it on again.')
s('moduleOffByPlan', 'هذا القسم ليس ضمن باقة الأكاديمية الحالية. إن احتجت إليه فتواصل مع الأكاديمية.', "This part isn't in the academy's current plan. If you need it, ask the academy.")
s('moduleOffTitle', 'هذا القسم غير متاح الآن', "This part isn't available now")
s('reloadFailed', 'تعذّر التحديث، وقد يكون ما تراه قديمًا.', "Couldn't refresh; what you see may be out of date.")
s('noticeExpired', 'انتهى الدخول إلى هذا الحساب. ادخل مرة أخرى.', "That account's sign-in ended. Please sign in again.")
s('noticeSignedOut', 'خرجت من الحساب.', 'Signed out.')
s('today', 'اليوم', 'Today')
s('tomorrow', 'غدًا', 'Tomorrow')
s('inMinutes', '{n, plural, =1{دقيقة} =2{دقيقتين} few{{n} دقائق} other{{n} دقيقة}}', '{n, plural, =1{1 minute} other{{n} minutes}}', n='int')
s('inHours', '{n, plural, =1{ساعة} =2{ساعتين} few{{n} ساعات} other{{n} ساعة}}', '{n, plural, =1{1 hour} other{{n} hours}}', n='int')
s('hours', '{h} ساعة', '{h} hours', h='String')
s('notNow', 'ليس الآن', 'Not now')
s('linkNotOpened', 'لا يوجد تطبيق على هذا الهاتف يفتح هذا الرابط.', 'No app on this phone can open this link.')
s('language', 'اللغة', 'Language')
s('timezone', 'التوقيت', 'Time zone')
s('navLessons', 'الحصص', 'Lessons')
s('navMore', 'المزيد', 'More')
s('navStudents', 'الطلاب', 'Students')
s('signIn', 'ادخل', 'Sign in')
s('signOut', 'اخرج من هذا الحساب', 'Sign out of this account')
s('aboutLearner', 'عن {name}', 'About {name}', name='String')
s('pickLearner', 'عن مَن؟', 'About whom?')
s('pickedNow', 'الآن', 'Now')
s('micDenied', 'نحتاج إلى إذن الميكروفون لتسجّل. فعّله من إعدادات الهاتف.', 'We need the microphone to record. Allow it in your phone settings.')
s('cannotPlay', 'لا نستطيع تشغيل هذا التسجيل هنا.', "This recording can't play here.")
s('pause', 'أوقف', 'Pause')
s('playRecording', 'شغّل التسجيل', 'Play the recording')
s('recordAgain', 'سجّل مرة أخرى', 'Record again')
s('recordKids', 'سجّل تسميعك', 'Record yourself')
s('recordVoice', 'سجّل صوتك', 'Record your voice')
s('recordingLimit', 'توقف التسجيل عند {n, plural, =1{دقيقة} =2{دقيقتين} few{{n} دقائق} other{{n} دقيقة}}.', 'Recording stopped at {n} minutes.', n='int')
s('recordingNow', 'يسجّل… {time}', 'Recording… {time}', time='String')
s('stopRecording', 'أوقف التسجيل', 'Stop')


def plurals(text):
    """Each `{x, plural, ...}` in [text]: the name and its branches as one string."""
    for m in re.finditer(r'\{(\w+), plural,', text):
        depth, i = 1, m.end()
        while depth and i < len(text):
            depth += {'{': 1, '}': -1}.get(text[i], 0)
            i += 1
        yield m.group(1), text[m.end():i - 1]


wording = [f'{key}: "{rule.search(ar).group(0)}" ({why})' for key, ar, _, _ in S for rule, why in RULES if rule.search(ar)]
assert not wording, 'Not Modern Standard Arabic (docs/style/arabic.md):\n' + '\n'.join(wording)

for key, ar, en, ph in S:
    kids = 'kids' in key.lower()
    assert kids or not (EMOJI.search(ar) or EMOJI.search(en)), (key, 'emoji are for the kids\' strings')
    if kids:
        continue
    bare = ar
    for name, body in plurals(ar):
        bare = bare.replace(body, '')
        if '{' + name + '}' in body:
            assert ('=2{' in body or 'two{' in body) and 'few{' in body, (key, 'a counted plural needs =2 and few', ar)
    for name, kind in ph.items():
        if kind in ('int', 'num'):
            assert not re.search(r'\{' + name + r'\} (' + COUNTED + r')(?!\w)', bare), (key, 'a count goes in a plural', ar)


here = os.path.dirname(os.path.abspath(__file__))
out = os.path.join(here, '..', 'lib', 'core', 'l10n', 'arb')
os.makedirs(out, exist_ok=True)
seen = set()
for key, *_ in S:
    assert key not in seen, key
    seen.add(key)


def braces(text):
    # Names used as {name} outside plural syntax must be declared.
    return set(re.findall(r'(?<![\w=])\{([A-Za-z_]\w*)\}', text)) | set(re.findall(r'\{([A-Za-z_]\w*), plural', text))


for lang in ('ar', 'en'):
    doc = {'@@locale': lang}
    for key, ar, en, ph in S:
        text = ar if lang == 'ar' else en
        missing = braces(text) - set(ph)
        assert not missing, (key, lang, missing)
        doc[key] = text
        if lang == 'ar' and ph:
            doc['@' + key] = {'placeholders': {n: {'type': t} for n, t in ph.items()}}
    with open(os.path.join(out, f'app_{lang}.arb'), 'w', encoding='utf-8') as f:
        json.dump(doc, f, ensure_ascii=False, indent=2)
        f.write('\n')
print(len(S), 'strings')
